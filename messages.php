<?php
require __DIR__ . '/../config/database.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $db->prepare("DELETE FROM messages WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]);
  flash('Pesan dihapus.'); redirect(BASE . '/admin/messages.php');
}
require __DIR__ . '/../includes/header.php';
?>
<section class="block">
  <h2>Pesan Masuk</h2>
  <?php admin_nav(); ?>
  <div class="olist">
    <?php foreach ($db->query("SELECT * FROM messages ORDER BY id DESC") as $m): ?>
    <div class="ocard">
      <div class="ohead"><b><?= e($m['name']) ?></b><small><?= e($m['created_at']) ?></small></div>
      <small><?= e($m['email']) ?></small>
      <p style="margin:10px 0"><?= nl2br(e($m['message'])) ?></p>
      <form method="post"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn btn-danger btn-small" data-confirm="Hapus pesan ini?">Hapus</button></form>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
