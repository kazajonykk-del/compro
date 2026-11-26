<?php
/**
 * MySQL ulanishi (PDO)
 * XAMPP standart sozlamalari: root / parolsiz.
 * Baza nomi phpMyAdmin dagi nom bilan bir xil bo'lishi kerak: apple-store
 */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'apple-store';
const DB_USER = 'root';
const DB_PASS = '';

// Loyiha qaysi papkada turishidan qat'i nazar (masalan /texnika-magazin) to'g'ri URL hosil qiladi
$docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$projRoot = str_replace('\\', '/', realpath(__DIR__));
define('BASE_URL', $docRoot !== '' && str_starts_with($projRoot, $docRoot) ? substr($projRoot, strlen($docRoot)) : '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('<h3>Ma\'lumotlar bazasiga ulanib bo\'lmadi.</h3><p>XAMPP da MySQL yoqilganini va <b>database.sql</b> faylini phpMyAdmin orqali import qilganingizni tekshiring.</p>');
}
