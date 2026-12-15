<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Tampilkan error agar mudah diperbaiki (matikan baris ini saat website sudah online)
ini_set('display_errors', '1'); error_reporting(E_ALL);

// BASE = alamat folder proyek, dihitung otomatis dari URL (contoh: /salad_ipk)
$d = dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php'));
if (preg_match('#/(admin|auth)$#', $d)) $d = dirname($d);
$d = rtrim($d, '/\\.');
define('BASE', $d);

// Database SQLite: otomatis dibuat, tanpa perlu setting MySQL
function tampil_masalah($judul, $isi) {
  http_response_code(500);
  die('<div style="font-family:Segoe UI,sans-serif;max-width:600px;margin:60px auto;padding:26px;border-radius:18px;background:#fff3cd;color:#5c4400;line-height:1.7"><h2>' . $judul . '</h2>' . $isi . '</div>');
}
if (!extension_loaded('pdo_sqlite')) {
  tampil_masalah('Ekstensi SQLite belum aktif', '<p>Buka <code>php.ini</code> (di XAMPP: <code>D:\\XAMPP\\php\\php.ini</code>), hapus tanda <code>;</code> di depan <code>extension=pdo_sqlite</code> dan <code>extension=sqlite3</code>, simpan, lalu <b>Stop</b> dan <b>Start</b> ulang Apache.</p>');
}
try {
  $db = new PDO('sqlite:' . dirname(__DIR__) . '/salad_ipk.sqlite');
} catch (Throwable $ex) {
  tampil_masalah('Database tidak bisa dibuka', '<p>Pastikan folder proyek tidak read-only dan bisa ditulis.</p><small>' . htmlspecialchars($ex->getMessage()) . '</small>');
}
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$db->exec("CREATE TABLE IF NOT EXISTS users(
  id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT UNIQUE, password TEXT, role TEXT DEFAULT 'user');
CREATE TABLE IF NOT EXISTS products(
  id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, emoji TEXT, description TEXT, price INTEGER, active INTEGER DEFAULT 1);
CREATE TABLE IF NOT EXISTS orders(
  id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, name TEXT, phone TEXT, address TEXT,
  service TEXT, total INTEGER, status TEXT DEFAULT 'Baru', created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS order_items(
  id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, name TEXT, price INTEGER, qty INTEGER);
CREATE TABLE IF NOT EXISTS messages(
  id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT, message TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP);");

if (!$db->query("SELECT COUNT(*) FROM products")->fetchColumn()) {
  $s = $db->prepare("INSERT INTO products(name,emoji,description,price) VALUES(?,?,?,?)");
  foreach ([
    ['Salad Original','🍓','Campuran buah segar dengan saus yoghurt.',10000],
    ['Salad Keju','🧀','Buah segar dengan taburan keju parut gurih.',10000],
    ['Salad Cokelat','🍫','Buah segar dengan taburan cokelat meses yang manis.',10000],
    ['Salad Mix','🥗','Campuran buah segar dengan topping keju, cokelat, dan buah pilihan.',10000],
  ] as $p) $s->execute($p);
}
// Migrasi: kolom gambar + pembaruan menu (hanya sekali, lewat PRAGMA user_version)
$cols = array_column($db->query("PRAGMA table_info(products)")->fetchAll(), 'name');
if (!in_array('image', $cols)) $db->exec("ALTER TABLE products ADD COLUMN image TEXT");
if ((int)$db->query("PRAGMA user_version")->fetchColumn() < 3) {
  $db->exec("UPDATE products SET name='Salad Cokelat', description='Buah segar dengan taburan cokelat meses yang manis.' WHERE name='Salad Coklat'");
  $db->exec("UPDATE products SET name='Salad Mix', emoji='🥗', description='Campuran buah segar dengan topping keju, cokelat, dan buah pilihan.' WHERE name='Salad Mangga'");
  $u = $db->prepare("UPDATE products SET image=? WHERE name=?");
  foreach (['Salad Original'=>'salad-original.jpg','Salad Mix'=>'salad-mix.jpg','Salad Keju'=>'salad-keju.jpg','Salad Cokelat'=>'salad-cokelat.jpg'] as $n => $img) $u->execute([$img, $n]);
  $db->exec("PRAGMA user_version = 3");
}

date_default_timezone_set('Asia/Jakarta');
// Migrasi pembayaran: kolom baru di orders + tabel pengaturan (otomatis, data lama aman)
$oc = array_column($db->query("PRAGMA table_info(orders)")->fetchAll(), 'name');
foreach (['payment_method'=>"TEXT DEFAULT 'Tunai'",'payment_status'=>"TEXT DEFAULT 'Belum Bayar'",'paid_at'=>'TEXT','pay_code'=>'INTEGER DEFAULT 0','proof'=>'TEXT','cash_given'=>'INTEGER DEFAULT 0'] as $c => $def)
  if (!in_array($c, $oc)) $db->exec("ALTER TABLE orders ADD COLUMN $c $def");
$db->exec("CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT)");
$ss = $db->prepare("INSERT OR IGNORE INTO settings(k,v) VALUES(?,?)");
foreach (['bank_name'=>'Nama Bank','bank_no'=>'1234567890','bank_owner'=>'Salad IPK','ew_name'=>'DANA','ew_no'=>'08xxxxxxxxxx','ew_owner'=>'Salad IPK','toko_alamat'=>'','toko_hp'=>'082288878181','note'=>''] as $k => $v) $ss->execute([$k, $v]);

if (!$db->query("SELECT COUNT(*) FROM users")->fetchColumn()) {
  $db->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'admin')")
     ->execute(['Admin', 'admin@saladipk.com', password_hash('admin123', PASSWORD_DEFAULT)]);
}

// Migrasi v4 (sekali saja): nomor WhatsApp toko + akun pembeli contoh yang langsung bisa dipakai
if ((int)$db->query("PRAGMA user_version")->fetchColumn() < 4) {
  $db->prepare("INSERT OR REPLACE INTO settings(k,v) VALUES('toko_hp',?)")->execute(['082288878181']);
  $db->prepare("INSERT OR IGNORE INTO users(name,email,password,role) VALUES(?,?,?,'user')")
     ->execute(['Pembeli Salad', 'user@saladipk.com', password_hash('user123', PASSWORD_DEFAULT)]);
  $db->exec("PRAGMA user_version = 4");
}

// ---------- Fungsi bantu ----------
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp' . number_format((int)$n, 0, ',', '.'); }
function redirect($url) { header('Location: ' . $url); exit; }
function flash($msg = null, $type = 'ok') {
  if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return; }
  $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function is_logged() { return !empty($_SESSION['user']); }
function is_admin() { return is_logged() && $_SESSION['user']['role'] === 'admin'; }
function require_admin() {
  if (!is_admin()) { flash('Halaman khusus admin. Silakan masuk sebagai admin.', 'err'); redirect(BASE . '/auth/login.php'); }
}
function cart_count() { return array_sum($_SESSION['cart'] ?? []); }
function admin_nav() {
  $p = BASE . '/admin/'; $cur = basename($_SERVER['SCRIPT_NAME']);
  $m = ['index.php'=>'Dashboard','orders.php'=>'Pesanan','products.php'=>'Produk','users.php'=>'Pelanggan','pembayaran.php'=>'Pembayaran'];
  echo '<div class="subnav">';
  foreach ($m as $f => $t) echo '<a class="'.($cur === $f ? 'on' : '').'" href="'.$p.$f.'">'.$t.'</a>';
  echo '</div>';
}
function status_text($s) { $m = ['Baru'=>'Baru Masuk','Diproses'=>'Sedang Diproses','Selesai'=>'Selesai','Batal'=>'Dibatalkan']; return $m[$s] ?? $s; }
function status_label($s) { $m = ['Baru'=>'🆕 Baru Masuk','Diproses'=>'👩‍🍳 Sedang Diproses','Selesai'=>'✅ Selesai','Batal'=>'❌ Dibatalkan']; return $m[$s] ?? $s; }
function status_badge($s) { return '<span class="bd '.strtolower($s).'">'.e(status_label($s)).'</span>'; }

// ---------- Pembayaran & struk ----------
function setting($k, $d = '') { global $db; $s = $db->prepare("SELECT v FROM settings WHERE k=?"); $s->execute([$k]); $v = $s->fetchColumn(); return ($v === false || $v === null) ? $d : $v; }
function pay_methods() { return ['Tunai'=>'💵 Tunai','Transfer Bank'=>'🏦 Transfer Bank']; }
function pay_method_name($m) { $a = ['Tunai'=>'💵 Tunai','Transfer Bank'=>'🏦 Transfer Bank','QRIS'=>'📱 QRIS','E-Wallet'=>'👛 E-Wallet']; return $a[$m] ?? $m; }
function pay_total($o) { return (int)$o['total'] + (int)($o['pay_code'] ?? 0); }
function wib($t, $f = 'd/m/Y H:i') { return date($f, strtotime($t . ' UTC')); }
function invoice_no($o) { return 'INV-' . wib($o['created_at'], 'Ymd') . '-' . str_pad($o['id'], 4, '0', STR_PAD_LEFT); }
function pay_label($s) { $m = ['Belum Bayar'=>'💰 Belum Bayar','Menunggu Verifikasi'=>'⏳ Menunggu Verifikasi','Lunas'=>'✅ Lunas']; return $m[$s] ?? $s; }
function pay_badge($s) { $m = ['Lunas'=>'lunas','Menunggu Verifikasi'=>'tunggu']; return '<span class="bd '.($m[$s] ?? 'belum').'">'.e(pay_label($s)).'</span>'; }
function get_order($id) { global $db; $s = $db->prepare("SELECT * FROM orders WHERE id=?"); $s->execute([$id]); $o = $s->fetch();
  return ($o && (is_admin() || (int)$o['user_id'] === (int)($_SESSION['user']['id'] ?? 0))) ? $o : null; }


// ---------- Status pesanan: pelacak, petunjuk, rekening, WhatsApp ----------
function tracker($o) {
  if ($o['status'] === 'Batal') return '<div class="cancelbar">❌ Pesanan ini dibatalkan</div>';
  $steps = ['Baru'=>['🆕','Pesanan Masuk'],'Diproses'=>['👩‍🍳','Sedang Diproses'],'Selesai'=>['🎉','Selesai']];
  $keys = array_keys($steps);
  $cur = $o['status'] === 'Selesai' ? 3 : (int)array_search($o['status'], $keys);
  $h = '<div class="tracker">';
  foreach ($keys as $i => $k) {
    $c = $i < $cur ? 'done' : ($i === $cur ? 'now' : '');
    $h .= '<div class="tstep '.$c.'"><i>'.($i < $cur ? '✓' : $steps[$k][0]).'</i><span>'.$steps[$k][1].'</span></div>';
  }
  return $h . '</div>';
}
function tracker_mini($o) {
  if ($o['status'] === 'Batal') return '<div class="tmini batal">Dibatalkan</div>';
  $steps = ['Baru' => 'Masuk', 'Diproses' => 'Diproses', 'Selesai' => 'Selesai'];
  $h = '<div class="tmini">';
  foreach ($steps as $k => $t) $h .= '<span class="' . ($o['status'] === $k ? 'now' : '') . '">' . $t . '</span>';
  return $h . '</div>';
}
function status_hint($o) {
  if ($o['status'] === 'Batal') return 'Pesanan ini dibatalkan.';
  if ($o['status'] === 'Selesai') return 'Pesanan sudah selesai. Selamat menikmati! 🥗';
  if ($o['status'] === 'Diproses') return 'Salad-mu sedang dibuat. Sebentar lagi siap ' . ($o['service'] === 'Antar' ? 'diantar.' : 'diambil.');
  return 'Pesanan sudah masuk dan menunggu diproses penjual.';
}
function bank_ready() { $n = setting('bank_name'); $no = setting('bank_no'); return $no !== '' && $no !== '1234567890' && $n !== '' && $n !== 'Nama Bank'; }
function wa_link($phone) {
  $n = preg_replace('/\D+/', '', (string)$phone);
  if ($n === '') return '';
  if (substr($n, 0, 1) === '0') $n = '62' . substr($n, 1);
  return 'https://wa.me/' . $n;
}

// ---------- Struk teks untuk WhatsApp (gaya kertas struk, lebar 32 karakter) ----------
function sw($t) { return function_exists('mb_strlen') ? mb_strlen($t, 'UTF-8') : strlen($t); }
function s_lr($l, $r, $w = 32) { return $l . str_repeat(' ', max(1, $w - sw($l) - sw($r))) . $r; }
function s_c($t, $w = 32) { return str_repeat(' ', max(0, (int)floor(($w - sw($t)) / 2))) . $t; }
function s_wrap($t, $w = 32) { return explode("\n", wordwrap($t, $w, "\n", true)); }
function wa_struk($o, $items) {
  $tot = pay_total($o); $cash = (int)$o['cash_given']; $tunai = $o['payment_method'] === 'Tunai';
  $lunas = $o['payment_status'] === 'Lunas'; $batal = $o['status'] === 'Batal';
  $ln = str_repeat('-', 32); $dbl = str_repeat('=', 32);
  $num = fn($n) => number_format((int)$n, 0, ',', '.');
  $L = [s_c('SALAD IPK'), s_c('Indeks Porsi Kenyang')];
  if (setting('toko_alamat') !== '') foreach (s_wrap(setting('toko_alamat')) as $x) $L[] = s_c($x);
  if (setting('toko_hp') !== '') $L[] = s_c('Telp/WA ' . setting('toko_hp'));
  $L[] = $dbl; $L[] = s_c('STRUK PEMBAYARAN'); $L[] = $dbl;
  $L[] = 'No   : ' . invoice_no($o);
  $L[] = 'Tgl  : ' . wib($o['created_at']);
  $L[] = 'Nama : ' . $o['name'];
  $L[] = 'Jenis: ' . ($o['service'] === 'Antar' ? 'Diantar' : 'Ambil di tempat');
  $L[] = $ln;
  foreach ($items as $i) {
    foreach (s_wrap($i['name']) as $x) $L[] = $x;
    $L[] = s_lr('  ' . (int)$i['qty'] . ' x ' . $num($i['price']), $num($i['qty'] * $i['price']));
  }
  $L[] = $ln;
  if ($o['pay_code']) { $L[] = s_lr('Subtotal', rupiah($o['total'])); $L[] = s_lr('Kode unik', rupiah($o['pay_code'])); }
  $L[] = s_lr('TOTAL', rupiah($tot));
  $L[] = $ln;
  $L[] = s_lr('Bayar', $o['payment_method']);
  if ($lunas && $tunai && $cash > 0) { $L[] = s_lr('Tunai', rupiah($cash)); $L[] = s_lr('Kembali', rupiah(max(0, $cash - $tot))); }
  $L[] = $dbl;
  $L[] = s_c($batal ? '** DIBATALKAN **' : ($lunas ? '*** LUNAS ***' : ($o['payment_status'] === 'Menunggu Verifikasi' ? '** MENUNGGU CEK **' : '** BELUM BAYAR **')));
  $L[] = s_c('Status: ' . status_text($o['status']));
  $L[] = $dbl;
  $L[] = s_c('Terima kasih sudah memesan!');
  $L[] = s_c('Fresh Your Day, Boost Your Mood!');
  return "```\n" . implode("\n", $L) . "\n```";
}

// Kartu produk bergaya aplikasi (dipakai di Home dan Product)
function product_card($p) {
  $img = basename((string)($p['image'] ?? ''));
  $has = $img !== '' && file_exists(dirname(__DIR__) . '/assets/images/' . $img); ?>
  <article class="pcard" data-name="<?= e(strtolower($p['name'])) ?>">
    <div class="pimg">
      <?php if ($has): ?><img src="<?= BASE ?>/assets/images/<?= e($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
      <?php else: ?><div class="pimg-emoji"><?= e($p['emoji']) ?></div><?php endif; ?>
      <span class="ptag">⭐ Fresh</span>
    </div>
    <div class="pbody">
      <h3><?= e($p['name']) ?></h3>
      <p><?= e($p['description']) ?></p>
      <div class="prow">
        <span class="pprice"><?= rupiah($p['price']) ?></span>
        <form method="post" action="<?= BASE ?>/index.php?page=cart" class="js-add">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="addbtn" aria-label="Tambah <?= e($p['name']) ?> ke keranjang">+</button>
        </form>
      </div>
    </div>
  </article>
<?php }
