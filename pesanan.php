<?php
if (!is_logged()) { flash('Silakan masuk dulu.', 'err'); redirect(BASE . '/auth/login.php'); }
$uid = (int)$_SESSION['user']['id'];
$fx = $_GET['f'] ?? 'all'; if (!in_array($fx, ['all', 'jalan', 'selesai', 'batal'], true)) $fx = 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
  $c = $db->prepare("UPDATE orders SET status='Batal' WHERE id=? AND user_id=? AND status='Baru' AND payment_status='Belum Bayar'");
  $c->execute([(int)$_POST['id'], $uid]);
  if ($c->rowCount()) flash('Pesanan dibatalkan.'); else flash('Pesanan ini tidak bisa dibatalkan lagi karena sudah dibayar atau diproses.', 'err');
  redirect(BASE . '/index.php?page=pesanan&f=' . $fx);
}
$st = $db->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY id DESC"); $st->execute([$uid]); $all = $st->fetchAll();

$spent = 0; $n = ['all' => count($all), 'jalan' => 0, 'selesai' => 0, 'batal' => 0]; $orders = [];
foreach ($all as $o) {
  if ($o['status'] !== 'Batal') $spent += pay_total($o);
  $g = $o['status'] === 'Batal' ? 'batal' : ($o['status'] === 'Selesai' ? 'selesai' : 'jalan');
  $n[$g]++;
  if ($fx === 'all' || $fx === $g) $orders[] = $o;
}
$tabs = ['all' => 'Semua', 'jalan' => '⏳ Berjalan', 'selesai' => '✅ Selesai', 'batal' => '❌ Dibatalkan'];
?>
<section class="block">
  <div class="sec-head phead"><h2>Pesanan Saya</h2>
    <small><?= e($_SESSION['user']['name']) ?> · <a href="<?= BASE ?>/auth/logout.php"><u>Keluar</u></a></small></div>
  <div class="fchips">
    <?php foreach ($tabs as $k => $t): ?><a class="fchip <?= $fx === $k ? 'on' : '' ?>" href="<?= BASE ?>/index.php?page=pesanan&f=<?= $k ?>"><?= $t ?> <em><?= (int)$n[$k] ?></em></a><?php endforeach; ?>
  </div>

  <?php if (!$orders): ?>
    <div class="empty"><span>🧾</span><h3><?= $all ? 'Tidak ada pesanan di tab ini' : 'Belum ada pesanan' ?></h3><p>Yuk pesan salad segar!</p>
      <a class="btn btn-primary" href="<?= BASE ?>/index.php?page=product">Lihat Menu</a></div>
  <?php endif; ?>
  <div class="olist">
    <?php foreach ($orders as $o):
      $it = $db->prepare("SELECT name,qty FROM order_items WHERE order_id=?"); $it->execute([$o['id']]);
      $needPay = $o['payment_status'] !== 'Lunas' && $o['status'] !== 'Batal';
      $payNote = $o['payment_status'] === 'Menunggu Verifikasi' ? 'Bukti transfer terkirim, menunggu dicek admin'
        : ($o['payment_method'] === 'Tunai' ? 'Bayar tunai ke kasir saat ' . ($o['service'] === 'Antar' ? 'diantar' : 'diambil') : 'Silakan transfer lalu unggah bukti'); ?>
    <div class="ocard ost-<?= strtolower($o['status']) ?>">
      <div class="ohead"><b>#<?= (int)$o['id'] ?> <small><?= e(wib($o['created_at'], 'd/m H:i')) ?> · <?= e($o['service']) ?></small></b><span class="obadges"><?= status_badge($o['status']) ?></span></div>
      <?= tracker_mini($o) ?>
      <p class="oitems"><?php $tx = []; foreach ($it->fetchAll() as $r) $tx[] = (int)$r['qty'] . '× ' . e($r['name']); echo implode(', ', $tx); ?></p>
      <div class="opay"><span><?= pay_badge($o['payment_status']) ?> <small><?= e($o['payment_method']) ?></small></span><strong><?= rupiah(pay_total($o)) ?></strong></div>
      <small class="onote"><?= e($needPay ? $payNote : status_hint($o)) ?></small>
      <div class="oact">
        <?php if ($needPay): ?><a class="btn btn-primary btn-small" href="<?= BASE ?>/index.php?page=bayar&id=<?= (int)$o['id'] ?>"><?= $o['payment_method'] === 'Tunai' ? '💵 Cara Bayar' : '🏦 Bayar / Kirim Bukti' ?></a><?php endif; ?>
        <a class="btn btn-outline btn-small" href="<?= BASE ?>/index.php?page=struk&id=<?= (int)$o['id'] ?>">🧾 Struk</a>
        <?php if ($o['status'] === 'Baru' && $o['payment_status'] === 'Belum Bayar'): ?>
        <form method="post"><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
          <button class="btn btn-no btn-small" data-confirm="Batalkan pesanan ini?">✖ Batalkan</button></form>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
