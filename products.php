<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/database.php";
require_once __DIR__ . "/product_catalog.php";

requireAdmin("login.php");

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

startAppSession();
$logoutCsrfToken = getLogoutCsrfToken();

if (empty($_SESSION["products_csrf"])) {
    $_SESSION["products_csrf"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["products_csrf"];

$errors = [];
$status = "";
$products = [];
$databaseError = "";
$connection = null;

try {
    $connection = databaseConnection();
} catch (RuntimeException $exception) {
    $databaseError = $exception->getMessage();
}

$form = [
    "id" => "",
    "name" => "",
    "speed" => "",
    "type" => "",
    "price" => "",
];

if ($connection !== null) {
    $result = $connection->query(
        "SELECT p.id_paket, p.nama_paket, p.speed, p.tipe, p.harga,
                COALESCE(t.jumlah_transaksi, 0) AS jumlah_transaksi
         FROM paket p
         LEFT JOIN (
             SELECT id_paket, COUNT(*) AS jumlah_transaksi
             FROM transaksi
             GROUP BY id_paket
         ) t ON t.id_paket = p.id_paket
         ORDER BY p.id_paket DESC"
    );

    while ($row = $result->fetch_assoc()) {
        $id = (string) $row["id_paket"];
        $products[$id] = [
            "id" => (int) $row["id_paket"],
            "name" => $row["nama_paket"],
            "speed" => (int) $row["speed"],
            "type" => $row["tipe"],
            "price" => (int) $row["harga"],
            "transactions" => (int) $row["jumlah_transaksi"],
        ];
    }
}

$requestedEditId = trim((string) ($_GET["edit"] ?? ""));
if ($requestedEditId !== "" && isset($products[$requestedEditId])) {
    $form = [
        "id" => (string) $products[$requestedEditId]["id"],
        "name" => $products[$requestedEditId]["name"],
        "speed" => (string) $products[$requestedEditId]["speed"],
        "type" => $products[$requestedEditId]["type"],
        "price" => (string) $products[$requestedEditId]["price"],
    ];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = (string) ($_POST["csrf_token"] ?? "");

    if (!hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        $errors[] = "Permintaan tidak valid. Muat ulang halaman, lalu coba lagi.";
    } elseif ($connection === null) {
        $errors[] = "Database tidak tersedia. Periksa konfigurasi MySQL.";
    } else {
        $action = (string) ($_POST["action"] ?? "");
        $rawProductId = trim((string) ($_POST["id"] ?? ""));
        $productId = $rawProductId === "" ? null : filter_var($rawProductId, FILTER_VALIDATE_INT);

        if ($action === "delete") {
            if ($productId === false || $productId === null || !isset($products[(string) $productId])) {
                $errors[] = "Paket yang akan dihapus tidak ditemukan.";
            } else {
                try {
                    $referenceStatement = $connection->prepare(
                        "SELECT
                            (SELECT COUNT(*) FROM transaksi WHERE id_paket = ?) +
                            (SELECT COUNT(*) FROM network WHERE id_paket = ?) AS reference_count"
                    );
                    $referenceStatement->bind_param("ii", $productId, $productId);
                    $referenceStatement->execute();
                    $referenceCount = (int) $referenceStatement->get_result()->fetch_assoc()["reference_count"];
                    $referenceStatement->close();

                    if ($referenceCount > 0) {
                        $errors[] = "Paket tidak dapat dihapus karena sudah dipakai pada data transaksi atau jaringan.";
                    } else {
                        $deleteStatement = $connection->prepare("DELETE FROM paket WHERE id_paket = ?");
                        $deleteStatement->bind_param("i", $productId);
                        $deleteStatement->execute();
                        $deleteStatement->close();
                        header("Location: products.php?status=deleted");
                        exit;
                    }
                } catch (mysqli_sql_exception $exception) {
                    error_log("Package deletion failed: " . $exception->getMessage());
                    $errors[] = "Paket tidak dapat dihapus karena masih digunakan.";
                }
            }
        } elseif ($action === "save") {
            $form = [
                "id" => $productId === null || $productId === false ? "" : (string) $productId,
                "name" => trim((string) ($_POST["name"] ?? "")),
                "speed" => trim((string) ($_POST["speed"] ?? "")),
                "type" => trim((string) ($_POST["type"] ?? "")),
                "price" => trim((string) ($_POST["price"] ?? "")),
            ];
            $speed = filter_var($form["speed"], FILTER_VALIDATE_INT);
            $price = filter_var($form["price"], FILTER_VALIDATE_INT);
            $nameLength = iconv_strlen($form["name"], "UTF-8");
            $typeLength = iconv_strlen($form["type"], "UTF-8");

            if ($rawProductId !== "" && ($productId === false || !isset($products[(string) $productId]))) {
                $errors[] = "Paket yang akan diubah tidak ditemukan.";
            }
            if ($form["name"] === "" || $nameLength === false || $nameLength > 40) {
                $errors[] = "Nama paket wajib diisi dan maksimal 40 karakter.";
            }
            if ($speed === false || $speed < 1 || $speed > 99999) {
                $errors[] = "Kecepatan harus berupa angka antara 1 sampai 99.999 Mbps.";
            }
            if ($form["type"] === "" || $typeLength === false || $typeLength > 30) {
                $errors[] = "Tipe koneksi wajib diisi dan maksimal 30 karakter.";
            }
            if ($price === false || $price < 1 || $price > 2147483647) {
                $errors[] = "Harga bulanan harus berupa angka yang valid.";
            }

            if (!$errors) {
                try {
                    $name = $form["name"];
                    $type = $form["type"];
                    $speedValue = (int) $speed;
                    $priceValue = (int) $price;

                    if ($form["id"] === "") {
                        $statement = $connection->prepare(
                            "INSERT INTO paket (nama_paket, speed, tipe, harga) VALUES (?, ?, ?, ?)"
                        );
                        $statement->bind_param("sisi", $name, $speedValue, $type, $priceValue);
                        $statement->execute();
                        $statement->close();
                    } else {
                        $id = (int) $form["id"];
                        $statement = $connection->prepare(
                            "UPDATE paket SET nama_paket = ?, speed = ?, tipe = ?, harga = ? WHERE id_paket = ?"
                        );
                        $statement->bind_param("sisii", $name, $speedValue, $type, $priceValue, $id);
                        $statement->execute();
                        $statement->close();
                    }

                    header("Location: products.php?status=saved");
                    exit;
                } catch (mysqli_sql_exception $exception) {
                    error_log("Package save failed: " . $exception->getMessage());
                    $errors[] = "Perubahan paket tidak dapat disimpan ke database.";
                }
            }
        } else {
            $errors[] = "Aksi tidak dikenali.";
        }
    }
}

$statusMessages = [
    "saved" => "Paket internet berhasil disimpan ke database.",
    "deleted" => "Paket internet berhasil dihapus.",
];
$statusKey = (string) ($_GET["status"] ?? "");
$status = $statusMessages[$statusKey] ?? "";
$totalProducts = count($products);
$highestSpeed = $products ? max(array_column($products, "speed")) : 0;
$totalTransactions = 0;
if ($connection !== null) {
    $transactionResult = $connection->query("SELECT COUNT(*) AS total FROM transaksi");
    $totalTransactions = (int) $transactionResult->fetch_assoc()["total"];
}
$editing = $form["id"] !== "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Paket Internet | GemilangSolution</title>
    <link rel="stylesheet" href="assets/css/products.css">
    <link rel="stylesheet" href="assets/css/admin-glass.css">
    <link rel="stylesheet" href="assets/css/logout-confirm.css">
    <script src="assets/js/logout-confirm.js" defer></script>
</head>
<body>
    <div class="layout">
        <aside class="sidebar" aria-label="Navigasi admin">
            <a class="brand" href="dashboard.php" aria-label="Dashboard GemilangSolution" title="GemilangSolution">
                <img class="brand-logo" src="assets/images/gemilang-logo.svg" alt="">
                <span class="brand-name">Gemilang<span>Solution</span></span>
            </a>
            <p class="side-label">Menu utama</p>
            <nav class="sidebar-nav" aria-label="Menu admin">
            <a class="side-link" href="dashboard.php" aria-label="Dashboard" title="Dashboard">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg><span class="side-link-label">Dashboard</span>
            </a>
            <a class="side-link active" href="products.php" aria-current="page" aria-label="Paket internet" title="Paket internet">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4V7Z"/><path d="m3 7 9 4 9-4M12 11v10"/></svg><span class="side-link-label">Paket internet</span>
            </a>
            <a class="side-link" href="admin-data.php" aria-label="Data database" title="Data database">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/></svg><span class="side-link-label">Data database</span>
            </a>
            <a class="side-link" href="users.php" aria-label="Kelola user" title="Kelola user">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg><span class="side-link-label">Kelola user</span>
            </a>
            <a class="side-link" href="register.php" aria-label="Daftarkan admin" title="Daftarkan admin">
                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg><span class="side-link-label">Daftarkan admin</span>
            </a>
            </nav>
            <div class="sidebar-bottom">
                <a class="side-link" href="index.php" aria-label="Halaman utama" title="Halaman utama"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/></svg><span class="side-link-label">Halaman utama</span></a>
                <form class="logout-form" method="post" action="logout.php">
                    <input type="hidden" name="csrf_token" value="<?php echo e($logoutCsrfToken); ?>">
                    <button class="side-link" type="submit" aria-label="Keluar" title="Keluar"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span class="side-link-label">Keluar</span></button>
                </form>
            </div>
        </aside>

        <div class="main">
            <header class="topbar">
                <div class="breadcrumb"><strong>Kelola paket internet</strong></div>
            </header>

            <main class="content">
                <section class="heading">
                    <div>
                        <p class="eyebrow">Katalog GemilangSolution</p>
                        <h1>Kelola paket internet</h1>
                        <p>Atur nama paket, teknologi koneksi, kecepatan, dan harga bulanan.</p>
                    </div>
                    <div class="heading-actions">
                        <a class="button secondary" href="register.php">＋ Daftarkan admin</a>
                        <a class="button" href="#form-produk"><span aria-hidden="true">＋</span> Tambah paket</a>
                    </div>
                </section>

                <?php if ($status !== ""): ?>
                    <div class="alert success" role="status"><?php echo e($status); ?></div>
                <?php endif; ?>

                <?php if ($databaseError !== ""): ?>
                    <div class="alert error" role="alert"><?php echo e($databaseError); ?></div>
                <?php endif; ?>

                <?php if ($errors): ?>
                    <div class="alert error" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <section class="stats" aria-label="Ringkasan paket internet">
                    <article class="stat">
                        <span class="stat-label">Paket tersedia</span>
                        <strong class="stat-value"><?php echo $totalProducts; ?></strong>
                        <span class="stat-hint">Paket tersimpan</span>
                    </article>
                    <article class="stat">
                        <span class="stat-label">Kecepatan tertinggi</span>
                        <strong class="stat-value"><?php echo number_format((int) $highestSpeed, 0, ",", "."); ?> Mbps</strong>
                        <span class="stat-hint">Berdasarkan paket tersedia</span>
                    </article>
                    <article class="stat">
                        <span class="stat-label">Permintaan tercatat</span>
                        <strong class="stat-value"><?php echo $totalTransactions; ?></strong>
                        <span class="stat-hint">Data transaksi</span>
                    </article>
                </section>

                <section class="panel" id="form-produk">
                    <div class="panel-header">
                        <div>
                            <h2><?php echo $editing ? "Ubah paket internet" : "Tambah paket internet"; ?></h2>
                            <p>Data akan tersimpan langsung ke database.</p>
                        </div>
                        <?php if ($editing): ?>
                            <a class="button secondary" href="products.php">Batal mengubah</a>
                        <?php endif; ?>
                    </div>
                    <form method="post" action="products.php">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?php echo e((string) $form["id"]); ?>">
                        <div class="form-grid">
                            <div class="field">
                                <label for="name">Nama paket</label>
                                <input id="name" name="name" maxlength="40" value="<?php echo e((string) $form["name"]); ?>" required>
                            </div>
                            <div class="field">
                                <label for="type">Tipe koneksi</label>
                                <input id="type" name="type" maxlength="30" placeholder="Contoh: fiber optik" value="<?php echo e((string) $form["type"]); ?>" required>
                            </div>
                            <div class="field">
                                <label for="speed">Kecepatan (Mbps)</label>
                                <input id="speed" name="speed" type="number" min="1" max="99999" step="1" value="<?php echo e((string) $form["speed"]); ?>" required>
                            </div>
                            <div class="field">
                                <label for="price">Harga per bulan (Rp)</label>
                                <input id="price" name="price" type="number" min="1" max="2147483647" step="1" value="<?php echo e((string) $form["price"]); ?>" required>
                            </div>
                            <div class="form-actions">
                                <button class="button" type="submit"><?php echo $editing ? "Simpan perubahan" : "Simpan paket"; ?></button>
                                <?php if ($editing): ?>
                                    <a class="button secondary" href="products.php">Batal</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </section>

                <section class="panel" aria-labelledby="product-list-title">
                    <div class="panel-header">
                        <div>
                            <h2 id="product-list-title">Daftar paket internet</h2>
                            <p>Data paket dibaca langsung dari database ISP.</p>
                        </div>
                    </div>
                    <div class="table-tools">
                        <p><?php echo $totalProducts; ?> paket terdaftar</p>
                        <input class="search" id="product-search" type="search" placeholder="Cari nama atau tipe koneksi..." aria-label="Cari paket">
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Paket</th>
                                    <th>Tipe koneksi</th>
                                    <th>Kecepatan</th>
                                    <th>Harga / bulan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="product-rows">
                                <?php if (!$products): ?>
                                    <tr><td class="empty" colspan="5">Belum ada paket di database.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($products as $product): ?>
                                    <tr data-search="<?php echo e(strtolower($product["name"] . " " . $product["type"])); ?>">
                                        <td>
                                            <div class="product-name">
                                                <span class="product-thumb"><?php echo number_format($product["speed"], 0, ",", "."); ?></span>
                                                <span><strong><?php echo e(ucwords($product["name"])); ?></strong><span><?php echo (int) $product["transactions"]; ?> transaksi</span></span>
                                            </div>
                                        </td>
                                        <td><?php echo e($product["type"]); ?></td>
                                        <td><?php echo number_format($product["speed"], 0, ",", "."); ?> Mbps</td>
                                        <td><?php echo formatProductPrice((int) $product["price"]); ?></td>
                                        <td>
                                            <div class="actions">
                                                <a class="small-action" href="products.php?edit=<?php echo (int) $product["id"]; ?>#form-produk" aria-label="Ubah <?php echo e($product["name"]); ?>" title="Ubah">✎</a>
                                                <form class="inline-form" method="post" action="products.php" data-confirm-message="Hapus paket ini?">
                                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo (int) $product["id"]; ?>">
                                                    <button class="small-action delete" type="submit" aria-label="Hapus <?php echo e($product["name"]); ?>" title="Hapus">×</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
    <dialog class="logout-dialog" aria-labelledby="logout-dialog-title" aria-describedby="logout-dialog-description">
        <div class="logout-dialog-content">
            <div class="logout-dialog-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10 17l5-5-5-5"/>
                    <path d="M15 12H3"/>
                    <path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>
                </svg>
            </div>
            <p class="logout-dialog-eyebrow">KONFIRMASI AKUN</p>
            <h2 id="logout-dialog-title">Keluar dari akun?</h2>
            <p class="logout-dialog-description" id="logout-dialog-description">Anda perlu masuk kembali untuk mengakses halaman kelola.</p>
            <div class="logout-dialog-actions">
                <button class="logout-dialog-cancel" type="button" data-logout-cancel autofocus>Batal</button>
                <button class="logout-dialog-confirm" type="button" data-logout-confirm>Ya, keluar</button>
            </div>
        </div>
    </dialog>
    <script src="assets/js/products.js"></script>
</body>
</html>
