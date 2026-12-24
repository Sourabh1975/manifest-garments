// Build an offline-friendly GitHub Pages theme demo from the local sample catalogue.
// Only template fragments, the shipped sample pictures and public styles are exported.
import {parseHTML} from 'linkedom';
import {transform} from 'esbuild';
import {readFile, writeFile, mkdir, cp, readdir} from 'node:fs/promises';
import {fileURLToPath} from 'node:url';
import assert from 'node:assert/strict';

process.chdir(fileURLToPath(new URL('.', import.meta.url)));
const base = 'http://127.0.0.1:8787/';
const theme = '../manifest-garments/';
const output = '../docs/';
const read = file => readFile(file, 'utf8');
const write = (file, value) => {
    assert(!/127\.0\.0\.1|localhost|wp-content|wp-admin|nonce=|wc-ajax|wp-json|\.local\/|password|[A-Z]:\\Users/i.test(value), 'Private or local reference in ' + file);
    return writeFile(output + file,value);
};
const offerings = (await read('offerings.html')).trim().replace(/>\s+</g,'><');
function updateBanner(main) {
    const hero = main.querySelector('.mg-hero');
    main.querySelector('.mg-terms')?.remove();
    hero.querySelector('.mg-hero-copy p').textContent = 'Wholesale catalogue orders start at 6 pieces. Mix designs, colours and sizes.';
    // Keep the same information in view while the factory photos change.
    hero.querySelector('.mg-offerings')?.remove();
    hero.insertAdjacentHTML('beforeend', offerings);
}
async function buildStyles() {
    const css = await Promise.all(['reset.css','../manifest-bulk-orders/bulk.css',theme+'style.css',theme+'assets/products.css',theme+'assets/trade.css','preview.css'].map(read));
    await write('site.css',(await transform(css.join('\n'),{loader:'css',minify:true})).code);
}
// Reuse the exported catalogue for quick demo edits without running WordPress.
if (process.argv.includes('--home')) {
    const html = await read(output+'index.html');
    const main = parseHTML(html).document.querySelector('#main');
    const original = main.outerHTML;
    assert(html.includes(original), 'Cannot locate the exported homepage content');
    updateBanner(main);
    await buildStyles();
    await write('index.html',html.replace(original,()=>main.outerHTML));
    process.exit(0);
}
async function load(query) {
    const res = await fetch(base + query, {redirect:'error'});
    assert(res.ok, query);
    return parseHTML(await res.text()).document;
}
await mkdir(output, {recursive:true});
await write('.nojekyll','');
for (const folder of ['fonts','images']) {
    await cp(theme+'assets/'+folder,output+'assets/'+folder,{recursive:true});
}
await cp(theme+'assets/weave.svg',output+'weave.svg');
const images = new Set(await readdir(output+'assets/images'));
function imageUrl(src) {
    const name = new URL(src,base).pathname.split('/').pop().replace(/^mg-sample-/,'').replace(/-\d+x\d+\.webp$/,'.webp');
    assert(images.has(name), 'Unknown photo '+name);
    return 'assets/images/'+name;
}
function link(url) {
    if (url.startsWith('#')) return url;
    const u = new URL(url,base);
    if (u.hostname === 'wa.me') return u.origin+u.pathname;
    assert.equal(u.origin,new URL(base).origin);
    const params = u.searchParams;
    const product = params.get('product');
    if (product) {
        assert(/^[a-z0-9-]+$/.test(product));
        return product+'.html';
    }
    if (params.has('product_cat')) return 'catalogue.html?category='+params.get('product_cat');
    if (params.has('orderby')) return 'catalogue.html?sort='+params.get('orderby');
    if (params.has('post_type')) return 'catalogue.html'+u.hash;
    assert.equal(url,base);
    return './';
}
function clean(root) {
    for (const el of root.querySelectorAll('script,link,style,noscript,iframe,.mg-single-buy,.woocommerce-notices-wrapper,a[href*="?page_id="]')) el.remove();
    for (const el of root.querySelectorAll('img')) {
        el.removeAttribute('srcset');
        el.removeAttribute('sizes');
        if (el.hasAttribute('src')) el.setAttribute('src',imageUrl(el.getAttribute('src')));
    }
    for (const el of root.querySelectorAll('button[data-url]')) el.dataset.url=imageUrl(el.dataset.url);
    for (const el of root.querySelectorAll('a[href]')) el.setAttribute('href',link(el.getAttribute('href')));
    // Retain the theme's contact block, with a product-specific fallback free of local URLs.
    if (root.matches('div.product_tag-manifest-demo')) {
        const contact=root.querySelector('.mg-contact a.mg-whatsapp');
        assert(contact && root.querySelector('.mg-contact p'), 'Missing product contact or order minimum');
        const chat=new URL(contact.getAttribute('href'));
        assert.equal(chat.origin,'https://wa.me');
        assert.match(chat.pathname,/^\/[1-9]\d{6,14}$/);
        chat.searchParams.set('text','Hello Manifest Garments, could you tell me more about the '+root.querySelector('h1').textContent.trim()+' in your sample catalogue?');
        contact.setAttribute('href',chat.href);
    }
    for (const el of root.querySelectorAll('[data-bulk]')) el.innerHTML='<span aria-hidden="true">+</span> Bulk preview';
    return root.outerHTML.replace(/>\s+</g,'><').replace(/[ \t\n\r]+/g,' ');
}
const home = await load('');
const shop = await load('?post_type=product&orderby=date');
const popular = await load('?post_type=product&orderby=popularity');
const rank = Array.from(popular.querySelectorAll('#main li.mg-item [data-save]'),b=>b.dataset.save);
const one = sel=>home.querySelector(sel);
one('.mg-announcement').innerHTML='<span>Theme demo</span><i></i><span>Sample designs &amp; prices</span><i></i><span>No checkout</span>';
one('#mg-guide .mg-steps').innerHTML='<li><strong>Explore the designs</strong><br>Search by name or category and save styles with the heart icon.</li><li><strong>Try different quantities</strong><br>Choose colours and sizes in Bulk preview. Mix designs to reach the sample minimum of six pieces.</li><li><strong>Review the sample list</strong><br>Quantities and estimates stay in your browser. This theme demo does not take orders or payments.</li>';
one('#mg-search form').setAttribute('action','catalogue.html');
one('#mg-search input[type="hidden"]').remove();
one('.mg-navigation a').removeAttribute('aria-current');
one('.mg-foot div:last-child').insertAdjacentHTML('beforeend','<button type="button" data-dialog="mg-favorites">Wishlist</button><button type="button" data-dialog="preview-list">Sample list</button>');
one('.mg-links').insertAdjacentHTML('beforeend','<button type="button" data-dialog="preview-list">Sample list</button>');
const header = clean(one('#masthead'));
const mark = one('#masthead .mg-brand svg').outerHTML.replace('<svg ','<svg xmlns="http://www.w3.org/2000/svg" color="#771e38" ');
await write('icon.svg',mark);
const footer = ['#colophon','#mg-guide','#mg-menu','#mg-search','#mg-favorites','#mgb'].map(s=>clean(one(s))).join('')+
    '<dialog class="mg-dialog" id="preview-list" aria-label="Sample list"><button class="mg-icon mg-close" data-close aria-label="Close">×</button><h2>Sample list</h2><div class="mg-enquiry-items"></div><p role="status"></p><button class="mg-primary" data-close>Keep browsing</button></dialog>';
await buildStyles();
const client=(await read(theme+'assets/trade.js'))+'\n'+(await read('preview.js'));
await write('site.js',(await transform(client,{minify:true,target:'es2020'})).code);

const catalogue = {};
function page(file,title,classes,body,crumb='') {
    return write(file,'<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'+
      '<meta name="robots" content="noindex,nofollow"><meta name="description" content="Explore the Manifest Garments WordPress theme with a sample womenswear catalogue, colour galleries and bulk size previews.">'+
      '<title>'+title+' · Manifest Garments</title><link rel="icon" href="icon.svg" type="image/svg+xml"><link rel="stylesheet" href="site.css"><script defer src="site.js"></script></head>'+
      '<body class="'+classes+'"><div id="page">'+header+crumb+'<div id="content"><div class="col-full"><div id="primary">'+body+'</div></div></div>'+footer+'</div></body></html>');
}
function trail(last) {
    return '<div class="storefront-breadcrumb"><div class="col-full"><nav class="woocommerce-breadcrumb" aria-label="Breadcrumb"><a href="./">Home</a> / '+last+'</nav></div></div>';
}
const cards = shop.querySelectorAll('#main li.mg-item');
assert.equal(cards.length,12);
for (const card of cards) {
    const href = card.querySelector('.mg-picture').getAttribute('href');
    const file = link(href);
    const id = card.querySelector('[data-save]').dataset.save;
    const doc = await load(new URL(href).search);
    const item = doc.querySelector('#main .product.product_tag-manifest-demo');
    assert(item, 'Only tagged demo designs are allowed');
    const form = item.querySelector('#mg-enquire');
    assert(/^MG-DEMO-\d{3}$/.test(form.dataset.sku));
    const title = item.querySelector('h1').textContent.trim();
    assert(/^[a-zA-Z -]+$/.test(title));
    const label = item.querySelector('.mg-fabric a');
    const category = label.textContent.trim();
    const categoryLink = link(label.getAttribute('href'));
    const options = JSON.parse(form.dataset.variants);
    const price = Number(item.querySelector('.mg-facts .mg-price .amount').textContent.replace(/\D/g,''));
    assert(price>0);
    const photo = imageUrl(item.querySelector('.mg-main-shot img').getAttribute('src'));
    const colours = [...form.querySelectorAll('[data-set="colour"] button[value]')].map(b=>b.getAttribute('value')).filter(Boolean);
    const sizes = [...form.querySelectorAll('[data-set="size"] button[value]')].map(b=>b.getAttribute('value')).filter(Boolean);
    catalogue[id]={title,photo,price,file,category,colours,sizes,options:options.map(v=>[v.colour,v.size,v.sku])};
    card.dataset.category = new URL(href).searchParams.get('product_cat') || new URL(categoryLink,base).searchParams.get('category');
    card.dataset.rank = rank.indexOf(id);
    card.dataset.price = String(price);
    card.dataset.keywords = [title,category,...colours,...sizes,form.dataset.sku,...options.map(option=>option.sku)].join(' ');
    form.removeAttribute('data-number');
    form.removeAttribute('data-url');
    form.removeAttribute('data-variants');
    item.querySelector('#mg-enquiries').remove();
    item.querySelector('.mg-review').remove();
    item.querySelector('.mg-order-actions button[type="submit"]').textContent='Add to sample list';
    item.querySelector('.mg-order-actions').insertAdjacentHTML('beforeend','<button type="button" class="mg-review" data-dialog="preview-list">View list</button>');
    const crumb = trail('<a href="'+categoryLink+'">'+category+'</a> / '+title);
    await page(file,title,'woocommerce single-product','<main id="main" data-design="'+id+'">'+clean(item)+'</main>',crumb);
}
const grid = [...cards].map(clean).join('');
const filters = clean(shop.querySelector('#main .mg-catalogue-tools'));
await page('catalogue.html','Catalogue','woocommerce archive',
    '<main id="main"><div class="woocommerce-products-header"><h1>Wholesale catalogue</h1></div>'+filters+
    '<div class="storefront-sorting"><span role="status" id="results"></span><select aria-label="Sort designs" id="sort"><option value="date">New arrivals</option><option value="popularity">Best sellers</option><option value="price">Price low to high</option><option value="price-desc">Price high to low</option></select></div><ul class="products">'+grid+'</ul></main>',trail('Catalogue'));
updateBanner(one('#main'));
await page('index.html','Wholesale Women’s Wear','home',clean(one('#main')));
await write('designs.json',JSON.stringify(catalogue));
console.log('Built home, catalogue and',Object.keys(catalogue).length,'sample product pages.');

