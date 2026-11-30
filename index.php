<?php
require_once __DIR__ . "/product_catalog.php";

$products = getProductCatalog();
$mapLatitude = -7.5053225;
$mapLongitude = 110.2159814;

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pilih paket internet fiber optik dan wireless dengan kecepatan sesuai kebutuhan.">
    <title>GemilangSolution — Internet cepat untuk semua</title>
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin="">
    <link rel="stylesheet" href="assets/css/index-page.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php" aria-label="GemilangSolution, beranda">
            <img class="brand-logo" src="assets/images/gemilang-logo.svg" alt="">
            <span class="brand-name">Gemilang<span>Solution</span></span>
        </a>
        <nav class="nav" aria-label="Navigasi utama">
            <a href="#paket">Paket internet</a>
            <a href="#keunggulan">Keunggulan</a>
            <a class="nav-login" href="login.php">Login</a>
        </nav>
    </header>

    <main>
        <section class="hero" id="tentang">
            <div>
                <p class="eyebrow">Koneksi andal, setiap hari</p>
                <h1>Internet cepat untuk semua kebutuhanmu.</h1>
                <p class="hero-copy">Pilih paket fiber optik atau wireless dengan kecepatan yang pas untuk belajar, bekerja, streaming, dan bisnis.</p>
                <a class="primary-link" href="packages.php">Lihat paket internet <span aria-hidden="true">→</span></a>
            </div>
            <div class="hero-art" aria-hidden="true"></div>
            <img class="hero-image" src="assets/images/hero-fiber-network.png" alt="Modem fiber optik di tengah jaringan cahaya biru">
        </section>

        <section class="products" id="paket">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Paket pilihan</p>
                    <h2>Pilih kecepatanmu</h2>
                </div>
            </div>

            <div class="product-carousel-controls">
                <span>Geser untuk melihat paket lainnya</span>
                <div class="carousel-actions">
                    <a class="all-packages-link" href="packages.php">Lihat semua paket</a>
                    <div class="carousel-buttons">
                        <button class="carousel-button" id="previous-package" type="button" aria-label="Paket sebelumnya" aria-controls="product-grid" disabled>&lt;</button>
                        <button class="carousel-button" id="next-package" type="button" aria-label="Paket berikutnya" aria-controls="product-grid">&gt;</button>
                    </div>
                </div>
            </div>

            <div class="product-grid" id="product-grid" role="region" aria-label="Daftar paket internet; geser ke samping untuk melihat paket lain" tabindex="0">
                <?php foreach ($products as $product): ?>
                    <?php
                    $type = (string) $product["type"];
                    $typeClass = stripos($type, "wireless") !== false ? "wireless" : (stripos($type, "enterprise") !== false ? "enterprise" : "fiber");
                    $speed = (int) $product["speed"];
                    $speedQualifier = stripos($type, "wireless") !== false ? "up to " : "";
                    $deviceCount = (int) round($speed / 8);
                    ?>
                    <a class="product-card" href="order.php?product=<?php echo (int) $product["id"]; ?>" aria-label="Pesan paket <?php echo e($product["name"]); ?>">
                        <div class="product-art <?php echo e($typeClass); ?>">
                            <span class="product-type"><?php echo e($type); ?></span>
                            <div class="product-object" aria-hidden="true">
                                <span><?php echo number_format($speed, 0, ",", "."); ?></span>
                                <small>Mbps</small>
                            </div>
                            <div class="device-orbit" aria-hidden="true">
                                <span class="device-orbit-badge"><?php echo $deviceCount; ?> perangkat</span>
                            </div>
                        </div>
                        <div class="product-info">
                            <p class="product-category">Internet rumah & bisnis</p>
                            <h3><?php echo e(ucwords($product["name"])); ?></h3>
                            <p>Kecepatan <?php echo $speedQualifier; ?><?php echo number_format($speed, 0, ",", "."); ?> Mbps.<br>Kuota unlimited.<br>Kecepatan dedicated 1:1.<br>Untuk <?php echo $deviceCount; ?> perangkat.</p>
                            <div class="product-bottom">
                                <span class="price"><?php echo formatProductPrice((int) $product["price"]); ?><small>per bulan</small></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="products products--compact" id="keunggulan">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Kenapa GemilangSolution</p>
                    <h2>Terhubung tanpa ribet</h2>
                </div>
                <p>Paket untuk kebutuhan rumah hingga koneksi berkapasitas tinggi. Tim kami akan menghubungi Anda setelah permintaan pemasangan dikirim.</p>
            </div>
        </section>

        <section class="location-section" id="lokasi" aria-labelledby="location-title">
            <div class="location-inner">
                <div class="location-heading">
                    <div>
                        <p class="eyebrow">Lokasi kami</p>
                        <h2 id="location-title">Gemilang CCTV Magelang</h2>
                    </div>
                    <a class="maps-link" href="https://maps.app.goo.gl/Wt38uTBFA9CkdFbTA" target="_blank" rel="noopener noreferrer">
                        Buka di Google Maps <span aria-hidden="true">↗</span>
                    </a>
                </div>
                <div class="map-frame">
                    <div id="location-map" data-latitude="<?php echo $mapLatitude; ?>" data-longitude="<?php echo $mapLongitude; ?>" role="region" aria-label="Peta interaktif lokasi Gemilang CCTV Magelang"></div>
                    <div class="map-fallback" id="map-fallback" role="status">
                        Peta interaktif tidak dapat dimuat.
                        <a href="https://maps.app.goo.gl/Wt38uTBFA9CkdFbTA" target="_blank" rel="noopener noreferrer">Buka di Google Maps</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <section class="contact-section" id="kontak" aria-labelledby="contact-title">
        <div class="contact-inner">
            <div class="contact-heading">
                <p class="eyebrow">Hubungi kami</p>
                <h2 id="contact-title">Informasi kontak</h2>
                <p>Silakan ganti informasi contoh ini dengan kontak resmi GemilangSolution.</p>
            </div>
            <div class="contact-grid">
                <article class="contact-card">
                    <h3>WhatsApp</h3>
                    <a class="contact-value" href="https://wa.me/6289516149308" target="_blank" rel="noopener noreferrer" aria-label="Kirim pesan WhatsApp ke 089516149308">089516149308</a>
                </article>
                <article class="contact-card">
                    <h3>Email</h3>
                    <p class="contact-value">email@contoh.com</p>
                </article>
                <article class="contact-card">
                    <h3>Alamat</h3>
                    <p class="contact-value">Alamat kantor, kota, kode pos</p>
                </article>
            </div>
        </div>
    </section>

    <footer class="site-footer">
        <span>&copy; <?php echo date("Y"); ?>. Internet yang menghubungkan.</span>
    </footer>
    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""></script>
    <script src="assets/js/index.js"></script>
</body>
</html>