<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;

class ContentController extends Controller
{
    public function about()
    {
        return view('pages.about', ['content' => config('content')]);
    }

    public function faq()
    {
        $faq = config('content.faq');

        return view('pages.faq', [
            'faq' => $faq,
            'categories' => collect($faq)->pluck('cat')->unique()->values()->all(),
        ]);
    }

    /** Documents from config. A file is offered for download only once it exists in public/downloads. */
    public function downloads()
    {
        $items = collect(config('content.downloads'))->map(function ($d) {
            [$title, $slug, $ext, $kind, $added] = $d;
            $path = "downloads/$slug.$ext";

            return [
                'title' => $title, 'slug' => $slug, 'ext' => strtoupper($ext), 'kind' => $kind,
                'added' => Carbon::createFromFormat('Y-m', $added)->format('F Y'),
                'url' => file_exists(public_path($path)) ? asset($path) : null,
                'size' => file_exists(public_path($path)) ? round(filesize(public_path($path)) / 1024).' KB' : null,
            ];
        });

        return view('downloads.index', ['items' => $items]);
    }

    public function advertising()
    {
        return view('pages.advertising', ['content' => config('content')]);
    }

    public function solutions()
    {
        return view('pages.solutions', ['content' => config('content')]);
    }

    public function alaCarte()
    {
        return view('pages.a-la-carte', ['catalogue' => config('content.service_catalogue'), 'details' => config('content.service_details')]);
    }

    public function landing(string $slug)
    {
        $page = config('landing.'.$slug);
        abort_unless(is_array($page), 404);

        return view('pages.landing', ['page' => $page, 'slug' => $slug]);
    }
}
