<?php
require_once __DIR__ . "/product_catalog.php";

$products = getProductCatalog();
$packageTypes = [];
foreach ($products as $product) {
    $type = (string) $product["type"];
    if (!in_array($type, $packageTypes, true)) {
        $packageTypes[] = $type;
    }
}
natcasesort($packageTypes);
$packageTypes = array_values($packageTypes);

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
    <meta name="description" content="Lihat seluruh paket internet GemilangSolution dan pilih kecepatan yang sesuai kebutuhan Anda.">
    <title>Semua Paket Internet | GemilangSolution</title>
    <link rel="stylesheet" href="assets/css/packages.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php" aria-label="GemilangSolution, beranda">
            <img class="brand-logo" src="assets/images/gemilang-logo.svg" alt="">
            <span class="brand-name">Gemilang<span>Solution</span></span>
        </a>
        <nav class="header-links" aria-label="Navigasi halaman">
            <a href="index.php">Beranda</a>
            <a href="login.php">Login</a>
        </nav>
    </header>

    <main class="page">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Katalog GemilangSolution</p>
                <h1>Semua paket internet</h1>
            </div>
            <p class="page-copy">Bandingkan kecepatan dan harga, lalu pilih paket untuk mengajukan pemasangan.</p>
        </div>

        <section class="package-tools" aria-label="Pencarian dan pengurutan paket">
            <div class="package-control package-control-search">
                <label for="package-search">Cari paket</label>
                <input id="package-search" type="search" placeholder="Nama, tipe, atau Mbps" autocomplete="off">
            </div>
            <div class="package-control">
                <label for="package-type-filter">Tipe paket</label>
                <select id="package-type-filter">
                    <option value="">Semua tipe</option>
                    <?php foreach ($packageTypes as $type): ?>
                        <option value="<?php echo e($type); ?>"><?php echo e($type); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="package-control">
                <label for="package-sort">Urutkan</label>
                <select id="package-sort">
                    <option value="original">Urutan awal</option>
                    <option value="name-asc">Nama: A–Z</option>
                    <option value="name-desc">Nama: Z–A</option>
                    <option value="type-asc">Tipe: A–Z</option>
                    <option value="type-desc">Tipe: Z–A</option>
                    <option value="speed-asc">Kecepatan: terendah</option>
                    <option value="speed-desc">Kecepatan: tertinggi</option>
                </select>
            </div>
        </section>
        <p class="package-result-count" id="package-result-count" role="status" aria-live="polite"></p>

        <section class="package-grid" aria-label="Daftar seluruh paket internet">
            <?php foreach ($products as $index => $product): ?>
                <?php
                $type = (string) $product["type"];
                $typeClass = stripos($type, "wireless") !== false ? "wireless" : (stripos($type, "enterprise") !== false ? "enterprise" : "fiber");
                $speed = (int) $product["speed"];
                $speedQualifier = stripos($type, "wireless") !== false ? "up to " : "";
                $deviceCount = (int) round($speed / 8);
                ?>
                <a class="package-card" href="order.php?product=<?php echo (int) $product["id"]; ?>" aria-label="Pesan paket <?php echo e($product["name"]); ?>" data-package-name="<?php echo e((string) $product["name"]); ?>" data-package-type="<?php echo e($type); ?>" data-package-speed="<?php echo $speed; ?>" data-original-index="<?php echo (int) $index; ?>">
                    <div class="package-art <?php echo e($typeClass); ?>">
                        <div class="package-speed" aria-hidden="true">
                            <span><?php echo number_format($speed, 0, ",", "."); ?></span>
                            <small>Mbps</small>
                        </div>
                        <div class="device-orbit" aria-hidden="true">
                            <span class="device-orbit-badge"><?php echo $deviceCount; ?> perangkat</span>
                        </div>
                    </div>
                    <div class="package-info">
                        <p class="package-type"><?php echo e($type); ?></p>
                        <h2><?php echo e(ucwords($product["name"])); ?></h2>
                        <p>Kecepatan <?php echo $speedQualifier; ?><?php echo number_format($speed, 0, ",", "."); ?> Mbps.<br>Kuota unlimited.<br>Kecepatan dedicated 1:1.<br>Untuk <?php echo $deviceCount; ?> perangkat.</p>
                        <div class="package-bottom">
                            <span class="price"><?php echo formatProductPrice((int) $product["price"]); ?><small>per bulan</small></span>
                            <span class="order-link">Pilih paket <span aria-hidden="true">→</span></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
            <p class="empty-state" data-no-results <?php echo $products ? "hidden" : ""; ?>><?php echo $products ? "Tidak ada paket yang cocok dengan pencarian atau filter." : "Belum ada paket internet yang tersedia."; ?></p>
        </section>
    </main>

    <footer class="site-footer">
        <span>&copy; <?php echo date("Y"); ?>. Internet yang menghubungkan.</span>
    </footer>
    <script src="assets/js/packages.js"></script>
</body>
</html>
