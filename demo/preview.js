/* preview */
const q=(s,el=document)=>el.querySelector(s);
const all=(s,el=document)=>Array.from(el.querySelectorAll(s));
const params=new URLSearchParams(location.search);
const money=new Intl.NumberFormat('en-IN',{style:'currency',currency:'INR',maximumFractionDigits:0});
const key='manifest-demo:'+new URL('./',location.href).pathname;
const shop=q('.mg-dropdown button');
const store=(name,rows)=>{try{localStorage.setItem(key+name,JSON.stringify(rows))}catch{}};
const load=name=>{
    try {
        const rows=JSON.parse(localStorage.getItem(key+name));
        if(Array.isArray(rows)) return rows;
    } catch{}
    return [];
};
let saved=load('wishlist').filter(id=>typeof id==='string' && /^\d+$/.test(id));
let list=load('list').filter(row=>typeof row?.label==='string'&&Number.isInteger(row.qty)&&row.qty>0&&Number.isInteger(row.price));
const setPressed=(button,pressed)=>button.setAttribute('aria-pressed',String(pressed));
const refresh=()=>{
    all('[data-save]').forEach(b=>setPressed(b,saved.includes(b.dataset.save)));
    q('.mg-saved').classList.toggle('has-items',!!saved.length);
};
refresh();
if(document.body.classList.contains('home')) q('.mg-navigation a').setAttribute('aria-current','page');

async function read(url,format){
    const response=await fetch(url);
    if(!response.ok) throw Error('Could not load sample styles.');
    return response[format]();
}
let cards;
async function showSaved(){
    const container=q('#mg-favorites .mg-list');
    container.textContent='Loading styles…';
    try {
        if(saved.length && !cards) {
            const doc=new DOMParser().parseFromString(await read('catalogue.html','text'),'text/html');
            cards=new Map(all('#main .mg-card',doc).map(c=>[q('[data-save]',c).dataset.save,c]));
        }
        container.replaceChildren(...saved.map(id=>cards?.get(id)?.cloneNode(true)).filter(Boolean));
        if(!container.children.length) container.textContent='Your wishlist is empty. Select the heart on a design to save it here.';
        refresh();
    } catch { container.textContent='Unable to load the sample catalogue. Please try again.' }
}
function drawList(){
    const items=q('#preview-list .mg-enquiry-items');
    items.replaceChildren();
    let count=0,sum=0;
    list.forEach(({label,qty,price},i)=>{
        const line=document.createElement('div');
        const info=document.createElement('span');
        const remove=document.createElement('button');
        info.textContent=label+' × '+qty+' · '+money.format(qty*price);
        count+=qty;
        sum+=qty*price;
        remove.textContent='Remove';
        remove.onclick=()=>{list.splice(i,1);store('list',list);drawList()};
        line.append(info,remove);
        items.append(line);
    });
    const total=count+' '+(count===1?'piece':'pieces')+' · '+money.format(sum)+'. ';
    q('#preview-list p').textContent=count? total+(count<6?'Add '+(6-count)+' more to reach the sample minimum. ':'Sample minimum met. ')+'Demo only. No order will be sent.':'The sample list is empty. Try adding a size mix.';
}
function add(rows){
    for(const row of rows) {
        const previous=list.find(item=>item.label===row.label);
        if(previous) previous.qty+=row.qty;
        else list.push(row);
    }
    store('list',list);
    drawList();
    q('#preview-list').showModal();
}
document.addEventListener('click',e=>{
    const target=e.target;
    shop.setAttribute('aria-expanded',String(shop.contains(target)&&shop.getAttribute('aria-expanded')!=='true'));
    const trigger=target.closest('[data-dialog]');
    if(trigger){
        trigger.closest('dialog')?.close();
        const dialog=document.getElementById(trigger.dataset.dialog);
        if(dialog.id==='mg-favorites') showSaved();
        if(dialog.id==='preview-list') drawList();
        dialog.showModal();
    }
    if(target.closest('[data-close],.mgb-close')) target.closest('dialog').close();
    if(target.matches('dialog')) {
        const r=target.getBoundingClientRect();
        if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom) target.close();
    }
    const save=target.closest('[data-save]');
    if(save){
        const id=save.dataset.save;
        saved=saved.includes(id)?saved.filter(x=>x!==id):[id,...saved];
        store('wishlist',saved);
        refresh();
        if(save.closest('#mg-favorites')) showSaved();
    }
});
document.addEventListener('keydown',e=>{if(e.key==='Escape' && shop.getAttribute('aria-expanded')==='true'){shop.setAttribute('aria-expanded','false');shop.focus()}});
document.addEventListener('focusin',e=>{if(!e.target.closest('.mg-dropdown')) shop.setAttribute('aria-expanded','false')});
addEventListener('pageshow',()=>{saved=load('wishlist').filter(v=>typeof v==='string');refresh()});

if(q('ul.products')){
    const main=q('#main');
    const term=(params.get('s')||'').trim();
    const slug=params.get('category');
    const sort=q('#sort');
    const filter=all('#main .mg-filters a').find(a=>new URL(a.href).searchParams.get('category')===slug);
    const title=term?'Search results for “'+term+'”':slug?filter?.textContent||'All Designs':params.get('sort')==='popularity'?'Best Sellers':params.get('sort')==='date'?'New Arrivals':'Wholesale catalogue';
    q('h1',main).textContent=title;
    document.title=title+' · Manifest Garments';
    all('#main .mg-filters a').forEach(a=>a.removeAttribute('aria-current'));
    if(!term) filter?.setAttribute('aria-current','page');
    const items=all('li.mg-item',main);
    const keywords=term.toLowerCase().split(/\s+/);
    const visible=items.filter(i=>{
        const match=(!slug||i.dataset.category===slug) && keywords.every(word=>(i.dataset.keywords+' '+i.textContent).toLowerCase().includes(word));
        i.hidden=!match;
        return match;
    });
    q('#results').textContent=visible.length===0?'No matching designs. Try another search or browse all designs.':visible.length+(visible.length===1?' design':' designs');
    sort.value=params.get('sort')||'date';
    const order={popularity:(a,b)=>a.dataset.rank-b.dataset.rank,price:(a,b)=>a.dataset.price-b.dataset.price,'price-desc':(a,b)=>b.dataset.price-a.dataset.price};
    if(Object.hasOwn(order,sort.value)) q('ul.products').append(...visible.sort(order[sort.value]));
    sort.onchange=()=>{params.set('sort',sort.value); location.search=params.toString()};
    all('.mg-navigation a').find(a=>a.href===location.href)?.setAttribute('aria-current','page');
}

let designs;
const form=q('#mg-enquire');
const gallery=q('.mg-gallery');
const choices=type=>all('[data-set="'+type+'"] button[aria-pressed=true]').map(b=>b.value).filter(Boolean);
const matches=([colour,size])=>(!choices('colour').length||choices('colour').includes(colour))&&(!choices('size').length||choices('size').includes(size));
if(form){
    const photos=JSON.parse(gallery.dataset.photos);
    const thumbs=all('.mg-thumbnails button');
    const zoom=q('#mg-zoom-panel');
    const skus=all('.mg-codes span');
    const expand=q('.mg-codes button');
    const id=q('#main').dataset.design;
    const contact=q('.mg-contact .mg-whatsapp');
    const chat=contact && new URL(contact.href);
    const intro=chat?.searchParams.get('text');
    const quantity=q('#mg-pieces');
    function updateEnquiry(){
        if(!chat)return;
        const lines=[intro];
        for(const type of ['colour','size']){
            const selected=choices(type);
            if(selected.length) lines.push((type==='colour'?'Colour: ':'Size: ')+selected.join(', '));
        }
        if(quantity.validity.valid) lines.push('Quantity: '+quantity.value+(quantity.valueAsNumber===1?' piece':' pieces'));
        if(location.protocol==='https:') lines.push(location.origin+location.pathname);
        chat.searchParams.set('text',lines.join('\n'));
        contact.href=chat.href;
    }
    quantity.addEventListener('input',updateEnquiry);
    window.addEventListener('pageshow',updateEnquiry);
    const ready=read('designs.json','json').then(data=>{designs=data;updateCodes();return data[id]}).catch(()=>null);
    let current=0;
    function updateCodes(){
        if(!expand||!designs)return;
        const open=expand.getAttribute('aria-expanded')==='true';
        const filtered=designs[id].options.filter(matches).map(row=>row[2]);
        let shown=0;
        skus.forEach(span=>{
            const selected=filtered.includes(span.textContent);
            span.hidden=!open&&(!selected||shown>=5);
            if(!span.hidden) shown++;
            span.classList.toggle('is-match',selected&&filtered.length<skus.length);
        });
        expand.textContent=open?'Show less':'+'+(skus.length-shown)+' more';
    }
    if(expand) expand.onclick=()=>{expand.setAttribute('aria-expanded',String(expand.getAttribute('aria-expanded')!=='true'));updateCodes()};
    function showPhoto(i,pick=false){
        if(!thumbs[i])return;
        current=i;
        const thumb=thumbs[i];
        const alt=q('.mg-alt-shot');
        q('.mg-main-shot').hidden=i!==0;
        alt.hidden=i===0;
        if(i){alt.src=thumb.dataset.url;alt.alt=q('h1').textContent+' — '+thumb.getAttribute('aria-label').slice(5)}
        q('img',zoom).src=thumb.dataset.url;
        thumbs.forEach(b=>setPressed(b,b===thumb));
        const colour=Object.keys(photos).find(c=>String(photos[c])===thumb.dataset.image);
        all('[data-shade]').forEach(b=>b.classList.toggle('is-current',b.dataset.shade===colour));
        if(pick && colour) all('[data-set=colour] button').forEach(b=>setPressed(b,b.value===colour));
        const rail=thumb.parentElement;
        if(thumb.offsetLeft<rail.scrollLeft || thumb.offsetLeft+thumb.offsetWidth>rail.scrollLeft+rail.clientWidth) rail.scrollLeft=thumb.offsetLeft;
        updateEnquiry();
        updateCodes();
    }
    const photoFor=colour=>thumbs.findIndex(b=>String(photos[colour])===b.dataset.image);
    thumbs.forEach((b,i)=>b.onclick=()=>showPhoto(i,true));
    all('[data-shade]').forEach(b=>b.onclick=()=>showPhoto(photoFor(b.dataset.shade),true));
    all('fieldset',form).forEach(field=>field.onclick=e=>{
        const b=e.target.closest('button');
        if(!b)return;
        const type=field.dataset.set;
        if(!b.value)all('button',field).forEach(el=>setPressed(el,false));
        else setPressed(b,b.getAttribute('aria-pressed')!=='true');
        const selected=choices(type);
        setPressed(q('button',field),!selected.length);
        if(type==='colour')showPhoto(selected.length?photoFor(selected.includes(b.value)?b.value:selected[0]):0);
        updateEnquiry();
        updateCodes();
    });
    q('.mg-zoom').onclick=()=>zoom.showModal();
    zoom.onclick=()=>zoom.close();
    function advance(step){showPhoto((current+step+thumbs.length)%thumbs.length,true)}
    gallery.onkeydown=e=>{if(['ArrowRight','ArrowLeft'].includes(e.key)){e.preventDefault();advance(e.key==='ArrowRight'?1:-1)}};
    let start;
    gallery.addEventListener('touchstart',e=>{start=e.target.closest('.mg-zoom,#mg-zoom-panel')&&e.touches[0]},{passive:true});
    gallery.addEventListener('touchend',e=>{
        if(!start)return;
        const end=e.changedTouches[0],dx=end.clientX-start.clientX;
        if(Math.abs(dx)>45&&Math.abs(dx)>Math.abs(end.clientY-start.clientY))advance(dx>0?-1:1);
    });
    showPhoto(0);
    form.onsubmit=async e=>{
        e.preventDefault();
        const data=await ready;
        if(!data){q('.mg-selection-note').textContent='Could not load this sample. Please reload.';return}
        const label=[data.title,choices('colour').join(', '),choices('size').join(', ')].filter(Boolean).join(' · ');
        add([{label,price:data.price,qty:Number(q('#mg-pieces').value)}]);
    };
    const track=q('.mg-track');
    if(track){
        const arrows=all('.mg-rail [data-move]');
        const update=()=>{arrows[0].hidden=track.scrollLeft<2;arrows[1].hidden=track.scrollLeft+track.clientWidth>=track.scrollWidth-2};
        arrows.forEach(b=>b.onclick=()=>track.scrollBy({left:Number(b.dataset.move)*track.firstElementChild.offsetWidth,behavior:'smooth'}));
        track.onscroll=update;
        new ResizeObserver(update).observe(track);
    }
}
const bulk=q('#mgb');
document.addEventListener('click',async e=>{
    const trigger=e.target.closest('[data-bulk]');
    if(!trigger || e.ctrlKey || e.metaKey)return;
    e.preventDefault();
    trigger.closest('dialog')?.close();
    const body=q('.mgb-body',bulk);
    body.textContent='Loading sample sizes…';
    bulk.showModal();
    try{
        designs ||= await read('designs.json','json');
        const design=designs[trigger.dataset.bulk];
        const options=design.options.length?design.options:[[design.colours[0],'Free size']];
        const fromForm=!!trigger.closest('.mg-order-actions');
        const subset=fromForm?options.filter(matches):options;
        body.innerHTML='<div class="mgb-intro"><img alt=""><div><span>Bulk preview</span><h2><a></a></h2></div></div><form class="mgb-form"><div class="mgb-rows"></div><div class="mgb-total" aria-live="polite"><span></span><b></b></div><button type="submit" class="mgb-add">Add to sample list</button></form>';
        q('img',body).src=fromForm&&choices('colour').length===1?q('#mg-zoom-panel img').src:design.photo;
        q('h2 a',body).href=design.file;
        q('h2 a',body).textContent=design.title;
        const rows=[];
        const update=()=>{
            const count=rows.reduce((total,r)=>total+Number(r.input.value),0);
            q('.mgb-total span',body).textContent=count+(count===1?' piece':' pieces');
            q('.mgb-total b',body).textContent=money.format(count*design.price);
            q('.mgb-add',body).disabled=!count;
        };
        for(const [colour,size] of subset){
            const row=document.createElement('div');
            row.className='mgb-row';
            row.innerHTML='<label></label><span></span><div class="mgb-qty"><button type="button" data-step="-1">−</button><input min="0" max="99999" type="number" step="1" inputmode="numeric" value="0"><button type="button" data-step="1">+</button></div>';
            const input=q('input',row);
            input.id='qty-'+rows.length;
            const name=colour+', '+size;
            q('label',row).htmlFor=input.id;
            q('label',row).textContent=name;
            q('span',row).textContent=money.format(design.price);
            if(fromForm && subset.length===1 && q('#mg-pieces').validity.valid) input.value=q('#mg-pieces').value;
            input.oninput=update;
            all('button',row).forEach(b=>{
                b.setAttribute('aria-label',(b.dataset.step==='1'?'Increase ':'Decrease ')+name);
                b.onclick=()=>{input.stepUp(Number(b.dataset.step));update()};
            });
            q('.mgb-rows',body).append(row);
            rows.push({input,label:design.title+' · '+name});
        }
        update();
        q('form',body).onsubmit=event=>{
            event.preventDefault();
            const selection=rows.filter(r=>Number(r.input.value)>0).map(r=>({label:r.label,qty:Number(r.input.value),price:design.price}));
            if(!selection.length)return;
            bulk.close();
            add(selection);
        };
    }catch { body.textContent='Could not load this design. Please try again.' }
});
