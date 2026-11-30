<?php
require_once __DIR__ . "/session.php";

startAppSession();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $currentUser = getCurrentAppUser();
    $destination = $currentUser === null
        ? "login.php"
        : ((($currentUser["role"] ?? "") === "admin") ? "products.php" : "admin-data.php");
    header("Location: " . $destination);
    exit;
}

$expectedToken = $_SESSION["logout_csrf"] ?? null;
$submittedToken = $_POST["csrf_token"] ?? null;
if (
    !is_string($expectedToken)
    || $expectedToken === ""
    || !is_string($submittedToken)
    || !hash_equals($expectedToken, $submittedToken)
) {
    http_response_code(400);
    header("Content-Type: text/plain; charset=UTF-8");
    exit("Permintaan logout tidak valid. Muat ulang halaman, lalu coba lagi.");
}

requireCurrentAppUser("login.php");
logoutUser("login.php");
