<?php
if (!is_logged()) { flash('Silakan masuk dulu untuk checkout.', 'err'); redirect(BASE . '/auth/login.php'); }

if (isset($_GET['done'])) { ?>
<section class="block">
  <div class="empty"><span>🎉</span><h3>Pesanan Berhasil!</h3>
    <p>Nomor pesananmu: <strong>#<?= (int)$_GET['done'] ?></strong>. Kami akan segera memprosesnya.</p>
    <a class="btn btn-primary" href="<?= BASE ?>/index.php?page=product">Pesan Lagi</a></div>
</section>
<?php return; }

$items = []; $total = 0;
foreach ($_SESSION['cart'] ?? [] as $id => $qty) {
  $st = $db->prepare("SELECT * FROM products WHERE id=? AND active=1"); $st->execute([$id]);
  if ($p = $st->fetch()) { $p['qty'] = $qty; $total += $qty * $p['price']; $items[] = $p; }
}
if (!$items) { flash('Keranjang masih kosong.', 'err'); redirect(BASE . '/index.php?page=cart'); }

$lp = $db->prepare("SELECT phone FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 1"); $lp->execute([$_SESSION['user']['id']]); $lastPhone = (string)$lp->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
  $addr = trim($_POST['address'] ?? ''); $svc = $_POST['service'] ?? 'Ambil di tempat';
  if (!in_array($svc, ['Ambil di tempat', 'Antar'], true)) $svc = 'Ambil di tempat';
  $pm = $_POST['pay'] ?? 'Tunai'; if (!array_key_exists($pm, pay_methods())) $pm = 'Tunai';
  $code = $pm === 'Transfer Bank' ? random_int(11, 99) : 0;   // kode unik agar transfer mudah dicek
  if ($name === '' || $phone === '' || ($svc === 'Antar' && $addr === '')) {
    flash('Lengkapi nama, nomor HP, dan alamat (jika diantar).', 'err'); redirect(BASE . '/index.php?page=checkout');
  }
  $db->beginTransaction();
  $db->prepare("INSERT INTO orders(user_id,name,phone,address,service,total,payment_method,pay_code) VALUES(?,?,?,?,?,?,?,?)")
     ->execute([$_SESSION['user']['id'], $name, $phone, $addr, $svc, $total, $pm, $code]);
  $oid = $db->lastInsertId();
  $ins = $db->prepare("INSERT INTO order_items(order_id,name,price,qty) VALUES(?,?,?,?)");
  foreach ($items as $i) $ins->execute([$oid, $i['name'], $i['price'], $i['qty']]);
  $db->commit();
  $_SESSION['cart'] = [];
  redirect(BASE . '/index.php?page=bayar&id=' . $oid);
}
?>
<section class="block">
  <h2>Checkout</h2>
  <div class="two">
    <form method="post" class="form panel">
      <h3>1. Data Pemesan</h3>
      <input name="name" placeholder="Nama penerima" value="<?= e($_SESSION['user']['name']) ?>" required>
      <input name="phone" placeholder="Nomor HP / WhatsApp" value="<?= e($lastPhone) ?>" required>
      <div class="pills">
        <label class="pill"><input type="radio" name="service" value="Ambil di tempat" checked><span>🏫 Ambil di tempat</span></label>
        <label class="pill"><input type="radio" name="service" value="Antar"><span>🛵 Antar</span></label>
      </div>
      <div id="addrBox" hidden><textarea name="address" rows="3" placeholder="Alamat pengantaran"></textarea></div>

      <h3 style="margin-top:8px">2. Pilih Cara Pembayaran</h3>
      <div class="paychoices">
        <label class="paycard"><input type="radio" name="pay" value="Tunai" checked>
          <span class="pc-body"><b>💵 Tunai</b><small>Bayar langsung ke kasir saat pesanan diambil atau diantar. Tidak perlu transfer.</small></span></label>
        <label class="paycard"><input type="radio" name="pay" value="Transfer Bank">
          <span class="pc-body"><b>🏦 Transfer Bank</b><small>Transfer ke rekening toko, lalu unggah bukti transfer. Admin akan memverifikasi.</small></span></label>
      </div>
      <div id="tfInfo" class="bank" hidden>
        <?php if (bank_ready()): ?>
          <small>Rekening tujuan transfer</small><b><?= e(setting('bank_name')) ?> · <?= e(setting('bank_no')) ?></b>
          <small>Atas nama <?= e(setting('bank_owner')) ?></small>
          <small>Nominal pasti (dengan kode unik) tampil di halaman berikutnya.</small>
        <?php else: ?>
          <small>⚠️ Rekening toko belum diisi admin. Kamu tetap bisa memesan, lalu hubungi toko untuk nomor rekening.</small>
        <?php endif; ?>
      </div>

      <button class="btn btn-primary full">Pesan &amp; Lanjut ke Pembayaran · <?= rupiah($total) ?></button>
    </form>
    <aside class="summary">
      <h3>Pesananmu</h3>
      <?php foreach ($items as $i): ?>
        <div class="srow"><span><?= (int)$i['qty'] ?>× <?= e($i['name']) ?></span><b><?= rupiah($i['qty'] * $i['price']) ?></b></div>
      <?php endforeach; ?>
      <div class="srow total"><span>Total</span><b><?= rupiah($total) ?></b></div>
    </aside>
  </div>
</section>
