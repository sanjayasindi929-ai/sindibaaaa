<?php
require __DIR__ . '/../config/database.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
  if ($a === 'add' || $a === 'edit') {
    $f = [trim($_POST['name'] ?? ''), trim($_POST['emoji'] ?? '🥗'), trim($_POST['description'] ?? ''), max(0, (int)($_POST['price'] ?? 0)), basename(trim($_POST['image'] ?? ''))];
    if ($f[0] === '') flash('Nama produk wajib diisi.', 'err');
    elseif ($a === 'add') { $db->prepare("INSERT INTO products(name,emoji,description,price,image) VALUES(?,?,?,?,?)")->execute($f); flash('Produk ditambahkan.'); }
    else { $db->prepare("UPDATE products SET name=?,emoji=?,description=?,price=?,image=? WHERE id=?")->execute([...$f, $id]); flash('Produk diperbarui.'); }
  }
  if ($a === 'toggle') $db->prepare("UPDATE products SET active=1-active WHERE id=?")->execute([$id]);
  if ($a === 'delete') { $db->prepare("DELETE FROM products WHERE id=?")->execute([$id]); flash('Produk dihapus.'); }
  redirect(BASE . '/admin/products.php');
}
$edit = null;
if (isset($_GET['edit'])) { $s = $db->prepare("SELECT * FROM products WHERE id=?"); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch(); }
require __DIR__ . '/../includes/header.php';
?>
<section class="block">
  <h2>Kelola Produk</h2>
  <?php admin_nav(); ?>
  <form method="post" class="form" style="max-width:100%;margin-bottom:30px">
    <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <input name="name" placeholder="Nama produk" value="<?= e($edit['name'] ?? '') ?>" required>
    <input name="emoji" placeholder="Emoji (contoh: 🍓)" value="<?= e($edit['emoji'] ?? '') ?>">
    <input name="description" placeholder="Deskripsi" value="<?= e($edit['description'] ?? '') ?>">
    <input type="number" name="price" placeholder="Harga" value="<?= e($edit['price'] ?? 10000) ?>" min="0" required>
    <input name="image" placeholder="Nama file gambar di assets/images (contoh: salad-keju.svg)" value="<?= e($edit['image'] ?? '') ?>">
    <button class="btn btn-primary"><?= $edit ? 'Simpan perubahan' : 'Tambah produk' ?></button>
    <?php if ($edit): ?><a class="btn btn-outline" href="products.php">Batal</a><?php endif; ?>
  </form>
  <div class="table-wrap"><table>
    <tr><th>Produk</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($db->query("SELECT * FROM products ORDER BY id") as $p): ?>
    <tr>
      <td><?= e($p['emoji'] . ' ' . $p['name']) ?></td><td><?= rupiah($p['price']) ?></td>
      <td><?= $p['active'] ? 'Aktif' : 'Nonaktif' ?></td>
      <td class="acts">
        <a class="btn btn-outline btn-small" href="?edit=<?= (int)$p['id'] ?>">Edit</a>
        <form method="post" class="inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-outline btn-small"><?= $p['active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
        <form method="post" class="inline"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-danger btn-small" data-confirm="Hapus produk ini?">Hapus</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
