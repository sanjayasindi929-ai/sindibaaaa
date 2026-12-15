<?php
require __DIR__ . '/../config/database.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $n = trim($_POST['name'] ?? ''); $m = strtolower(trim($_POST['email'] ?? '')); $p = $_POST['password'] ?? '';
  if ($n === '' || !filter_var($m, FILTER_VALIDATE_EMAIL) || strlen($p) < 6) {
    flash('Isi nama, email valid, dan password minimal 6 karakter.', 'err');
  } else {
    $c = $db->prepare("SELECT 1 FROM users WHERE email=?"); $c->execute([$m]);
    if ($c->fetch()) flash('Email sudah terdaftar.', 'err');
    else {
      $db->prepare("INSERT INTO users(name,email,password) VALUES(?,?,?)")->execute([$n, $m, password_hash($p, PASSWORD_DEFAULT)]);
      flash('Pendaftaran berhasil. Silakan masuk.');
      redirect(BASE . '/auth/login.php');
    }
  }
  redirect(BASE . '/auth/register.php');
}
require __DIR__ . '/../includes/header.php';
?>
<section class="auth">
  <form method="post" class="form auth-card">
    <img src="<?= BASE ?>/assets/images/logo.png" alt="Logo" class="auth-logo">
    <h2>Daftar</h2>
    <input name="name" placeholder="Nama lengkap" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password (min. 6 karakter)" required>
    <button class="btn btn-primary">Daftar</button>
    <p>Sudah punya akun? <a href="<?= BASE ?>/auth/login.php"><strong>Masuk</strong></a></p>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
