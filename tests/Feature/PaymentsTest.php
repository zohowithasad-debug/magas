<?php

namespace Tests\Feature;

use App\Models\{Ad, Country, Order, Product, User};
use App\Services\OrderFulfilment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    private function products(): void
    {
        Product::create(['code' => 'premium-plan', 'name' => 'Premium user', 'kind' => 'plan', 'plan' => 'premium', 'price_cents' => 9900, 'period_months' => 3, 'active' => true]);
        Product::create(['code' => 'elite-plan', 'name' => 'Elite user', 'kind' => 'plan', 'plan' => 'elite', 'price_cents' => 49900, 'period_months' => 3, 'active' => true]);
        Product::create(['code' => 'sme-listing', 'name' => 'SME listing', 'kind' => 'listing', 'price_cents' => 19900, 'period_months' => 6, 'active' => true]);
        Product::create(['code' => 'whitepaper-listing', 'name' => 'Whitepaper', 'kind' => 'listing', 'price_cents' => 49900, 'period_months' => 6, 'active' => false]);
    }

    private function sme(User $owner, array $attrs = []): Ad
    {
        $country = Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE']);

        return Ad::create($attrs + ['user_id' => $owner->id, 'type' => 'sme', 'country_id' => $country->id, 'title' => 'My SME', 'slug' => 'my-sme', 'status' => 'pending']);
    }

    public function test_guest_is_sent_to_login_from_checkout(): void
    {
        $this->products();
        $this->get('/checkout/premium-plan')->assertRedirect('/login');
        $this->post('/checkout/premium-plan')->assertRedirect('/login');
    }

    public function test_checkout_uses_server_price_even_if_browser_sends_another(): void
    {
        $this->products();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/checkout/premium-plan', ['amount_cents' => 1, 'price' => 1, 'price_cents' => 1])->assertRedirect();

        $order = Order::first();
        $this->assertSame(9900, $order->amount_cents);
        $this->assertSame('pending', $order->status);
        $this->assertSame($user->id, $order->user_id);
    }

    public function test_inactive_product_cannot_be_bought(): void
    {
        $this->products();
        $this->actingAs(User::factory()->create())->post('/checkout/whitepaper-listing')->assertNotFound();
        $this->assertSame(0, Order::count());
    }

    public function test_paying_activates_plan_and_receipt_shows_it(): void
    {
        $this->products();
        $user = User::factory()->create();
        $this->actingAs($user)->post('/checkout/premium-plan');
        $order = Order::first();

        $this->actingAs($user)->post(route('pay.test.pay', $order))->assertRedirect(route('billing.show', $order));

        $user->refresh();
        $this->assertSame('premium', $user->currentPlan());
        $this->assertTrue($user->plan_expires_at->isFuture());
        $this->assertSame('paid', $order->fresh()->status);
        $this->actingAs($user)->get(route('billing.show', $order))->assertOk()->assertSee('Paid');
    }

    public function test_paying_twice_does_not_extend_the_plan_twice(): void
    {
        $this->products();
        $user = User::factory()->create();
        $this->actingAs($user)->post('/checkout/premium-plan');
        $order = Order::first();

        $fulfil = app(OrderFulfilment::class);
        $fulfil->markPaid($order, 'ref1');
        $first = $user->fresh()->plan_expires_at;
        $fulfil->markPaid($order, 'ref1');   // gateway retries the same webhook

        $this->assertEquals($first, $user->fresh()->plan_expires_at);
        $this->assertSame(1, $order->payments()->where('event', 'paid')->count());
    }

    public function test_declined_payment_changes_nothing_and_paid_order_cannot_be_failed(): void
    {
        $this->products();
        $user = User::factory()->create();
        $this->actingAs($user)->post('/checkout/elite-plan');
        $order = Order::first();

        $this->actingAs($user)->post(route('pay.test.fail', $order));
        $this->assertSame('failed', $order->fresh()->status);
        $this->assertSame('standard', $user->fresh()->currentPlan());

        $paid = Order::create(['user_id' => $user->id, 'product_id' => Product::first()->id, 'amount_cents' => 9900, 'currency' => 'USD', 'gateway' => 'test']);
        app(OrderFulfilment::class)->markPaid($paid);
        app(OrderFulfilment::class)->markFailed($paid);
        $this->assertSame('paid', $paid->fresh()->status);
    }

    public function test_cannot_see_or_pay_someone_elses_order(): void
    {
        $this->products();
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/checkout/premium-plan');
        $order = Order::first();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('billing.show', $order))->assertNotFound();
        $this->actingAs($other)->get(route('pay.test', $order))->assertNotFound();
        $this->actingAs($other)->post(route('pay.test.pay', $order))->assertNotFound();
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame('standard', $owner->fresh()->currentPlan());
    }

    public function test_renewing_same_plan_extends_from_current_end(): void
    {
        $this->products();
        $user = User::factory()->create(['plan' => 'premium', 'plan_expires_at' => now()->addMonth()]);
        $end = $user->plan_expires_at;
        $this->actingAs($user)->post('/checkout/premium-plan');
        app(OrderFulfilment::class)->markPaid(Order::first());

        $this->assertEquals($end->copy()->addMonths(3)->toDateString(), $user->fresh()->plan_expires_at->toDateString());
    }

    public function test_expired_plan_falls_back_to_standard(): void
    {
        $user = User::factory()->create(['plan' => 'elite', 'plan_expires_at' => now()->subDay()]);
        $this->assertSame('standard', $user->currentPlan());
    }

    public function test_sme_listing_can_only_be_paid_by_its_owner(): void
    {
        $this->products();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ad = $this->sme($owner);

        $this->actingAs($other)->post('/checkout/sme-listing', ['ad' => $ad->id])->assertNotFound();
        $this->actingAs($owner)->post('/checkout/sme-listing')->assertSessionHasErrors('ad');
        $this->actingAs($owner)->post('/checkout/sme-listing', ['ad' => $ad->id])->assertRedirect();

        $order = Order::first();
        app(OrderFulfilment::class)->markPaid($order);
        $this->assertTrue($ad->fresh()->isPaid());
    }

    public function test_admin_cannot_approve_unpaid_sme_but_can_after_payment(): void
    {
        $this->products();
        Role::findOrCreate('admin');
        $admin = User::factory()->create()->assignRole('admin');
        $owner = User::factory()->create();
        $ad = $this->sme($owner);

        $this->actingAs($admin)->patch(route('admin.ads.approve', $ad))->assertSessionHasErrors('payment');
        $this->assertSame('pending', $ad->fresh()->status);

        $ad->update(['paid_until' => now()->addMonths(6)]);
        $this->actingAs($admin)->patch(route('admin.ads.approve', $ad))->assertSessionHas('status');
        $this->assertSame('published', $ad->fresh()->status);
    }

    public function test_free_listing_types_do_not_need_payment(): void
    {
        $this->products();
        Role::findOrCreate('admin');
        $admin = User::factory()->create()->assignRole('admin');
        $ad = $this->sme(User::factory()->create(), ['type' => 'classified']);

        $this->actingAs($admin)->patch(route('admin.ads.approve', $ad))->assertSessionHas('status');
    }

    public function test_billing_and_admin_orders_pages_and_access(): void
    {
        $this->products();
        Role::findOrCreate('admin');
        $admin = User::factory()->create()->assignRole('admin');
        $user = User::factory()->create();
        $this->actingAs($user)->post('/checkout/premium-plan');
        app(OrderFulfilment::class)->markPaid(Order::first());

        $this->actingAs($user)->get('/billing')->assertOk()->assertSee('Premium user');
        $this->actingAs($user)->get('/admin/orders')->assertForbidden();
        $this->actingAs($admin)->get('/admin/orders')->assertOk()->assertSee('99.00');
    }

    public function test_test_gateway_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        new \App\Payments\TestGateway();
    }

    public function test_user_cannot_grant_themselves_a_plan_through_the_profile_form(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/profile', ['name' => 'X', 'email' => $user->email, 'plan' => 'elite', 'plan_expires_at' => now()->addYear()->toDateTimeString()]);

        $this->assertSame('standard', $user->fresh()->currentPlan());
    }

    public function test_advertise_matrix_follows_the_live_plan_rules(): void
    {
        $rows = collect(config('content.advertise.rows'))->mapWithKeys(fn ($r) => [$r[0] => $r[2]]);

        $this->assertCount(9, $rows);
        $this->assertSame(['free', 'free', 'included'], $rows['Blogs'] ? array_column($rows['Blogs'], 0) : []);
        // Standard users must upgrade for jobs, PRO Premium and every paid listing
        foreach (['Classifieds, job posts', 'PRO Premium', 'SME', 'Opportunities', 'Service packages', 'Whitepapers and PR'] as $name) {
            $this->assertSame('upgrade', $rows[$name][0][0], "$name should need an upgrade on Standard");
            $this->assertSame('included', $rows[$name][2][0], "$name should be included in Elite");
        }
        $this->assertSame('free', $rows['PRO Premium'][1][0]);
    }

    public function test_advertise_prices_match_what_checkout_actually_charges(): void
    {
        $this->products();

        $plans = collect(config('content.advertise.plans'))->keyBy('key');
        $this->assertSame('$'.number_format(Product::where('code', 'premium-plan')->value('price_cents') / 100), $plans['pu']['price']);
        $this->assertSame('$'.number_format(Product::where('code', 'elite-plan')->value('price_cents') / 100), $plans['eu']['price']);

        $sme = collect(config('content.advertise.rows'))->firstWhere(0, 'SME');
        $this->assertSame('$'.number_format(Product::where('code', 'sme-listing')->value('price_cents') / 100), $sme[2][1][1]);
    }

    public function test_advertise_page_links_plans_to_the_right_checkout_and_shows_extras(): void
    {
        $html = $this->get('/advertising-products')->assertOk()->getContent();

        $this->assertStringContainsString('/checkout/premium-plan', $html);
        $this->assertStringContainsString('/checkout/elite-plan', $html);
        $this->assertStringContainsString('/register', $html);
        $this->assertStringContainsString('Procure advertising solutions', $html);
        $this->assertStringContainsString('Sliders on homepage', $html);
        $this->assertStringContainsString('aria-label="Plan comparison"', $html);
        $this->assertCount(5, config('content.advertise.faq'));
    }
}
