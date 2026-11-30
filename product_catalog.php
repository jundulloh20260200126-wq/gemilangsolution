<?php
require_once __DIR__ . "/database.php";

function getProductCatalog(): array
{
    $result = databaseConnection()->query(
        "SELECT id_paket, nama_paket, speed, tipe, harga
         FROM paket
         ORDER BY harga ASC, id_paket ASC"
    );
    $products = [];

    while ($row = $result->fetch_assoc()) {
        $product = [
            "id" => (int) $row["id_paket"],
            "name" => $row["nama_paket"],
            "speed" => (int) $row["speed"],
            "type" => $row["tipe"],
            "price" => (int) $row["harga"],
        ];
        $products[(string) $product["id"]] = $product;
    }

    return $products;
}

function getProductById(int $productId): ?array
{
    $statement = databaseConnection()->prepare(
        "SELECT id_paket, nama_paket, speed, tipe, harga
         FROM paket
         WHERE id_paket = ?"
    );
    $statement->bind_param("i", $productId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$row) {
        return null;
    }

    return [
        "id" => (int) $row["id_paket"],
        "name" => $row["nama_paket"],
        "speed" => (int) $row["speed"],
        "type" => $row["tipe"],
        "price" => (int) $row["harga"],
    ];
}

function createSubscriptionOrder(int $productId, array $customer): int
{
    $connection = databaseConnection();
    $connection->begin_transaction();

    try {
        $customerStatement = $connection->prepare(
            "INSERT INTO pelanggan (nama_pelanggan, kontak, alamat, email)
             VALUES (?, ?, ?, ?)"
        );
        $customerStatement->bind_param(
            "ssss",
            $customer["name"],
            $customer["phone"],
            $customer["address"],
            $customer["email"]
        );
        $customerStatement->execute();
        $customerId = $connection->insert_id;
        $customerStatement->close();

        $orderStatement = $connection->prepare(
            "INSERT INTO transaksi (tgl, id_pelanggan, id_paket)
             VALUES (CURDATE(), ?, ?)"
        );
        $orderStatement->bind_param("ii", $customerId, $productId);
        $orderStatement->execute();
        $orderId = $connection->insert_id;
        $orderStatement->close();

        $connection->commit();
        return $orderId;
    } catch (Throwable $exception) {
        $connection->rollback();
        throw $exception;
    }
}

function formatProductPrice(int $amount): string
{
    return "Rp" . number_format($amount, 0, ",", ".");
}
