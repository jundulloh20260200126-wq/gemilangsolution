<?php

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set("session.use_strict_mode", "1");
        ini_set("session.cookie_httponly", "1");

        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") {
            ini_set("session.cookie_secure", "1");
        }

        session_start();
    }
}

function isLoggedIn(): bool
{
    startAppSession();
    return isset($_SESSION["logged_in"]) && $_SESSION["logged_in"] === true;
}

function loginUser(int $userId, string $username, string $role = "customer"): void
{
    startAppSession();

    session_regenerate_id(true);

    $_SESSION["logged_in"] = true;
    $_SESSION["user_id"] = $userId;
    $_SESSION["username"] = $username;
    $_SESSION["role"] = $role;
    $_SESSION["login_time"] = time();
}

function requireLogin(string $loginPage = "login.php"): void
{
    if (!isLoggedIn()) {
        header("Location: " . $loginPage);
        exit;
    }
}

function requireAdmin(string $loginPage = "login.php"): void
{
    $user = requireCurrentAppUser($loginPage);
    if (($user["role"] ?? "") !== "admin") {
        header("Location: " . $loginPage);
        exit;
    }
}

function getCurrentAppUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    require_once __DIR__ . "/user_store.php";
    $userId = (int) ($_SESSION["user_id"] ?? 0);
    if ($userId < 1) {
        return null;
    }

    $user = findAppUserById($userId);
    if ($user === null
        || ($user["active"] ?? false) !== true
        || !isset(appUserRoles()[$user["role"] ?? ""])
    ) {
        return null;
    }

    return $user;
}

function requireCurrentAppUser(string $loginPage = "login.php"): array
{
    if (!isLoggedIn()) {
        header("Location: " . $loginPage);
        exit;
    }

    $user = getCurrentAppUser();
    if ($user === null) {
        logoutUser($loginPage);
    }

    return $user;
}

function currentUserCan(string $table, string $action): bool
{
    $user = getCurrentAppUser();
    if ($user === null) {
        return false;
    }
    if (($user["role"] ?? "") === "admin") {
        return in_array($table, appUserRoleTables("admin"), true)
            && in_array($action, appUserPermissionActions(), true);
    }

    $permissions = $user["permissions"] ?? [];
    return isset($permissions[$table])
        && in_array($action, $permissions[$table], true);
}

function getLoggedInUser(): array
{
    startAppSession();

    return [
        "id" => $_SESSION["user_id"] ?? null,
        "username" => $_SESSION["username"] ?? null,
        "role" => $_SESSION["role"] ?? null,
        "login_time" => $_SESSION["login_time"] ?? null,
    ];
}

function getLogoutCsrfToken(): string
{
    startAppSession();

    if (empty($_SESSION["logout_csrf"])) {
        $_SESSION["logout_csrf"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["logout_csrf"];
}

function logoutUser(string $loginPage = "login.php"): void
{
    startAppSession();

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
    header("Location: " . $loginPage);
    exit;
}