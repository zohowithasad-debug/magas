{{-- Splash screen: on the first page of a visit and on every refresh, not when moving between pages. Without JavaScript it never appears; CSS alone takes it away, so it cannot get stuck. --}}
<div id="splash" class="splash" aria-hidden="true">
    <div class="splash-glow"></div>
    <img src="{{ asset('images/magas-logo-white.png') }}" alt="" class="splash-logo">
    <p class="splash-tagline">It's not social media. <strong>It's #Servicemedia.</strong></p>
    <span class="splash-bar"></span>
</div>
<script>
    (function () {
        var splash = document.getElementById('splash');
        try {
            var entry = performance.getEntriesByType('navigation')[0];
            if (sessionStorage.getItem('magas-splash') && (! entry || entry.type !== 'reload')) { splash.remove(); return; }
            sessionStorage.setItem('magas-splash', '1');
        } catch (e) { splash.remove(); return; }
        splash.classList.add('splash-on');
        splash.addEventListener('click', function () { splash.remove(); });
        splash.addEventListener('animationend', function (e) { if (e.animationName === 'splash-out') { splash.remove(); } });
        document.addEventListener('keydown', function () { splash.remove(); }, { once: true });
    })();
</script>
