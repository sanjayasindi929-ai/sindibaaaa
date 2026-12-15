<?php $products = $db->query("SELECT * FROM products WHERE active=1 ORDER BY id")->fetchAll(); ?>
<section class="block">
  <div class="pagehead"><div><span class="eyebrow">Salad IPK</span><h2>Menu Salad</h2>
    <p>Pilih salad favoritmu. Tekan <b>+</b> untuk menambah ke keranjang.</p></div><span class="ph-emoji">🥗</span></div>
  <div class="searchbox"><span>🔍</span><input id="search" type="search" placeholder="Cari salad..." autocomplete="off"></div>
  <div class="chips">
    <button class="chip on" data-cat="all">Semua</button>
    <button class="chip" data-cat="original">Original</button>
    <button class="chip" data-cat="keju">Keju</button>
    <button class="chip" data-cat="cokelat">Cokelat</button>
    <button class="chip" data-cat="mix">Mix</button>
  </div>
  <div class="pgrid" id="pgrid">
    <?php foreach ($products as $p) product_card($p); ?>
  </div>
  <div class="empty" id="noresult" <?= $products ? 'hidden' : '' ?>><span>🥲</span><p>Menu tidak ditemukan.</p></div>
</section>
