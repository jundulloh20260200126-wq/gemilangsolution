<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/database.php";

requireAdmin("login.php");
startAppSession();
$currentUser = requireCurrentAppUser("login.php");
$logoutCsrfToken = getLogoutCsrfToken();

function dashboardEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

$metrics = [
    "packages" => 0,
    "customers" => 0,
    "transactions" => 0,
    "networks" => 0,
    "nodes" => 0,
    "connections" => 0,
];
$activityByDay = array_fill(1, 7, 0);
$packageTypes = [];
$recentTransactions = [];
$databaseError = "";
$connection = null;

try {
    $connection = databaseConnection();
    $metricResult = $connection->query(
        "SELECT
            (SELECT COUNT(*) FROM paket) AS packages,
            (SELECT COUNT(*) FROM pelanggan) AS customers,
            (SELECT COUNT(*) FROM transaksi) AS transactions,
            (SELECT COUNT(*) FROM network) AS networks,
            (SELECT COALESCE(SUM(jml_node), 0) FROM network) AS nodes,
            (SELECT COALESCE(SUM(jml_connection), 0) FROM network) AS connections"
    );
    $metricRow = $metricResult->fetch_assoc();
    foreach ($metrics as $key => $_value) {
        $metrics[$key] = (int) ($metricRow[$key] ?? 0);
    }

    $activityResult = $connection->query(
        "SELECT DAYOFWEEK(tgl) AS weekday, COUNT(*) AS total
         FROM transaksi
         GROUP BY DAYOFWEEK(tgl)"
    );
    while ($row = $activityResult->fetch_assoc()) {
        $activityByDay[(int) $row["weekday"]] = (int) $row["total"];
    }

    $typeResult = $connection->query(
        "SELECT tipe, COUNT(*) AS total
         FROM paket
         GROUP BY tipe
         ORDER BY total DESC, tipe ASC
         LIMIT 4"
    );
    while ($row = $typeResult->fetch_assoc()) {
        $packageTypes[] = [
            "name" => (string) $row["tipe"],
            "total" => (int) $row["total"],
        ];
    }

    $recentResult = $connection->query(
        "SELECT t.id_transaksi, t.tgl, c.nama_pelanggan, p.nama_paket
         FROM transaksi t
         LEFT JOIN pelanggan c ON c.id_pelanggan = t.id_pelanggan
         LEFT JOIN paket p ON p.id_paket = t.id_paket
         ORDER BY t.tgl DESC, t.id_transaksi DESC
         LIMIT 5"
    );
    while ($row = $recentResult->fetch_assoc()) {
        $recentTransactions[] = $row;
    }
} catch (RuntimeException $exception) {
    $databaseError = $exception->getMessage();
} catch (mysqli_sql_exception $exception) {
    error_log("Admin dashboard query failed: " . $exception->getMessage());
    $databaseError = "Ringkasan tidak dapat dimuat. Periksa struktur database dan konfigurasi MySQL.";
    $connection = null;
}

$weekdayNames = [1 => "Min", 2 => "Sen", 3 => "Sel", 4 => "Rab", 5 => "Kam", 6 => "Jum", 7 => "Sab"];
$maxActivity = max($activityByDay);
$topActivityDay = $maxActivity > 0 ? array_search($maxActivity, $activityByDay, true) : null;
$greeting = (int) date("G") < 11 ? "Selamat pagi" : ((int) date("G") < 15 ? "Selamat siang" : ((int) date("G") < 19 ? "Selamat sore" : "Selamat malam"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#030817">
    <title>Dashboard | GemilangSolution</title>
    <link rel="stylesheet" href="assets/css/admin-glass.css">
    <link rel="stylesheet" href="assets/css/logout-confirm.css">
    <script src="assets/js/logout-confirm.js" defer></script>
    <script src="assets/js/dashboard.js" defer></script>
</head>
<body>
    <div class="layout">
        <aside class="sidebar" aria-label="Navigasi admin">
            <a class="brand" href="dashboard.php" aria-label="Dashboard GemilangSolution" title="GemilangSolution">
                <img class="brand-logo" src="assets/images/gemilang-logo.svg" alt="">
                <span class="brand-name">GemilangSolution</span>
            </a>
            <p class="side-label">Menu utama</p>
            <nav class="sidebar-nav" aria-label="Menu admin">
            <a class="side-link active" href="dashboard.php" aria-label="Dashboard" aria-current="page" title="Dashboard">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>
                <span class="side-link-label">Dashboard</span>
            </a>
            <a class="side-link" href="products.php" aria-label="Paket internet" title="Paket internet">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4V7Z"/><path d="m3 7 9 4 9-4M12 11v10"/></svg>
                <span class="side-link-label">Paket internet</span>
            </a>
            <a class="side-link" href="admin-data.php" aria-label="Data database" title="Data database">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/></svg>
                <span class="side-link-label">Data database</span>
            </a>
            <a class="side-link" href="users.php" aria-label="Kelola user" title="Kelola user">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span class="side-link-label">Kelola user</span>
            </a>
            <a class="side-link" href="register.php" aria-label="Daftarkan admin" title="Daftarkan admin">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
                <span class="side-link-label">Daftarkan admin</span>
            </a>
            </nav>
            <div class="sidebar-bottom">
                <a class="side-link" href="index.php" aria-label="Halaman utama" title="Halaman utama">
                    <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/></svg>
                    <span class="side-link-label">Halaman utama</span>
                </a>
                <form class="logout-form" method="post" action="logout.php">
                    <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($logoutCsrfToken); ?>">
                    <button class="side-link" type="submit" aria-label="Keluar" title="Keluar">
                        <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                        <span class="side-link-label">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="main">
            <header class="topbar">
                <div class="breadcrumb"><strong>Dashboard</strong></div>
            </header>

            <main class="dashboard-content">
                <section class="dashboard-heading">
                    <div>
                        <p class="eyebrow">Workspace GemilangSolution</p>
                        <h1><?php echo $greeting; ?>, <?php echo dashboardEscape((string) $currentUser["username"]); ?></h1>
                        <p>Ringkasan layanan dan aktivitas yang tercatat di database.</p>
                    </div>
                    <span class="dashboard-date"><?php echo date("d/m/Y"); ?></span>
                </section>

                <?php if ($databaseError !== ""): ?>
                    <div class="alert error" role="alert"><?php echo dashboardEscape($databaseError); ?></div>
                <?php endif; ?>

                <section class="dashboard-stats" aria-label="Ringkasan data GemilangSolution">
                    <article class="dashboard-card metric-card">
                        <span class="metric-icon blue" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 7 9-4 9 4v10l-9 4-9-4V7Z"/><path d="m3 7 9 4 9-4M12 11v10"/></svg>
                        </span>
                        <span class="metric-label">Paket internet</span>
                        <strong class="metric-value"><?php echo $databaseError === "" ? number_format($metrics["packages"]) : "—"; ?></strong>
                        <span class="metric-note">Paket tersedia</span>
                    </article>
                    <article class="dashboard-card metric-card">
                        <span class="metric-icon cyan" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        <span class="metric-label">Pelanggan</span>
                        <strong class="metric-value"><?php echo $databaseError === "" ? number_format($metrics["customers"]) : "—"; ?></strong>
                        <span class="metric-note">Terdaftar di database</span>
                    </article>
                    <article class="dashboard-card metric-card">
                        <span class="metric-icon purple" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/></svg>
                        </span>
                        <span class="metric-label">Transaksi</span>
                        <strong class="metric-value"><?php echo $databaseError === "" ? number_format($metrics["transactions"]) : "—"; ?></strong>
                        <span class="metric-note">Total tercatat</span>
                    </article>
                    <article class="dashboard-card metric-card">
                        <span class="metric-icon orange" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <span class="metric-label">Jaringan</span>
                        <strong class="metric-value"><?php echo $databaseError === "" ? number_format($metrics["networks"]) : "—"; ?></strong>
                        <span class="metric-note"><?php echo $databaseError === "" ? number_format($metrics["nodes"]) . " node · " . number_format($metrics["connections"]) . " koneksi" : "Data jaringan tidak tersedia"; ?></span>
                    </article>
                </section>

                <section class="dashboard-grid" aria-label="Aktivitas dan pengelolaan">
                    <article class="dashboard-card activity-card">
                        <div class="card-heading">
                            <div>
                                <h2>Aktivitas transaksi</h2>
                                <p>Distribusi transaksi berdasarkan hari dalam seluruh data.</p>
                            </div>
                            <span class="period-chip">Semua data</span>
                        </div>
                        <?php if ($databaseError !== ""): ?>
                            <p class="empty-state" role="status">Grafik tidak tersedia karena data transaksi gagal dimuat.</p>
                        <?php else: ?>
                            <div class="activity-chart" role="img" aria-label="Grafik jumlah transaksi berdasarkan hari">
                                <?php foreach ($weekdayNames as $weekday => $dayName): ?>
                                    <?php
                                    $activityValue = $activityByDay[$weekday];
                                    $barHeight = $maxActivity > 0 ? max(8, (int) round($activityValue / $maxActivity * 100)) : 0;
                                    $isTopDay = $topActivityDay === $weekday;
                                    ?>
                                    <div class="activity-day<?php echo $isTopDay ? " is-top" : ""; ?>" data-bar-height="<?php echo $barHeight; ?>">
                                        <div class="activity-track">
                                            <span class="activity-bar"></span>
                                            <?php if ($isTopDay): ?>
                                                <span class="activity-tooltip"><?php echo number_format($activityValue); ?> transaksi</span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="activity-label"><?php echo dashboardEscape($dayName); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="chart-footnote"><span class="status-dot blue-dot"></span>Hari dengan transaksi terbanyak</div>
                    </article>

                    <article class="dashboard-card package-mix-card">
                        <div class="card-heading">
                            <div>
                                <h2>Komposisi paket</h2>
                                <p>Paket aktif berdasarkan tipe koneksi.</p>
                            </div>
                            <a class="text-link" href="products.php">Kelola <span aria-hidden="true">↗</span></a>
                        </div>
                        <?php if ($databaseError !== ""): ?>
                            <p class="empty-state" role="status">Komposisi paket tidak tersedia karena data database gagal dimuat.</p>
                        <?php elseif (!$packageTypes): ?>
                            <p class="empty-state">Belum ada paket untuk ditampilkan.</p>
                        <?php else: ?>
                            <div class="package-type-list">
                                <?php foreach ($packageTypes as $index => $packageType): ?>
                                    <?php $typePercent = $metrics["packages"] > 0 ? (int) round($packageType["total"] / $metrics["packages"] * 100) : 0; ?>
                                    <div class="package-type-row">
                                        <div class="package-type-heading">
                                            <span><?php echo dashboardEscape($packageType["name"]); ?></span>
                                            <strong><?php echo number_format($packageType["total"]); ?></strong>
                                        </div>
                                        <div class="progress-track"><span class="progress-fill type-<?php echo $index; ?>" data-progress-width="<?php echo $typePercent; ?>"></span></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <a class="card-footer-link" href="packages.php">Lihat katalog paket <span aria-hidden="true">→</span></a>
                    </article>

                    <article class="dashboard-card transactions-card">
                        <div class="card-heading">
                            <div>
                                <h2>Transaksi terbaru</h2>
                                <p>Aktivitas terakhir yang tercatat.</p>
                            </div>
                            <a class="text-link" href="admin-data.php?table=transaksi">Semua data <span aria-hidden="true">↗</span></a>
                        </div>
                        <?php if ($databaseError !== ""): ?>
                            <p class="empty-state" role="status">Daftar transaksi tidak tersedia karena data database gagal dimuat.</p>
                        <?php elseif (!$recentTransactions): ?>
                            <p class="empty-state">Belum ada transaksi yang tercatat.</p>
                        <?php else: ?>
                            <div class="transaction-list">
                                <?php foreach ($recentTransactions as $transaction): ?>
                                    <div class="transaction-row">
                                        <span class="transaction-avatar" aria-hidden="true"><?php echo dashboardEscape(strtoupper(substr((string) ($transaction["nama_pelanggan"] ?? "P"), 0, 1))); ?></span>
                                        <div class="transaction-detail">
                                            <strong><?php echo dashboardEscape((string) ($transaction["nama_pelanggan"] ?? "Pelanggan tidak ditemukan")); ?></strong>
                                            <span><?php echo dashboardEscape((string) ($transaction["nama_paket"] ?? "Paket tidak ditemukan")); ?></span>
                                        </div>
                                        <time datetime="<?php echo dashboardEscape((string) $transaction["tgl"]); ?>"><?php echo date("d M Y", strtotime((string) $transaction["tgl"])); ?></time>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>

                    <article class="dashboard-card shortcuts-card">
                        <div class="card-heading">
                            <div>
                                <h2>Akses cepat</h2>
                                <p>Menu utama pengelolaan layanan.</p>
                            </div>
                        </div>
                        <div class="shortcut-grid">
                            <a class="shortcut" href="products.php"><span class="shortcut-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 7 9-4 9 4v10l-9 4-9-4V7Z"/><path d="m3 7 9 4 9-4M12 11v10"/></svg></span><span>Paket</span></a>
                            <a class="shortcut" href="admin-data.php?table=pelanggan"><span class="shortcut-icon cyan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg></span><span>Pelanggan</span></a>
                            <a class="shortcut" href="admin-data.php?table=transaksi"><span class="shortcut-icon purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/></svg></span><span>Transaksi</span></a>
                            <a class="shortcut" href="admin-data.php?table=network"><span class="shortcut-icon orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="19" cy="19" r="2"/><path d="m11 7-5 10m7-10 5 10m-11 2h10"/></svg></span><span>Network</span></a>
                            <a class="shortcut" href="users.php"><span class="shortcut-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span><span>Pengguna</span></a>
                            <a class="shortcut" href="index.php" target="_blank" rel="noopener"><span class="shortcut-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10 12 3l9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z"/></svg></span><span>Website</span></a>
                        </div>
                    </article>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
