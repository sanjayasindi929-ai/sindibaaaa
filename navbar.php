<?php
$sn = $_SERVER['SCRIPT_NAME'];
$inAdmin = strpos($sn, '/admin/') !== false;
$inAuth = strpos($sn, '/auth/') !== false;
$cur = (!$inAdmin && !$inAuth && basename($sn) === 'index.php') ? ($_GET['page'] ?? 'home') : '';
$n = cart_count();
$act = fn($pages) => in_array($cur, (array)$pages, true) ? 'active' : '';
?>
<header>
  <div class="nav">
    <a href="<?= BASE ?>/index.php?page=home" class="brand">
      <img class="logo" src="<?= BASE ?>/assets/images/logo.png" alt="Logo Salad IPK">
      <div><h1>Salad IPK</h1><small>Indeks Porsi Kenyang</small></div>
    </a>
    <nav aria-label="Menu utama">
      <ul>
        <li><a class="<?= $act('home') ?>" href="<?= BASE ?>/index.php?page=home">Home</a></li>
        <li><a class="<?= $act('product') ?>" href="<?= BASE ?>/index.php?page=product">Menu</a></li>
        <li><a class="<?= $act('layanan') ?>" href="<?= BASE ?>/index.php?page=layanan">Layanan</a></li>
        <li><a class="<?= $act('tentang') ?>" href="<?= BASE ?>/index.php?page=tentang">Tentang</a></li>
        <li><a class="<?= $act('contact') ?>" href="<?= BASE ?>/index.php?page=contact">Kontak</a></li>
        <?php if (is_admin()): ?><li><a class="<?= $inAdmin ? 'active' : '' ?>" href="<?= BASE ?>/admin/index.php">Admin</a></li><?php endif; ?>
      </ul>
    </nav>
    <div class="nav-right">
      <a class="cartpill" href="<?= BASE ?>/index.php?page=cart">🛒 <span class="dt">Keranjang</span> <b class="cart-count <?= $n ? '' : 'hide' ?>"><?= $n ?></b></a>
      <?php if (is_logged()): ?>
        <a class="who" href="<?= BASE ?>/<?= is_admin() ? 'admin/index.php' : 'index.php?page=pesanan' ?>">👤 <?= e(explode(' ', $_SESSION['user']['name'])[0]) ?></a>
        <a href="<?= BASE ?>/auth/logout.php" class="btn btn-primary btn-small dt">Keluar</a>
      <?php else: ?>
        <a href="<?= BASE ?>/auth/login.php" class="btn btn-primary btn-small">Masuk</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<!-- Tab bar bawah (tampil di HP) -->
<nav class="tabbar" aria-label="Navigasi aplikasi">
  <a class="<?= $act('home') ?>" href="<?= BASE ?>/index.php?page=home">
    <svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg><span>Home</span></a>
  <a class="<?= $act('product') ?>" href="<?= BASE ?>/index.php?page=product">
    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg><span>Menu</span></a>
  <a class="<?= $act(['cart','checkout']) ?>" href="<?= BASE ?>/index.php?page=cart">
    <svg viewBox="0 0 24 24"><path d="M6 6h15l-1.5 9h-12z"/><path d="M6 6L5 3H2"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/></svg><span>Keranjang</span>
    <b class="cart-count <?= $n ? '' : 'hide' ?>"><?= $n ?></b></a>
  <?php if (is_admin()): ?>
  <a class="<?= $inAdmin ? 'active' : '' ?>" href="<?= BASE ?>/admin/index.php">
  <?php elseif (is_logged()): ?>
  <a class="<?= $act('pesanan') ?>" href="<?= BASE ?>/index.php?page=pesanan">
  <?php else: ?>
  <a class="<?= $inAuth ? 'active' : '' ?>" href="<?= BASE ?>/auth/login.php">
  <?php endif; ?>
    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
    <span><?= is_admin() ? 'Admin' : (is_logged() ? 'Akun' : 'Masuk') ?></span></a>
</nav>
