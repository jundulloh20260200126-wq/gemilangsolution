<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/database.php";

$currentUser = requireCurrentAppUser("login.php");
startAppSession();
$logoutCsrfToken = getLogoutCsrfToken();

if ($_SERVER["REQUEST_METHOD"] === "GET"
    && (string) ($_GET["table"] ?? "") === "paket"
    && ($currentUser["role"] ?? "") === "admin"
) {
    header("Location: products.php", true, 302);
    exit;
}

function adminDataEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

$tables = [
    "paket" => [
        "label" => "Paket",
        "primary" => "id_paket",
        "fields" => [
            "nama_paket" => ["label" => "Nama paket", "type" => "text", "max" => 40],
            "speed" => ["label" => "Kecepatan (Mbps)", "type" => "number"],
            "tipe" => ["label" => "Tipe koneksi", "type" => "text", "max" => 30],
            "harga" => ["label" => "Harga bulanan (Rp)", "type" => "number"],
        ],
    ],
    "pelanggan" => [
        "label" => "Pelanggan",
        "primary" => "id_pelanggan",
        "fields" => [
            "nama_pelanggan" => ["label" => "Nama pelanggan", "type" => "text", "max" => 30],
            "kontak" => ["label" => "Kontak", "type" => "text", "max" => 15],
            "alamat" => ["label" => "Alamat", "type" => "text", "max" => 80],
            "email" => ["label" => "Email", "type" => "email", "max" => 80],
        ],
    ],
    "transaksi" => [
        "label" => "Transaksi",
        "primary" => "id_transaksi",
        "fields" => [
            "tgl" => ["label" => "Tanggal", "type" => "date"],
            "id_pelanggan" => ["label" => "Pelanggan", "type" => "select", "source" => "pelanggan"],
            "id_paket" => ["label" => "Paket", "type" => "select", "source" => "paket"],
        ],
    ],
    "network" => [
        "label" => "Network",
        "primary" => "id_line",
        "fields" => [
            "id_paket" => ["label" => "Paket", "type" => "select", "source" => "paket"],
            "nama_line" => ["label" => "Nama line", "type" => "text", "max" => 30],
            "jml_node" => ["label" => "Jumlah node", "type" => "number"],
            "jml_connection" => ["label" => "Jumlah koneksi", "type" => "number"],
        ],
    ],
    "karyawan" => [
        "label" => "Karyawan",
        "primary" => "id_karyawan",
        "fields" => [
            "nama_karyawan" => ["label" => "Nama karyawan", "type" => "text", "max" => 30],
            "jobdesk" => ["label" => "Jobdesk", "type" => "text", "max" => 15],
            "jk" => ["label" => "Jenis kelamin", "type" => "text", "max" => 20],
            "kontak" => ["label" => "Kontak", "type" => "text", "max" => 15],
        ],
    ],
];
$userPermissions = normalizeAppUserPermissions(
    (string) ($currentUser["role"] ?? ""),
    $currentUser["permissions"] ?? null
);
$visibleTables = [];
foreach ($tables as $tableName => $table) {
    if (in_array("view", $userPermissions[$tableName] ?? [], true)) {
        $visibleTables[$tableName] = $table;
    }
}
unset($visibleTables["paket"]);
$availableTables = $visibleTables;
$requestedTable = (string) ($_GET["table"] ?? ($_POST["table"] ?? ""));
$invalidTableRequest = $requestedTable !== "" && !isset($availableTables[$requestedTable]);
$errors = [];
if ($invalidTableRequest) {
    http_response_code(403);
    $errors[] = "Data yang dipilih tidak ditemukan atau akun Anda tidak memiliki izin untuk melihatnya.";
    $selectedTableName = "";
} else {
    $selectedTableName = $requestedTable;
    if ($selectedTableName === "") {
        foreach ($availableTables as $tableName => $_table) {
            $selectedTableName = $tableName;
            break;
        }
    }
}
$visibleTables = $selectedTableName !== ""
    ? [$selectedTableName => $availableTables[$selectedTableName]]
    : [];

if (empty($_SESSION["admin_data_csrf"])) {
    $_SESSION["admin_data_csrf"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["admin_data_csrf"];

$rowsByTable = [];
$optionsByTable = ["paket" => [], "pelanggan" => []];
$formValues = [];
$formRecordIds = [];
$databaseError = "";
$connection = null;

foreach ($tables as $tableName => $table) {
    $formValues[$tableName] = array_fill_keys(array_keys($table["fields"]), "");
    $formRecordIds[$tableName] = "";
    $rowsByTable[$tableName] = [];
}

try {
    $connection = databaseConnection();
    foreach ($visibleTables as $tableName => $table) {
        $result = $connection->query(
            "SELECT * FROM `" . $tableName . "` ORDER BY `" . $table["primary"] . "` DESC"
        );
        while ($row = $result->fetch_assoc()) {
            $rowsByTable[$tableName][] = $row;
        }
    }

    $needsForeignOptions = false;
    foreach ($visibleTables as $tableName => $table) {
        if (array_intersect($userPermissions[$tableName], ["create", "update"])) {
            foreach ($table["fields"] as $field) {
                if ($field["type"] === "select") {
                    $needsForeignOptions = true;
                }
            }
        }
    }
    $optionQueries = $needsForeignOptions
        ? [
            "paket" => ($currentUser["role"] ?? "") === "admin"
                ? "SELECT id_paket AS id, nama_paket AS label FROM paket ORDER BY nama_paket"
                : "SELECT id_paket AS id, CAST(id_paket AS CHAR) AS label FROM paket ORDER BY id_paket",
            "pelanggan" => ($currentUser["role"] ?? "") === "admin"
                ? "SELECT id_pelanggan AS id, nama_pelanggan AS label FROM pelanggan ORDER BY nama_pelanggan"
                : "SELECT id_pelanggan AS id, CAST(id_pelanggan AS CHAR) AS label FROM pelanggan ORDER BY id_pelanggan",
        ]
        : [];
    foreach ($optionQueries as $source => $query) {
        $result = $connection->query($query);
        while ($row = $result->fetch_assoc()) {
            $optionsByTable[$source][(string) $row["id"]] = (string) $row["label"];
        }
    }
} catch (RuntimeException $exception) {
    $databaseError = $exception->getMessage();
} catch (mysqli_sql_exception $exception) {
    error_log("Admin data query failed: " . $exception->getMessage());
    $databaseError = "Data tidak dapat dimuat. Periksa struktur database dan konfigurasi MySQL.";
    $connection = null;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tableName = (string) ($_POST["table"] ?? "");
    $action = (string) ($_POST["action"] ?? "");
    $submittedToken = (string) ($_POST["csrf_token"] ?? "");

    if (!hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        $errors[] = "Permintaan tidak valid. Muat ulang halaman, lalu coba lagi.";
    } elseif (!isset($tables[$tableName])
        || $tableName !== $selectedTableName
        || !in_array("view", $userPermissions[$tableName] ?? [], true)
    ) {
        http_response_code(403);
        $errors[] = "Data yang dipilih tidak dikenali.";
    } elseif ($connection === null) {
        $errors[] = "Database tidak tersedia. Periksa konfigurasi MySQL.";
    } else {
        $table = $tables[$tableName];
        $primary = $table["primary"];
        $rawId = trim((string) ($_POST["record_id"] ?? ""));
        $formRecordIds[$tableName] = $rawId;
        $recordId = $rawId === "" ? null : filter_var($rawId, FILTER_VALIDATE_INT);
        $requiredPermission = $action === "delete"
            ? "delete"
            : ($action === "save" ? ($rawId === "" ? "create" : "update") : "");
        $existingIds = array_map(
            static function (array $row) use ($primary): string {
                return (string) $row[$primary];
            },
            $rowsByTable[$tableName]
        );

        if (!in_array($requiredPermission, $userPermissions[$tableName] ?? [], true)) {
            http_response_code(403);
            $errors[] = "Akun Anda tidak memiliki izin untuk melakukan tindakan tersebut.";
        } elseif ($action === "delete") {
            if ($recordId === false || $recordId === null || !in_array((string) $recordId, $existingIds, true)) {
                $errors[] = "Data yang akan dihapus tidak ditemukan.";
            } else {
                try {
                    $statement = $connection->prepare(
                        "DELETE FROM `" . $tableName . "` WHERE `" . $primary . "` = ?"
                    );
                    $statement->execute([(string) $recordId]);
                    $statement->close();
                    header("Location: admin-data.php?table=" . rawurlencode($tableName) . "&status=deleted");
                    exit;
                } catch (mysqli_sql_exception $exception) {
                    error_log("Admin data deletion failed: " . $exception->getMessage());
                    $errors[] = "Data tidak dapat dihapus karena masih digunakan oleh data lain.";
                }
            }
        } elseif ($action === "save") {
            foreach ($table["fields"] as $fieldName => $field) {
                $formValues[$tableName][$fieldName] = trim((string) ($_POST[$fieldName] ?? ""));
            }

            if ($rawId !== "" && ($recordId === false || !in_array((string) $recordId, $existingIds, true))) {
                $errors[] = "Data yang akan diubah tidak ditemukan.";
            }

            foreach ($table["fields"] as $fieldName => $field) {
                $value = $formValues[$tableName][$fieldName];
                $fieldLabel = $field["label"];

                if ($value === "") {
                    $errors[] = $fieldLabel . " wajib diisi.";
                    continue;
                }

                if (isset($field["max"])) {
                    $length = iconv_strlen($value, "UTF-8");
                    if ($length === false || $length > $field["max"]) {
                        $errors[] = $fieldLabel . " maksimal " . $field["max"] . " karakter.";
                        continue;
                    }
                }

                if ($field["type"] === "number") {
                    $number = filter_var($value, FILTER_VALIDATE_INT);
                    if ($number === false || $number < 0) {
                        $errors[] = $fieldLabel . " harus berupa bilangan bulat nol atau lebih.";
                    }
                } elseif ($field["type"] === "email" && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                    $errors[] = "Format email tidak valid.";
                } elseif ($field["type"] === "date") {
                    $dateParts = explode("-", $value);
                    if (count($dateParts) !== 3
                        || !checkdate((int) ($dateParts[1] ?? 0), (int) ($dateParts[2] ?? 0), (int) ($dateParts[0] ?? 0))
                        || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
                    ) {
                        $errors[] = "Tanggal harus menggunakan format yang valid.";
                    }
                } elseif ($field["type"] === "select") {
                    $source = $field["source"];
                    if (!isset($optionsByTable[$source][$value])) {
                        $errors[] = $fieldLabel . " yang dipilih tidak ditemukan.";
                    }
                }
            }

            if (!$errors) {
                try {
                    $columns = array_keys($table["fields"]);
                    $values = array_values($formValues[$tableName]);
                    if ($recordId === null) {
                        $columnList = implode(", ", array_map(static function (string $column): string {
                            return "`" . $column . "`";
                        }, $columns));
                        $placeholders = implode(", ", array_fill(0, count($columns), "?"));
                        $statement = $connection->prepare(
                            "INSERT INTO `" . $tableName . "` (" . $columnList . ") VALUES (" . $placeholders . ")"
                        );
                    } else {
                        $assignments = implode(", ", array_map(static function (string $column): string {
                            return "`" . $column . "` = ?";
                        }, $columns));
                        $statement = $connection->prepare(
                            "UPDATE `" . $tableName . "` SET " . $assignments . " WHERE `" . $primary . "` = ?"
                        );
                        $values[] = (string) $recordId;
                    }
                    $statement->execute($values);
                    $statement->close();
                    header("Location: admin-data.php?table=" . rawurlencode($tableName) . "&status=saved");
                    exit;
                } catch (mysqli_sql_exception $exception) {
                    error_log("Admin data save failed: " . $exception->getMessage());
                    $errors[] = "Perubahan tidak dapat disimpan. Pastikan data terkait valid.";
                }
            }
        } else {
            $errors[] = "Aksi tidak dikenali.";
        }
    }
}

$editTable = $selectedTableName;
$editId = trim((string) ($_GET["edit"] ?? ""));
if ($connection !== null
    && isset($visibleTables[$editTable])
    && in_array("update", $userPermissions[$editTable], true)
    && $editId !== ""
) {
    foreach ($rowsByTable[$editTable] as $row) {
        if ((string) $row[$tables[$editTable]["primary"]] === $editId) {
            $formRecordIds[$editTable] = $editId;
            foreach ($tables[$editTable]["fields"] as $fieldName => $_field) {
                $formValues[$editTable][$fieldName] = (string) $row[$fieldName];
            }
            break;
        }
    }
}

$statusMessages = [
    "saved" => "Data berhasil disimpan.",
    "deleted" => "Data berhasil dihapus.",
];
$status = $statusMessages[(string) ($_GET["status"] ?? "")] ?? "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $selectedTableName !== "" ? "Kelola " . adminDataEscape($availableTables[$selectedTableName]["label"]) : "Kelola data database"; ?> | GemilangSolution</title>
    <link rel="stylesheet" href="assets/css/admin-data.css">
    <link rel="stylesheet" href="assets/css/admin-glass.css">
    <link rel="stylesheet" href="assets/css/logout-confirm.css">
    <script src="assets/js/logout-confirm.js" defer></script>
</head>
<body>
    <div class="layout">
        <aside class="sidebar" aria-label="Navigasi admin">
            <a class="brand" href="dashboard.php" aria-label="Dashboard GemilangSolution" title="GemilangSolution"><img src="assets/images/gemilang-logo.svg" alt=""><span>Gemilang<span>Solution</span></span></a>
            <p class="side-label">Menu utama</p>
            <nav class="sidebar-nav" aria-label="Menu admin">
            <?php if (($currentUser["role"] ?? "") === "admin"): ?>
                <a class="side-link" href="dashboard.php" aria-label="Dashboard" title="Dashboard"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg><span class="side-link-label">Dashboard</span></a>
                <a class="side-link" href="products.php" aria-label="Paket internet" title="Paket internet"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4V7Z"/><path d="m3 7 9 4 9-4M12 11v10"/></svg><span class="side-link-label">Paket internet</span></a>
            <?php endif; ?>
            <a class="side-link active" href="admin-data.php" aria-current="page" aria-label="Data database" title="Data database"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/></svg><span class="side-link-label">Data database</span></a>
            <?php if (($currentUser["role"] ?? "") === "admin"): ?>
                <a class="side-link" href="users.php" aria-label="Kelola user" title="Kelola user"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg><span class="side-link-label">Kelola user</span></a>
                <a class="side-link" href="register.php" aria-label="Daftarkan admin" title="Daftarkan admin"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg><span class="side-link-label">Daftarkan admin</span></a>
            <?php endif; ?>
            </nav>
            <div class="sidebar-bottom">
                <a class="side-link" href="index.php" aria-label="Halaman utama" title="Halaman utama"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/></svg><span class="side-link-label">Halaman utama</span></a>
                <form class="logout-form" method="post" action="logout.php">
                    <input type="hidden" name="csrf_token" value="<?php echo adminDataEscape($logoutCsrfToken); ?>">
                    <button class="side-link" type="submit" aria-label="Keluar" title="Keluar"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span class="side-link-label">Keluar</span></button>
                </form>
            </div>
        </aside>
        <div class="main">
            <header class="topbar">
                <div class="breadcrumb"><strong>Kelola data</strong><?php if ($selectedTableName !== ""): ?> / <?php echo adminDataEscape($availableTables[$selectedTableName]["label"]); ?><?php endif; ?></div>
            </header>
            <main class="content">
                <section class="heading">
                    <div>
                        <p class="eyebrow">Administrasi ISP</p>
                        <h1><?php echo $selectedTableName !== "" ? "Kelola data " . adminDataEscape(strtolower($availableTables[$selectedTableName]["label"])) : "Kelola data database"; ?></h1>
                        <p>Pilih jenis data untuk melihat dan mengelolanya. Akses mengikuti izin akun Anda.</p>
                    </div>
                    <?php if (($currentUser["role"] ?? "") === "admin"): ?>
                        <div class="heading-actions">
                            <a class="button secondary" href="users.php">Kelola user</a>
                        </div>
                    <?php endif; ?>
                </section>

                <?php if ($status !== ""): ?>
                    <div class="alert success" role="status"><?php echo adminDataEscape($status); ?></div>
                <?php endif; ?>
                <?php if ($databaseError !== ""): ?>
                    <div class="alert error" role="alert"><?php echo adminDataEscape($databaseError); ?></div>
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="alert error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?php echo adminDataEscape($error); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>

                <nav class="table-nav" aria-label="Navigasi data">
                    <?php foreach ($availableTables as $tableName => $table): ?>
                        <a
                            href="admin-data.php?table=<?php echo rawurlencode($tableName); ?>"
                            class="<?php echo $tableName === $selectedTableName ? "active" : ""; ?>"
                            <?php echo $tableName === $selectedTableName ? 'aria-current="page"' : ""; ?>
                        ><?php echo adminDataEscape($table["label"]); ?></a>
                    <?php endforeach; ?>
                </nav>
                <?php if (!$availableTables): ?>
                    <div class="alert error" role="alert">Akun Anda belum memiliki izin untuk melihat data apa pun. Hubungi admin.</div>
                <?php endif; ?>

                <?php foreach ($visibleTables as $tableName => $table): ?>
                    <?php
                    $primary = $table["primary"];
                    $editing = $formRecordIds[$tableName] !== "";
                    $fieldNames = array_keys($table["fields"]);
                    $canCreate = in_array("create", $userPermissions[$tableName], true);
                    $canUpdate = in_array("update", $userPermissions[$tableName], true);
                    $canDelete = in_array("delete", $userPermissions[$tableName], true);
                    $showForm = $editing ? $canUpdate : $canCreate;
                    ?>
                    <section class="panel" id="<?php echo adminDataEscape($tableName); ?>" aria-labelledby="<?php echo adminDataEscape($tableName); ?>-title">
                        <div class="panel-header">
                            <div>
                                <h2 id="<?php echo adminDataEscape($tableName); ?>-title">Data <?php echo adminDataEscape($table["label"]); ?></h2>
                                <p>Mengelola data <?php echo adminDataEscape(strtolower($table["label"])); ?>.</p>
                            </div>
                            <?php if ($editing && $canUpdate): ?>
                                <a class="button secondary" href="admin-data.php?table=<?php echo rawurlencode($tableName); ?>">Batal mengubah</a>
                            <?php endif; ?>
                        </div>
                        <?php if ($showForm): ?>
                            <form method="post" action="admin-data.php?table=<?php echo rawurlencode($tableName); ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo adminDataEscape($csrfToken); ?>">
                                <input type="hidden" name="table" value="<?php echo adminDataEscape($tableName); ?>">
                                <input type="hidden" name="action" value="save">
                                <input type="hidden" name="record_id" value="<?php echo $editing ? adminDataEscape($formRecordIds[$tableName]) : ""; ?>">
                                <div class="form-grid">
                                    <?php foreach ($table["fields"] as $fieldName => $field): ?>
                                        <div class="field">
                                            <label for="<?php echo adminDataEscape($tableName . "-" . $fieldName); ?>"><?php echo adminDataEscape($field["label"]); ?></label>
                                            <?php if ($field["type"] === "select"): ?>
                                                <select id="<?php echo adminDataEscape($tableName . "-" . $fieldName); ?>" name="<?php echo adminDataEscape($fieldName); ?>" required>
                                                    <option value="">Pilih <?php echo adminDataEscape(strtolower($field["label"])); ?></option>
                                                    <?php foreach ($optionsByTable[$field["source"]] as $optionId => $optionLabel): ?>
                                                        <option value="<?php echo adminDataEscape($optionId); ?>" <?php echo $formValues[$tableName][$fieldName] === $optionId ? "selected" : ""; ?>><?php echo adminDataEscape($optionId . " — " . $optionLabel); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php else: ?>
                                                <input
                                                    id="<?php echo adminDataEscape($tableName . "-" . $fieldName); ?>"
                                                    name="<?php echo adminDataEscape($fieldName); ?>"
                                                    type="<?php echo adminDataEscape($field["type"]); ?>"
                                                    value="<?php echo adminDataEscape($formValues[$tableName][$fieldName]); ?>"
                                                    <?php if (isset($field["max"])): ?>maxlength="<?php echo (int) $field["max"]; ?>"<?php endif; ?>
                                                    <?php if ($field["type"] === "number"): ?>min="0" step="1"<?php endif; ?>
                                                    required
                                                >
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="form-actions"><button class="button" type="submit"><?php echo $editing ? "Simpan perubahan" : "Tambah " . adminDataEscape(strtolower($table["label"])); ?></button></div>
                                </div>
                            </form>
                        <?php endif; ?>
                        <div class="table-tools">
                            <p><?php echo count($rowsByTable[$tableName]); ?> data tercatat</p>
                            <input class="search" type="search" data-table-search="<?php echo adminDataEscape($tableName); ?>" placeholder="Cari data <?php echo adminDataEscape(strtolower($table["label"])); ?>..." aria-label="Cari data <?php echo adminDataEscape(strtolower($table["label"])); ?>">
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th><?php echo adminDataEscape($primary); ?></th>
                                        <?php foreach ($table["fields"] as $field): ?><th><?php echo adminDataEscape($field["label"]); ?></th><?php endforeach; ?>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!$rowsByTable[$tableName]): ?>
                                        <tr><td class="empty" colspan="<?php echo count($fieldNames) + 2; ?>">Belum ada data untuk ditampilkan.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($rowsByTable[$tableName] as $row): ?>
                                        <?php
                                        $searchText = implode(" ", array_map(static function ($value): string {
                                            return (string) $value;
                                        }, $row));
                                        ?>
                                        <tr data-table-row="<?php echo adminDataEscape($tableName); ?>" data-search="<?php echo adminDataEscape(strtolower($searchText)); ?>">
                                            <td><?php echo adminDataEscape((string) $row[$primary]); ?></td>
                                            <?php foreach ($table["fields"] as $fieldName => $field): ?>
                                                <?php
                                                $cell = (string) $row[$fieldName];
                                                if ($field["type"] === "select") {
                                                    $cell = $cell . " — " . ($optionsByTable[$field["source"]][$cell] ?? "Tidak ditemukan");
                                                }
                                                ?>
                                                <td><?php echo adminDataEscape($cell); ?></td>
                                            <?php endforeach; ?>
                                            <td>
                                                <div class="actions">
                                                    <?php if ($canUpdate): ?>
                                                        <a class="small-action" href="admin-data.php?table=<?php echo rawurlencode($tableName); ?>&amp;edit=<?php echo rawurlencode((string) $row[$primary]); ?>" aria-label="Ubah data <?php echo adminDataEscape((string) $row[$primary]); ?>" title="Ubah">✎</a>
                                                    <?php endif; ?>
                                                    <?php if ($canDelete): ?>
                                                        <form class="inline-form" method="post" action="admin-data.php?table=<?php echo rawurlencode($tableName); ?>" data-confirm-message="Hapus data ini?">
                                                            <input type="hidden" name="csrf_token" value="<?php echo adminDataEscape($csrfToken); ?>">
                                                            <input type="hidden" name="table" value="<?php echo adminDataEscape($tableName); ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="record_id" value="<?php echo adminDataEscape((string) $row[$primary]); ?>">
                                                            <button class="small-action delete" type="submit" aria-label="Hapus data <?php echo adminDataEscape((string) $row[$primary]); ?>" title="Hapus">×</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endforeach; ?>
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
    <script src="assets/js/admin-data.js"></script>
</body>
</html>
