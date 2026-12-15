<?php
require __DIR__ . '/../config/database.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id === (int)$_SESSION['user']['id']) flash('Tidak bisa mengubah akunmu sendiri.', 'err');
  elseif (($_POST['action'] ?? '') === 'role') {
    $db->prepare("UPDATE users SET role=CASE role WHEN 'admin' THEN 'user' ELSE 'admin' END WHERE id=?")->execute([$id]); flash('Peran diubah.');
  } elseif (($_POST['action'] ?? '') === 'delete') {
    $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]); flash('Pengguna dihapus.');
  }
  redirect(BASE . '/admin/users.php#akun');
}

// ---- Kelompokkan pesanan per NAMA PEMESAN (huruf besar/kecil dianggap sama) ----
$low = function ($s) { $s = trim((string)$s); return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s); };
$ini = function ($s) { return function_exists('mb_substr') ? mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($s, 0, 1)); };
$all = $db->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll();
$users = $db->query("SELECT * FROM users ORDER BY id")->fetchAll();
$groups = [];
foreach ($all as $o) {
  $k = $low($o['name']);
  if (!isset($groups[$k])) $groups[$k] = ['name' => $o['name'], 'phones' => [], 'orders' => [], 'email' => ''];
  $groups[$k]['orders'][] = $o;
  if ($o['phone'] !== '' && !in_array($o['phone'], $groups[$k]['phones'], true)) $groups[$k]['phones'][] = $o['phone'];
}
foreach ($users as $u) if ($u['role'] === 'user') {   // akun pembeli yang belum pernah memesan ikut tampil
  $k = $low($u['name']);
  if (!isset($groups[$k])) $groups[$k] = ['name' => $u['name'], 'phones' => [], 'orders' => [], 'email' => $u['email']];
  elseif ($groups[$k]['email'] === '') $groups[$k]['email'] = $u['email'];
}
uasort($groups, function ($a, $b) {
  $c = count($b['orders']) <=> count($a['orders']); if ($c) return $c;
  return strcmp($b['orders'] ? $b['orders'][0]['created_at'] : '', $a['orders'] ? $a['orders'][0]['created_at'] : '');
});
$pernah = 0; foreach ($groups as $g) if ($g['orders']) $pernah++;
$its = $db->prepare("SELECT name,qty FROM order_items WHERE order_id=?");
$pal = ['#2e7d3a', '#d99a1c', '#2a5fa8', '#c0392b', '#7b4fa3', '#16897f'];
require __DIR__ . '/../includes/header.php';
?>
<section class="block">
  <div class="adminhead"><div><small>Semua nama yang pernah memesan</small><h2>👥 Pelanggan</h2></div></div>
  <?php admin_nav(); ?>

  <div class="stat-grid">
    <a class="stat b" href="#daftar"><span class="si">👥</span><b><?= count($groups) ?></b><small>Total pelanggan ›</small></a>
    <a class="stat g" href="#daftar"><span class="si">🛍️</span><b><?= $pernah ?></b><small>Sudah pernah memesan ›</small></a>
    <a class="stat y" href="orders.php"><span class="si">🧾</span><b><?= count($all) ?></b><small>Total pesanan ›</small></a>
  </div>

  <div class="sec-head" id="daftar"><h3>Daftar Pelanggan</h3><a href="#akun">Kelola akun ↓</a></div>
  <div class="searchbox"><span>🔎</span><input id="custSearch" placeholder="Cari nama atau nomor HP pelanggan…" autocomplete="off"></div>

  <?php if (!$groups): ?><div class="empty"><span>🫥</span><h3>Belum ada pelanggan</h3><p>Nama pemesan akan muncul di sini.</p></div><?php endif; ?>
  <div class="custlist">
  <?php $n = 0; foreach ($groups as $g): $n++;
    $os = $g['orders']; $spent = 0; foreach ($os as $o) if ($o['status'] !== 'Batal') $spent += pay_total($o);
    $wa = $g['phones'] ? wa_link($g['phones'][0]) : ''; $col = $pal[($n - 1) % count($pal)]; ?>
    <details class="cust" data-s="<?= e($low($g['name']) . ' ' . implode(' ', $g['phones'])) ?>">
      <summary>
        <span class="cno"><?= $n ?></span>
        <span class="cav" style="background:<?= $col ?>"><?= e($ini($g['name'])) ?></span>
        <span class="cmain"><b><?= e($g['name']) ?></b><small><?= $g['phones'] ? '📞 ' . e(implode(', ', $g['phones'])) : ($g['email'] !== '' ? '✉️ ' . e($g['email']) : 'Belum ada nomor HP') ?></small></span>
        <span class="cstat"><b><?= count($os) ?></b><small>pesanan</small></span>
        <span class="cstat"><b><?= rupiah($spent) ?></b><small>total belanja</small></span>
        <span class="cstat cdt"><b><?= $os ? e(wib($os[0]['created_at'], 'd/m/Y')) : '-' ?></b><small>terakhir</small></span>
        <span class="cchev">▾</span>
      </summary>
      <div class="cbody">
        <div class="btnrow">
          <?php if ($wa): ?><a class="btn btn-ok btn-small" target="_blank" rel="noopener" href="<?= e($wa) ?>">💬 Chat WhatsApp</a><?php endif; ?>
          <?php if ($os): ?><a class="btn btn-outline btn-small" href="orders.php#o<?= (int)$os[0]['id'] ?>">Pesanan terakhir →</a><?php endif; ?>
        </div>
        <?php if (!$os): ?><p class="hint">Sudah punya akun tapi belum pernah memesan.</p><?php endif; ?>
        <div class="ulist">
          <?php foreach ($os as $o): $its->execute([$o['id']]);
            $txt = implode(', ', array_map(function ($i) { return $i['qty'] . '× ' . $i['name']; }, $its->fetchAll())); ?>
          <a class="ucard" href="orders.php#o<?= (int)$o['id'] ?>">
            <span class="uc-top"><b>#<?= (int)$o['id'] ?></b><small><?= e(wib($o['created_at'], 'd/m/Y H:i')) ?> WIB</small><strong><?= rupiah(pay_total($o)) ?></strong></span>
            <span class="uc-items"><?= e($txt) ?></span>
            <span class="uc-badges"><?= status_badge($o['status']) ?> <?= pay_badge($o['payment_status']) ?> <small><?= e(pay_method_name($o['payment_method'])) ?> · <?= e($o['service']) ?></small></span>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </details>
  <?php endforeach; ?>
  </div>
  <div class="empty hide" id="custNone" style="padding:24px"><h3>Nama tidak ditemukan</h3></div>

  <div class="sec-head" id="akun" style="margin-top:34px"><h3>Akun Terdaftar</h3><a href="#daftar">↑ Daftar pelanggan</a></div>
  <div class="table-wrap"><table>
    <tr><th>Nama Akun</th><th>Email</th><th>Peran</th><th>Aksi</th></tr>
    <?php foreach ($users as $u): ?>
    <tr>
      <td><b><?= e($u['name']) ?></b></td><td><?= e($u['email']) ?></td><td><span class="bd <?= $u['role'] === 'admin' ? 'diproses' : 'selesai' ?>"><?= e($u['role']) ?></span></td>
      <td class="acts">
        <form method="post" class="inline"><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-outline btn-small">Ubah peran</button></form>
        <form method="post" class="inline"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-danger btn-small" data-confirm="Hapus pengguna ini?">Hapus</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
