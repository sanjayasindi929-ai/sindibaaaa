<?php $hp = setting('toko_hp'); $wa = $hp !== '' ? wa_link($hp) : ''; ?>
<section class="block">
  <h2>Contact</h2>
  <p class="lead">Ada pertanyaan atau mau pesan dalam jumlah banyak? Hubungi kami langsung lewat WhatsApp.</p>
  <div class="panel" style="max-width:520px;display:grid;gap:14px">
    <?php if ($wa): ?>
      <p>📞 <b><?= e($hp) ?></b></p>
      <a class="btn btn-primary" target="_blank" rel="noopener" href="<?= e($wa) ?>?text=<?= rawurlencode('Halo Salad IPK, saya mau tanya...') ?>">💬 Chat WhatsApp</a>
    <?php else: ?>
      <p>Nomor WhatsApp toko belum diisi.</p>
    <?php endif; ?>
    <?php if (setting('toko_alamat') !== ''): ?><p>📍 <?= e(setting('toko_alamat')) ?></p><?php endif; ?>
    <?php if (is_admin()): ?><small>Admin: isi nomor WhatsApp dan alamat di <a href="<?= BASE ?>/admin/pembayaran.php"><u>Admin &gt; Pembayaran</u></a>.</small><?php endif; ?>
  </div>
</section>
