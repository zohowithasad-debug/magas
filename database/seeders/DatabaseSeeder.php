<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\Industry;
use App\Models\NetworkMember;
use App\Models\Opportunity;
use App\Models\Post;
use App\Models\Product;
use App\Models\ServicePackage;
use App\Models\State;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Fixed seed: every install (local and demo server) gets the same sample content.
        fake()->seed(2026);

        // Dummy regular user for manual testing. Credentials come from .env (TEST_USER_EMAIL / TEST_USER_PASSWORD).
        User::factory()->create([
            'name' => 'Test User',
            'email' => env('TEST_USER_EMAIL', 'tester@magas.test'),
            'password' => env('TEST_USER_PASSWORD', Str::random(24)),
        ]);

        // Admin account for the review screen. Credentials come from .env (ADMIN_EMAIL / ADMIN_PASSWORD).
        Role::findOrCreate('admin');
        User::factory()->create([
            'name' => 'Admin',
            'email' => env('ADMIN_EMAIL', 'admin@magas.test'),
            'password' => env('ADMIN_PASSWORD', Str::random(24)),
        ])->assignRole('admin');

        // Locations (sample; replace with the client's data when available)
        $geo = [
            ['India', 'in', '+91', ['Gujarat' => ['Surat', 'Ahmedabad'], 'Bihar' => ['Ara', 'Patna'], 'Nagaland' => ['Dimapur']]],
            ['UAE', 'ae', '+971', ['Dubai' => ['Dubai', 'Al Qusais'], 'Abu Dhabi' => ['Abu Dhabi'], 'Ajman' => ['Ajman']]],
            ['Saudi Arabia', 'sa', '+966', ['Riyadh' => ['Riyadh']]],
            ['Qatar', 'qa', '+974', ['Doha' => ['Doha']]],
            ['Bahrain', 'bh', '+973', ['Capital' => ['Manama']]],
            ['Kuwait', 'kw', '+965', ['Al Asimah' => ['Kuwait City']]],
            ['Oman', 'om', '+968', ['Muscat' => ['Muscat']]],
        ];
        foreach ($geo as [$name, $code, $dial, $states]) {
            $country = Country::create(['name' => $name, 'slug' => Str::slug($name === 'UAE' ? 'uae' : $name), 'code' => $code, 'dial_code' => $dial]);
            foreach ($states as $stateName => $cities) {
                $state = State::create(['country_id' => $country->id, 'name' => $stateName, 'slug' => Str::slug($stateName)]);
                foreach ($cities as $cityName) {
                    City::create(['state_id' => $state->id, 'name' => $cityName, 'slug' => Str::slug($cityName)]);
                }
            }
        }

        foreach (config('content.service_types') as $c) {
            Category::create(['name' => $c, 'slug' => Str::slug($c)]);
        }
        foreach (config('content.industries') as $i) {
            Industry::create(['name' => $i, 'slug' => Str::slug($i)]);
        }
        $industryIds = Industry::pluck('id');

        $cities = City::with('state.country')->get();
        $categoryIds = Category::pluck('id');

        foreach (range(1, 90) as $i) {
            $city = fake()->randomElement($cities->all());
            $type = fake()->randomElement(['sme', 'sme', 'classified', 'job', 'pro_standard', 'pro_premium']);
            $title = $type === 'job'
                ? 'Wanted '.fake()->jobTitle()
                : (in_array($type, ['sme', 'pro_standard', 'pro_premium']) ? fake()->company() : fake()->sentence(5));
            Ad::create([
                'type' => $type,
                'category_id' => fake()->randomElement($categoryIds->all()),
                'industry_id' => fake()->randomElement($industryIds->all()),
                'country_id' => $city->state->country_id,
                'state_id' => $city->state_id,
                'city_id' => $city->id,
                'title' => $title,
                'slug' => Str::slug($title).'-'.$i,
                'description' => fake()->paragraphs(3, true),
                'contact_email' => fake()->safeEmail(),
                'contact_phone' => fake()->phoneNumber(),
                'views' => fake()->numberBetween(120, 1800),
                'is_featured' => $i % 9 === 0,
                'status' => $i % 5 === 0 ? 'pending' : 'published', // some pending so the review queue has items
                ...$this->activityDates(),
            ]);
        }

        foreach (range(1, 8) as $i) {
            $title = fake()->sentence(6);
            Opportunity::create([
                'category_id' => fake()->randomElement($categoryIds->all()),
                'country_id' => fake()->randomElement(Country::orderBy('id')->pluck('id')->all()),
                'title' => $title,
                'slug' => Str::slug($title)."-$i",
                'summary' => fake()->sentence(18),
                'body' => fake()->paragraphs(4, true),
                'industry_id' => fake()->randomElement($industryIds->all()),
                'views' => fake()->numberBetween(100, 1500),
                'investment_min' => fake()->numberBetween(10, 90) * 1000,
                'investment_max' => fake()->numberBetween(100, 900) * 1000,
                ...$this->activityDates(),
            ]);
        }

        foreach (range(1, 6) as $i) {
            $title = fake()->sentence(7);
            Post::create([
                'title' => $title,
                'slug' => Str::slug($title)."-$i",
                'excerpt' => fake()->sentence(20),
                'body' => fake()->paragraphs(5, true),
                'published_at' => now()->subDays($i),
            ]);
        }

        foreach (range(1, 6) as $i) {
            $title = fake()->sentence(6);
            $city = fake()->randomElement($cities->all());
            Post::create([
                'kind' => 'whitepaper', 'title' => $title, 'slug' => Str::slug($title)."-wp$i",
                'excerpt' => fake()->sentence(20), 'body' => fake()->paragraphs(5, true),
                'category_id' => fake()->randomElement($categoryIds->all()), 'city_id' => $city->id,
                'views' => fake()->numberBetween(300, 1800), 'published_at' => now()->subDays($i),
            ]);
        }

        foreach (['Finance & Accounts', 'Auditing & Assurance', 'Teacher', 'Mergers & Acquisitions', 'Accounting and Book Keeping'] as $name) {
            ServicePackage::create([
                'name' => $name, 'slug' => Str::slug($name), 'tier' => 'package',
                'description' => fake()->paragraphs(2, true), 'price' => fake()->numberBetween(2, 20) * 100,
            ]);
        }

        // Prices from the live site. Only products whose purchase flow exists are active.
        foreach ([
            ['premium-plan', 'Premium user', 'plan', 'premium', 9900, 3, true],
            ['elite-plan', 'Elite user', 'plan', 'elite', 49900, 3, true],
            ['sme-listing', 'SME listing', 'listing', null, 19900, 6, true],
            ['opportunity-listing', 'Opportunity listing', 'listing', null, 29900, 6, false],
            ['package-listing', 'Service package listing', 'listing', null, 39900, 6, false],
            ['whitepaper-listing', 'Whitepaper listing', 'listing', null, 49900, 6, false],
        ] as [$code, $name, $kind, $plan, $cents, $months, $active]) {
            Product::create(['code' => $code, 'name' => $name, 'kind' => $kind, 'plan' => $plan, 'price_cents' => $cents, 'period_months' => $months, 'active' => $active]);
        }
        // Paying is not a content update, so it must not move the listing up the home page.
        Ad::withoutTimestamps(fn () => Ad::where('type', 'sme')->where('status', 'published')->update(['paid_until' => now()->addMonths(6)]));

        // Clients named on the live MAGAS Network page. Logos arrive from the client; until then a monogram shows.
        foreach (['K.M. Trading', 'healthHworx', 'Master Heat Gulf Industrial Co. LLC', 'Pinnacle Packing Industries L.L.C.', 'Experts International Recruitment Services', 'Above Digital', 'Cranmore', 'Splendour', 'Relactant', 'Gale Pacific', 'Confident Engineering', 'Murdoch University'] as $i => $name) {
            NetworkMember::create(['name' => $name, 'type' => 'client', 'sort' => $i]);
        }

        // Demo data for the tester account, so the dashboard has something to show.
        $tester = User::where('email', env('TEST_USER_EMAIL', 'tester@magas.test'))->first();
        $uae = Country::where('slug', 'uae')->first();
        $mine = fn (array $a) => Ad::create($a + ['user_id' => $tester->id, 'country_id' => $uae->id, 'slug' => Str::slug($a['title']), 'description' => fake()->paragraph(), 'views' => fake()->numberBetween(40, 400)]);
        $live = $mine(['title' => 'Cloud kitchen space wanted', 'type' => 'classified', 'status' => 'published']);
        $mine(['title' => 'Senior accountant needed', 'type' => 'job', 'status' => 'pending']);
        $mine(['title' => 'Bright Path Consulting', 'type' => 'sme', 'status' => 'pending']);   // unpaid SME
        $mine(['title' => 'Office furniture clearance', 'type' => 'classified', 'status' => 'rejected', 'rejection_reason' => 'Please add a contact email so buyers can reach you.']);
        foreach ([['Layla Haddad', 'layla@example.com', 'Is the space still available? We need about 12,000 sq ft.', false], ['Rohan Mehta', 'rohan@example.com', 'Can you share photos and the monthly rent?', false], ['Sara Ali', 'sara@example.com', 'Thanks, I have spoken to your colleague already.', true]] as $i => [$n, $e, $m, $read]) {
            $live->leads()->create(['name' => $n, 'email' => $e, 'message' => $m, 'source' => 'enquiry', 'owner_read_at' => $read ? now() : null, 'created_at' => now()->subHours(3 + $i * 20)]);
        }

        // A fixed spread of enquiries over the last 28 days, so the dashboard chart and its comparison have something to show.
        $names = ['Layla Haddad', 'Rohan Mehta', 'Sara Ali', 'Omar Khalid', 'Priya Nair', 'James Carter', 'Fatima Zahra', 'Arjun Rao'];
        foreach ([1, 0, 2, 1, 0, 0, 3, 1, 0, 2, 0, 1, 1, 0, 1, 0, 0, 2, 0, 1, 0, 0, 1, 0, 0, 1, 0, 0] as $ago => $n) {
            for ($k = 1; $k <= $n; $k++) {   // not range(1, $n): range(1, 0) counts down and would create two
                $name = $names[($ago + $k) % count($names)];
                $live->leads()->create(['name' => $name, 'email' => Str::slug($name).'@example.com', 'message' => 'Hello, is this still available? Please send details.', 'source' => 'enquiry', 'owner_read_at' => $ago > 2 ? now() : null, 'created_at' => now()->subDays($ago)->setTime(9 + $k * 3, 15)]);
            }
        }

        ServicePackage::create(['name' => 'PRO Standard', 'slug' => 'pro-standard', 'tier' => 'standard', 'price' => 499]);
        ServicePackage::create(['name' => 'PRO Premium', 'slug' => 'pro-premium', 'tier' => 'premium', 'price' => 1499]);

        $this->call(AdImageSeeder::class);
        $this->call(ListingPostSeeder::class);
        $this->call(AdRatingSeeder::class);
        $this->call(NetworkLogoSeeder::class);
    }

    /**
     * Created and last-updated times spread over the last few weeks, so the home page has a real
     * "latest update" order to show instead of every listing sharing one timestamp.
     *
     * @return array{created_at: Carbon, updated_at: Carbon}
     */
    private function activityDates(): array
    {
        $updated = now()->subMinutes(fake()->numberBetween(20, 60 * 24 * 30));

        return ['created_at' => $updated->copy()->subDays(fake()->numberBetween(0, 40)), 'updated_at' => $updated];
    }
}
