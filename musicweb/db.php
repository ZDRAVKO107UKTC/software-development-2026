<?php
$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'music_store';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('<div style="font-family:sans-serif;padding:20px;background:#1a1a2e;color:#e94560;">
        <h2>Грешка при свързване с базата данни</h2>
        <p>Уверете се, че сте изпълнили <strong>db_setup.sql</strong> в phpMyAdmin.</p>
    </div>');
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

// Every POST request must carry the token of the visitor's own session.
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !(isset($_SESSION['csrf'], $_POST['csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']))) {
    http_response_code(403);
    exit('Невалидна или изтекла форма. Върнете се назад и опитайте отново.');
}
