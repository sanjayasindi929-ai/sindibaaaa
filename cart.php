<?php
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) $_SESSION['cart'] = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int)($_POST['id'] ?? 0);
  $action = $_POST['action'] ?? '';
  if ($action === 'add' && $id) {
    $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {   // permintaan dari JS
      while (ob_get_level()) ob_end_clean();
      header('Content-Type: application/json');
      echo json_encode(['ok' => true, 'count' => cart_count()]);
      exit;
    }
    flash('Ditambahkan ke keranjang 🛒');
    redirect(BASE . '/index.php?page=product');
  }
  if ($action === 'update' && $id) {
    $q = max(0, (int)($_POST['qty'] ?? 1));
    if ($q === 0) unset($_SESSION['cart'][$id]); else $_SESSION['cart'][$id] = $q;
  }
  if ($action === 'remove') unset($_SESSION['cart'][$id]);
  if ($action === 'clear') $_SESSION['cart'] = [];
  redirect(BASE . '/index.php?page=cart');
}

$items = []; $total = 0; $count = 0;
foreach ($_SESSION['cart'] as $id => $qty) {
  $st = $db->prepare("SELECT * FROM products WHERE id=? AND active=1");
  $st->execute([$id]);
  if ($p = $st->fetch()) { $p['qty'] = $qty; $p['sub'] = $qty * $p['price']; $total += $p['sub']; $count += $qty; $items[] = $p; }
}
?>
<section class="block">
  <h2>Keranjang</h2>
  <?php if (!$items): ?>
    <div class="empty"><span>🛒</span><h3>Keranjang masih kosong</h3><p>Yuk pilih salad favoritmu dulu!</p>
      <a class="btn btn-primary" href="<?= BASE ?>/index.php?page=product">Lihat Menu</a></div>
  <?php else: ?>
  <div class="two">
    <div class="clist">
      <?php foreach ($items as $i):
        $img = basename((string)($i['image'] ?? ''));
        $has = $img !== '' && file_exists(dirname(__DIR__) . '/assets/images/' . $img); ?>
      <div class="citem">
        <div class="cthumb"><?php if ($has): ?><img src="<?= BASE ?>/assets/images/<?= e($img) ?>" alt=""><?php else: ?><span><?= e($i['emoji']) ?></span><?php endif; ?></div>
        <div class="cinfo">
          <h4><?= e($i['name']) ?></h4>
          <small><?= rupiah($i['price']) ?> / cup</small>
          <form method="post" class="stepper">
            <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
            <button class="sbtn" name="qty" value="<?= $i['qty'] - 1 ?>" aria-label="Kurangi">−</button>
            <span><?= (int)$i['qty'] ?></span>
            <button class="sbtn" name="qty" value="<?= $i['qty'] + 1 ?>" aria-label="Tambah">+</button>
          </form>
        </div>
        <div class="cright">
          <strong><?= rupiah($i['sub']) ?></strong>
          <form method="post"><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><button class="xbtn" aria-label="Hapus">🗑</button></form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <aside class="summary">
      <h3>Ringkasan</h3>
      <div class="srow"><span>Jumlah cup</span><b><?= $count ?></b></div>
      <div class="srow total"><span>Total</span><b><?= rupiah($total) ?></b></div>
      <a class="btn btn-primary full" href="<?= BASE ?>/index.php?page=checkout">Checkout →</a>
      <form method="post"><input type="hidden" name="action" value="clear"><button class="btn btn-outline full" data-confirm="Kosongkan keranjang?">Kosongkan</button></form>
    </aside>
  </div>
  <?php endif; ?>
</section>
