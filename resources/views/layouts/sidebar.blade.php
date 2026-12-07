@php
    $user = auth()->user();
    $unread = $user->unreadEnquiryCount();
    $groups = [
        'Workspace' => [
            ['Dashboard', 'home', route('dashboard'), request()->routeIs('dashboard'), null],
            ['My listings', 'store', route('dashboard.ads.index'), request()->routeIs('dashboard.ads.*'), null],
            ['Enquiries', 'inbox', route('dashboard.enquiries.index'), request()->routeIs('dashboard.enquiries.*'), $unread],
            ['Saved', 'heart', route('dashboard.saved.index'), request()->routeIs('dashboard.saved.*'), null],
        ],
        'Account' => [
            ['Billing', 'card', route('billing.index'), request()->routeIs('billing.*'), null],
            ['Profile', 'cog', route('profile.edit'), request()->routeIs('profile.*'), null],
        ],
    ];
    if ($user->hasRole('admin')) {
        $groups['Admin'] = [
            ['Review listings', 'shield', route('admin.ads.index'), request()->routeIs('admin.ads.*'), null],
            ['Orders', 'card', route('admin.orders.index'), request()->routeIs('admin.orders.*'), null],
            ['Posts and reels', 'play', route('admin.posts.index'), request()->routeIs('admin.posts.*'), null],
            ['All enquiries', 'mail', route('admin.leads.index'), request()->routeIs('admin.leads.*'), null],
        ];
    }
    $plan = $user->currentPlan();
@endphp
<div class="flex h-full flex-col" x-init="$store.inbox.unread = {{ (int) $unread }}">
    <div class="flex items-center justify-between px-5 pb-4 pt-5">
        <a href="{{ url('/') }}" aria-label="MAGAS home"><x-application-logo class="h-9 w-auto" /></a>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-2" aria-label="Dashboard">
        @foreach ($groups as $heading => $items)
            <div>
                <p class="px-3 pb-1.5 text-xs font-semibold text-ink-500">{{ $heading }}</p>
                <ul class="space-y-0.5">
                    @foreach ($items as [$label, $icon, $href, $active, $badge])
                        <li>
                            <a href="{{ $href }}" @if ($active) aria-current="page" @endif
                               class="group flex items-center gap-3 rounded-control px-3 py-2.5 text-sm font-medium transition-colors duration-150 {{ $active ? 'nav-active text-white' : 'text-ink-700 hover:bg-ink-900/5 hover:text-ink-900' }}">
                                <x-ui.icon :name="$icon" class="size-[18px] shrink-0 {{ $active ? 'text-white' : 'text-ink-500' }}" />
                                <span class="flex-1">{{ $label }}</span>
                                @if ($badge !== null)
                                    <span x-show="$store.inbox.unread > 0" x-text="$store.inbox.unread" :aria-label="$store.inbox.unread + ' unread'" aria-label="{{ $badge }} unread"
                                          class="rounded-full bg-brand-500 px-1.5 text-[11px] font-semibold leading-4 tabular-nums text-white" @if (! $badge) style="display: none" @endif>{{ $badge }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    {{-- Plan card: the one place the sidebar sells --}}
    <div class="band-dark mx-3 mb-3 rounded-panel p-4 text-white">
        <p class="text-xs font-semibold text-ink-300">Your plan</p>
        <p class="mt-0.5 font-display text-display-sm text-white">{{ ucfirst($plan) }}</p>
        @if ($plan === 'standard')
            <p class="mt-1 text-xs leading-5 text-ink-300">Unlock paid listings, unlimited classifieds and more.</p>
            <a href="{{ url('advertising-products') }}" class="btn btn-primary btn-sm mt-3 w-full">Compare plans</a>
        @else
            <p class="mt-1 text-xs leading-5 text-ink-300">Valid until {{ $user->plan_expires_at->format('j M Y') }}.</p>
            <a href="{{ url('checkout/'.$plan.'-plan') }}" class="btn btn-sm mt-3 w-full !bg-white !text-ink-900 hover:!bg-ink-100">Renew</a>
        @endif
    </div>

    <div class="flex items-center gap-3 border-t border-ink-200 px-4 py-3">
        <x-ui.monogram :name="$user->name" class="size-9 text-sm !rounded-full" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-ink-900">{{ $user->name }}</p>
            <p class="truncate text-xs text-ink-500">{{ $user->email }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="flex size-9 items-center justify-center rounded-control text-ink-500 transition-colors hover:bg-ink-100 hover:text-ink-900" aria-label="Log out"><x-ui.icon name="logout" class="size-[18px]" /></button>
        </form>
    </div>
</div>
