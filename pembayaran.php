<?php
require __DIR__ . '/../config/database.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $s = $db->prepare("INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)");
  foreach (['bank_name', 'bank_no', 'bank_owner', 'toko_alamat', 'toko_hp', 'note'] as $k) $s->execute([$k, trim($_POST[$k] ?? '')]);
  flash('Pengaturan pembayaran disimpan.');
  redirect(BASE . '/admin/pembayaran.php');
}
$v = fn($k) => e(setting($k));
$ready = bank_ready();
require __DIR__ . '/../includes/header.php';
?>
<section class="block">
  <div class="adminhead"><div><small>Rekening &amp; info toko untuk pembeli</small><h2>💳 Pengaturan Pembayaran</h2></div></div>
  <?php admin_nav(); ?>
  <div class="alertbox <?= $ready ? 'ok' : 'wait' ?>" style="max-width:640px;margin-bottom:18px">
    <b><?= $ready ? '✅ Transfer Bank siap dipakai' : '⚠️ Rekening belum diisi' ?></b>
    <span><?= $ready ? 'Pembeli yang memilih Transfer Bank akan melihat rekening di bawah ini.' : 'Isi nama bank dan nomor rekening asli agar pembeli bisa transfer. Pembayaran Tunai sudah siap dipakai tanpa pengaturan.' ?></span>
  </div>
  <form method="post" class="form panel" style="max-width:640px">
    <h3>🏦 Rekening Transfer Bank</h3>
    <input name="bank_name" placeholder="Nama bank (contoh: BRI, BCA, Bank Nagari)" value="<?= $v('bank_name') ?>">
    <input name="bank_no" placeholder="Nomor rekening" inputmode="numeric" value="<?= $v('bank_no') ?>">
    <input name="bank_owner" placeholder="Atas nama" value="<?= $v('bank_owner') ?>">
    <h3>🏪 Info di Struk &amp; Halaman Bayar</h3>
    <input name="toko_alamat" placeholder="Alamat toko (tampil di struk)" value="<?= $v('toko_alamat') ?>">
    <input name="toko_hp" placeholder="No. WhatsApp toko (contoh: 08123456789)" value="<?= $v('toko_hp') ?>">
    <textarea name="note" rows="3" placeholder="Catatan untuk pembeli (opsional)"><?= $v('note') ?></textarea>
    <button class="btn btn-primary full">Simpan Pengaturan</button>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
