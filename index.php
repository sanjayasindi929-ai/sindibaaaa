<?php
require __DIR__ . '/../config/database.php';
require_admin();
$c = fn($sql) => (int)$db->query($sql)->fetchColumn();
$stat = [
  ['💰', 'Pendapatan (lunas)', rupiah($c("SELECT COALESCE(SUM(total+pay_code),0) FROM orders WHERE payment_status='Lunas' AND status!='Batal'")), 'g'],
  ['⏳', 'Perlu diverifikasi', $c("SELECT COUNT(*) FROM orders WHERE payment_status='Menunggu Verifikasi' AND status!='Batal'"), 'y'],
  ['🧾', 'Total pesanan', $c("SELECT COUNT(*) FROM orders"), 'y'],
  ['🔔', 'Pesanan baru', $c("SELECT COUNT(*) FROM orders WHERE status='Baru'"), 'r'],
  ['👥', 'Pelanggan', $c("SELECT COUNT(*) FROM users WHERE role='user'"), 'b'],
];
$top = $db->query("SELECT name, SUM(qty) q FROM order_items GROUP BY name ORDER BY q DESC LIMIT 5")->fetchAll();
$max = $top ? max(array_column($top, 'q')) : 1;
require __DIR__ . '/../includes/header.php';
?>
<section class="block">
  <div class="adminhead"><div><small>Selamat datang kembali 👋</small><h2>Dashboard Admin</h2></div>
    <a class="btn btn-yellow btn-small" href="products.php">+ Tambah Produk</a></div>
  <?php admin_nav(); ?>
  <div class="stat-grid">
    <?php foreach ($stat as $s): ?>
      <div class="stat <?= $s[3] ?>"><span class="si"><?= $s[0] ?></span><b><?= e($s[2]) ?></b><small><?= e($s[1]) ?></small></div>
    <?php endforeach; ?>
  </div>

  <div class="dash">
    <div class="panel">
      <div class="sec-head"><h3>Pesanan Terbaru</h3><a href="orders.php">Semua →</a></div>
      <div class="table-wrap flat"><table>
        <tr><th>#</th><th>Pemesan</th><th>Total</th><th>Status</th><th>Bayar</th></tr>
        <?php foreach ($db->query("SELECT * FROM orders ORDER BY id DESC LIMIT 6") as $o): ?>
          <tr><td><?= (int)$o['id'] ?></td><td><?= e($o['name']) ?></td><td><?= rupiah(pay_total($o)) ?></td><td><?= status_badge($o['status']) ?></td><td><?= pay_badge($o['payment_status']) ?></td></tr>
        <?php endforeach; ?>
      </table></div>
    </div>
    <div class="panel">
      <div class="sec-head"><h3>Menu Terlaris</h3></div>
      <?php if (!$top): ?><p class="lead">Belum ada penjualan.</p><?php endif; ?>
      <?php foreach ($top as $t): ?>
        <div class="bar"><div class="bl"><span><?= e($t['name']) ?></span><b><?= (int)$t['q'] ?> cup</b></div>
          <div class="bt"><i style="width:<?= round($t['q'] / $max * 100) ?>%"></i></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
