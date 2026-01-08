<?php
require __DIR__ . "/config/db.php";
require __DIR__ . "/config/auth.php";
require __DIR__ . "/config/roles.php";

require_login();
require_role(["admin"]);

$pdo = db();

$msg = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name = trim($_POST["name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $role = $_POST["role"] ?? "recepcion";
  $pass = $_POST["password"] ?? "";

  $allowedRoles = ["admin","doctor","recepcion"];
  if (!in_array($role, $allowedRoles, true)) $role = "recepcion";

  if ($name === "" || $email === "" || $pass === "") {
    $error = "Completa todos los campos.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Email inválido.";
  } elseif (strlen($pass) < 6) {
    $error = "La contraseña debe tener al menos 6 caracteres.";
  } else {
    // Verifica si existe
    $st = $pdo->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
    $st->execute([$email]);
    if ($st->fetch()) {
      $error = "Ya existe un usuario con ese email.";
    } else {
      $hash = password_hash($pass, PASSWORD_BCRYPT);
      $st = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)");
      $st->execute([$name, $email, $hash, $role]);
      $msg = "Usuario creado correctamente.";
    }
  }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Registrar usuario | Consultorio Dental</title>
  <link rel="stylesheet" href="/Dentista/assets/css/styles.css" />
  <style>
    .wrap{max-width:800px;margin:0 auto;padding:22px;}
    .note{font-size:12px;color:var(--muted);}
    .ok{color:rgba(34,197,94,1); font-size:13px; margin:8px 0;}
    .err{color:var(--danger); font-size:13px; margin:8px 0;}
  </style>
</head>
<body>
  <?php require __DIR__ . "/partials/header.php"; ?>
  <?php require __DIR__ . "/partials/sidebar.php"; ?>

  <main class="main">
    <section class="content wrap">
      <div class="row">
        <h1 class="h1">Registrar usuario</h1>
        <a class="btn" href="/Dentista/index.php">Volver</a>
      </div>

      <div class="panel">
        <div class="panel__header">
          <h2 class="h2">Alta de usuario</h2>
          <div class="note">Solo admin puede crear cuentas.</div>
        </div>

        <div class="form">
          <?php if ($msg): ?><div class="ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
          <?php if ($error): ?><div class="err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

          <form method="post">
            <label class="label">Nombre</label>
            <input class="input" name="name" required />

            <div class="grid2">
              <div>
                <label class="label">Email</label>
                <input class="input" type="email" name="email" required />
              </div>
              <div>
                <label class="label">Rol</label>
                <select class="input" name="role">
                  <option value="recepcion">Recepción</option>
                  <option value="doctor">Doctor</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
            </div>

            <label class="label">Contraseña</label>
            <input class="input" type="password" name="password" required />

            <div class="row row--end" style="margin-top:14px;">
              <button type="submit" class="btn btn--primary">Crear usuario</button>
            </div>
          </form>
        </div>
      </div>
    </section>
  </main>

  <script src="/Dentista/assets/js/app.js"></script>
</body>
</html>