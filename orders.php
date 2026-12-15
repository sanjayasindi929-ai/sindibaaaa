<?php
require __DIR__ . '/../config/database.php';
require_admin();
$statuses = ['Baru', 'Diproses', 'Selesai', 'Batal'];
$back = function ($id = 0) { return BASE . '/admin/orders.php' . (isset($_GET['s']) ? '?s=' . urlencode($_GET['s']) : '') . ($id ? '#o' . (int)$id : ''); };

// ---------- Aksi admin ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $oid = (int)($_POST['id'] ?? 0); $do = $_POST['do'] ?? '';
  $st = $db->prepare("SELECT * FROM orders WHERE id=?"); $st->execute([$oid]); $cur = $st->fetch();
  if ($cur && $do === 'status' && in_array($_POST['status'] ?? '', $statuses, true)) {
    $db->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$_POST['status'], $oid]);
    $msg = ['Baru' => 'dikembalikan ke Baru Masuk', 'Diproses' => 'sedang diproses', 'Selesai' => 'ditandai Selesai', 'Batal' => 'dibatalkan'];
    flash('Pesanan #' . $oid . ' ' . $msg[$_POST['status']] . '.');
  } elseif ($cur && $do === 'pay') {
    $ps = in_array($_POST['pay_status'] ?? '', ['Belum Bayar', 'Menunggu Verifikasi', 'Lunas'], true) ? $_POST['pay_status'] : 'Belum Bayar';
    $tot = pay_total($cur); $cash = max(0, (int)($_POST['cash'] ?? 0));
    if ($ps === 'Lunas' && $cur['payment_method'] === 'Tunai' && $cash > 0 && $cash < $tot) {
      flash('Uang diterima kurang dari total ' . rupiah($tot) . '.', 'err');
    } else {
      if ($ps === 'Lunas' && $cur['payment_method'] === 'Tunai' && $cash === 0) $cash = $tot;   // uang pas
      if ($ps !== 'Lunas' || $cur['payment_method'] !== 'Tunai') $cash = 0;
      $paid = $ps === 'Lunas' ? ($cur['paid_at'] ?: gmdate('Y-m-d H:i:s')) : null;
      $db->prepare("UPDATE orders SET payment_status=?, cash_given=?, paid_at=? WHERE id=?")->execute([$ps, $cash, $paid, $oid]);
      flash($ps === 'Lunas' ? 'Pesanan #' . $oid . ' ditandai LUNAS.' : ($ps === 'Belum Bayar' ? 'Pembayaran #' . $oid . ' dikembalikan ke Belum Bayar.' : 'Pembayaran #' . $oid . ' menunggu verifikasi.'));
    }
  }
  redirect($back($oid));
}

// ---------- Hitung & filter ----------
$cnt = [];
foreach ($statuses as $s) { $c = $db->prepare("SELECT COUNT(*) FROM orders WHERE status=?"); $c->execute([$s]); $cnt[$s] = (int)$c->fetchColumn(); }
$cnt['Semua'] = array_sum($cnt);
$cnt['Verifikasi'] = (int)$db->query("SELECT COUNT(*) FROM orders WHERE payment_status='Menunggu Verifikasi' AND status!='Batal'")->fetchColumn();
$f = $_GET['s'] ?? ''; if ($f !== 'Verifikasi' && !in_array($f, $statuses, true)) $f = '';
$where = ''; $args = [];
if ($f === 'Verifikasi') $where = "WHERE payment_status='Menunggu Verifikasi' AND status!='Batal'";
elseif ($f !== '') { $where = 'WHERE status=?'; $args[] = $f; }
$q = $db->prepare("SELECT * FROM orders $where ORDER BY id DESC"); $q->execute($args); $orders = $q->fetchAll();
$opts = ['' => 'Semua', 'Baru' => 'Baru Masuk', 'Diproses' => 'Diproses', 'Selesai' => 'Selesai', 'Batal' => 'Dibatalkan', 'Verifikasi' => 'Cek Pembayaran'];
$cntOf = fn($k) => $k === '' ? $cnt['Semua'] : $cnt[$k];

// Tombol ubah status (satu form per tombol)
$sbtn = function ($oid, $to, $label, $cls, $confirm = '') {
  echo '<form method="post" class="ib"><input type="hidden" name="do" value="status"><input type="hidden" name="id" value="' . (int)$oid . '"><input type="hidden" name="status" value="' . e($to) . '">'
     . '<button class="btn ' . $cls . '"' . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . $label . '</button></form>';
};
// Tombol ubah status pembayaran
$pbtn = function ($oid, $to, $label, $cls, $confirm = '') {
  echo '<form method="post" class="ib"><input type="hidden" name="do" value="pay"><input type="hidden" name="id" value="' . (int)$oid . '"><input type="hidden" name="pay_status" value="' . e($to) . '">'
     . '<button class="btn ' . $cls . '"' . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . $label . '</button></form>';
};
$fsel = $f;   // header.php memakai variabel $f juga, jadi simpan dulu
require __DIR__ . '/../includes/header.php';
$plainPay = fn($s) => '<span class="bd ' . ($s === 'Lunas' ? 'lunas' : ($s === 'Menunggu Verifikasi' ? 'tunggu' : 'belum')) . '">' . e($s) . '</span>';
?>
<section class="block">
  <div class="adminhead simple"><h2>Pesanan Masuk</h2></div>
  <?php admin_nav(); ?>

  <form method="get" class="afilter">
    <label for="sf">Tampilkan</label>
    <select id="sf" name="s" data-autosubmit>
      <?php foreach ($opts as $k => $lbl): ?><option value="<?= e($k) ?>"<?= $fsel === $k ? ' selected' : '' ?>><?= e($lbl) ?> (<?= (int)$cntOf($k) ?>)</option><?php endforeach; ?>
    </select>
    <noscript><button class="btn btn-outline btn-small">Terapkan</button></noscript>
  </form>

  <?php if (!$orders): ?><div class="empty"><h3>Belum ada pesanan di sini</h3><p>Pesanan yang masuk akan muncul otomatis.</p></div><?php endif; ?>

  <?php foreach ($orders as $o):
    $its = $db->prepare("SELECT name,price,qty FROM order_items WHERE order_id=?"); $its->execute([$o['id']]); $items = $its->fetchAll();
    $oid = (int)$o['id']; $tot = pay_total($o); $tunai = $o['payment_method'] === 'Tunai';
    $batal = $o['status'] === 'Batal'; $lunas = $o['payment_status'] === 'Lunas'; $tunggu = $o['payment_status'] === 'Menunggu Verifikasi';
    $wa = wa_link($o['phone']); ?>
  <article class="aorder st-<?= strtolower($o['status']) ?>" id="o<?= $oid ?>">
    <div class="ao-head">
      <div><b class="ao-id">#<?= $oid ?></b> <small><?= e(invoice_no($o)) ?> · <?= e(wib($o['created_at'])) ?> WIB</small></div>
      <div class="obadges"><span class="bd <?= strtolower($o['status']) ?>"><?= e(status_text($o['status'])) ?></span> <?= $plainPay($o['payment_status']) ?></div>
    </div>

    <div class="ao-body">
      <div class="ao-col"><h4>Pemesan</h4>
        <b><?= e($o['name']) ?></b>
        <span><?= e($o['phone']) ?><?php if ($wa): ?> · <a href="<?= e($wa) ?>" target="_blank" rel="noopener"><u>Chat WhatsApp</u></a><?php endif; ?></span>
        <span><?= $o['service'] === 'Antar' ? 'Diantar' : 'Ambil di tempat' ?></span>
        <?php if ($o['service'] === 'Antar' && $o['address'] !== ''): ?><span><?= e($o['address']) ?></span><?php endif; ?>
      </div>
      <div class="ao-col"><h4>Isi Pesanan</h4>
        <?php foreach ($items as $i): ?><div class="srow"><span><?= (int)$i['qty'] ?>× <?= e($i['name']) ?></span><span><?= rupiah($i['qty'] * $i['price']) ?></span></div><?php endforeach; ?>
        <?php if ($o['pay_code']): ?><div class="srow"><span>Kode unik transfer</span><span><?= rupiah($o['pay_code']) ?></span></div><?php endif; ?>
        <div class="ao-total"><span>Total</span><span><?= rupiah($tot) ?></span></div>
      </div>
    </div>

    <div class="ao-actions">
      <!-- Status pesanan -->
      <div class="ao-box">
        <h4>Status Pesanan</h4>
        <?php if ($o['status'] === 'Baru'): ?>
          <div class="btnrow"><?php $sbtn($oid, 'Diproses', 'Terima &amp; Proses', 'btn-ok'); $sbtn($oid, 'Batal', 'Batalkan', 'btn-no btn-small', 'Batalkan pesanan #' . $oid . '?'); ?></div>
        <?php elseif ($o['status'] === 'Diproses'): ?>
          <div class="btnrow"><?php $sbtn($oid, 'Selesai', 'Tandai Selesai', 'btn-ok', $lunas ? '' : 'Pembayaran belum lunas. Tetap tandai pesanan #' . $oid . ' selesai?'); $sbtn($oid, 'Batal', 'Batalkan', 'btn-no btn-small', 'Batalkan pesanan #' . $oid . '?'); $sbtn($oid, 'Baru', 'Kembali', 'btn-outline btn-small'); ?></div>
        <?php elseif ($o['status'] === 'Selesai'): ?>
          <p class="hint">Pesanan sudah selesai.</p>
          <div class="btnrow"><?php $sbtn($oid, 'Diproses', 'Buka lagi', 'btn-outline btn-small'); ?></div>
        <?php else: ?>
          <p class="hint">Pesanan dibatalkan.</p>
          <div class="btnrow"><?php $sbtn($oid, 'Baru', 'Aktifkan lagi', 'btn-outline btn-small', 'Aktifkan kembali pesanan #' . $oid . '?'); ?></div>
        <?php endif; ?>
      </div>

      <!-- Pembayaran -->
      <div class="ao-box">
        <h4>Pembayaran · <?= e($o['payment_method']) ?></h4>
        <?php if ($batal): ?>
          <p class="hint">Pesanan dibatalkan, tidak ada tagihan.</p>
        <?php elseif ($lunas): ?>
          <p class="hint"><b>Lunas</b><?= $o['paid_at'] ? ' · ' . e(wib($o['paid_at'])) . ' WIB' : '' ?>
            <?php if ($tunai && (int)$o['cash_given'] > 0): ?><br>Diterima <?= rupiah($o['cash_given']) ?> · Kembalian <?= rupiah(max(0, (int)$o['cash_given'] - $tot)) ?><?php endif; ?></p>
          <?php if (!$tunai && $o['proof']): ?><a href="<?= BASE ?>/assets/uploads/<?= e($o['proof']) ?>" target="_blank" rel="noopener"><u>Lihat bukti transfer</u></a><?php endif; ?>
          <div class="btnrow"><?php $pbtn($oid, 'Belum Bayar', 'Batalkan status lunas', 'btn-outline btn-small', 'Kembalikan #' . $oid . ' ke Belum Bayar?'); ?></div>
        <?php elseif ($tunai): ?>
          <p class="hint">Tagihan tunai <b><?= rupiah($tot) ?></b>. Isi uang diterima, lalu tekan tombol.</p>
          <form method="post" class="form cashform">
            <input type="hidden" name="do" value="pay"><input type="hidden" name="id" value="<?= $oid ?>"><input type="hidden" name="pay_status" value="Lunas">
            <input type="number" name="cash" min="0" step="500" placeholder="Uang diterima (kosong = uang pas)" data-total="<?= $tot ?>">
            <div class="qcash"><button type="button" data-val="<?= $tot ?>">Uang pas</button>
              <?php foreach ([20000, 50000, 100000] as $v) if ($v >= $tot) echo '<button type="button" data-val="' . $v . '">' . rupiah($v) . '</button>'; ?></div>
            <small class="chg"></small>
            <button class="btn btn-ok full">Terima Tunai &amp; Lunas</button>
          </form>
        <?php else: ?>
          <?php if ($o['proof']): ?>
            <p class="hint">Bukti sudah dikirim. Cocokkan nominal <b><?= rupiah($tot) ?></b> dengan mutasi rekening.</p>
            <a href="<?= BASE ?>/assets/uploads/<?= e($o['proof']) ?>" target="_blank" rel="noopener"><img class="proofimg" src="<?= BASE ?>/assets/uploads/<?= e($o['proof']) ?>" alt="Bukti transfer"></a>
          <?php else: ?>
            <p class="hint">Menunggu transfer <b><?= rupiah($tot) ?></b>. Bukti belum diunggah.</p>
          <?php endif; ?>
          <div class="btnrow"><?php $pbtn($oid, 'Lunas', $tunggu ? 'Verifikasi &amp; Lunas' : 'Tandai Lunas', 'btn-ok');
            if ($tunggu) $pbtn($oid, 'Belum Bayar', 'Tolak', 'btn-no btn-small', 'Tolak bukti #' . $oid . ' dan kembalikan ke Belum Bayar?'); ?></div>
        <?php endif; ?>
      </div>
    </div>
    <div class="ao-foot"><a class="btn btn-outline btn-small" href="<?= BASE ?>/index.php?page=struk&id=<?= $oid ?>">Lihat Struk</a></div>
  </article>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
