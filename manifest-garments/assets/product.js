(() => {
    const one = (selector, root = document) => root.querySelector(selector);
    const all = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const form = one('#mg-enquire');
    const gallery = one('.mg-gallery');
    if (!form || !gallery) return;
    const variants = JSON.parse(form.dataset.variants);
    const map = JSON.parse(gallery.dataset.photos);
    const thumbs = all('.mg-thumbnails button', gallery);
    const main = one('.mg-main-shot', gallery);
    const alternate = one('.mg-alt-shot', gallery);
    const zoom = one('#mg-zoom-panel');
    const title = one('.mg-facts h1').textContent;
    const fields = all('fieldset', form);
    const qty = one('#mg-pieces');
    let active = 0;

    function changePhoto(index, choose = false) {
        const thumb = thumbs[index];
        if (!thumb) return;
        active = index;
        main.hidden = index !== 0;
        alternate.hidden = index === 0;
        if (index) {
            alternate.src = thumb.dataset.url;
            alternate.alt = title + ' — ' + thumb.getAttribute('aria-label').replace(/^Show /, '');
        }
        thumbs.forEach(el => el.setAttribute('aria-pressed', String(el === thumb)));
        all('[data-shade]').forEach(el => el.classList.toggle('is-current', String(map[el.dataset.shade]) === thumb.dataset.image));
        if (choose) {
            const colour = one('[data-set="colour"]',form);
            const option = colour && all('button',colour).find(el => String(map[el.value]) === thumb.dataset.image);
            if (option) {
                mark(colour,[option]);
                refreshContact();
            }
        }
        const rail = thumb.parentElement;
        if (thumb.offsetLeft < rail.scrollLeft || thumb.offsetLeft + thumb.offsetWidth > rail.scrollLeft + rail.clientWidth) {
            rail.scrollLeft = thumb.offsetLeft;
        }
        if (zoom.open) one('img',zoom).src = thumb.dataset.url;
    }

    function previewColour(slug) {
        const i = thumbs.findIndex(button => button.dataset.image === String(map[slug]));
        if (i >= 0) changePhoto(i);
    }

    thumbs.forEach((thumb, index) => thumb.addEventListener('click', () => changePhoto(index,true)));
    if (thumbs.length) changePhoto(0);
    one('.mg-zoom', gallery).addEventListener('click', () => {
        one('img',zoom).src = thumbs[active]?.dataset.url || one('img',main).currentSrc;
        zoom.showModal();
    });
    zoom.addEventListener('click', () => zoom.close());
    gallery.addEventListener('keydown', event => {
        if (thumbs.length < 2 || !['ArrowLeft','ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        changePhoto((active + (event.key === 'ArrowRight' ? 1 : -1) + thumbs.length) % thumbs.length,true);
        if (!zoom.open) thumbs[active].focus({preventScroll:true});
    });
    let touchStart;
    gallery.addEventListener('touchstart', e => {
        touchStart = e.target.closest('.mg-zoom,#mg-zoom-panel') && e.touches.length === 1 ? e.touches[0] : null;
    }, {passive:true});
    gallery.addEventListener('touchend', e => {
        if (!touchStart || thumbs.length < 2) return;
        const delta = e.changedTouches[0].clientX - touchStart.clientX;
        if (Math.abs(delta) > 45 && Math.abs(delta) > Math.abs(e.changedTouches[0].clientY - touchStart.clientY)) {
            changePhoto((active + (delta < 0 ? 1 : -1) + thumbs.length) % thumbs.length,true);
        }
    });
    const skuButton = one('.mg-codes button');
    const codes = all('.mg-codes span');
    function showSkus(matches) {
        const expanded = skuButton?.getAttribute('aria-expanded') === 'true';
        const highlighted = matches.length < variants.length ? new Set(matches.map(v => v.sku).filter(Boolean)) : new Set();
        let visible = 0;
        codes.forEach(el => {
            const selected = highlighted.has(el.textContent);
            el.classList.toggle('is-match',selected);
            el.hidden = !expanded && !!skuButton && (visible >= 5 || (highlighted.size > 0 && !selected));
            if (!el.hidden) visible++;
        });
        if (skuButton) skuButton.textContent = expanded ? 'Show less' : '+' + (codes.length - visible) + ' more';
    }
    skuButton?.addEventListener('click', () => {
        skuButton.setAttribute('aria-expanded',String(skuButton.getAttribute('aria-expanded') !== 'true'));
        showSkus(matching());
    });

    const selected = field => field ? all('button[aria-pressed="true"]',field).filter(el => el.value) : [];
    function mark(field, buttons) {
        if (!buttons.length) buttons = [one('button',field)];
        all('button',field).forEach(el => el.setAttribute('aria-pressed', String(buttons.includes(el))));
    }
    function matching() {
        return variants.filter(variation => fields.every(field => {
            const value = variation[field.dataset.set];
            const items = selected(field);
            return !value || !items.length || items.some(button => button.value === value);
        }));
    }
    function selectionText() {
        const parts = fields.map(field => {
            const choices = selected(field).map(el => el.textContent.trim());
            return field.dataset.set + ': ' + (choices.join(', ') || 'Any');
        });
        const matches = matching();
        const sku = matches.length === 1 && matches[0].sku || form.dataset.sku;
        return title + (sku ? ' (' + sku + ')' : '') + (parts.length ? ' — ' + parts.join(' · ') : '');
    }
    const intro = 'Hello Manifest Garments, please confirm prices and availability for:';
    const waURL = body => 'https://wa.me/' + form.dataset.number + '?text=' + encodeURIComponent(body);
    const quantityText = units => units + (units === 1 ? ' piece' : ' pieces');
    const rate = one('.mg-facts .mg-price');
    const initialPrice = rate.innerHTML;
    function refreshContact() {
        const text = selectionText() + ' — ' + quantityText(+qty.value);
        one('.mg-contact a').href = waURL(intro + '\n' + text + '\n' + form.dataset.url);
        const matches = matching();
        showSkus(matches);
        const unavailable = variants.length > 0 && !matches.length;
        one('.mg-selection-note',form).textContent = unavailable ? 'This combination is unavailable. Choose another option or enquire about a restock.' : '';
        const orderLink = one('.mg-order-actions [data-bulk]');
        if (orderLink) orderLink.hidden = unavailable;
        if (matches.length === 1) {
            const suffix = one('small',rate);
            rate.textContent = matches[0].price;
            if (suffix) rate.append(suffix);
        } else {
            rate.innerHTML = initialPrice;
        }
    }
    fields.forEach(field => {
        field.addEventListener('click', event => {
            const choice = event.target.closest('button');
            if (!choice) return;
            const before = selected(field);
            const picks = before.includes(choice) ? before.filter(item => item !== choice) : before.concat(choice);
            mark(field, choice.value ? picks : []);
            if (field.dataset.set === 'colour') {
                if (!choice.value) changePhoto(0);
                else previewColour((selected(field).includes(choice) ? choice : selected(field)[0])?.value);
            }
            refreshContact();
        });
    });
    all('.mg-facts [data-shade]').forEach(button => button.addEventListener('click', () => {
        const field = one('[data-set="colour"]',form);
        const choice = all('button',field).find(item => item.value === button.dataset.shade);
        if (choice) mark(field,[choice]);
        previewColour(button.dataset.shade);
        refreshContact();
    }));
    qty.addEventListener('input',refreshContact);
    refreshContact();

    // Keep the WooCommerce single-option form in sync when used independently.
    const cartForm = one('form.variations_form');
    if (cartForm && window.jQuery) {
        window.jQuery(cartForm).on('found_variation', (_, variation) => {
            const index = thumbs.findIndex(thumb => thumb.dataset.image === String(variation.image_id));
            if (index >= 0) changePhoto(index);
            const entry = variants.find(v => v.id === variation.variation_id);
            if (entry) {
                fields.forEach(field => {
                    const pick = all('button',field).find(button => button.value === entry[field.dataset.set]);
                    if (pick) mark(field,[pick]);
                });
                refreshContact();
            }
        }).on('reset_data', () => changePhoto(0));
    }
    // Show the selected rows first. Ambiguous size mixes need an explicit split.
    const bulk = one('.mg-order-actions [data-bulk]');
    const modal = one('#mgb');
    if (bulk && modal) {
        let watching;
        bulk.addEventListener('click', () => {
            watching?.disconnect();
            const matches = matching();
            watching = new MutationObserver(() => {
                const rows = all('.mgb-row',modal);
                if (!rows.length) return;
                watching.disconnect();
                const chosen = matches.map(v => 'mgb-' + v.id);
                const subset = rows.filter(row => chosen.includes(one('input',row).id));
                const colours = selected(one('[data-set="colour"]',form));
                const image = one('.mgb-intro img',modal);
                if (image && colours.length === 1) {
                    const thumb = thumbs.find(el => el.dataset.image === String(map[colours[0].value]));
                    if (thumb) {
                        image.removeAttribute('srcset');
                        image.src = thumb.dataset.url;
                    }
                }
                const wrap = document.createElement('div');
                wrap.className = 'mgb-rows';
                rows[0].before(wrap);
                wrap.append(...rows);
                if (subset.length && subset.length < rows.length) {
                    const more = document.createElement('button');
                    more.type = 'button';
                    more.className = 'mg-all-rows';
                    more.textContent = 'Show all ' + rows.length + ' options';
                    rows.forEach(row => row.hidden = !subset.includes(row));
                    wrap.after(more);
                    more.addEventListener('click', () => {
                        rows.forEach(row => row.hidden = false);
                        subset.forEach(row => row.classList.add('is-selected'));
                        wrap.prepend(...subset);
                        more.remove();
                    });
                }
                const exact = subset.length === 1 && matches.length === 1 ? subset[0] : (rows.length === 1 && !variants.length ? rows[0] : null);
                if (exact && qty.validity.valid) {
                    const input = one('input',exact);
                    input.value = qty.value;
                    input.dispatchEvent(new Event('input',{bubbles:true}));
                }
            });
            watching.observe(modal,{childList:true,subtree:true});
        });
        modal.addEventListener('close',()=>watching?.disconnect());
    }

    // The enquiry is a local shortlist. Only a deliberate share opens WhatsApp.
    const dialog = one('#mg-enquiries');
    const review = one('.mg-review');
    const key = 'mg-enquiry:' + window.ManifestShop.store;
    let list = [];
    function loadList() {
        try {
            const parsed = JSON.parse(localStorage.getItem(key));
            if (Array.isArray(parsed)) list = parsed.filter(row => typeof row?.name === 'string' && Number.isSafeInteger(row.qty) && row.qty > 0 && typeof row.url === 'string');
        } catch (_) {}
    }
    const messageText = () => intro + '\n\n' + list.map((row,i) => (i+1) + '. ' + row.name + ' — ' + quantityText(row.qty) + '\n' + row.url).join('\n\n');
    function updateList() {
        try { localStorage.setItem(key, JSON.stringify(list)); } catch (_) {}
        drawList();
    }
    function drawList() {
        const items = one('.mg-enquiry-items', dialog);
        items.replaceChildren();
        list.forEach((row,index) => {
            const line = document.createElement('div');
            const info = document.createElement('span');
            info.textContent = row.name + ' — ' + quantityText(row.qty);
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = 'Remove';
            button.addEventListener('click',()=>{list.splice(index,1); updateList();});
            line.append(info,button);
            items.append(line);
        });
        const total = list.reduce((sum,row)=>sum+row.qty,0);
        review.hidden = !list.length;
        review.textContent = 'View enquiry (' + list.length + ')';
        one('.mg-enquiry-message',dialog).textContent = list.length ? quantityText(total) + ' in your list. Review before sharing.' : 'Your enquiry list is empty.';
        one('.mg-share-list',dialog).hidden = !list.length;
        one('.mg-whatsapp',dialog).href = waURL(messageText());
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        loadList();
        const name = selectionText();
        const row = list.find(item => item.name === name && item.url === form.dataset.url);
        if (row) row.qty += +qty.value;
        else list.push({name,qty:+qty.value,url:form.dataset.url});
        updateList();
        dialog.showModal();
    });
    one('.mg-copy',dialog).addEventListener('click',async()=>{
        const feedback = one('.mg-enquiry-message', dialog);
        try {
            await navigator.clipboard.writeText(messageText());
            feedback.textContent = 'Enquiry copied.';
        } catch (_) {
            const area = document.createElement('textarea');
            area.readOnly = true;
            area.value = messageText();
            feedback.replaceChildren(area);
            area.select();
        }
    });
    window.addEventListener('pageshow',()=>{loadList();drawList()});
    window.addEventListener('storage',event=>{if(event.key===key){loadList();drawList();}});
    loadList();
    drawList();

    const track = one('.mg-track');
    if (track) {
        const buttons = all('.mg-rail [data-move]');
        const arrows = () => {
            buttons[0].hidden = track.scrollLeft < 2;
            buttons[1].hidden = track.scrollWidth - track.scrollLeft - track.clientWidth < 2;
        };
        buttons.forEach(button => button.addEventListener('click',() => {
            const distance = track.children[1]?.offsetLeft - track.children[0].offsetLeft;
            track.scrollBy({left: +button.dataset.move * (distance || track.clientWidth), behavior:'smooth'});
        }));
        track.addEventListener('scroll',arrows,{passive:true});
        new ResizeObserver(arrows).observe(track);
        arrows();
    }
})();
