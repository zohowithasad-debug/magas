<?php

namespace App\Http\Controllers;

use App\Models\{Ad, Opportunity, Post};
use Illuminate\Support\Facades\Cache;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController extends Controller
{
    public function __invoke()
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $map = Sitemap::create();
            foreach (array_merge(['/'], array_map(fn ($s) => "/$s", array_keys(config('magas.sections'))), array_map(fn ($s) => "/$s", config('magas.services'))) as $path) {
                $map->add(Url::create(url($path)));
            }
            Ad::published()->with(['country', 'state', 'city'])->lazy()->each(fn ($ad) => $map->add(Url::create($ad->url())->setLastModificationDate($ad->updated_at)));
            Opportunity::where('status', 'published')->each(fn ($o) => $map->add(Url::create(url("opportunities/{$o->slug}"))));
            Post::where('status', 'published')->each(fn ($p) => $map->add(Url::create(url("blog/{$p->slug}"))));

            return $map->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
