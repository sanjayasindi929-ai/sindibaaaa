<?php $fav = $db->query("SELECT * FROM products WHERE active=1 ORDER BY id LIMIT 8")->fetchAll(); ?>
<div class="hero-wrap">
  <section class="hero">
    <div class="hero-text">
      <span class="badge">🍓 FRESH FRUIT • FRESH MOOD</span>
      <h2>Fresh Your Day, <span>Boost Your Mood!</span></h2>
      <p class="desc">Salad buah segar dengan topping pilihan, harga mahasiswa, dan porsi yang pas untuk menemani harimu.</p>
      <div class="cta">
        <a href="<?= BASE ?>/index.php?page=product" class="btn btn-yellow">Pesan Sekarang →</a>
        <a href="<?= BASE ?>/index.php?page=tentang" class="btn btn-ghost">Tentang Kami</a>
      </div>
      <div class="stats">
        <div><strong>4 Varian</strong><span>Pilihan rasa</span></div>
        <div><strong>Rp10.000</strong><span>Per cup</span></div>
        <div><strong>100%</strong><span>Buah segar</span></div>
      </div>
    </div>
    <div class="hero-art">
      <span class="fl f1">🍓</span><span class="fl f2">🥝</span><span class="fl f3">🍊</span><span class="fl f4">🍇</span>
      <img class="hero-logo" src="<?= BASE ?>/assets/images/logo.png" alt="Logo Salad IPK">
    </div>
  </section>
  <svg class="wave" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true"><path d="M0 40C240 90 480 0 720 30s480 60 720 0V80H0z" fill="#f5f9f1"/></svg>
</div>

<div class="marquee" aria-hidden="true"><div class="track">
  <span>🍓 Buah Segar &nbsp;✦&nbsp; 🥗 Porsi Kenyang &nbsp;✦&nbsp; 💸 Rp10.000 &nbsp;✦&nbsp; 🛵 Bisa Diantar &nbsp;✦&nbsp; 🧀 Topping Pilihan &nbsp;✦&nbsp;</span>
  <span>🍓 Buah Segar &nbsp;✦&nbsp; 🥗 Porsi Kenyang &nbsp;✦&nbsp; 💸 Rp10.000 &nbsp;✦&nbsp; 🛵 Bisa Diantar &nbsp;✦&nbsp; 🧀 Topping Pilihan &nbsp;✦&nbsp;</span>
</div></div>

<section class="block">
  <div class="sec-head"><div><span class="eyebrow">Menu kami</span><h2>Menu Favorit</h2></div><a href="<?= BASE ?>/index.php?page=product">Lihat semua →</a></div>
  <div class="hscroll">
    <?php foreach ($fav as $p) product_card($p); ?>
  </div>
</section>

<section class="block">
  <div class="promo">
    <div><h3>Pesan banyak untuk acara? 🎉</h3><p>Acara kelas, organisasi, atau rapat — hubungi kami untuk pesanan dalam jumlah besar.</p></div>
    <a class="btn btn-yellow" href="<?= BASE ?>/index.php?page=contact">Hubungi Kami</a>
  </div>
</section>

<section class="block">
  <div class="sec-head"><div><span class="eyebrow">Keunggulan</span><h2>Kenapa Salad IPK?</h2></div></div>
  <div class="tiles">
    <div class="tile"><span>🍓</span><h4>Buah Segar</h4><p>Dipilih setiap hari</p></div>
    <div class="tile"><span>💸</span><h4>Harga Mahasiswa</h4><p>Cuma Rp10.000</p></div>
    <div class="tile"><span>🥗</span><h4>Porsi Pas</h4><p>Kenyang, tidak berlebihan</p></div>
    <div class="tile"><span>🛵</span><h4>Bisa Diantar</h4><p>Area sekitar kampus</p></div>
  </div>
</section>

<section class="block">
  <div class="sec-head"><div><span class="eyebrow">Mudah &amp; cepat</span><h2>Cara Pesan</h2></div></div>
  <div class="steps">
    <div class="step"><b>1</b><h4>Pilih menu</h4><p>Tekan tombol + pada salad favoritmu.</p></div>
    <div class="step"><b>2</b><h4>Checkout</h4><p>Isi data dan pilih ambil atau antar.</p></div>
    <div class="step"><b>3</b><h4>Nikmati!</h4><p>Pesananmu siap disajikan segar.</p></div>
  </div>
</section>

<section class="block">
  <div class="cta-banner">
    <div><span class="eyebrow">Siap memesan?</span><h3>Mulai harimu dengan semangkuk kesegaran</h3>
      <a class="btn btn-yellow" href="<?= BASE ?>/index.php?page=product">Lihat Menu →</a></div>
    <img src="<?= BASE ?>/assets/images/logo.png" alt="">
  </div>
</section>
