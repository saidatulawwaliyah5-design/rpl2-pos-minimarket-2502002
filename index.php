<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$keyword = trim($_GET['cari'] ?? '');
$jenisFilter = (int)($_GET['jenis'] ?? 0);

$kategoriList = $pdo->query("
    SELECT j.id_jenis, j.nama_jenis, COUNT(b.id_barang) AS jumlah
    FROM jenis j LEFT JOIN barang b ON b.id_jenis = j.id_jenis AND b.status = 'aktif'
    GROUP BY j.id_jenis
    ORDER BY jumlah DESC
")->fetchAll();

$sql = "SELECT b.*, j.nama_jenis, p.diskon_persen, p.nama_promo
        FROM barang b
        LEFT JOIN jenis j ON b.id_jenis = j.id_jenis
        LEFT JOIN promo p ON p.id_barang = b.id_barang
        WHERE b.status = 'aktif'";
$params = [];
if ($keyword !== '') {
    $sql .= " AND b.nama_barang LIKE ?";
    $params[] = "%$keyword%";
}
if ($jenisFilter > 0) {
    $sql .= " AND b.id_jenis = ?";
    $params[] = $jenisFilter;
}
$sql .= " ORDER BY b.nama_barang ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produk = $stmt->fetchAll();

$terlaris = $pdo->query("
    SELECT b.id_barang
    FROM detail_penjualan dp
    JOIN barang b ON b.id_barang = dp.id_barang AND b.status = 'aktif'
    GROUP BY dp.id_barang
    ORDER BY SUM(dp.qty) DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_COLUMN);

if (count($terlaris) < 5) {
    $exclude = $terlaris ?: [0];
    $in = implode(',', array_fill(0, count($exclude), '?'));
    $stmt = $pdo->prepare("SELECT id_barang FROM barang WHERE status = 'aktif' AND id_barang NOT IN ($in) ORDER BY nama_barang ASC LIMIT " . (5 - count($exclude)));
    $stmt->execute($exclude);
    $terlaris = array_merge($terlaris, $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$produkTerlaris = [];
if (!empty($terlaris)) {
    $in = implode(',', array_fill(0, count($terlaris), '?'));
    $stmt = $pdo->prepare("
        SELECT b.*, j.nama_jenis, p.diskon_persen, p.nama_promo
        FROM barang b
        LEFT JOIN jenis j ON b.id_jenis = j.id_jenis
        LEFT JOIN promo p ON p.id_barang = b.id_barang
        WHERE b.id_barang IN ($in)
    ");
    $stmt->execute($terlaris);
    $rows = $stmt->fetchAll();
    $byId = [];
    foreach ($rows as $r) { $byId[$r['id_barang']] = $r; }
    foreach ($terlaris as $tid) { if (isset($byId[$tid])) $produkTerlaris[] = $byId[$tid]; }
}

if ($keyword === '' && $jenisFilter === 0 && !empty($produkTerlaris)) {
    $produkPilihanIds = array_fill_keys(
        array_map('strval', array_column($produkTerlaris, 'id_barang')),
        true
    );
    $produk = array_values(array_filter(
        $produk,
        static fn(array $item): bool => !isset($produkPilihanIds[(string)$item['id_barang']])
    ));
}

function hargaFinal(array $p): float {
    $h = (float)$p['harga_jual'];
    if (!empty($p['diskon_persen'])) {
        $h -= $h * $p['diskon_persen'] / 100;
    }
    return $h;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>LIAÉ MART — Everyday Essentials, Elevated.</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/store.css">
</head>
<body class="store-body">

<div class="store-announcement">
  <span class="store-announcement-dot"></span>
  <span>Lengkapi harimu dengan pilihan terbaik dari LIAÉ MART.</span>
</div>

<nav class="store-nav">
  <a href="index.php" class="store-logo">
    <img class="store-logo-mark" src="assets/images/liae-mart-mark.svg" alt="">
    <div>LIAÉ MART<small>Everyday Essentials, Elevated.</small></div>
  </a>
  <form method="get" class="store-search">
    <input type="text" name="cari" placeholder="Cari kebutuhanmu..." value="<?= e($keyword) ?>" aria-label="Cari produk">
    <button type="submit" aria-label="Cari produk"><?= ikonKecil('search', 18, '#ffffff') ?></button>
  </form>
  <div class="store-nav-right">
    <a class="plain" href="#kategori">Kategori</a>
    <a class="plain" href="#promo">Promo</a>
    <?php if (isLoggedIn()): ?>
      <a class="store-login-btn" href="<?= currentRole() === 'admin' ? 'admin/dashboard.php' : 'kasir/pos.php' ?>">Dashboard &rarr;</a>
    <?php else: ?>
      <a class="store-login-btn" href="login.php">Login Admin/Kasir</a>
    <?php endif; ?>
  </div>
</nav>

<main class="store-shell">
  <section class="store-hero">
    <div class="store-hero-copy">
      <span class="store-eyebrow"><span></span> LIAÉ MART · EVERYDAY ESSENTIALS</span>
      <h1>Kebutuhan harian,<br><em>terasa istimewa.</em></h1>
      <p>Dari dapur sampai perawatan diri, temukan pilihan esensial untuk menemani keseharianmu—praktis, nyaman, dan terpercaya.</p>
      <div class="store-hero-actions">
        <a class="cta" href="#produk">Jelajahi Produk <span aria-hidden="true">&rarr;</span></a>
        <a class="store-text-link" href="#kategori">Lihat kategori <span aria-hidden="true">&darr;</span></a>
      </div>
      <div class="store-hero-notes">
        <span><?= ikonKecil('store', 15, '#5E735F') ?> Pilihan kebutuhan sehari-hari</span>
        <span><?= ikonKecil('tag', 15, '#AA8650') ?> Harga &amp; promo transparan</span>
      </div>
    </div>

    <div class="store-hero-art" aria-hidden="true">
      <div class="store-art-sun"></div>
      <div class="store-art-orbit store-art-orbit-one"></div>
      <div class="store-art-orbit store-art-orbit-two"></div>
      <div class="store-hero-basket"><?= ilustrasiHeroKeranjang() ?></div>
      <div class="store-floating-card store-floating-card-top">
        <span class="store-floating-icon"><?= ikonKecil('star', 17, '#AA8650') ?></span>
        <span><strong>Daily essentials</strong><small>Yang kamu butuhkan, dekat</small></span>
      </div>
      <div class="store-floating-card store-floating-card-bottom">
        <span class="store-floating-stars">★★★★★</span>
        <strong>Nyaman untuk setiap hari</strong>
      </div>
    </div>
  </section>

  <section class="store-categories" id="kategori">
    <div class="store-section-intro">
      <div>
        <span class="store-kicker">JELAJAHI KEBUTUHAN</span>
        <h2>Mulai dari kategori favoritmu</h2>
      </div>
      <?php if ($jenisFilter > 0): ?>
        <a class="store-clear-filter" href="index.php">Hapus filter <span aria-hidden="true">&times;</span></a>
      <?php endif; ?>
    </div>
    <div class="store-cat-row">
      <?php foreach ($kategoriList as $k): ?>
        <a class="store-cat-pill <?= $jenisFilter === (int)$k['id_jenis'] ? 'active' : '' ?>" href="?jenis=<?= (int)$k['id_jenis'] ?>">
          <div class="em-circle" style="background:<?= kategoriWarna($k['nama_jenis']) ?>;"><?= illustrasiKategori($k['nama_jenis'], 38) ?></div>
          <div>
            <strong><?= e($k['nama_jenis']) ?></strong>
            <span><?= (int)$k['jumlah'] ?> Produk</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

    <?php if (!empty($produkTerlaris) && $keyword === '' && $jenisFilter === 0): ?>
    <section class="store-product-section">
      <div class="store-section-head">
        <div>
          <span class="store-kicker">PILIHAN LIAÉ</span>
          <h2>Favorit untuk hari ini</h2>
        </div>
        <a href="#produk">Jelajahi lainnya <span aria-hidden="true">&rarr;</span></a>
      </div>
      <div class="store-product-grid">
      <?php foreach ($produkTerlaris as $p): ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="store-product-section store-catalog-section" id="produk">
      <div class="store-section-head">
        <div>
          <span class="store-kicker"><?= $keyword !== '' ? 'HASIL PENCARIAN' : 'DARI TOKO KAMI' ?></span>
          <h2><?= $jenisFilter > 0 ? e($kategoriList[array_search($jenisFilter, array_column($kategoriList, 'id_jenis'))]['nama_jenis'] ?? 'Produk') : ($keyword !== '' ? 'Produk yang cocok' : 'Lebih banyak pilihan') ?></h2>
        </div>
        <span class="store-result-count"><?= count($produk) ?> produk</span>
      </div>
      <div class="store-product-grid">
      <?php if (empty($produk)): ?>
        <div class="store-empty-state">
          <span><?= ikonKecil('search', 24, '#78947A') ?></span>
          <strong>Belum ada produk yang cocok</strong>
          <p>Coba kata kunci lain atau lihat semua pilihan.</p>
          <a href="index.php">Lihat semua produk</a>
        </div>
      <?php endif; ?>
      <?php foreach ($produk as $p): ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
      </div>
    </section>

    <section class="store-banner" id="promo">
      <div class="store-banner-copy">
        <span class="store-banner-kicker">A LITTLE SOMETHING EXTRA</span>
        <h2>Belanja nyaman,<br><em>bonusnya menyenangkan.</em></h2>
        <p>Temukan promo produk pilihan dan kumpulkan poin setiap kali berbelanja.</p>
        <a class="store-banner-btn" href="#produk">Temukan pilihanmu <span aria-hidden="true">&rarr;</span></a>
      </div>
      <div class="store-banner-art" aria-hidden="true">
        <div class="store-banner-circle"><?= ikonKecil('gift', 58, '#FFFDF8') ?></div>
        <span class="store-banner-spark store-banner-spark-one">✦</span>
        <span class="store-banner-spark store-banner-spark-two">✧</span>
        <span class="store-banner-spark store-banner-spark-three">✦</span>
      </div>
    </section>

    <section class="store-features" aria-label="Keunggulan LIAÉ MART">
      <div class="store-feature">
        <div class="store-feature-icon"><?= ikonKecil('store', 21, '#5E735F') ?></div>
        <div><strong>Praktis untuk harian</strong><span>Beragam kebutuhan dalam satu tempat</span></div>
      </div>
      <div class="store-feature">
        <div class="store-feature-icon"><?= ikonKecil('tag', 21, '#AA8650') ?></div>
        <div><strong>Harga transparan</strong><span>Informasi harga dan promo yang jelas</span></div>
      </div>
      <div class="store-feature">
        <div class="store-feature-icon"><?= ikonKecil('lock', 21, '#5E735F') ?></div>
        <div><strong>Terpercaya</strong><span>Belanja dengan rasa nyaman</span></div>
      </div>
    </section>

  <footer class="store-footer">
    <a href="index.php" class="store-footer-brand">LIAÉ MART</a>
    <span>Everyday Essentials, Elevated.</span>
    <span>&copy; <?= date('Y') ?> LIAÉ MART</span>
  </footer>
</main>

</body>
</html>
