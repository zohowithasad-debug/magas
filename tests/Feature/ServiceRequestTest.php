<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('service-request.create'))->assertRedirect(route('login'));
        $this->post(route('service-request.store'), $this->payload())->assertRedirect(route('login'));
        $this->assertSame(0, Lead::count());
    }

    public function test_signed_in_user_can_send_a_request_with_documents(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());

        $this->get(route('service-request.create'))->assertOk()->assertSee('Know your client')->assertSee('Whitelabel Suppliers');
        $this->post(route('service-request.store'), $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('service-request.create'));

        $lead = Lead::sole();
        $this->assertSame('service_request', $lead->source);
        $this->assertSame('Consultant', $lead->details['answers']['Service type']);
        Storage::disk('local')->assertExists($lead->details['files']['id_proof']);
    }

    public function test_missing_and_invalid_answers_are_rejected(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());

        $this->post(route('service-request.store'), $this->payload([
            'service_type' => 'Not a service',
            'id_proof' => UploadedFile::fake()->create('virus.exe', 10),
            'certify' => null,
        ]))->assertSessionHasErrors(['service_type', 'id_proof', 'certify']);

        $this->assertSame(0, Lead::count());
    }

    public function test_fields_the_live_form_requires_cannot_be_left_empty(): void
    {
        $this->actingAs(User::factory()->create());
        $required = ['contact_name', 'legal_name', 'address', 'email', 'city', 'pin_code', 'mobile', 'service_type', 'delivery_place', 'scope', 'budget', 'timeline', 'affiliate_code', 'signatory', 'id_proof', 'certify'];

        $this->post(route('service-request.store'))->assertSessionHasErrors($required)->assertSessionDoesntHaveErrors(['facebook', 'linkedin', 'brochure']);
    }

    public function test_only_an_admin_can_download_the_documents(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('service-request.store'), $this->payload());
        $url = route('admin.leads.file', [Lead::sole(), 'id_proof']);

        $this->get($url)->assertForbidden();

        Role::findOrCreate('admin');
        $this->actingAs(User::factory()->create()->assignRole('admin'));
        $this->get(route('admin.leads.index'))->assertSee('Legal name of entity')->assertSee($url);
        $this->get($url)->assertDownload();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'contact_name' => 'Test Person',
            'legal_name' => 'Test Trading LLC',
            'address' => '1 Test Street',
            'email' => 'person@example.com',
            'city' => 'Dubai',
            'pin_code' => '00000',
            'mobile' => '+971500000000',
            'service_type' => 'Consultant',
            'delivery_place' => 'Dubai',
            'scope' => 'Help with company setup.',
            'budget' => '500',
            'timeline' => 'Two weeks',
            'signatory' => 'Test Person',
            'affiliate_code' => 'AP100',
            'id_proof' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'),
            'certify' => '1',
        ], $overrides);
    }
}
