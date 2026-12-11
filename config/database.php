<?php
// config/database.php - Konfigurasi Koneksi Database MySQL (InfinityFree Production)

$db_host = 'localhost';
$db_port = 3306;
$db_name = 'makassar_aman';
$db_user = 'root';
$db_pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());
    http_response_code(500);
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Koneksi Database Gagal - MAKASSAR AMAN</title>
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background-color: #FAF6EB;
                color: #1E292B;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                margin: 0;
                padding: 24px;
            }
            .card {
                max-width: 500px;
                width: 100%;
                background: #ffffff;
                border: 1px solid #E5DEC9;
                border-radius: 14px;
                padding: 32px 24px;
                text-align: center;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            }
            .icon {
                width: 48px;
                height: 48px;
                border-radius: 50%;
                background: #fee2e2;
                color: #dc2626;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 24px;
                font-weight: bold;
                margin: 0 auto 16px;
            }
            h1 { font-size: 20px; margin-bottom: 8px; color: #8B1E24; }
            p { font-size: 14px; color: #5A6A6D; line-height: 1.6; margin: 0; }
        </style>
    </head>
    <body>
        <div class='card'>
            <div class='icon'>!</div>
            <h1>Gagal Terhubung ke Basis Data</h1>
            <p>Pastikan database <strong>if0_43584848_makassar_aman</strong> sudah dibuat di MySQL Databases dan file <code>database/makassar_aman_hosting.sql</code> sudah diimpor ke phpMyAdmin.</p>
        </div>
    </body>
    </html>
    ");
}

// Migrasi skema otomatis (aman dijalankan berulang; gagal tidak menghentikan halaman publik)
require_once __DIR__ . "/../includes/migrate.php";
ensureSchema($pdo);
