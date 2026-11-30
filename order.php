<?php
require_once __DIR__ . "/product_catalog.php";
require_once __DIR__ . "/session.php";

$productId = filter_var(
    $_SERVER["REQUEST_METHOD"] === "POST" ? ($_POST["product"] ?? null) : ($_GET["product"] ?? null),
    FILTER_VALIDATE_INT
);
$product = $productId === false || $productId === null ? null : getProductById((int) $productId);

if ($product === null) {
    http_response_code(404);
}

startAppSession();
if (empty($_SESSION["order_csrf"])) {
    $_SESSION["order_csrf"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["order_csrf"];

$errors = [];
$orderSubmitted = false;
$orderId = 0;
$whatsappUrl = "";
$customerName = "";
$customerPhone = "";
$customerEmail = "";
$customerAddress = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $product !== null) {
    $customerName = trim((string) ($_POST["name"] ?? ""));
    $customerPhone = trim((string) ($_POST["phone"] ?? ""));
    $customerEmail = trim((string) ($_POST["email"] ?? ""));
    $customerAddress = trim((string) ($_POST["address"] ?? ""));
    $submittedToken = (string) ($_POST["csrf_token"] ?? "");
    $customerNameLength = iconv_strlen($customerName, "UTF-8");
    $customerEmailLength = iconv_strlen($customerEmail, "UTF-8");
    $customerAddressLength = iconv_strlen($customerAddress, "UTF-8");

    if (!hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        $errors[] = "Permintaan tidak valid. Muat ulang halaman, lalu coba lagi.";
    }

    if ($customerName === "" || $customerNameLength === false || $customerNameLength > 30) {
        $errors[] = "Nama wajib diisi dan maksimal 30 karakter.";
    }
    if (!preg_match("/^[0-9+()\\-\\s]{8,15}$/", $customerPhone)) {
        $errors[] = "Masukkan nomor telepon yang valid (8–15 karakter).";
    }
    if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL) || $customerEmailLength === false || $customerEmailLength > 80) {
        $errors[] = "Masukkan email valid (maksimal 80 karakter).";
    }
    if ($customerAddress === "" || $customerAddressLength === false || $customerAddressLength > 80) {
        $errors[] = "Alamat pemasangan wajib diisi dan maksimal 80 karakter.";
    }

    if (!$errors) {
        try {
            $orderId = createSubscriptionOrder((int) $product["id"], [
                "name" => $customerName,
                "phone" => $customerPhone,
                "email" => $customerEmail,
                "address" => $customerAddress,
            ]);
            $orderSubmitted = true;
            $whatsappMessage = implode("\n", [
                "Permintaan pemasangan internet GemilangSolution",
                "Nomor permintaan: #" . $orderId,
                "Nama: " . $customerName,
                "Paket: " . ucwords($product["name"]),
                "Kecepatan: " . number_format($product["speed"], 0, ",", ".") . " Mbps",
                "Harga: " . formatProductPrice($product["price"]) . "/bulan",
                "Nomor telepon: " . $customerPhone,
                "Email: " . $customerEmail,
                "Alamat pemasangan: " . $customerAddress,
            ]);
            $whatsappUrl = "https://wa.me/6289516149308?text=" . rawurlencode($whatsappMessage);
        } catch (Throwable $exception) {
            error_log("Subscription order failed: " . $exception->getMessage());
            $errors[] = "Permintaan pemasangan belum dapat disimpan. Silakan coba lagi.";
        }
    }
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product ? "Pesan " . escape(ucwords($product["name"])) : "Paket tidak ditemukan"; ?> | GemilangSolution</title>
    <link rel="stylesheet" href="assets/css/order.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php">
            <img class="brand-logo" src="assets/images/gemilang-logo.svg" alt="">
            <span class="brand-name">Gemilang<span>Solution</span></span>
        </a>
        <a class="back-link" href="index.php#paket">&larr; Kembali ke paket</a>
    </header>

    <?php if ($product === null): ?>
        <main class="not-found">
            <p class="eyebrow">Paket tidak ditemukan</p>
            <h1>Paket internet ini tidak tersedia.</h1>
            <p>Silakan kembali ke halaman utama dan pilih paket yang masih tersedia.</p>
            <a class="back-link" href="index.php#paket">Lihat semua paket &rarr;</a>
        </main>
    <?php else: ?>
        <main class="page">
            <p class="eyebrow">Paket internet GemilangSolution</p>
            <h1>Ajukan pemasangan</h1>
            <p class="intro">Paket pilihanmu dan informasi kontak akan digunakan untuk menindaklanjuti pemasangan.</p>

            <div class="order-layout">
                <article class="product-card">
                    <div class="product-art">
                        <div class="product-object" aria-hidden="true">
                            <?php echo number_format($product["speed"], 0, ",", "."); ?>
                            <small>Mbps</small>
                        </div>
                    </div>
                    <div class="product-details">
                        <p class="category"><?php echo escape($product["type"]); ?></p>
                        <h2><?php echo escape(ucwords($product["name"])); ?></h2>
                        <p class="description">Kecepatan hingga <?php echo number_format($product["speed"], 0, ",", "."); ?> Mbps. Tim GemilangSolution akan mengonfirmasi ketersediaan jaringan di alamat Anda.</p>
                        <div class="price"><?php echo formatProductPrice($product["price"]); ?><span class="per-month">per bulan</span></div>
                    </div>
                </article>

                <section class="form-card" aria-labelledby="form-title">
                    <h2 id="form-title">Informasi pemasangan</h2>
                    <p class="form-copy">Lengkapi detail agar tim kami dapat menghubungi Anda.</p>

                    <?php if ($errors): ?>
                        <div class="messages" role="alert">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo escape($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="order.php">
                        <input type="hidden" name="csrf_token" value="<?php echo escape($csrfToken); ?>">
                        <input type="hidden" name="product" value="<?php echo (int) $product["id"]; ?>">
                        <div class="field">
                            <label for="name">Nama lengkap</label>
                            <input id="name" name="name" type="text" maxlength="30" autocomplete="name" value="<?php echo escape($customerName); ?>" required>
                        </div>
                        <div class="field">
                            <label for="phone">Nomor telepon</label>
                            <input id="phone" name="phone" type="tel" maxlength="15" autocomplete="tel" placeholder="08xxxxxxxxxx" value="<?php echo escape($customerPhone); ?>" required>
                        </div>
                        <div class="field">
                            <label for="email">Email</label>
                            <input id="email" name="email" type="email" maxlength="80" autocomplete="email" value="<?php echo escape($customerEmail); ?>" required>
                        </div>
                        <div class="field">
                            <label for="address">Alamat pemasangan</label>
                            <textarea id="address" name="address" maxlength="80" autocomplete="street-address" required><?php echo escape($customerAddress); ?></textarea>
                        </div>
                        <button class="submit" type="submit">Kirim permintaan pemasangan</button>
                        <p class="notice">Permintaan akan dicatat di database. Tim GemilangSolution akan menghubungi Anda untuk konfirmasi jaringan dan pembayaran.</p>
                    </form>

                    <?php if ($orderSubmitted): ?>
                        <div class="confirmation" role="status">
                            <h2>Permintaan pemasangan tercatat</h2>
                            <p>Terima kasih, <strong><?php echo escape($customerName); ?></strong>. Tim kami akan menghubungi Anda.</p>
                            <p>Nomor permintaan: <strong>#<?php echo $orderId; ?></strong></p>
                            <p>Paket: <strong><?php echo escape(ucwords($product["name"])); ?></strong> — <?php echo formatProductPrice($product["price"]); ?>/bulan</p>
                            <p>Konfirmasi ketersediaan jaringan dan pembayaran dilakukan oleh tim GemilangSolution.</p>
                            <a class="whatsapp-submit" href="<?php echo escape($whatsappUrl); ?>" target="_blank" rel="noopener noreferrer">
                                Kirim permintaan via WhatsApp <span aria-hidden="true">↗</span>
                            </a>
                            <p class="whatsapp-note">WhatsApp akan terbuka dengan detail terisi. Tekan tombol Kirim di WhatsApp untuk mengirim permintaan.</p>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    <?php endif; ?>
</body>
</html>
