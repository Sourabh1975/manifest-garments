(() => {
    const dialog = document.querySelector('#mgb');
    if (!dialog) return;
    const one = sel => dialog.querySelector(sel);
    const body = one('.mgb-body');
    let loading = 0;
    let busy = false;
    const format = new Intl.NumberFormat(ManifestBulk.locale, {
        style: 'currency', currency: ManifestBulk.currency,
        minimumFractionDigits: ManifestBulk.decimals, maximumFractionDigits: ManifestBulk.decimals
    });
    async function post(url, form) {
        const res = await fetch(url, { method: 'POST', body: form });
        const json = await res.json();
        if (!json.success) throw new Error(typeof json.data === 'string' ? json.data : 'Unable to process this request.');
        return json.data;
    }
    function update() {
        let total = 0, count = 0;
        dialog.querySelectorAll('[data-price]').forEach(input => {
            const n = Math.max(0, Number(input.value));
            total += n * Number(input.dataset.price);
            count += n;
        });
        one('.mgb-total span').textContent = count + (count === 1 ? ' piece' : ' pieces');
        one('.mgb-total b').textContent = format.format(total);
        one('.mgb-add').disabled = !count || busy;
    }
    document.addEventListener('click', async event => {
        const link = event.target.closest('[data-bulk]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        link.closest('dialog')?.close();
        const current = ++loading;
        body.textContent = 'Loading options…';
        dialog.showModal();
        try {
            const html = await post(ManifestBulk.load, new URLSearchParams({product: link.dataset.bulk}));
            if (current !== loading) return;
            body.innerHTML = html;
            if (one('form')) update();
        } catch (error) {
            body.textContent = error.message;
        }
    });
    dialog.addEventListener('input', update);
    dialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
    dialog.addEventListener('click', event => {
        if (busy) return;
        if (event.target.matches('.mgb-close')) dialog.close();
        const step = event.target.closest('[data-step]');
        if (step) {
            const input = step.parentElement.querySelector('input');
            if (step.dataset.step === '1') input.stepUp(); else input.stepDown();
            update();
        }
        if (event.target === dialog) {
            const r = dialog.getBoundingClientRect();
            if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
        }
    });
    dialog.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy) return;
        const form = event.target;
        const data = new FormData(form);
        const status = one('.mgb-status');
        const button = one('.mgb-add');
        const fields = form.querySelectorAll('input,button');
        busy = true;
        button.textContent = 'Adding…';
        fields.forEach(el => el.disabled = true);
        status.textContent = '';
        try {
            const result = await post(ManifestBulk.add, data);
            result.added.forEach(id => { one('#mgb-' + id).value = 0; });
            document.querySelectorAll('.mg-count').forEach(el => el.textContent = result.count);
            const errors = Object.values(result.errors);
            if (result.added.length) {
                if (window.jQuery) window.jQuery(document.body).trigger('wc_fragment_refresh');
                document.body.dispatchEvent(new CustomEvent('wc-blocks_added_to_cart', { bubbles: true }));
            }
            if (errors.length) {
                status.textContent = (result.added.length ? 'Other rows were added. ' : '') + errors.join(' ');
            } else {
                form.replaceChildren();
                const title = document.createElement('h3');
                title.textContent = 'Added to bag';
                const summary = document.createElement('p');
                summary.textContent = result.count + (result.count === 1 ? ' piece' : ' pieces') + ' in your bag. ' + result.minimum;
                const cart = document.createElement('a');
                cart.className = 'mgb-add';
                cart.href = ManifestBulk.cart;
                cart.textContent = 'View bag';
                const more = document.createElement('button');
                more.type = 'button';
                more.className = 'mgb-more';
                more.textContent = 'Continue shopping';
                more.addEventListener('click', () => dialog.close());
                form.append(title, summary, cart, more);
                cart.focus();
            }
        } catch (error) {
            status.textContent = 'Please check your bag before retrying. ' + error.message;
        } finally {
            busy = false;
            if (one('.mgb-qty')) {
                fields.forEach(el => el.disabled = false);
                button.textContent = 'Add to bag';
                update();
            }
        }
    });
})();
