/* TechNoVa — front-end mantiqi (savatcha serverda, sevimlilar va ko'rilganlar brauzerda) */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const CSRF = $('meta[name="csrf"]')?.content || '';
  const BASE = $('meta[name="base-url"]')?.content || '';
  const DATA = window.__DATA__ || {};
  const PRODUCTS = new Map((DATA.products || []).map(p => [p.id, p]));

  const thumb = p => p.images[0] ? `<img src="${esc(p.images[0])}" alt="">` : `<div style="width:70px;height:54px;border-radius:8px;background:rgba(255,255,255,.07);display:flex;align-items:center;justify-content:center;font-size:.6rem;color:#8c89b0">rasm yo'q</div>`;
  const money = n => '$' + Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 });
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- localStorage (xavfsiz) ---------- */
  const store = {
    get(k, d) { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch { /* private rejim */ } }
  };

  /* ---------- Toast ---------- */
  const toastEl = $('#neonToast'), toastMsg = $('#toastMessage');
  let toastTimer;
  function toast(text) {
    if (!toastEl) return;
    toastMsg.textContent = text;
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2600);
  }

  function bump(el) {
    if (!el) return;
    el.style.transform = 'scale(1.4)';
    setTimeout(() => (el.style.transform = 'scale(1)'), 200);
  }

  /* ---------- Savatchaga qo'shish (AJAX; JS o'chiq bo'lsa oddiy forma ishlaydi) ---------- */
  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('[data-add-form]');
    if (!form) return;
    e.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    btn && (btn.disabled = true);
    try {
      const res = await fetch(form.getAttribute('action'), {
        method: 'POST',
        headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': CSRF, 'Accept': 'application/json' },
        body: new FormData(form)
      });
      const j = await res.json();
      if (j.ok) {
        const c = $('#cartCount'); c.textContent = j.count; bump(c);
        toast((form.dataset.title || 'Mahsulot') + " savatga qo'shildi!");
      } else {
        toast(j.error || 'Xatolik yuz berdi');
      }
    } catch { toast("Tarmoq xatosi, qayta urinib ko'ring"); }
    btn && (btn.disabled = false);
  });

  /* ---------- Sevimlilar (wishlist) ---------- */
  let wish = store.get('wish', []).filter(id => PRODUCTS.has(id));
  const wishCount = $('#wishCount'), wishBody = $('#wishBody');

  function renderWish() {
    if (wishCount) wishCount.textContent = wish.length;
    $$('[data-wish]').forEach(b => {
      const on = wish.includes(+b.dataset.wish);
      b.classList.toggle('active', on);
      b.setAttribute('aria-pressed', on);
    });
    if (!wishBody) return;
    if (!wish.length) {
      wishBody.innerHTML = '<div class="empty-state"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#8a86b0" stroke-width="1.6"><path d="M12 20.5s-7.5-4.8-9.3-9.3C1.4 8 3.5 4.8 6.8 4.8c2 0 3.7 1.1 5.2 2.9 1.5-1.8 3.2-2.9 5.2-2.9 3.3 0 5.4 3.2 4.1 6.4-1.8 4.5-9.3 9.3-9.3 9.3z"/></svg><h6 class="text-white-50">Hozircha bo\'sh</h6><p class="small text-secondary">Kartochkadagi yurakchani bosib, mahsulotni keyinroq ko\'rish uchun saqlang.</p></div>';
      return;
    }
    wishBody.innerHTML = wish.map(id => {
      const p = PRODUCTS.get(id);
      return `<div class="wish-item">${thumb(p)}<div class="flex-grow-1"><a href="#" class="text-white text-decoration-none" data-open="${p.id}" data-bs-dismiss="offcanvas">${esc(p.name)}</a><div class="small" style="color:var(--neon-cyan)">${money(p.price)}</div></div><button class="btn btn-sm text-secondary" data-wish="${p.id}" aria-label="O'chirish">✕</button></div>`;
    }).join('');
    $$('[data-wish]', wishBody).forEach(b => { b.classList.remove('fav-btn'); });
  }
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-wish]');
    if (!b) return;
    const id = +b.dataset.wish;
    if (wish.includes(id)) { wish = wish.filter(x => x !== id); toast("Sevimlilardan o'chirildi."); }
    else { wish.push(id); toast("Sevimlilarga qo'shildi!"); }
    store.set('wish', wish);
    renderWish(); bump(wishCount);
  });

  /* ---------- Muddatli to'lov kalkulyatori ---------- */
  // Jami ustama foizi (taxminiy). Shartlar o'zgarsa, faqat shu yerni tahrirlang.
  const CREDIT_MARKUP = { 3: 0, 6: 0.06, 9: 0.10, 12: 0.15 };
  function creditUpdate(box, price, months) {
    const total = price * (1 + (CREDIT_MARKUP[months] ?? 0));
    $('[data-out]', box).textContent = money(Math.round(total / months * 100) / 100);
    $$('.m-btn', box).forEach(b => b.classList.toggle('active', +b.dataset.m === months));
    box.dataset.months = months;
  }
  $$('[data-credit]').forEach(box => { if (box.dataset.price) creditUpdate(box, +box.dataset.price, 3); });
  document.addEventListener('click', (e) => {
    const m = e.target.closest('.m-btn');
    if (!m) return;
    const box = m.closest('[data-credit]');
    creditUpdate(box, +box.dataset.price, +m.dataset.m);
  });

  /* ---------- Mahsulot modali + yaqinda ko'rilganlar ---------- */
  const modalEl = $('#productModal');
  const modal = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;
  let current = null;

  function setModalImages(p) {
    const img = $('#pmImg'), ph = $('#pmPh'), th = $('#pmThumbs');
    const show = (src) => { img.src = src; img.alt = p.name; };
    if (p.images.length) {
      img.classList.remove('d-none'); ph.classList.add('d-none'); show(p.images[0]);
      th.innerHTML = p.images.length > 1 ? p.images.map((u, i) => `<button type="button" data-img="${esc(u)}" class="${i ? '' : 'active'}" aria-label="Rasm ${i + 1}"><img src="${esc(u)}" alt=""></button>`).join('') : '';
    } else {
      img.classList.add('d-none'); ph.classList.remove('d-none'); $('#pmPhName').textContent = p.name; th.innerHTML = '';
    }
  }
  document.addEventListener('click', (e) => {
    const b = e.target.closest('#pmThumbs [data-img]'); if (!b) return;
    $('#pmImg').src = b.dataset.img;
    $$('#pmThumbs button').forEach(x => x.classList.toggle('active', x === b));
  });

  function openProduct(id, focusPhone) {
    const p = PRODUCTS.get(id);
    if (!p || !modal) return;
    current = p;
    $('#pmTitle').textContent = p.name;
    setModalImages(p);
    const st = $('#pmStock'); st.textContent = p.stockTxt; st.className = 'stock ' + p.stockCls;
    $('#pmPrice').textContent = money(p.price);
    $('#pmOld').textContent = p.oldPrice ? money(p.oldPrice) : '';
    $('#pmDesc').textContent = p.desc;
    $('#pmColors').innerHTML = p.colors.map(c => `<span class="sw" style="background:${esc(c.hex)}" title="${esc(c.name)}"></span>`).join('') + (p.colors.length ? `<small>${p.colors.map(c => esc(c.name)).join(', ')}</small>` : '');
    $('#pmSpecs').innerHTML = Object.entries(p.specs).map(([k, v]) => `<tr><td>${esc(k)}</td><td>${esc(v)}</td></tr>`).join('');
    const cr = $('#pmCredit'); cr.dataset.price = p.price;
    creditUpdate(cr, p.price, 3);
    $('#pmAddId').value = p.id;
    $('#pmAddForm').dataset.title = p.name;
    $('#quickMsg').textContent = ''; $('#quickPhone').value = '';
    modal.show();
    if (focusPhone) modalEl.addEventListener('shown.bs.modal', () => $('#quickPhone').focus(), { once: true });
    pushRecent(p.id);
  }
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-open]');
    if (!t) return;
    e.preventDefault();
    const go = () => openProduct(+t.dataset.open, !!t.dataset.focusPhone);
    // Sevimlilar panelidan ochilganda panel yopilishini kutamiz
    if (t.closest('#wishPanel')) setTimeout(go, 320); else go();
  });

  function pushRecent(id) {
    const list = [id, ...store.get('recent', []).filter(x => x !== id)].slice(0, 8);
    store.set('recent', list);
    renderRecent();
  }
  function renderRecent() {
    const sec = $('#recentSection'), row = $('#recentRow');
    if (!sec) return;
    const items = store.get('recent', []).map(id => PRODUCTS.get(id)).filter(Boolean);
    sec.hidden = !items.length;
    row.innerHTML = items.map(p => `<button type="button" class="rv-item" data-open="${p.id}">${p.images[0] ? `<img src="${esc(p.images[0])}" alt="" loading="lazy">` : '<div style="height:100px;background:rgba(255,255,255,.06)"></div>'}<div>${esc(p.name)}<b>${money(p.price)}</b></div></button>`).join('');
  }

  /* ---------- 1 klik buyurtma ---------- */
  $('#quickForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const msg = $('#quickMsg'), phone = $('#quickPhone').value.trim();
    if (!current) return;
    msg.style.color = '#b3b0d4'; msg.textContent = 'Yuborilmoqda…';
    const fd = new FormData();
    fd.append('action', 'quick'); fd.append('id', current.id); fd.append('phone', phone);
    try {
      const res = await fetch(BASE + '/cart.php', { method: 'POST', headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': CSRF, 'Accept': 'application/json' }, body: fd });
      const j = await res.json();
      if (j.ok) {
        msg.style.color = 'var(--ok)'; msg.textContent = `Buyurtma №${j.order} qabul qilindi. Tez orada qo'ng'iroq qilamiz.`;
        toast('Buyurtma qabul qilindi!');
      } else { msg.style.color = '#ff8f9c'; msg.textContent = j.error || 'Xatolik'; }
    } catch { msg.style.color = '#ff8f9c'; msg.textContent = 'Tarmoq xatosi'; }
  });

  /* ---------- "Menga mosini tanlab bering" ---------- */
  (function quiz() {
    const out = $('#quizOut'); if (!out) return;
    const sel = { purpose: null, budget: null };
    const run = () => {
      if (sel.purpose === null || sel.budget === null) { out.innerHTML = ''; return; }
      const devices = [...PRODUCTS.values()].filter(p => p.tags.includes(sel.purpose));
      let list = devices.filter(p => !sel.budget || p.price <= sel.budget);
      let note = '';
      if (!list.length && devices.length) { list = [devices.sort((a, b) => a.price - b.price)[0]]; note = '<div class="small text-secondary">Bu byudjetga mos variant topilmadi — eng arzon mosini ko\'rsatdik.</div>'; }
      // Avval: laptop > boshqa, keyin byudjetga yaqin (qimmatroq = kuchliroq) tartibda
      list.sort((a, b) => b.price - a.price);   // byudjet doirasida eng kuchlisi birinchi
      list = list.slice(0, 2);
      if (!list.length) { out.innerHTML = '<div class="small text-secondary">Mos qurilma topilmadi.</div>'; return; }
      out.innerHTML = note + list.map(p => `<div class="quiz-result">${p.images[0] ? `<img src="${esc(p.images[0])}" alt="">` : '<div style="width:84px;height:64px;border-radius:10px;background:rgba(255,255,255,.07)"></div>'}<div class="flex-grow-1"><div class="fw-semibold">${esc(p.name)}</div><div class="small" style="color:var(--neon-cyan)">${money(p.price)}</div></div><button type="button" class="btn-neon btn-neon-pink btn-sm" data-open="${p.id}">Ko'rish</button></div>`).join('');
    };
    [['#quizPurpose', 'purpose', v => v], ['#quizBudget', 'budget', v => +v]].forEach(([id, key, conv]) => {
      $(id).addEventListener('click', (e) => {
        const c = e.target.closest('.chip'); if (!c) return;
        $$('.chip', $(id)).forEach(x => x.classList.toggle('active', x === c));
        sel[key] = conv(c.dataset.v); run();
      });
    });
  })();

  /* ---------- Chegirma taymeri ---------- */
  (function timer() {
    const box = $('#promoTimer'); if (!box || !DATA.promoEnd) return;
    // Server vaqti bilan farqni hisobga olamiz (kompyuter soati noto'g'ri bo'lsa ham)
    const skew = DATA.now * 1000 - Date.now();
    const cells = Object.fromEntries($$('[data-t]', box).map(b => [b.dataset.t, b]));
    const pad = n => String(n).padStart(2, '0');
    function tick() {
      let left = Math.floor((DATA.promoEnd * 1000 - (Date.now() + skew)) / 1000);
      if (left <= 0) { box.hidden = true; return; }
      cells.d.textContent = pad(Math.floor(left / 86400));
      cells.h.textContent = pad(Math.floor(left % 86400 / 3600));
      cells.m.textContent = pad(Math.floor(left % 3600 / 60));
      cells.s.textContent = pad(left % 60);
      setTimeout(tick, 1000);
    }
    tick();
  })();

  /* ---------- Scroll progress + yon neon chiziq ---------- */
  const bar = $('#scrollProgress');
  const doc = document.documentElement;
  function progress() {
    const max = Math.max(1, doc.scrollHeight - doc.clientHeight);
    if (bar) bar.style.width = (window.scrollY / max * 100) + '%';
  }
  window.addEventListener('scroll', progress, { passive: true });
  window.addEventListener('resize', progress);

  (function neonScroll() {
    const track = $('#neonTrack'), thumb = $('#neonThumb');
    if (!track || !thumb) return;
    let dragging = false, dragOffset = 0;
    const metrics = () => {
      const trackH = track.clientHeight;
      const scrollMax = Math.max(1, doc.scrollHeight - doc.clientHeight);
      const thumbH = Math.max(40, Math.min(trackH, (doc.clientHeight / doc.scrollHeight) * trackH));
      return { trackH, scrollMax, thumbH, range: Math.max(1, trackH - thumbH) };
    };
    const update = () => {
      const m = metrics();
      thumb.style.height = m.thumbH + 'px';
      thumb.style.top = (window.scrollY / m.scrollMax) * m.range + 'px';
      progress();
    };
    thumb.addEventListener('pointerdown', (e) => {
      dragging = true; dragOffset = e.clientY - thumb.getBoundingClientRect().top;
      track.classList.add('dragging'); thumb.setPointerCapture(e.pointerId); e.preventDefault(); e.stopPropagation();
    });
    thumb.addEventListener('pointermove', (e) => {
      if (!dragging) return;
      const m = metrics();
      const top = e.clientY - track.getBoundingClientRect().top - dragOffset;
      window.scrollTo(0, Math.min(1, Math.max(0, top / m.range)) * m.scrollMax);
    });
    const stop = () => { dragging = false; track.classList.remove('dragging'); };
    thumb.addEventListener('pointerup', stop); thumb.addEventListener('pointercancel', stop);
    track.addEventListener('pointerdown', (e) => {
      if (e.target !== track) return;
      const m = metrics();
      const y = e.clientY - track.getBoundingClientRect().top - m.thumbH / 2;
      window.scrollTo({ top: Math.min(1, Math.max(0, y / m.range)) * m.scrollMax, behavior: 'smooth' });
    });
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    window.addEventListener('load', update);
    new ResizeObserver(update).observe(document.body);
    update();
  })();


  /* ---------- Videolar: avtomatik o'ynash (kontrolsiz) ---------- */
  const videos = $$('video[data-autoplay]');
  function playVideo(v) {
    v.muted = true;                      // brauzer autoplay siyosati: ovozsiz bo'lsa ruxsat beriladi
    if (v.paused) { const pr = v.play(); if (pr && pr.catch) pr.catch(() => { /* foydalanuvchi sahifaga tegishi bilan qayta uriniladi */ }); }
  }
  if ('IntersectionObserver' in window) {
    // Ekranda ko'ringan video o'ynaydi, ko'rinmagani to'xtaydi (batareya va trafik tejaladi). Hero doim o'ynaydi.
    const vo = new IntersectionObserver((entries) => {
      entries.forEach(en => { const v = en.target; if (en.isIntersecting) playVideo(v); else if (!v.hasAttribute('data-hero')) v.pause(); });
    }, { threshold: 0.2 });
    videos.forEach(v => vo.observe(v));
  } else { videos.forEach(playVideo); }
  const forcePlayVisible = () => videos.forEach(v => {
    const r = v.getBoundingClientRect();
    if (v.hasAttribute('data-hero') || (r.bottom > 0 && r.top < innerHeight)) playVideo(v);
  });
  window.addEventListener('DOMContentLoaded', forcePlayVisible);
  window.addEventListener('load', forcePlayVisible);
  // Saytning istalgan joyiga tekkanda (bosish, surish, aylantirish, tugma) video o'zi ishga tushadi
  ['click', 'touchstart', 'touchmove', 'scroll', 'mousemove', 'keydown'].forEach(ev => document.addEventListener(ev, forcePlayVisible, { passive: true }));
  document.addEventListener('visibilitychange', () => { if (!document.hidden) forcePlayVisible(); });

  /* ---------- Qidiruv tugmasi (navbarda ochiladi) ---------- */
  (function search() {
    const form = $('#searchForm'), toggle = $('#searchToggle'), input = $('#searchInput');
    if (!form) return;
    if (input.value) form.classList.add('open');
    toggle.addEventListener('click', () => {
      if (!form.classList.contains('open')) { form.classList.add('open'); input.focus(); }
      else if (input.value.trim()) form.submit();
      else form.classList.remove('open');
    });
  })();

  /* ---------- Navbar: ko'rinib turgan seriyani belgilash ---------- */
  (function spy() {
    const links = $$('#seriesNav a[data-series]');
    const secs = $$('[data-series-section]');
    if (!secs.length || !('IntersectionObserver' in window)) return;
    const so = new IntersectionObserver((entries) => {
      entries.forEach(en => {
        if (!en.isIntersecting) return;
        const key = en.target.dataset.seriesSection;
        links.forEach(a => {
          const on = a.dataset.series === key;
          a.classList.toggle('active', on);
          if (on) { const nav = $('#seriesNav'); nav.scrollTo({ left: a.offsetLeft - nav.clientWidth / 2 + a.clientWidth / 2, behavior: 'smooth' }); }
        });
      });
    }, { rootMargin: '-35% 0px -55% 0px' });
    secs.forEach(sec => so.observe(sec));
  })();

  /* ---------- Boshlang'ich holat ---------- */
  renderWish();
  renderRecent();
  progress();
})();
