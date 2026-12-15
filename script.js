const $ = s => document.querySelector(s), $$ = s => document.querySelectorAll(s);

// Notifikasi (toast)
let tt;
function toast(msg, type = 'ok') {
  const t = $('#toast'); if (!t) return;
  t.textContent = msg; t.className = 'show ' + type;
  clearTimeout(tt); tt = setTimeout(() => t.className = '', 2600);
}
const fl = $('#flash'); if (fl) toast(fl.dataset.msg, fl.dataset.type);

// Jumlah keranjang
function setCount(n) {
  $$('.cart-count').forEach(e => {
    e.textContent = n; e.classList.toggle('hide', !n);
    e.classList.remove('bump'); void e.offsetWidth; e.classList.add('bump');
  });
}

// Tambah ke keranjang tanpa pindah halaman
$$('form.js-add').forEach(f => f.addEventListener('submit', e => {
  e.preventDefault();
  const b = f.querySelector('button'); b.disabled = true;
  fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' } })
    .then(r => r.json())
    .then(d => { setCount(d.count); toast('Ditambahkan ke keranjang 🛒'); b.disabled = false; })
    .catch(() => f.submit());
}));

// Cari + filter kategori
const search = $('#search'); let cat = 'all';
function applyFilter() {
  const term = search ? search.value.toLowerCase().trim() : '';
  let shown = 0;
  $$('#pgrid .pcard').forEach(c => {
    const ok = c.dataset.name.includes(term) && (cat === 'all' || c.dataset.name.includes(cat));
    c.style.display = ok ? '' : 'none'; if (ok) shown++;
  });
  const em = $('#noresult'); if (em) em.hidden = shown > 0;
}
if (search) search.addEventListener('input', applyFilter);
$$('.chip').forEach(c => c.addEventListener('click', () => {
  $$('.chip').forEach(x => x.classList.remove('on')); c.classList.add('on');
  cat = c.dataset.cat; applyFilter();
}));

// Checkout: alamat hanya jika diantar
$$('input[name=service]').forEach(r => r.addEventListener('change', () => {
  const a = $('#addrBox'); if (a) a.hidden = r.value !== 'Antar';
}));

$$('[data-confirm]').forEach(el =>
  el.addEventListener('click', e => { if (!confirm(el.dataset.confirm)) e.preventDefault(); }));

// Animasi muncul saat di-scroll
(function () {
  const els = $$('.tile,.step,.pcard,.promo,.panel,.stat,.cta-banner,.ocard,.citem,.sec-head');
  if (!('IntersectionObserver' in window)) return;
  const io = new IntersectionObserver(es => es.forEach(x => { if (x.isIntersecting) { x.target.classList.add('in'); io.unobserve(x.target); } }), { threshold: .12 });
  els.forEach((el, i) => { el.classList.add('reveal'); el.style.transitionDelay = (i % 4) * 70 + 'ms'; io.observe(el); });
})();

// Salin nomor rekening / nominal, dan cetak struk
$$('[data-copy]').forEach(b => b.addEventListener('click', () => {
  const v = b.dataset.copy;
  (navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject())
    .then(() => toast('Disalin: ' + v)).catch(() => toast('Salin manual: ' + v, 'err'));
}));
$$('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));

// Checkout: tampilkan info rekening hanya jika memilih Transfer Bank
$$('input[name=pay]').forEach(r => r.addEventListener('change', () => {
  const t = $('#tfInfo'); if (t) t.hidden = r.value !== 'Transfer Bank';
}));

// Pratinjau foto bukti transfer sebelum dikirim
const pf = $('#proofFile');
if (pf) pf.addEventListener('change', () => {
  const pv = $('#proofPreview'), f = pf.files && pf.files[0];
  if (!pv) return;
  if (f && f.type.indexOf('image/') === 0) { pv.src = URL.createObjectURL(f); pv.hidden = false; } else { pv.hidden = true; }
});

// Admin: hitung kembalian / kekurangan uang tunai + tombol nominal cepat
$$('.cashform').forEach(f => {
  const inp = f.querySelector('input[name=cash]'), chg = f.querySelector('.chg');
  if (!inp || !chg) return;
  const total = parseInt(inp.dataset.total, 10) || 0;
  const rp = n => 'Rp' + n.toLocaleString('id-ID');
  const upd = () => {
    const v = parseInt(inp.value, 10) || 0;
    if (!v) { chg.textContent = ''; return; }
    chg.textContent = v >= total ? 'Kembalian: ' + rp(v - total) : 'Uang kurang: ' + rp(total - v);
    chg.style.color = v >= total ? '#1b7a34' : '#c0392b';
  };
  inp.addEventListener('input', upd);
  f.querySelectorAll('[data-val]').forEach(b => b.addEventListener('click', () => { inp.value = b.dataset.val; upd(); }));
});

// Admin Pelanggan: cari nama / nomor HP
const cs = $('#custSearch');
if (cs) cs.addEventListener('input', () => {
  const t = cs.value.toLowerCase().trim(); let n = 0;
  $$('.cust').forEach(c => { const ok = c.dataset.s.includes(t); c.style.display = ok ? '' : 'none'; if (ok) n++; });
  const e = $('#custNone'); if (e) e.classList.toggle('hide', n > 0);
});

// Filter pesanan admin: langsung terapkan saat pilihan diganti
$$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));


// Struk: bagikan ke WhatsApp sebagai GAMBAR berlatar putih (bukan teks kode yang tampil gelap/abu-abu di WA)
(function () {
  const card = document.getElementById('strukCard'), btn = document.getElementById('shareWA');
  if (!card || !btn) return;
  let file = null;

  function loadLib() {
    return new Promise((ok, no) => {
      if (window.html2canvas) return ok();
      const s = document.createElement('script');
      s.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
      s.onload = ok; s.onerror = no; document.head.appendChild(s);
    });
  }

  async function render() {
    await loadLib();
    if (document.fonts && document.fonts.ready) await document.fonts.ready;
    // Salinan struk di atas kertas putih polos (tanpa bayangan / sudut bulat)
    const box = document.createElement('div');
    box.style.cssText = 'position:fixed;left:-9999px;top:0;background:#fff;padding:20px;width:' + (card.offsetWidth + 40) + 'px';
    const c = card.cloneNode(true);
    c.removeAttribute('id');
    c.style.cssText += ';box-shadow:none;border-radius:0;background:#fff;color:#111;margin:0;max-width:none;width:' + card.offsetWidth + 'px';
    box.appendChild(c); document.body.appendChild(box);
    try {
      const cv = await html2canvas(box, { backgroundColor: '#ffffff', scale: 2, useCORS: true, logging: false });
      const blob = await new Promise(r => cv.toBlob(r, 'image/png'));
      if (blob) file = new File([blob], btn.dataset.file || 'struk.png', { type: 'image/png' });
    } finally { box.remove(); }
  }

  // Siapkan gambar lebih dulu supaya tombol bisa langsung membagikan saat diketuk
  const prep = () => render().catch(() => {});
  if (document.readyState === 'complete') prep(); else window.addEventListener('load', prep);

  btn.addEventListener('click', async e => {
    if (!file) return; // gambar belum siap / gagal: pakai tautan teks bawaan
    e.preventDefault();
    try {
      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        await navigator.share({ files: [file], text: btn.dataset.text || '' });
        return;
      }
    } catch (err) { if (err && err.name === 'AbortError') return; }
    // Cadangan (komputer): unduh gambar lalu buka WhatsApp untuk dilampirkan
    const a = document.createElement('a');
    a.href = URL.createObjectURL(file); a.download = file.name;
    document.body.appendChild(a); a.click(); a.remove();
    toast('Gambar struk diunduh. Lampirkan di chat WhatsApp.');
    window.open(btn.dataset.wa || btn.href, '_blank', 'noopener');
  });
})();
