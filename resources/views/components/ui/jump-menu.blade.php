@props(['items'])
{{-- Floating section menu: jumps to each section on the page and highlights the one in view. $items maps a section id to its label. --}}
<nav aria-label="Jump to a section" x-data="{ active: '', atFooter: false, init() {
        const footer = document.querySelector('footer');
        if (footer) new IntersectionObserver(([e]) => { this.atFooter = e.isIntersecting }).observe(footer);
        const io = new IntersectionObserver((entries) => entries.forEach((e) => { if (e.isIntersecting) this.active = e.target.id }), { rootMargin: '-35% 0px -55% 0px' });
        @js(array_keys($items)).forEach((id) => { const el = document.getElementById(id); if (el) io.observe(el) });
     } }"
     :class="atFooter ? 'pointer-events-none translate-y-6 opacity-0' : 'translate-y-0 opacity-100'" :inert="atFooter"
     class="fixed inset-x-16 bottom-4 z-40 mx-auto max-w-fit transition-[transform,opacity] duration-200 ease-out-strong motion-reduce:transition-none">
    <ul class="flex max-w-full items-center gap-1 rounded-full relative overflow-x-auto border border-ink-200 bg-white/90 p-1.5 shadow-stamp backdrop-blur-xl [scrollbar-width:none]">
        @foreach ($items as $id => $label)
            <li class="shrink-0"><a href="#{{ $id }}" :aria-current="active === '{{ $id }}' ? 'true' : null"
                :class="active === '{{ $id }}' ? 'bg-brand-500 text-white' : 'text-ink-800 hover:bg-ink-100'"
                class="block whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold uppercase tracking-wide no-underline transition-colors duration-150">{{ $label }}</a></li>
        @endforeach
    </ul>
</nav>
