<?php
require __DIR__ . '/../config/db.php';

header('Content-Type: text/html; charset=utf-8');

try {
  $pdo = db();

  // Crear tabla users si no existe
  $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','doctor','recepcion') NOT NULL DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB
SQL);

  // ¿Existe admin?
  $st = $pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
  $st->execute(['admin@demo.com']);
  $exists = $st->fetchColumn();

  if (!$exists) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $ins = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)');
    $ins->execute(['Administrador', 'admin@demo.com', $hash, 'admin']);
    $msg = 'Usuario admin creado: admin@demo.com / admin123';
  } else {
    $msg = 'El usuario admin@demo.com ya existe.';
  }

  echo '<!doctype html><html><head><meta charset="utf-8"/><title>Bootstrap</title>';
  echo '<style>body{font-family:system-ui;padding:24px} .ok{color:#16a34a} .warn{color:#2563eb}</style>';
  echo '</head><body>';
  echo '<h1>Bootstrap de usuarios</h1>';
  echo '<p class="ok">' . htmlspecialchars($msg) . '</p>';
  echo '<p>Ahora puedes ir a <a href="/Dentista/login.php">/Dentista/login.php</a> e iniciar sesión.</p>';
  echo '</body></html>';
} catch (Throwable $e) {
  http_response_code(500);
  echo '<p style="color:#dc2626">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
