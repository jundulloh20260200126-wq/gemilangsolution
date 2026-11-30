<?php

function appUserRoles(): array
{
    return [
        "admin" => "Admin",
        "teknisi" => "Teknisi",
        "keuangan" => "Keuangan",
    ];
}

function appUserEmailFromUsername(string $username): string
{
    if (trim($username) === "") {
        return "";
    }

    $localPart = preg_replace('/\.{2,}/', '.', strtolower($username));
    $localPart = trim((string) $localPart, ".");
    if ($localPart === "") {
        $localPart = "user";
    }

    return $localPart . "@gemilang.test";
}

function appUserRoleTables(string $role): array
{
    if ($role === "admin") {
        return ["paket", "pelanggan", "transaksi", "network", "karyawan"];
    }
    if ($role === "teknisi") {
        return ["pelanggan"];
    }
    if ($role === "keuangan") {
        return ["transaksi"];
    }

    return [];
}

function appUserPermissionActions(): array
{
    return ["view", "create", "update", "delete"];
}

function defaultAppUserPermissions(string $role): array
{
    if ($role === "admin") {
        $permissions = [];
        foreach (appUserRoleTables($role) as $table) {
            $permissions[$table] = appUserPermissionActions();
        }
        return $permissions;
    }

    $permissions = [];
    foreach (appUserRoleTables($role) as $table) {
        $permissions[$table] = ["view"];
    }
    return $permissions;
}

function normalizeAppUserPermissions(string $role, $permissions): array
{
    if ($role === "admin") {
        return defaultAppUserPermissions($role);
    }
    if (!is_array($permissions)) {
        return defaultAppUserPermissions($role);
    }

    $normalized = [];
    foreach (appUserRoleTables($role) as $table) {
        $granted = $permissions[$table] ?? [];
        if (!is_array($granted)) {
            $granted = [];
        }
        $granted = array_values(array_filter($granted, "is_string"));
        $granted = array_values(array_intersect(appUserPermissionActions(), $granted));
        if (array_intersect($granted, ["create", "update", "delete"])) {
            $granted[] = "view";
        }
        $normalized[$table] = array_values(array_unique($granted));
    }

    return $normalized;
}

function readAppUsers(): array
{
    $path = __DIR__ . "/data/users.json";
    $handle = fopen($path, "r");

    if ($handle === false) {
        throw new RuntimeException("Data akun tidak dapat dibuka.");
    }

    try {
        if (!flock($handle, LOCK_SH)) {
            throw new RuntimeException("Data akun sedang tidak dapat dibaca.");
        }

        rewind($handle);
        $contents = stream_get_contents($handle);
        if ($contents === false) {
            throw new RuntimeException("Data akun tidak dapat dibaca.");
        }

        try {
            $users = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("Format data akun tidak valid.", 0, $exception);
        }

        if (!is_array($users)) {
            throw new RuntimeException("Format data akun tidak valid.");
        }

        return $users;
    } finally {
        if (is_resource($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}

function findAppUserByLogin(string $identifier): ?array
{
    $needle = strtolower(trim($identifier));

    foreach (readAppUsers() as $user) {
        if (!is_array($user)) {
            continue;
        }

        $email = strtolower((string) ($user["email"] ?? ""));
        $username = strtolower((string) ($user["username"] ?? ""));

        if ($needle !== "" && ($needle === $email || $needle === $username)) {
            return $user;
        }
    }

    return null;
}

function findAppUserById(int $id): ?array
{
    foreach (readAppUsers() as $user) {
        if (is_array($user) && (int) ($user["id"] ?? 0) === $id) {
            $role = (string) ($user["role"] ?? "");
            $user["permissions"] = normalizeAppUserPermissions($role, $user["permissions"] ?? null);
            $user["active"] = ($user["active"] ?? true) === true;
            return $user;
        }
    }

    return null;
}

function writeLockedAppUsers($handle, array $users): void
{
    try {
        $encoded = json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException("Data akun tidak dapat dikodekan.", 0, $exception);
    }

    rewind($handle);
    $contents = $encoded . PHP_EOL;
    if (
        !ftruncate($handle, 0)
        || fwrite($handle, $contents) !== strlen($contents)
        || !fflush($handle)
    ) {
        throw new RuntimeException("Data akun tidak dapat disimpan.");
    }
}

function readLockedAppUsers($handle): array
{
    rewind($handle);
    $contents = stream_get_contents($handle);
    if ($contents === false) {
        throw new RuntimeException("Data akun tidak dapat dibaca.");
    }

    try {
        $users = json_decode($contents !== "" ? $contents : "[]", true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException("Format data akun tidak valid.", 0, $exception);
    }

    if (!is_array($users)) {
        throw new RuntimeException("Format data akun tidak valid.");
    }

    return $users;
}

function createAppUser(
    string $name,
    string $username,
    string $email,
    string $password,
    string $role,
    array $permissions
): int {
    if (!isset(appUserRoles()[$role])) {
        throw new InvalidArgumentException("Peran pengguna tidak dikenal.");
    }

    $path = __DIR__ . "/data/users.json";
    $handle = fopen($path, "c+");
    if ($handle === false) {
        throw new RuntimeException("Data akun tidak dapat dibuka untuk disimpan.");
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException("Data akun sedang tidak dapat diperbarui.");
        }

        $users = readLockedAppUsers($handle);
        $normalizedEmail = strtolower($email);
        $normalizedUsername = strtolower($username);
        foreach ($users as $user) {
            if (!is_array($user)) {
                continue;
            }
            if (strtolower((string) ($user["email"] ?? "")) === $normalizedEmail) {
                throw new InvalidArgumentException("Email tersebut sudah terdaftar.");
            }
            if (strtolower((string) ($user["username"] ?? "")) === $normalizedUsername) {
                throw new InvalidArgumentException("Username tersebut sudah digunakan.");
            }
        }

        $id = 1;
        foreach ($users as $user) {
            $id = max($id, (int) ($user["id"] ?? 0) + 1);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException("Password tidak dapat diproses.");
        }

        $users[] = [
            "id" => $id,
            "name" => $name,
            "username" => $username,
            "email" => $email,
            "password_hash" => $passwordHash,
            "role" => $role,
            "permissions" => normalizeAppUserPermissions($role, $permissions),
            "active" => true,
            "created_at" => date(DATE_ATOM),
        ];

        writeLockedAppUsers($handle, $users);
        return $id;
    } finally {
        if (is_resource($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}

function createAdminAccount(string $name, string $username, string $email, string $password): int
{
    return createAppUser($name, $username, $email, $password, "admin", []);
}

function updateAppUser(
    int $id,
    string $name,
    string $username,
    string $email,
    string $role,
    array $permissions,
    int $actorId
): void {
    if (!isset(appUserRoles()[$role])) {
        throw new InvalidArgumentException("Peran pengguna tidak dikenal.");
    }
    if ($id === $actorId && $role !== "admin") {
        throw new InvalidArgumentException("Peran akun admin yang sedang digunakan tidak dapat diubah.");
    }

    $path = __DIR__ . "/data/users.json";
    $handle = fopen($path, "c+");
    if ($handle === false) {
        throw new RuntimeException("Data akun tidak dapat dibuka untuk diperbarui.");
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException("Data akun sedang tidak dapat diperbarui.");
        }

        $users = readLockedAppUsers($handle);
        $targetIndex = null;
        $currentRole = "";

        foreach ($users as $index => $user) {
            if (!is_array($user)) {
                continue;
            }
            if ((int) ($user["id"] ?? 0) === $id) {
                $targetIndex = $index;
                $currentRole = (string) ($user["role"] ?? "");
                continue;
            }
            if (strtolower((string) ($user["email"] ?? "")) === strtolower($email)) {
                throw new InvalidArgumentException("Email tersebut sudah digunakan.");
            }
            if (strtolower((string) ($user["username"] ?? "")) === strtolower($username)) {
                throw new InvalidArgumentException("Username tersebut sudah digunakan.");
            }
        }

        if ($targetIndex === null) {
            throw new InvalidArgumentException("Pengguna yang akan diubah tidak ditemukan.");
        }

        if ($currentRole === "admin" && $role !== "admin") {
            $otherActiveAdmins = 0;
            foreach ($users as $index => $user) {
                if ($index !== $targetIndex && is_array($user)
                    && ($user["role"] ?? "") === "admin"
                    && ($user["active"] ?? true) === true
                ) {
                    $otherActiveAdmins++;
                }
            }
            if ($otherActiveAdmins === 0) {
                throw new InvalidArgumentException("Setidaknya satu akun admin harus tetap ada.");
            }
        }

        $users[$targetIndex]["name"] = $name;
        $users[$targetIndex]["username"] = $username;
        $users[$targetIndex]["email"] = $email;
        $users[$targetIndex]["role"] = $role;
        $users[$targetIndex]["permissions"] = normalizeAppUserPermissions($role, $permissions);
        $users[$targetIndex]["active"] = ($users[$targetIndex]["active"] ?? true) === true;

        writeLockedAppUsers($handle, $users);
    } finally {
        if (is_resource($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
