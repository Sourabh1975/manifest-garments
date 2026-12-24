// Shared by the WooCommerce theme and the public sample catalogue.
(() => {
    const gallery = document.querySelector('.mg-factory');
    if (gallery) {
        const slides = [...gallery.querySelectorAll('.mg-slide')];
        const controls = gallery.querySelector('.mg-carousel-tools');
        if (slides.length > 1 && controls) {
            let active = 0;
            const twoDigits = n => String(n).padStart(2, '0');
            function advance(step) {
                slides[active].hidden = true;
                active = (active + step + slides.length) % slides.length;
                const next = slides[active];
                next.hidden = false;
                controls.querySelector('.mg-caption span').textContent = twoDigits(active + 1) + ' / ' + twoDigits(slides.length);
                controls.querySelector('.mg-caption b').textContent = next.dataset.caption;
            }
            controls.hidden = false;
            controls.querySelectorAll('[data-slide]').forEach(button => {
                button.addEventListener('click', () => advance(Number(button.dataset.slide)));
            });
            gallery.addEventListener('keydown', event => {
                if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
                event.preventDefault();
                advance(event.key === 'ArrowRight' ? 1 : -1);
            });
            let start;
            gallery.addEventListener('touchstart', event => {
                start = event.touches.length === 1 && event.touches[0];
            }, {passive: true});
            gallery.addEventListener('touchend', event => {
                if (!start) return;
                const end = event.changedTouches[0];
                const dx = end.clientX - start.clientX;
                if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(end.clientY - start.clientY)) advance(dx < 0 ? 1 : -1);
                start = null;
            }, {passive: true});
        }
    }

    const main = document.getElementById('main');
    const views = main?.querySelector('.mg-views');
    if (!views) return;
    const buttons = views.querySelectorAll('[data-mg-view]');
    const key = 'mg-catalogue-layout:' + (window.ManifestShop?.store || new URL('./', location.href).pathname);
    function chooseView(mode) {
        main.classList.toggle('mg-rows', mode === 'list');
        buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.mgView === mode)));
        try { sessionStorage.setItem(key, mode); } catch (_) {}
    }
    function applyView() {
        let mode = 'grid';
        try { if (sessionStorage.getItem(key) === 'list') mode = 'list'; } catch (_) {}
        chooseView(location.hash === '#quick-order' ? 'list' : mode);
    }
    buttons.forEach(button => button.addEventListener('click', () => {
        if (location.hash === '#quick-order') history.replaceState(history.state, '', location.pathname + location.search);
        chooseView(button.dataset.mgView);
    }));
    applyView();
    views.hidden = false;
    window.addEventListener('hashchange', applyView);
    window.addEventListener('pageshow', applyView);
})();
