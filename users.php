<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/user_store.php";

requireAdmin("login.php");
startAppSession();
$logoutCsrfToken = getLogoutCsrfToken();

function userManagementEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function userManagementPostValue(string $key): string
{
    $value = $_POST[$key] ?? "";
    return is_scalar($value) ? (string) $value : "";
}

$roleLabels = appUserRoles();
$tableLabels = [
    "paket" => "Paket",
    "pelanggan" => "Pelanggan",
    "transaksi" => "Transaksi",
    "network" => "Network",
    "karyawan" => "Karyawan",
];
$actionLabels = [
    "view" => "Lihat",
    "create" => "Tambah",
    "update" => "Ubah",
    "delete" => "Hapus",
];
$currentUser = requireCurrentAppUser("login.php");

if (empty($_SESSION["users_csrf"])) {
    $_SESSION["users_csrf"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["users_csrf"];

$errors = [];
$success = (string) ($_GET["status"] ?? "") === "saved" ? "Data pengguna berhasil disimpan." : "";
$users = [];
$storageError = "";
$form = [
    "id" => "",
    "username" => "",
    "email" => "",
    "role" => "teknisi",
    "permissions" => defaultAppUserPermissions("teknisi"),
];

try {
    $users = readAppUsers();
} catch (RuntimeException $exception) {
    $storageError = $exception->getMessage();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rawId = trim(userManagementPostValue("id"));
    $userId = $rawId === "" ? null : filter_var($rawId, FILTER_VALIDATE_INT);
    $form = [
        "id" => $rawId,
        "username" => trim(userManagementPostValue("username")),
        "email" => "",
        "role" => userManagementPostValue("role"),
        "permissions" => is_array($_POST["permissions"] ?? null) ? $_POST["permissions"] : [],
    ];
    $form["email"] = appUserEmailFromUsername($form["username"]);
    $submittedToken = userManagementPostValue("csrf_token");

    if (!hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        $errors[] = "Permintaan tidak valid. Muat ulang halaman, lalu coba lagi.";
    } elseif ($storageError !== "") {
        $errors[] = "Data akun tidak tersedia untuk diperbarui.";
    } else {
        if ($rawId !== "" && ($userId === false || $userId === null)) {
            $errors[] = "ID pengguna tidak valid.";
        }
        $validUsername = preg_match("/^[A-Za-z0-9._-]{3,32}$/", $form["username"]) === 1;
        if (!$validUsername) {
            $errors[] = "Username harus berisi 3–32 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.";
        }
        if ($validUsername && (!filter_var($form["email"], FILTER_VALIDATE_EMAIL) || strlen($form["email"]) > 254)) {
            $errors[] = "Masukkan alamat email yang valid.";
        }
        if (!isset($roleLabels[$form["role"]])) {
            $errors[] = "Peran pengguna tidak dikenal.";
        }

        $password = userManagementPostValue("password");
        if ($userId === null && (strlen($password) < 10 || strlen($password) > 72)) {
            $errors[] = "Password akun baru harus berisi 10–72 karakter.";
        }

        $permissions = normalizeAppUserPermissions($form["role"], $form["permissions"]);
        $form["permissions"] = $permissions;

        if (!$errors) {
            try {
                if ($userId === null) {
                    createAppUser(
                        $form["username"],
                        $form["username"],
                        $form["email"],
                        $password,
                        $form["role"],
                        $permissions
                    );
                } else {
                    updateAppUser(
                        $userId,
                        $form["username"],
                        $form["username"],
                        $form["email"],
                        $form["role"],
                        $permissions,
                        (int) $currentUser["id"]
                    );
                }

                header("Location: users.php?status=saved");
                exit;
            } catch (InvalidArgumentException $exception) {
                $errors[] = $exception->getMessage();
            } catch (RuntimeException $exception) {
                $errors[] = $exception->getMessage();
            }
        }
    }
}

$editing = $form["id"] !== "";
$editingSelf = $editing && (int) $form["id"] === (int) $currentUser["id"];
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $editId = filter_var($_GET["edit"] ?? null, FILTER_VALIDATE_INT);
    if ($editId !== false && $editId !== null) {
        foreach ($users as $user) {
            if (is_array($user) && (int) ($user["id"] ?? 0) === $editId) {
                $form = [
                    "id" => (string) $editId,
                    "username" => (string) ($user["username"] ?? ""),
                    "email" => appUserEmailFromUsername((string) ($user["username"] ?? "")),
                    "role" => (string) ($user["role"] ?? ""),
                    "permissions" => normalizeAppUserPermissions(
                        (string) ($user["role"] ?? ""),
                        $user["permissions"] ?? null
                    ),
                ];
                break;
            }
        }
    }
    $editing = $form["id"] !== "";
    $editingSelf = $editing && (int) $form["id"] === (int) $currentUser["id"];
}

$formRole = isset($roleLabels[$form["role"]]) ? $form["role"] : "teknisi";
$formPermissions = normalizeAppUserPermissions($formRole, $form["permissions"]);
$userCount = count(array_filter($users, "is_array"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User | GemilangSolution</title>
    <link rel="stylesheet" href="assets/css/users.css">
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
            <a class="side-link" href="dashboard.php" aria-label="Dashboard" title="Dashboard"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg><span class="side-link-label">Dashboard</span></a>
            <a class="side-link" href="products.php" aria-label="Paket internet" title="Paket internet"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4V7Z"/><path d="m3 7 9 4 9-4M12 11v10"/></svg><span class="side-link-label">Paket internet</span></a>
            <a class="side-link" href="admin-data.php" aria-label="Data database" title="Data database"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/></svg><span class="side-link-label">Data database</span></a>
            <a class="side-link active" href="users.php" aria-current="page" aria-label="Kelola user" title="Kelola user"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg><span class="side-link-label">Kelola user</span></a>
            <a class="side-link" href="register.php" aria-label="Daftarkan admin" title="Daftarkan admin"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg><span class="side-link-label">Daftarkan admin</span></a>
            </nav>
            <div class="sidebar-bottom">
                <a class="side-link" href="index.php" aria-label="Halaman utama" title="Halaman utama"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/></svg><span class="side-link-label">Halaman utama</span></a>
                <form class="logout-form" method="post" action="logout.php">
                    <input type="hidden" name="csrf_token" value="<?php echo userManagementEscape($logoutCsrfToken); ?>">
                    <button class="side-link" type="submit" aria-label="Keluar" title="Keluar"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg><span class="side-link-label">Keluar</span></button>
                </form>
            </div>
        </aside>
        <div class="main">
            <header class="topbar">
                <div class="breadcrumb"><strong>Kelola user dan izin</strong></div>
            </header>
            <main class="content">
                <section class="heading">
                    <div>
                        <p class="eyebrow">Akses dan akun</p>
                        <h1>Kelola user</h1>
                        <p>Tentukan data yang dapat diakses dan tindakan yang boleh dilakukan setiap user.</p>
                    </div>
                    <a class="button secondary" href="admin-data.php">Kembali ke data</a>
                </section>

                <?php if ($success !== ""): ?><div class="alert success" role="status"><?php echo userManagementEscape($success); ?></div><?php endif; ?>
                <?php if ($storageError !== ""): ?><div class="alert error" role="alert"><?php echo userManagementEscape($storageError); ?></div><?php endif; ?>
                <?php if ($errors): ?><div class="alert error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?php echo userManagementEscape($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

                <section class="panel" id="user-form">
                    <div class="panel-header">
                        <h2><?php echo $editing ? "Ubah akun dan izin" : "Tambah user"; ?></h2>
                        <p>Admin memiliki akses penuh. Teknisi dibatasi ke pelanggan dan keuangan ke transaksi.</p>
                    </div>
                    <?php if ($editingSelf): ?>
                        <div class="alert error" role="alert">Akun admin yang sedang digunakan tidak dapat diubah dari halaman ini.</div>
                    <?php else: ?>
                        <form method="post" action="users.php#user-form">
                            <input type="hidden" name="csrf_token" value="<?php echo userManagementEscape($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo userManagementEscape($form["id"]); ?>">
                            <div class="form-grid">
                                <div class="field">
                                    <label for="username">Username</label>
                                    <input id="username" name="username" maxlength="32" pattern="[A-Za-z0-9._\-]{3,32}" value="<?php echo userManagementEscape($form["username"]); ?>" required>
                                </div>
                                <div class="field">
                                    <label for="email-preview">Email otomatis</label>
                                    <input id="email-preview" type="email" value="<?php echo userManagementEscape($form["email"]); ?>" readonly aria-describedby="email-help">
                                    <p class="field-help" id="email-help">Dibuat dari username dengan domain gemilang.test.</p>
                                </div>
                                <?php if (!$editing): ?>
                                    <div class="field">
                                        <label for="password">Password awal</label>
                                        <input id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required>
                                    </div>
                                <?php endif; ?>
                                <div class="field">
                                    <label for="role">Peran</label>
                                    <select id="role" name="role" required>
                                        <?php foreach ($roleLabels as $role => $label): ?>
                                            <option value="<?php echo userManagementEscape($role); ?>" <?php echo $formRole === $role ? "selected" : ""; ?>><?php echo userManagementEscape($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="permissions">
                                    <h3>Izin akses data</h3>
                                    <p>Izin awal user baru hanya untuk melihat. Admin dapat mengaktifkan tambah, ubah, atau hapus sesuai kebutuhan.</p>
                                    <div class="role-permissions" data-role-permissions="admin">
                                        <p>Admin otomatis memiliki izin lihat, tambah, ubah, dan hapus pada semua data.</p>
                                    </div>
                                    <?php foreach (["teknisi", "keuangan"] as $role): ?>
                                        <?php $roleFormPermissions = $formRole === $role ? $formPermissions : defaultAppUserPermissions($role); ?>
                                        <div class="role-permissions <?php echo $formRole === $role ? "active" : ""; ?>" data-role-permissions="<?php echo userManagementEscape($role); ?>">
                                            <?php foreach (appUserRoleTables($role) as $table): ?>
                                                <div class="permission-row">
                                                    <strong><?php echo userManagementEscape($tableLabels[$table]); ?></strong>
                                                    <?php foreach ($actionLabels as $action => $label): ?>
                                                        <?php $checked = in_array($action, $roleFormPermissions[$table] ?? [], true); ?>
                                                        <label>
                                                            <input type="checkbox" name="permissions[<?php echo userManagementEscape($table); ?>][]" value="<?php echo userManagementEscape($action); ?>" <?php echo $checked ? "checked" : ""; ?>>
                                                            <?php echo userManagementEscape($label); ?>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="form-actions">
                                    <button class="button" type="submit" <?php echo $storageError !== "" ? "disabled" : ""; ?>><?php echo $editing ? "Simpan perubahan" : "Buat akun"; ?></button>
                                    <?php if ($editing): ?><a class="button secondary" href="users.php">Batal</a><?php endif; ?>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </section>

                <section class="panel" aria-labelledby="user-list-title">
                    <div class="panel-header">
                        <h2 id="user-list-title">Daftar user</h2>
                        <p>Perubahan izin berlaku pada permintaan berikutnya.</p>
                    </div>
                    <div class="table-tools">
                        <p><?php echo $userCount; ?> akun</p>
                        <input class="search" id="user-search" type="search" placeholder="Cari nama, username, email, atau peran..." aria-label="Cari user">
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Peran</th><th>Izin data</th><th>Aksi</th></tr></thead>
                            <tbody id="user-rows">
                                <?php if (!$userCount): ?><tr><td class="empty" colspan="6">Belum ada akun.</td></tr><?php endif; ?>
                                <?php foreach ($users as $user): ?>
                                    <?php if (!is_array($user)): continue; endif; ?>
                                    <?php
                                    $role = (string) ($user["role"] ?? "");
                                    $permissions = normalizeAppUserPermissions($role, $user["permissions"] ?? null);
                                    $accessLabels = [];
                                    foreach ($permissions as $table => $actions) {
                                        if ($actions) {
                                            $actionNames = array_map(static function (string $action) use ($actionLabels): string {
                                                return $actionLabels[$action] ?? $action;
                                            }, $actions);
                                            $accessLabels[] = ($tableLabels[$table] ?? $table) . ": " . implode(", ", $actionNames);
                                        }
                                    }
                                    $userId = (int) ($user["id"] ?? 0);
                                    $isCurrentUser = $userId === (int) $currentUser["id"];
                                    $searchText = strtolower(implode(" ", [
                                        (string) ($user["name"] ?? ""),
                                        (string) ($user["username"] ?? ""),
                                        (string) ($user["email"] ?? ""),
                                        $roleLabels[$role] ?? $role,
                                    ]));
                                    ?>
                                    <tr data-user-row data-search="<?php echo userManagementEscape($searchText); ?>">
                                        <td><?php echo userManagementEscape((string) ($user["name"] ?? "")); ?></td>
                                        <td><?php echo userManagementEscape((string) ($user["username"] ?? "")); ?></td>
                                        <td><?php echo userManagementEscape((string) ($user["email"] ?? "")); ?></td>
                                        <td><span class="role-badge"><?php echo userManagementEscape($roleLabels[$role] ?? $role); ?></span></td>
                                        <td class="access-list"><?php echo userManagementEscape($accessLabels ? implode(" · ", $accessLabels) : "Tidak ada izin data"); ?></td>
                                        <td>
                                            <?php if (!$isCurrentUser): ?>
                                                <a class="small-action" href="users.php?edit=<?php echo $userId; ?>#user-form" aria-label="Ubah izin <?php echo userManagementEscape((string) ($user["username"] ?? "")); ?>" title="Ubah user">✎</a>
                                            <?php else: ?>
                                                Akun Anda
                                            <?php endif; ?>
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
    <script src="assets/js/users.js"></script>
</body>
</html>
