<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/user_store.php";

startAppSession();

$storedUsers = readAppUsers();
$adminExists = false;
foreach ($storedUsers as $storedUser) {
    if (is_array($storedUser) && ($storedUser["role"] ?? "") === "admin") {
        $adminExists = true;
        break;
    }
}

$setupKey = getenv("ADMIN_SETUP_KEY");
$bootstrapMode = !$adminExists;
$bootstrapAvailable = $bootstrapMode && is_string($setupKey) && $setupKey !== "";
$currentUser = getCurrentAppUser();
$canCreateAdmin = $bootstrapMode
    ? $bootstrapAvailable
    : (($currentUser["role"] ?? "") === "admin");
$restrictedSignup = $adminExists && !$canCreateAdmin;

if (empty($_SESSION["register_admin_csrf"])) {
    $_SESSION["register_admin_csrf"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["register_admin_csrf"];

$errors = [];
$success = "";
$name = "";
$username = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim((string) ($_POST["name"] ?? ""));
    $username = trim((string) ($_POST["username"] ?? ""));
    $email = strtolower(trim((string) ($_POST["email"] ?? "")));
    $password = (string) ($_POST["password"] ?? "");
    $passwordConfirmation = (string) ($_POST["password_confirmation"] ?? "");
    $submittedToken = (string) ($_POST["csrf_token"] ?? "");

    if (!$canCreateAdmin) {
        http_response_code(403);
        $errors[] = "Pendaftaran akun dikelola oleh administrator. Silakan hubungi admin untuk mendapatkan akses.";
    } elseif (!hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        $errors[] = "Permintaan tidak valid. Muat ulang halaman, lalu coba lagi.";
    } else {
        if ($bootstrapMode) {
            $submittedSetupKey = (string) ($_POST["setup_key"] ?? "");
            if (!$bootstrapAvailable || !hash_equals((string) $setupKey, $submittedSetupKey)) {
                $errors[] = "Kode bootstrap admin tidak valid atau belum dikonfigurasi.";
            }
        }

        if ($name === "" || strlen($name) > 100) {
            $errors[] = "Nama wajib diisi dan maksimal 100 karakter.";
        }
        if (!preg_match("/^[A-Za-z0-9._-]{3,32}$/", $username)) {
            $errors[] = "Username harus berisi 3–32 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors[] = "Masukkan alamat email yang valid.";
        }
        if (strlen($password) < 10 || strlen($password) > 72) {
            $errors[] = "Password harus berisi 10–72 karakter.";
        }
        if (!hash_equals($password, $passwordConfirmation)) {
            $errors[] = "Konfirmasi password tidak cocok.";
        }

        if (!$errors) {
            try {
                $newUserId = createAdminAccount($name, $username, $email, $password);
                if ($bootstrapMode) {
                    loginUser($newUserId, $username, "admin");
                    header("Location: dashboard.php");
                    exit;
                }

                $success = "Akun admin berhasil dibuat. Pengguna dapat masuk menggunakan email atau username.";
                $name = "";
                $username = "";
                $email = "";
            } catch (InvalidArgumentException $exception) {
                $errors[] = $exception->getMessage();
            } catch (RuntimeException $exception) {
                $errors[] = $exception->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | GemilangSolution</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <main class="auth-layout">
        <section class="auth-main" aria-labelledby="signup-title">
            <a class="auth-brand" href="index.php" aria-label="GemilangSolution, beranda">
                <img src="assets/images/gemilang-logo.svg" alt="">
                <span>Gemilang<span>Solution</span></span>
            </a>
            <div class="auth-content">
                <p class="auth-kicker">SIGN UP</p>
                <h1 id="signup-title">Create your account</h1>
                <p class="auth-subtitle">Akun workspace dibuat dan dikelola oleh administrator.</p>

                <?php if ($restrictedSignup): ?>
                    <p class="auth-notice" role="status">Pendaftaran publik dinonaktifkan. Hubungi administrator untuk mendapatkan akun dan izin akses.</p>
                <?php elseif ($bootstrapMode && $bootstrapAvailable): ?>
                    <p class="auth-notice">Buat admin pertama dengan kode bootstrap yang dikonfigurasi di server.</p>
                <?php elseif ($bootstrapMode): ?>
                    <div class="auth-flash error" role="alert">Belum ada admin. Atur variabel server <strong>ADMIN_SETUP_KEY</strong> untuk membuat akun admin pertama.</div>
                <?php else: ?>
                    <p class="auth-notice">Gunakan formulir ini untuk membuat akun admin baru. Peran staf dikelola melalui halaman Kelola User.</p>
                <?php endif; ?>

                <?php if ($errors): ?>
                    <div class="auth-flash error" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($success !== ""): ?>
                    <p class="auth-flash success" role="status"><?php echo htmlspecialchars($success, ENT_QUOTES, "UTF-8"); ?></p>
                <?php endif; ?>

                <?php if ($canCreateAdmin): ?>
                <form method="post" action="register.php" autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                    <?php if ($bootstrapMode): ?>
                        <div class="auth-field">
                            <label for="setup_key">Kode bootstrap admin</label>
                            <input id="setup_key" name="setup_key" type="password" autocomplete="off" required>
                        </div>
                    <?php endif; ?>
                    <div class="auth-field">
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" type="text" maxlength="100" autocomplete="name" placeholder="Nama admin" value="<?php echo htmlspecialchars($name, ENT_QUOTES, "UTF-8"); ?>" required>
                    </div>
                    <div class="auth-field">
                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" minlength="3" maxlength="32" autocomplete="username" placeholder="contoh: admin_baru" value="<?php echo htmlspecialchars($username, ENT_QUOTES, "UTF-8"); ?>" required>
                        <p class="auth-hint">3–32 karakter; huruf, angka, titik, garis bawah, atau tanda hubung.</p>
                    </div>
                    <div class="auth-field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" maxlength="254" autocomplete="email" placeholder="nama@email.com" value="<?php echo htmlspecialchars($email, ENT_QUOTES, "UTF-8"); ?>" required>
                    </div>
                    <div class="auth-field">
                        <label for="password">Password</label>
                        <div class="auth-input-wrap">
                            <input id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" placeholder="Minimal 10 karakter" required>
                            <button class="auth-toggle" type="button" aria-label="Tampilkan password" aria-controls="password">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="auth-field">
                        <label for="password_confirmation">Konfirmasi password</label>
                        <div class="auth-input-wrap">
                            <input id="password_confirmation" name="password_confirmation" type="password" minlength="10" maxlength="72" autocomplete="new-password" placeholder="Ulangi password" required>
                            <button class="auth-toggle" type="button" aria-label="Tampilkan konfirmasi password" aria-controls="password_confirmation">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button class="auth-submit" type="submit">Create admin account</button>
                </form>
                <?php endif; ?>

                <p class="auth-switch"><a href="<?php echo $canCreateAdmin && !$bootstrapMode ? "dashboard.php" : "login.php"; ?>"><?php echo $canCreateAdmin && !$bootstrapMode ? "&larr; Kembali ke dashboard" : "Sudah punya akun? Sign in"; ?></a></p>
                <p class="auth-footnote">&copy; <?php echo date("Y"); ?> GemilangSolution. Akses workspace dikelola dengan aman.</p>
            </div>
        </section>

        <aside class="auth-visual" aria-label="Workspace dokumen digital yang aman">
            <div class="auth-visual-content">
                <span class="visual-badge"><span aria-hidden="true"></span> AKSES SESUAI PERAN</span>
                <h2>Kolaborasi yang lebih rapi, dengan akses yang tepat.</h2>
                <p class="auth-visual-copy">Setiap akun diberikan oleh admin sesuai kebutuhan dan tanggung jawab tim.</p>
                <img class="auth-illustration" src="assets/images/auth-illustration.svg" alt="Ilustrasi kontrak digital dengan tanda persetujuan">
                <div class="visual-footnote">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3 19 6v5c0 4.5-2.8 7.8-7 10-4.2-2.2-7-5.5-7-10V6l7-3Z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    Pendaftaran terbatas untuk menjaga keamanan workspace.
                </div>
            </div>
        </aside>
    </main>
    <script src="assets/js/register.js"></script>
</body>
</html>
