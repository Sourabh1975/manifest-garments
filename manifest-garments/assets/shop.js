(() => {
    const one = (sel, root = document) => root.querySelector(sel);
    const all = (sel, root = document) => root.querySelectorAll(sel);
    const shop = one('.mg-dropdown > button');
    const key = 'mg-wishlist:' + (window.ManifestShop?.store || '');
    let saved = [];
    try {
        const stored = JSON.parse(localStorage.getItem(key));
        if (Array.isArray(stored)) saved = stored.filter(Number.isInteger);
    } catch (_) {}
    function refresh() {
        all('[data-save]').forEach(button => {
            button.setAttribute('aria-pressed', String(saved.includes(+button.dataset.save)));
        });
        one('.mg-saved')?.classList.toggle('has-items', saved.length > 0);
    }
    refresh();

    const empty = 'Your wishlist is empty. Select the heart on a design to save it here.';
    async function showSaved(dialog) {
        const list = one('.mg-list', dialog);
        if (!saved.length) {
            list.textContent = empty;
            return;
        }
        list.textContent = 'Loading designs…';
        try {
            const res = await fetch(ManifestShop.savedURL, {
                method: 'POST', body: new URLSearchParams({ ids: saved.join(',') })
            });
            const data = await res.json();
            if (!data.success) throw Error();
            list.innerHTML = data.data;
            if (!list.children.length) list.textContent = 'Your saved designs are no longer available.';
            refresh();
        } catch (_) {
            list.textContent = 'Unable to load the wishlist. Close and try again.';
        }
    }
    document.addEventListener('click', event => {
        const target = event.target;
        if (shop) {
            const expanded = shop.contains(target) && shop.getAttribute('aria-expanded') !== 'true';
            shop.setAttribute('aria-expanded', String(expanded));
        }
        const trigger = target.closest('[data-dialog]');
        if (trigger) {
            trigger.closest('dialog')?.close();
            const dialog = document.getElementById(trigger.dataset.dialog);
            dialog.showModal();
            if (dialog.id === 'mg-favorites') showSaved(dialog);
        }
        if (target.closest('[data-close]')) target.closest('dialog').close();
        if (target.matches('dialog.mg-dialog')) {
            const box = target.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) target.close();
        }
        const toggle = target.closest('[data-save]');
        if (!toggle) return;
        const id = +toggle.dataset.save;
        if (saved.includes(id)) {
            saved = saved.filter(item => item !== id);
            const list = toggle.closest('#mg-favorites .mg-list');
            if (list) {
                toggle.closest('.mg-card').remove();
                if (!list.children.length) list.textContent = empty;
            }
        } else {
            if (saved.length >= 100) return alert('Your wishlist has 100 designs. Remove one to save another.');
            saved.unshift(id);
        }
        try { localStorage.setItem(key, JSON.stringify(saved)); } catch (_) {}
        refresh();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && shop?.getAttribute('aria-expanded') === 'true') {
            shop.setAttribute('aria-expanded', 'false');
            shop.focus();
        }
    });
    document.addEventListener('focusin', e => {
        if (!e.target.closest('.mg-dropdown')) shop?.setAttribute('aria-expanded', 'false');
    });
})();
