<?php
// admin/logout.php - Proses Keluar dari Sesi Administrator MAKASSAR AMAN
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isAdminLoggedIn()) {
    logAktivitas($pdo, 'logout', 'Keluar dari sistem');
}

// Hapus seluruh variabel sesi
$_SESSION = [];

// Hapus cookie sesi jika ada
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

header("Location: login.php?msg=logout");
exit;
