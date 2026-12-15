</main>
<footer class="foot">
  <div class="fgrid">
    <div class="fbrand">
      <img src="<?= BASE ?>/assets/images/logo.png" alt="Logo Salad IPK" class="flogo">
      <p><strong>Salad IPK</strong><br>Indeks Porsi Kenyang.<br>Fresh Your Day, Boost Your Mood!</p>
    </div>
    <div><h5>Jelajahi</h5>
      <a href="<?= BASE ?>/index.php?page=home">Home</a>
      <a href="<?= BASE ?>/index.php?page=product">Menu</a>
      <a href="<?= BASE ?>/index.php?page=layanan">Layanan</a>
      <a href="<?= BASE ?>/index.php?page=tentang">Tentang</a></div>
    <div><h5>Akun</h5>
      <?php if (is_logged()): ?>
        <a href="<?= BASE ?>/index.php?page=pesanan">Pesanan Saya</a>
        <a href="<?= BASE ?>/auth/logout.php">Keluar</a>
      <?php else: ?>
        <a href="<?= BASE ?>/auth/login.php">Masuk</a>
        <a href="<?= BASE ?>/auth/register.php">Daftar</a>
      <?php endif; ?></div>
    <div><h5>Bantuan</h5>
      <a href="<?= BASE ?>/index.php?page=contact">Hubungi Kami</a>
      <a href="<?= BASE ?>/index.php?page=cart">Keranjang</a></div>
  </div>
  <div class="copy">© 2026 Salad IPK. Semua hak dilindungi.</div>
</footer>
<script src="<?= BASE ?>/assets/js/script.js"></script>
</body>
</html>
