<?php
error_reporting(E_ALL); ini_set('display_errors', '1');
$rows = [
  ['Versi PHP (minimal 7.4)', PHP_VERSION, version_compare(PHP_VERSION, '7.4', '>=')],
  ['Ekstensi pdo_sqlite', extension_loaded('pdo_sqlite') ? 'aktif' : 'MATI', extension_loaded('pdo_sqlite')],
  ['Ekstensi sqlite3', extension_loaded('sqlite3') ? 'aktif' : 'MATI', extension_loaded('sqlite3')],
  ['Ekstensi mbstring', extension_loaded('mbstring') ? 'aktif' : 'MATI', extension_loaded('mbstring')],
  ['Folder proyek bisa ditulis', __DIR__, is_writable(__DIR__)],
  ['File config/database.php', file_exists(__DIR__ . '/config/database.php') ? 'ada' : 'TIDAK ADA', file_exists(__DIR__ . '/config/database.php')],
  ['File assets/css/style.css', file_exists(__DIR__ . '/assets/css/style.css') ? 'ada' : 'TIDAK ADA', file_exists(__DIR__ . '/assets/css/style.css')],
];
$err = '';
try { require __DIR__ . '/config/database.php'; $n = $db->query("SELECT COUNT(*) FROM products")->fetchColumn(); }
catch (Throwable $e) { $err = get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ' baris ' . $e->getLine() . ')'; }
$rows[] = ['Database terhubung', $err ?: "OK, $n produk", $err === ''];
?><!DOCTYPE html><meta charset="utf-8"><title>Cek Salad IPK</title>
<body style="font-family:Segoe UI,sans-serif;max-width:640px;margin:30px auto;padding:0 16px">
<h2>🔧 Pengecekan Salad IPK</h2>
<table cellpadding="10" style="border-collapse:collapse;width:100%">
<?php foreach ($rows as $r): ?>
<tr style="border-bottom:1px solid #ddd"><td><?= $r[2] ? '✅' : '❌' ?></td><td><?= htmlspecialchars($r[0]) ?></td><td><b><?= htmlspecialchars((string)$r[1]) ?></b></td></tr>
<?php endforeach; ?>
</table>
<?php if (defined('BASE')): ?><p>Alamat dasar terdeteksi: <b><?= BASE === '' ? '(root)' : htmlspecialchars(BASE) ?></b></p><?php endif; ?>
<p>Kalau ada tanda ❌, kirim screenshot halaman ini ke saya. Kalau semua ✅, buka <a href="index.php">halaman utama</a>.</p>
</body>
