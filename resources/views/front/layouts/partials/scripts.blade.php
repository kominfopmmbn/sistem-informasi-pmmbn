<!-- SCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js" integrity="sha384-wziAfh6b/qT+3LrqebF9WeK4+J5sehS6FA10J1t3a866kJ/fvU5UwofWnQyzLtwu" crossorigin="anonymous"></script>
<script>
    // Initialize Animations
    AOS.init({
        once: true, // Animasi hanya berjalan sekali saat di-scroll
        offset: 50,  // Jarak trigger animasi
    });
</script>
<script>
    (function() {
        var overlay = document.getElementById('page-transition-overlay');
        // Loader hanya muncul jika halaman tujuan belum datang setelah jeda ini (navigasi lambat).
        var showDelay = 300;
        var showTimer = null;

        if (!overlay) {
            return;
        }

        function showOverlay(withAnimation) {
            overlay.classList.add('is-visible');
            overlay.setAttribute('aria-hidden', 'false');

            if (withAnimation) {
                overlay.classList.remove('is-animating');
                void overlay.offsetWidth;
                overlay.classList.add('is-animating');
            }
        }

        function hideOverlay() {
            overlay.classList.remove('is-visible', 'is-animating');
            overlay.setAttribute('aria-hidden', 'true');
        }

        document.addEventListener('click', function(event) {
            if (showTimer || event.defaultPrevented || event.button !== 0) {
                return;
            }

            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            var anchor = event.target.closest('a[href]');
            if (!anchor) {
                return;
            }

            if (anchor.hasAttribute('download') || anchor.target === '_blank') {
                return;
            }

            var href = anchor.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) {
                return;
            }

            var destination = new URL(anchor.href, window.location.href);
            var current = new URL(window.location.href);

            if (destination.origin !== current.origin) {
                return;
            }

            var samePageWithHash = destination.pathname === current.pathname &&
                destination.search === current.search &&
                destination.hash.length > 0;

            if (samePageWithHash || destination.href === current.href) {
                return;
            }

            // Navigasi dibiarkan jalan langsung; jika halaman tujuan cepat, timer hilang bersama halaman ini.
            showTimer = window.setTimeout(function() {
                if (event.defaultPrevented) {
                    showTimer = null;
                    return;
                }
                showOverlay(true);
            }, showDelay);
        });

        window.addEventListener('pageshow', function() {
            window.clearTimeout(showTimer);
            showTimer = null;
            hideOverlay();
        });
    })();
</script>
@include('front.helpers.front-js-helpers')
