<?php
if (!is_logged()) { flash('Silakan masuk dulu.', 'err'); redirect(BASE . '/auth/login.php'); }
$o = get_order((int)($_GET['id'] ?? 0));
if (!$o) { flash('Struk tidak ditemukan.', 'err'); redirect(BASE . '/index.php?page=pesanan'); }
$it = $db->prepare("SELECT * FROM order_items WHERE order_id=?"); $it->execute([$o['id']]); $items = $it->fetchAll();
$tot = pay_total($o); $cash = (int)$o['cash_given']; $kembali = $cash > $tot ? $cash - $tot : 0;
$tunai = $o['payment_method'] === 'Tunai';
$batal = $o['status'] === 'Batal'; $lunas = $o['payment_status'] === 'Lunas'; $tunggu = $o['payment_status'] === 'Menunggu Verifikasi';
$antar = $o['service'] === 'Antar';

// Banner + cap status (supaya jelas sekali statusnya)
if ($batal) { $cls = 'batal'; $stamp = 'DIBATALKAN'; $ic = '❌'; $ttl = 'Pesanan Dibatalkan'; $sub = 'Pesanan ini dibatalkan, tidak ada tagihan.'; }
elseif ($lunas) { $cls = 'lunas'; $stamp = 'LUNAS'; $ic = '✅'; $ttl = 'Pembayaran Lunas'; $sub = 'Dibayar' . ($o['paid_at'] ? ' pada ' . wib($o['paid_at']) . ' WIB' : '') . '. Terima kasih!'; }
elseif ($tunggu) { $cls = 'tunggu'; $stamp = 'MENUNGGU CEK'; $ic = '⏳'; $ttl = 'Menunggu Verifikasi Admin'; $sub = 'Bukti transfer sudah dikirim. Struk berubah LUNAS setelah admin mengecek.'; }
elseif ($tunai) { $cls = 'belum'; $stamp = 'BELUM BAYAR'; $ic = '💵'; $ttl = 'Belum Dibayar (Tunai)'; $sub = 'Bayar ' . rupiah($tot) . ' ke kasir saat pesanan ' . ($antar ? 'diantar' : 'diambil') . '.'; }
else { $cls = 'belum'; $stamp = 'BELUM BAYAR'; $ic = '🏦'; $ttl = 'Belum Dibayar (Transfer)'; $sub = 'Transfer ' . rupiah($tot) . ' lalu unggah bukti di halaman pembayaran.'; }

$wa = wa_struk($o, $items);
?>
<section class="block">
  <div class="strukwrap">
    <div class="sbanner noprint <?= $cls ?>"><span class="bi"><?= $ic ?></span><div><b><?= e($ttl) ?></b><small><?= e($sub) ?></small></div></div>

    <div class="struk" id="strukCard">
      <div class="sh"><img src="<?= BASE ?>/assets/images/logo.png" alt="">
        <h3>Salad IPK</h3><small>Indeks Porsi Kenyang</small>
        <?php if (setting('toko_alamat') !== ''): ?><br><small><?= e(setting('toko_alamat')) ?></small><?php endif; ?>
        <?php if (setting('toko_hp') !== ''): ?><br><small>Telp/WA: <?= e(setting('toko_hp')) ?></small><?php endif; ?></div>
      <div class="stitle">STRUK PEMBAYARAN</div>

      <div class="sr"><span>No. Pesanan</span><b><?= e(invoice_no($o)) ?></b></div>
      <div class="sr"><span>Tanggal</span><span><?= e(wib($o['created_at'])) ?> WIB</span></div>
      <div class="sr"><span>Pemesan</span><span><?= e($o['name']) ?></span></div>
      <div class="sr"><span>Layanan</span><span><?= e($o['service']) ?></span></div>
      <?php if ($antar && $o['address'] !== ''): ?><div class="sr"><span>Alamat</span><span class="ra"><?= e($o['address']) ?></span></div><?php endif; ?>

      <div class="sline"></div>
      <div class="shead2">DETAIL PESANAN</div>
      <?php foreach ($items as $i): ?>
        <div class="sitem"><div><?= e($i['name']) ?></div>
          <div class="sr"><span><?= (int)$i['qty'] ?> × <?= rupiah($i['price']) ?></span><b><?= rupiah($i['qty'] * $i['price']) ?></b></div></div>
      <?php endforeach; ?>

      <div class="sline"></div>
      <?php if ($o['pay_code']): ?><div class="sr"><span>Subtotal</span><span><?= rupiah($o['total']) ?></span></div>
      <div class="sr"><span>Kode unik transfer</span><span><?= rupiah($o['pay_code']) ?></span></div><?php endif; ?>
      <div class="sr big"><span>TOTAL BAYAR</span><span><?= rupiah($tot) ?></span></div>

      <div class="sr"><span>Bayar</span><b><?= e($o['payment_method']) ?> · <?= e($o['payment_status']) ?></b></div>
      <?php if ($lunas && $tunai && $cash > 0): ?>
        <div class="sr"><span>Uang diterima</span><span><?= rupiah($cash) ?></span></div>
        <div class="sr"><span>Kembalian</span><b><?= rupiah($kembali) ?></b></div>
      <?php endif; ?>

      <?php if (!$tunai && !$lunas && !$batal && bank_ready()): ?>
        <div class="sbank"><b>Transfer ke:</b><span><?= e(setting('bank_name')) ?> · <?= e(setting('bank_no')) ?></span><span>a.n. <?= e(setting('bank_owner')) ?></span></div>
      <?php endif; ?>

      <div class="sstamp <?= $cls ?>"><?= $stamp ?></div>
      <div class="sline dbl"></div>
      <div class="sthx">Terima kasih sudah memesan!<br>Fresh Your Day, Boost Your Mood!</div>
    </div>

    <div class="sact noprint">
      <button type="button" class="btn btn-primary" data-print>🖨 Cetak / Simpan PDF</button>
      <a class="btn btn-outline" id="shareWA" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode($wa) ?>" data-file="Struk-<?= e(invoice_no($o)) ?>.png" data-text="<?= e('Struk pembayaran Salad IPK ' . invoice_no($o)) ?>" data-wa="https://wa.me/?text=<?= rawurlencode('Struk pembayaran Salad IPK ' . invoice_no($o) . ' (gambar struk terlampir)') ?>">📲 Bagikan WhatsApp (gambar putih)</a>
      <?php if (!$lunas && !$batal && !is_admin()): ?><a class="btn btn-yellow" href="<?= BASE ?>/index.php?page=bayar&id=<?= (int)$o['id'] ?>">💳 Ke Halaman Bayar</a><?php endif; ?>
      <a class="btn btn-outline" href="<?= BASE . (is_admin() ? '/admin/orders.php#o' . (int)$o['id'] : '/index.php?page=pesanan') ?>">← Kembali</a>
    </div>
  </div>
</section>
