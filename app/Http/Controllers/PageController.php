<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Category;
use App\Models\Country;
use App\Models\Industry;
use App\Models\ListingPost;
use App\Models\NetworkMember;
use App\Models\Opportunity;
use App\Models\Post;
use App\Models\ServicePackage;

class PageController extends Controller
{
    /** Version B: the three-column layout from the client's wireframe. This is the real home page. */
    public function home()
    {
        return $this->homePage('wireframe');
    }

    /** Version A: the earlier single-column layout, kept so the client can compare the two and decide. */
    public function homeClassic()
    {
        return $this->homePage('classic');
    }

    private function homePage(string $layout)
    {
        $ads = fn (string $type, int $n = 3) => Ad::published()
            ->with(['country', 'state', 'city', 'category', 'industry'])
            ->where('type', $type)->latest('updated_at')->take($n)->get();

        return view('pages.home', [
            'layout' => $layout,
            'activity' => ListingPost::live()->with('ad.country', 'ad.state', 'ad.city')->latest('published_at')->take(8)->get(),
            'premiumActivity' => ListingPost::live()->whereHas('ad', fn ($ad) => $ad->where('type', 'pro_premium'))->with('ad.country', 'ad.state', 'ad.city')->latest('published_at')->take(8)->get(),
            'smes' => $ads('sme', 8),
            'proPremium' => $ads('pro_premium'),
            'proStandard' => $ads('pro_standard'),
            'classifieds' => $ads('classified', 4),
            'opportunities' => Opportunity::with(['category', 'industry', 'country'])->where('status', 'published')->latest('updated_at')->take(4)->get(),
            'whitepapers' => Post::with(['category', 'city'])->where('status', 'published')->where('kind', 'whitepaper')->latest('published_at')->take(4)->get(),
            'clients' => NetworkMember::where('type', 'client')->orderBy('sort')->orderBy('name')->take(6)->get(),
            'partners' => NetworkMember::where('type', 'partner')->orderBy('sort')->orderBy('name')->take(6)->get(),
            'networkCounts' => NetworkMember::selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
            'blogs' => Post::where('status', 'published')->where('kind', 'blog')->latest('published_at')->take(3)->get(),
            'categories' => Category::orderBy('name')->get(),
            'industries' => Industry::orderBy('name')->get(),
            'packages' => ServicePackage::where('tier', 'package')->orderBy('name')->take(4)->get(),
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    public function section(string $slug)
    {
        $title = config("magas.sections.$slug");
        abort_unless($title, 404);

        return view('pages.section', compact('slug', 'title'));
    }

    /** Display names for service slugs whose title-cased slug would read badly. */
    private const SERVICE_NAMES = [
        'oil-gas' => 'Oil and gas', 'kyc-credit-check' => 'KYC and credit check', 'travel-tourism' => 'Travel and tourism',
        'business-plan-writing' => 'Business plan writing', 'media-and-pr' => 'Media and PR',
    ];

    private const SERVICE_ICONS = [
        'accounting' => 'calculator', 'auditing' => 'shield', 'kyc-credit-check' => 'shield', 'insurance' => 'shield',
        'content-development' => 'pen', 'business-plan-writing' => 'file', 'feasibility-studies' => 'file', 'intellectual-property' => 'award',
        'manpower-supply' => 'users', 'education' => 'users', 'multilingual-translation' => 'globe', 'travel-tourism' => 'globe',
        'advertising' => 'megaphone', 'media' => 'megaphone', 'real-estate' => 'store', 'trading' => 'box',
    ];

    public function service(string $slug)
    {
        abort_unless(in_array($slug, config('magas.services'), true), 404);
        $name = self::SERVICE_NAMES[$slug] ?? str($slug)->replace('-', ' ')->ucfirst()->toString();
        $content = config("content.services.$slug");

        // No extracted content yet: keep the old placeholder rather than a broken page.
        if (! $content) {
            return view('pages.section', ['slug' => $slug, 'title' => $name]);
        }

        return view('pages.service', [
            'slug' => $slug, 'name' => $name, 'content' => $content,
            'icon' => self::SERVICE_ICONS[$slug] ?? 'briefcase',
        ]);
    }

    // Keeps the live URL shape: /ad/{country}/{state}/{city}/{slug}/{id}
    public function listing(string $country, string $state, string $city, string $slug, int $id)
    {
        $title = str($slug)->replace('-', ' ')->title();

        return view('pages.listing', compact('country', 'state', 'city', 'slug', 'id', 'title'));
    }

    public function post(string $slug)
    {
        $title = str($slug)->replace('-', ' ')->title();

        return view('pages.section', ['slug' => "blog/$slug", 'title' => $title]);
    }
}
