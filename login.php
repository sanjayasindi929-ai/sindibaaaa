<?php
require __DIR__ . '/../config/database.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $st = $db->prepare("SELECT * FROM users WHERE email=?");
  $st->execute([strtolower(trim($_POST['email'] ?? ''))]);
  $u = $st->fetch();
  if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
    flash('Selamat datang, ' . $u['name'] . '!');
    redirect(BASE . ($u['role'] === 'admin' ? '/admin/index.php' : '/index.php?page=home'));
  }
  flash('Email atau password salah.', 'err');
  redirect(BASE . '/auth/login.php');
}
require __DIR__ . '/../includes/header.php';
?>
<section class="auth">
  <form method="post" class="form auth-card">
    <img src="<?= BASE ?>/assets/images/logo.png" alt="Logo" class="auth-logo">
    <h2>Masuk</h2>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button class="btn btn-primary">Masuk</button>
    <p>Belum punya akun? <a href="<?= BASE ?>/auth/register.php"><strong>Daftar</strong></a></p>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
