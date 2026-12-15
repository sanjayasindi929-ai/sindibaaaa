<?php
if (!is_logged()) { flash('Silakan masuk dulu.', 'err'); redirect(BASE . '/auth/login.php'); }
$o = get_order((int)($_GET['id'] ?? 0));
if (!$o) { flash('Pesanan tidak ditemukan.', 'err'); redirect(BASE . '/index.php?page=pesanan'); }
$id = (int)$o['id']; $self = BASE . '/index.php?page=bayar&id=' . $id;
$pm = $o['payment_method']; $tot = pay_total($o);
$isTunai = $pm === 'Tunai';
$batal = $o['status'] === 'Batal';
$lunas = $o['payment_status'] === 'Lunas';
$tunggu = $o['payment_status'] === 'Menunggu Verifikasi';
$canSend = !$isTunai && !$batal && !$lunas;   // transfer: boleh kirim / kirim ulang bukti

// Admin: majukan status pesanan langkah demi langkah (Baru -> Diproses -> Selesai)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin() && ($_POST['do'] ?? '') === 'status') {
  $to = $_POST['status'] ?? '';
  if (in_array($to, ['Baru', 'Diproses', 'Selesai'], true) && !$batal) {
    $db->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$to, $id]);
    flash('Status pesanan sekarang: ' . status_text($to) . '.');
  }
  redirect($self);
}

// Kirim bukti transfer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canSend) {
  $fn = null;
  if (!empty($_FILES['proof']['name'])) {
    $f = $_FILES['proof']; $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024 || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || !@getimagesize($f['tmp_name'])) {
      flash('Bukti harus berupa gambar JPG/PNG/WEBP, maksimal 2 MB.', 'err'); redirect($self);
    }
    $dir = dirname(__DIR__) . '/assets/uploads'; if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $fn = 'bukti-' . $id . '-' . time() . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $fn)) { flash('Gagal menyimpan bukti. Pastikan folder assets/uploads bisa ditulis.', 'err'); redirect($self); }
  }
  if ($fn === null && empty($o['proof'])) { flash('Pilih foto bukti transfer dulu, ya.', 'err'); redirect($self); }
  $db->prepare("UPDATE orders SET payment_status='Menunggu Verifikasi', proof=COALESCE(?,proof) WHERE id=?")->execute([$fn, $id]);
  flash('Bukti terkirim! Admin akan memverifikasi pembayaranmu.');
  redirect($self);
}
$it = $db->prepare("SELECT * FROM order_items WHERE order_id=?"); $it->execute([$id]); $items = $it->fetchAll();
$cashPaid = (int)$o['cash_given']; $change = $cashPaid > $tot ? $cashPaid - $tot : 0;
$waToko = setting('toko_hp') !== '' ? wa_link(setting('toko_hp')) : '';
?>
<section class="block">
  <div class="sec-head"><h2>Pembayaran</h2><a href="<?= BASE ?>/index.php?page=pesanan">← Pesanan saya</a></div>
  <div class="two">
    <div class="panel paybox">
      <div class="ohead"><div><small>No. Pesanan</small><br><b><?= e(invoice_no($o)) ?></b></div>
        <div class="obadges"><?= status_badge($o['status']) ?> <?= pay_badge($o['payment_status']) ?></div></div>
      <?= tracker($o) ?>
      <?php if (is_admin() && !$batal):
        $flow = ['Baru' => ['Diproses', 'Lanjut: Sedang Diproses', null], 'Diproses' => ['Selesai', 'Lanjut: Selesai', 'Baru'], 'Selesai' => [null, '', 'Diproses']];
        [$next, $nl, $prev] = $flow[$o['status']] ?? [null, '', null]; ?>
        <div class="stepbtns">
          <?php if ($next): ?><form method="post"><input type="hidden" name="do" value="status"><input type="hidden" name="status" value="<?= e($next) ?>"><button class="btn btn-primary btn-small"><?= e($nl) ?> →</button></form><?php endif; ?>
          <?php if ($prev): ?><form method="post"><input type="hidden" name="do" value="status"><input type="hidden" name="status" value="<?= e($prev) ?>"><button class="btn btn-outline btn-small">← Kembali</button></form><?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="srow"><span>Cara bayar</span><b><?= e(pay_method_name($pm)) ?></b></div>
      <div class="paytotal"><small><?= $lunas ? 'Total dibayar' : 'Total yang harus dibayar' ?></small><b><?= rupiah($tot) ?></b>
        <?php if ($o['pay_code']): ?><small>Sudah termasuk kode unik <?= (int)$o['pay_code'] ?> agar mudah dicek. <b style="font-size:inherit">Transfer sesuai nominal ini.</b></small><?php endif; ?>
        <?php if (!$isTunai && $canSend): ?><button type="button" class="btn btn-outline btn-small" data-copy="<?= $tot ?>">📋 Salin nominal</button><?php endif; ?></div>

      <?php if ($batal): ?>
        <div class="alertbox err"><b>❌ Pesanan dibatalkan</b><span>Pesanan ini sudah dibatalkan, jadi tidak perlu dibayar.</span></div>

      <?php elseif ($lunas): ?>
        <div class="alertbox ok"><b>✅ Pembayaran diterima</b>
          <span>Lunas<?= $o['paid_at'] ? ' pada ' . e(wib($o['paid_at'])) . ' WIB' : '' ?>. Terima kasih!</span>
          <?php if ($isTunai && $cashPaid > 0): ?><span>Uang diterima <?= rupiah($cashPaid) ?> · Kembalian <?= rupiah($change) ?></span><?php endif; ?></div>

      <?php elseif ($isTunai): ?>
        <div class="howto"><h3>💵 Cara Bayar Tunai</h3>
          <ol class="pstep">
            <li><b>Siapkan uang <?= rupiah($tot) ?></b><span>Lebih baik uang pas agar cepat.</span></li>
            <li><b>Bayar ke kasir saat pesanan <?= $o['service'] === 'Antar' ? 'diantar' : 'diambil' ?></b><span>Tidak perlu transfer atau unggah apa pun.</span></li>
            <li><b>Kasir menandai pesananmu Lunas</b><span>Status di halaman ini dan di struk otomatis berubah menjadi LUNAS.</span></li>
          </ol></div>

      <?php else: ?>
        <?php if ($tunggu): ?>
          <div class="alertbox wait"><b>⏳ Menunggu verifikasi admin</b><span>Bukti transfermu sudah terkirim. Status akan berubah menjadi Lunas setelah admin mengecek.</span></div>
          <?php if ($o['proof']): ?><a href="<?= BASE ?>/assets/uploads/<?= e($o['proof']) ?>" target="_blank" rel="noopener"><img class="proofimg" src="<?= BASE ?>/assets/uploads/<?= e($o['proof']) ?>" alt="Bukti transfer"></a><?php endif; ?>
          <details class="redo"><summary>Salah kirim bukti? Kirim ulang</summary>
        <?php else: ?>
          <div class="howto"><h3>🏦 Cara Bayar Transfer</h3>
          <ol class="pstep">
            <li><b>Transfer sebesar <?= rupiah($tot) ?></b><span>Nominal harus pas sampai dua angka terakhir.</span></li>
            <li><b>Ke rekening berikut</b>
              <?php if (bank_ready()): ?>
              <div class="bank"><small>Bank</small><b><?= e(setting('bank_name')) ?></b>
                <small>No. Rekening</small><div class="copyrow"><b><?= e(setting('bank_no')) ?></b><button type="button" class="btn btn-outline btn-small" data-copy="<?= e(setting('bank_no')) ?>">📋 Salin</button></div>
                <small>Atas nama</small><b><?= e(setting('bank_owner')) ?></b></div>
              <?php else: ?>
              <div class="alertbox wait"><b>⚠️ Rekening belum diisi</b><span>Admin belum mengisi nomor rekening toko.
                <?php if (is_admin()): ?><a href="<?= BASE ?>/admin/pembayaran.php"><u>Isi sekarang</u></a>.<?php elseif ($waToko): ?><a href="<?= e($waToko) ?>" target="_blank" rel="noopener"><u>Hubungi toko via WhatsApp</u></a> untuk meminta nomor rekening.<?php else: ?>Silakan hubungi toko untuk meminta nomor rekening.<?php endif; ?></span></div>
              <?php endif; ?></li>
            <li><b>Unggah bukti transfer lalu tekan “Saya Sudah Transfer”</b><span>Foto atau screenshot bukti, JPG/PNG maksimal 2 MB.</span></li>
          </ol></div>
          <?php if (setting('note') !== ''): ?><div class="alertbox wait"><span><?= nl2br(e(setting('note'))) ?></span></div><?php endif; ?>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="form">
          <label class="up">📎 Foto bukti transfer<input type="file" name="proof" id="proofFile" accept="image/*" required></label>
          <img id="proofPreview" class="proofimg" alt="Pratinjau bukti" hidden>
          <button class="btn btn-primary full"><?= $tunggu ? 'Kirim Ulang Bukti' : '✅ Saya Sudah Transfer' ?></button>
        </form>
        <?php if ($tunggu): ?></details><?php endif; ?>
      <?php endif; ?>
    </div>

    <aside class="summary">
      <h3>Pesananmu</h3>
      <?php foreach ($items as $i): ?><div class="srow"><span><?= (int)$i['qty'] ?>× <?= e($i['name']) ?></span><b><?= rupiah($i['qty'] * $i['price']) ?></b></div><?php endforeach; ?>
      <?php if ($o['pay_code']): ?><div class="srow"><span>Kode unik</span><b><?= rupiah($o['pay_code']) ?></b></div><?php endif; ?>
      <div class="srow total"><span>Total</span><b><?= rupiah($tot) ?></b></div>
      <a class="btn btn-primary full" href="<?= BASE ?>/index.php?page=struk&id=<?= $id ?>">🧾 Lihat Struk Pembayaran</a>
      <a class="btn btn-outline full" href="<?= BASE ?>/index.php?page=pesanan">Pesanan Saya</a>
    </aside>
  </div>
</section>
