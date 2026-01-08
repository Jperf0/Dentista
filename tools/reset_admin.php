<?php
require __DIR__ . '/../config/db.php';

header('Content-Type: text/html; charset=utf-8');

$pass = $_GET['pass'] ?? 'admin123';
$plain = isset($_GET['plain']); // ?plain=1 para guardar en texto simple (solo pruebas)

try {
  $pdo = db();
  $pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','doctor','recepcion') NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB");

  $st = $pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
  $st->execute(['admin@demo.com']);
  $id = $st->fetchColumn();

  $pwdValue = $plain ? $pass : password_hash($pass, PASSWORD_DEFAULT);
  if ($id) {
    $upd = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
    $upd->execute([$pwdValue, $id]);
    $msg = 'Contraseña del admin actualizada';
  } else {
    $ins = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)');
    $ins->execute(['Administrador', 'admin@demo.com', $pwdValue, 'admin']);
    $msg = 'Usuario admin creado';
  }

  echo '<!doctype html><html><head><meta charset="utf-8"/><title>Reset Admin</title>';
  echo '<style>body{font-family:system-ui;padding:24px}</style>';
  echo '</head><body>';
  echo '<h1>Reset de contraseña del admin</h1>';
  echo '<p>' . htmlspecialchars($msg) . '</p>';
  echo '<p>Email: <strong>admin@demo.com</strong><br/>Contraseña: <strong>' . htmlspecialchars($pass) . '</strong>' . ($plain ? ' (texto simple)' : ' (hash bcrypt)') . '</p>';
  echo '<p>Ir a <a href="/Dentista/login.php">/Dentista/login.php</a> para iniciar sesión.</p>';
  echo '</body></html>';
} catch (Throwable $e) {
  http_response_code(500);
  echo '<p style="color:#dc2626">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
