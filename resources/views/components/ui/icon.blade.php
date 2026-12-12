@props(['name', 'class' => 'size-5'])
{{-- Line icons on a 24px grid. Decorative by default: put the label on the parent. --}}
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => $class]) }}>
@switch($name)
    @case('briefcase') <rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2M3 13h18"/> @break
    @case('home') <path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/> @break
    @case('inbox') <path d="M3 13l3-8h12l3 8M3 13v6h18v-6M3 13h5l1 3h6l1-3h5"/> @break
    @case('heart') <path d="M12 20s-8-5-8-11a4.5 4.5 0 018-2.7A4.5 4.5 0 0120 9c0 6-8 11-8 11z"/> @break
    @case('card') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/> @break
    @case('cog') <circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/> @break
    @case('logout') <path d="M9 4H5a2 2 0 00-2 2v12a2 2 0 002 2h4M16 8l4 4-4 4M20 12H9"/> @break
    @case('menu') <path d="M4 7h16M4 12h16M4 17h16"/> @break
    @case('close') <path d="M6 6l12 12M18 6L6 18"/> @break
    @case('plus') <path d="M12 5v14M5 12h14"/> @break
    @case('external') <path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/> @break
    @case('store') <path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6"/> @break
    @case('user') <circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/> @break
    @case('target') <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/> @break
    @case('clipboard') <rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 9h6M9 13h6M9 17h3"/> @break
    @case('file') <path d="M7 3h7l5 5v13H7zM14 3v5h5M9.5 13h6M9.5 17h6"/> @break
    @case('pen') <path d="M4 20l4-1 11-11-3-3L5 16zM14 6l3 3"/> @break
    @case('box') <path d="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10"/> @break
    @case('award') <path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/> @break
    @case('cpu') <rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/> @break
    @case('percent') <path d="M19 5L5 19"/><circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/> @break
    @case('calculator') <rect x="5" y="3" width="14" height="18" rx="2"/><rect x="8" y="6" width="8" height="4"/><path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01M16 18h.01"/> @break
    @case('layout') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18"/> @break
    @case('megaphone') <path d="M3 11v2a1 1 0 001 1h2l5 4V6L6 10H4a1 1 0 00-1 1zM15 9a4 4 0 010 6"/> @break
    @case('search') <circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/> @break
    @case('users') <circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0113 0M16 4.5a3.5 3.5 0 010 7M18 14a6.5 6.5 0 013.5 6"/> @break
    @case('globe') <circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/> @break
    @case('shield') <path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4"/> @break
    @case('eye') <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/> @break
    @case('pin') <path d="M12 21s7-6 7-11a7 7 0 10-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/> @break
    @case('phone') <path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/> @break
    @case('mail') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/> @break
    @case('play') <path d="M8 5v14l11-7z" fill="currentColor"/> @break
    @case('chevron-left') <path d="M15 5l-7 7 7 7"/> @break
    @case('chevron-right') <path d="M9 5l7 7-7 7"/> @break
    @case('chevron-down') <path d="M6 9l6 6 6-6"/> @break
    @case('arrow-right') <path d="M5 12h14M13 6l6 6-6 6"/> @break
    @case('upload') <path d="M12 16V4M7 9l5-5 5 5M4 15v4a1 1 0 001 1h14a1 1 0 001-1v-4"/> @break
    @case('volume') <path d="M11 5L6 9H3v6h3l5 4zM15.5 8.5a5 5 0 010 7M18.5 5.5a9 9 0 010 13"/> @break
    @case('volume-off') <path d="M11 5L6 9H3v6h3l5 4zM16 9l5 6M21 9l-5 6"/> @break
    @case('send') <path d="M21 3L10 14M21 3l-7 18-4-7-7-4z"/> @break
    @case('linkedin') <rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 11v6M8 7.5v.01M12 17v-6M12 13.5c0-1.5 1-2.5 2.5-2.5S17 12 17 13.5V17"/> @break
    @case('x') <path d="M5 4l14 16M19 4L5 20"/> @break
    @case('instagram') <rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5v.01"/> @break
    @case('facebook') <path d="M14 8h2.5V4.5H14A3.5 3.5 0 0010.5 8v2.5H8V14h2.5v6.5H14V14h2.5l.5-3.5h-3V8.5A.5.5 0 0114 8z"/> @break
    @case('youtube') <rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="M10 9.5v5l4.5-2.5z" fill="currentColor"/> @break
    @case('whatsapp') <path d="M4 20l1.2-4A8 8 0 118 19zM9 9c0 3 3 6 6 6l1.2-1.5-2-1-1 .7a4 4 0 01-2-2l.7-1-1-2z"/> @break
    @case('receipt') <path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6M9 16h3"/> @break
    @case('landmark') <path d="M3 10l9-6 9 6M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 21h18"/> @break
    @case('mortgage') <path d="M3 11l9-8 9 8M5 10v10h14V10"/><circle cx="12" cy="14.5" r="2.5"/> @break
    @case('slider') <rect x="3" y="5" width="18" height="11" rx="2"/><path d="M8 19h8M8 10l-2 1.5L8 13M16 10l2 1.5-2 1.5"/> @break
    @case('rocket') <path d="M5 19c0-2 1-3 3-3M5 19c2 0 3-1 3-3M14 6c3-3 6-3 6-3s0 3-3 6l-5 5-3-3zM9 12l-4 1 2-3 3-1M12 15l-1 4 3-2 1-3"/> @break
    @case('trending') <path d="M3 17l6-6 4 4 8-8M15 7h6v6"/> @break
    @case('sparkles') <path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/> @break
    @case('compass') <circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/> @break
    @case('layers') <path d="M12 3l9 5-9 5-9-5zM3 13l9 5 9-5M3 17.5l9 5 9-5"/> @break
@endswitch
</svg>
