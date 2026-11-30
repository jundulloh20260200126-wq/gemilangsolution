<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/user_store.php";

startAppSession();

$currentUser = getCurrentAppUser();
if ($currentUser !== null) {
    header("Location: " . (($currentUser["role"] ?? "") === "admin" ? "dashboard.php" : "admin-data.php"));
    exit;
}

if (empty($_SESSION["login_csrf"])) {
    $_SESSION["login_csrf"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["login_csrf"];
$loginError = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = (string) ($_POST["csrf_token"] ?? "");
    $identifier = trim((string) ($_POST["email"] ?? ""));
    $password = (string) ($_POST["password"] ?? "");

    if (!hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        $loginError = "Permintaan tidak valid. Muat ulang halaman, lalu coba lagi.";
    } else {
        $user = findAppUserByLogin($identifier);

        if (
            $user !== null
            && isset($user["password_hash"], $user["id"], $user["username"])
            && isset(appUserRoles()[$user["role"] ?? ""])
            && ($user["active"] ?? true) === true
            && password_verify($password, (string) $user["password_hash"])
        ) {
            $role = (string) $user["role"];
            loginUser((int) $user["id"], (string) $user["username"], $role);
            header("Location: " . ($role === "admin" ? "dashboard.php" : "admin-data.php"));
            exit;
        }

        $loginError = "Email/username atau password tidak sesuai.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | GemilangSolution</title>
    <link rel="stylesheet" href="assets/css/login-page.css">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="auth-login-page">
    <main class="auth-layout">
        <section class="auth-main" aria-labelledby="signin-title">
            <a class="auth-brand" href="index.php" aria-label="GemilangSolution, beranda">
                <img src="assets/images/gemilang-logo.svg" alt="">
                <span>Gemilang<span>Solution</span></span>
            </a>
            <div class="auth-content">
                <p class="auth-kicker">SIGN IN</p>
                <h1 id="signin-title">Welcome back</h1>
                <p class="auth-subtitle">Masuk untuk melanjutkan ke workspace GemilangSolution.</p>

                <?php if ($loginError !== ""): ?>
                    <div class="auth-flash error" role="alert"><?php echo htmlspecialchars($loginError, ENT_QUOTES, "UTF-8"); ?></div>
                <?php endif; ?>

                <form method="post" action="" autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                    <div class="auth-field">
                        <label for="email">Email atau username</label>
                        <input
                            id="email"
                            name="email"
                            type="text"
                            placeholder="nama@email.com atau username"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="auth-field">
                        <label for="password">Password</label>
                        <div class="auth-input-wrap">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >
                            <button class="auth-toggle" type="button" aria-label="Tampilkan password" aria-controls="password">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="auth-options">
                        <label class="auth-remember">
                            <input type="checkbox" name="remember">
                            <span>Ingat saya</span>
                        </label>
                        <span>Lupa password? Hubungi admin.</span>
                    </div>

                    <button class="auth-submit" type="submit">Sign in</button>
                </form>

                <p class="auth-switch">Belum punya akun? <a href="register.php">Sign up</a></p>
                <p class="auth-footnote">&copy; <?php echo date("Y"); ?> GemilangSolution. Workspace yang aman untuk tim Anda.</p>
            </div>
        </section>

        <aside class="auth-visual" aria-label="Workspace dokumen digital yang aman">
            <div class="auth-visual-content">
                <span class="visual-badge"><span aria-hidden="true"></span> RUANG KERJA DIGITAL YANG AMAN</span>
                <h2>Dokumen penting, tersusun rapi dalam satu workspace.</h2>
                <p class="auth-visual-copy">Kelola proses dan kolaborasi tim dengan lebih jelas, efisien, dan terlindungi.</p>
                <img class="auth-illustration" src="assets/images/auth-illustration.svg" alt="Ilustrasi kontrak digital dengan tanda persetujuan">
                <div class="visual-footnote">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3 19 6v5c0 4.5-2.8 7.8-7 10-4.2-2.2-7-5.5-7-10V6l7-3Z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    Akses akun dilindungi dan hanya untuk pengguna berizin.
                </div>
            </div>
        </aside>
    </main>

    <script src="assets/js/login.js"></script>
</body>
</html>