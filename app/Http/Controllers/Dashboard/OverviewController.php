<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use Illuminate\Http\Request;

class OverviewController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $ads = $user->ads();

        $byStatus = (clone $ads)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('dashboard', [
            'user' => $user,
            'counts' => ['published' => $byStatus['published'] ?? 0, 'pending' => $byStatus['pending'] ?? 0, 'rejected' => $byStatus['rejected'] ?? 0],
            'totalListings' => $byStatus->sum(),
            'views' => (int) (clone $ads)->sum('views'),
            'enquiries' => $user->receivedEnquiries()->count(),
            'unread' => $user->unreadEnquiryCount(),
            'saved' => $user->favorites()->count(),
            'attention' => $this->attention($user),
            'recent' => $user->receivedEnquiries()->with('leadable')->latest()->take(5)->get(),
            'serviceOffers' => $this->serviceOffers(),
            'chart' => $this->enquiryChart($user),
            'topListings' => $user->ads()->withCount('enquiries')->where('status', 'published')->orderByDesc('views')->orderBy('id')->take(5)->get(),
            'greeting' => match (true) { now()->hour < 12 => 'Good morning', now()->hour < 18 => 'Good afternoon', default => 'Good evening' },
            'adBanner' => $user->currentPlan() === 'standard' ? $this->adBanner() : null,
        ]);
    }

    /**
     * Enquiries per day for the last 14 days, and how that compares with the 14 days before.
     * Days with nothing are kept as zeros so the chart's time axis never skips.
     *
     * @return array{days: array<int, array{label: string, date: string, count: int}>, total: int, previous: int, change: ?int, max: int}
     */
    private function enquiryChart($user): array
    {
        $from = now()->subDays(27)->startOfDay();
        $perDay = $user->receivedEnquiries()->where('created_at', '>=', $from)->get(['created_at'])
            ->groupBy(fn ($lead) => $lead->created_at->format('Y-m-d'))->map->count();

        $days = collect(range(13, 0))->map(function (int $ago) use ($perDay) {
            $day = now()->subDays($ago)->startOfDay();

            return ['label' => $day->format('j M'), 'date' => $day->format('Y-m-d'), 'count' => (int) ($perDay[$day->format('Y-m-d')] ?? 0)];
        })->all();

        $previous = collect(range(27, 14))->sum(fn (int $ago) => (int) ($perDay[now()->subDays($ago)->format('Y-m-d')] ?? 0));
        $total = array_sum(array_column($days, 'count'));

        return [
            'days' => $days, 'total' => $total, 'previous' => $previous,
            // null when there is nothing to compare with, so we never show a made-up percentage
            'change' => $previous > 0 ? (int) round((($total - $previous) / $previous) * 100) : null,
            'max' => max(1, ...array_column($days, 'count')),
        ];
    }

    /**
     * Service banners from config. A banner whose image file is missing is skipped, so a missing
     * file never shows as a broken picture.
     *
     * @return array<int, array{slug: string, image: string, w: int, h: int, alt: string, title: string, text: string}>
     */
    private function serviceOffers(): array
    {
        return collect(config('content.dashboard_offers.services'))
            ->filter(fn ($o) => file_exists(public_path($o['image'])))
            ->map(fn ($o) => $o + [
                // The banner already prints the headline, so the card shows the service's opening paragraph instead.
                'text' => collect(config("content.services.{$o['slug']}.blocks"))->firstWhere('t', 'p')['text'] ?? '',
            ])->values()->all();
    }

    private function adBanner(): ?array
    {
        $banner = config('content.dashboard_offers.advertising');

        return file_exists(public_path($banner['image'])) ? $banner : null;
    }

    /**
     * Things the user should act on, most urgent first. Each item is [message, button label, URL].
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function attention($user): array
    {
        $items = [];

        foreach ($user->ads()->where('status', 'rejected')->latest()->take(3)->get() as $ad) {
            $items[] = ["\"{$ad->title}\" was rejected: {$ad->rejection_reason}", 'Edit listing', route('dashboard.ads.edit', $ad)];
        }

        foreach ($user->ads()->where('type', 'sme')->where('status', '!=', 'rejected')->get()->reject->isPaid() as $ad) {
            $items[] = ["\"{$ad->title}\" is an SME listing and needs payment before it can be published.", 'Pay to publish', route('checkout.show', ['product' => 'sme-listing', 'ad' => $ad->id])];
        }

        // Plan: running out within two weeks, or already ended
        if ($user->plan !== 'standard' && $user->plan_expires_at) {
            if ($user->plan_expires_at->isPast()) {
                $items[] = ['Your '.ucfirst($user->plan).' plan has ended. You are back on the free Standard plan.', 'Renew plan', url('checkout/'.$user->plan.'-plan')];
            } elseif ($user->plan_expires_at->lte(now()->addDays(14))) {
                $items[] = ['Your '.ucfirst($user->plan).' plan ends on '.$user->plan_expires_at->format('j F').'.', 'Renew plan', url('checkout/'.$user->plan.'-plan')];
            }
        }

        // Paid SME listings that are about to lapse
        foreach ($user->ads()->where('type', 'sme')->where('status', 'published')->whereBetween('paid_until', [now(), now()->addDays(14)])->get() as $ad) {
            $items[] = ["\"{$ad->title}\" is paid until {$ad->paid_until->format('j F')}.", 'Renew listing', route('checkout.show', ['product' => 'sme-listing', 'ad' => $ad->id])];
        }

        return $items;
    }
}
