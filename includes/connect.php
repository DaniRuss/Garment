<?php

$localConfig = ['localhost', 'root', '', 'erp'];
$serverConfig = ['localhost', 'keneanmv_kenean', '123@Kenean', 'keneanmv_erp'];
$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocalhost = in_array(strtolower(explode(':', $host)[0]), ['localhost', '127.0.0.1', '::1'], true);
$configs = $isLocalhost ? [$localConfig, $serverConfig] : [$serverConfig, $localConfig];

$conn = false;
$lastError = '';

foreach ($configs as $config) {
    $conn = @mysqli_connect($config[0], $config[1], $config[2], $config[3]);
    if ($conn) {
        break;
    }

    $lastError = mysqli_connect_error();
}

if (!$conn) {
    die("Database connection failed: " . $lastError);
}

mysqli_set_charset($conn, "utf8mb4");

?>
