<?php
// Konfigurasi koneksi database (XAMPP / Laragon default)
const DB_HOST = 'localhost';
const DB_NAME = 'pertashop_db';
const DB_USER = 'root';
const DB_PASS = '';

const APP_NAME = 'Pembukuan Pertashop 3P.45207';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            die('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah diimpor.');
        }
    }
    return $pdo;
}
