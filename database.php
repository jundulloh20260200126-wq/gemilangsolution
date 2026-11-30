<?php

function databaseConnection(): mysqli
{
    static $connection = null;

    if ($connection instanceof mysqli) {
        return $connection;
    }

    $host = getenv("DB_HOST") ?: "127.0.0.1";
    $port = (int) (getenv("DB_PORT") ?: 8889);
    $database = getenv("DB_NAME") ?: "isp_db";
    $username = getenv("DB_USER") ?: "root";
    $password = getenv("DB_PASSWORD");

    if ($password === false) {
        $configPath = getenv("MAMP_MYSQL_CONFIG") ?: "C:\\MAMP\\conf\\mysql\\my.ini";
        $config = is_file($configPath) ? file_get_contents($configPath) : false;
        $password = "";

        if (is_string($config)
            && preg_match('/^\s*\[client\]\s*$(.*?)(?=^\s*\[|\z)/ims', $config, $clientSection)
            && preg_match('/^\s*password\s*=\s*(.*?)\s*$/mi', $clientSection[1], $passwordLine)
        ) {
            $password = trim($passwordLine[1], " \t\"'");
        }
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $connection = new mysqli($host, $username, $password, $database, $port);
        $connection->set_charset("utf8mb4");
    } catch (mysqli_sql_exception $exception) {
        error_log("Database connection failed: " . $exception->getMessage());
        throw new RuntimeException("Database connection failed. Check the MAMP/MySQL configuration.", 0, $exception);
    }

    return $connection;
}
