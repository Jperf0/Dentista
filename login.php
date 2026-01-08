<?php
require __DIR__ . "/config/db.php";
require __DIR__ . "/config/auth.php";

if (current_user()) {
  header("Location: /Dentista/index.php");
  exit;
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"] ?? "");
  $pass = $_POST["password"] ?? "";
  if ($email !== "" && $pass !== "") {
    $pdo = db();
    $st = $pdo->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $st->execute([$email]);
    $u = $st->fetch();
    // Soporta hash (bcrypt) y, como respaldo para pruebas, texto plano
    if ($u && (password_verify($pass, $u["password_hash"]) || $u["password_hash"] === $pass)) {
      login_user($u);
      header("Location: /Dentista/index.php");
      exit;
    }
  }
  $error = "Credenciales inválidas";
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Acceso | Consultorio Dental</title>
  <link rel="stylesheet" href="/Dentista/assets/css/styles.css" />
  <style>
    body{display:grid;place-items:center;min-height:100vh;background: radial-gradient(circle at 20% 20%, rgba(37,99,235,.08), transparent 35%), radial-gradient(circle at 80% 30%, rgba(20,184,166,.08), transparent 30%), #0b1222; color:#0f172a;}
    .login-card{width:400px;max-width:92vw;padding:26px 26px 22px;border:1px solid rgba(255,255,255,.2);border-radius:18px;background: rgba(255,255,255,.94);box-shadow:0 18px 40px rgba(0,0,0,.2);backdrop-filter: blur(6px);} 
    .login-title{font-weight:900;font-size:22px;margin:0 0 4px;} 
    .muted{color:var(--muted);font-size:13px;margin-bottom:14px;} 
    .error{color:var(--danger);margin:6px 0 10px;font-size:13px;}
    .logo{background: linear-gradient(135deg, rgba(37,99,235,.18), rgba(20,184,166,.18)); border:1px solid rgba(15,23,42,.08);}
    .login-card .btn--primary{width:100%;}
  </style>
</head>
<body>
  <div class="login-card">
    <div class="logo" style="margin-bottom:10px;">🦷</div>
    <div class="login-title">Consultorio Dental</div>
    <div class="muted">Inicia sesión para continuar</div>
    <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <form method="post">
      <label class="label">Email</label>
      <input class="input" type="email" name="email" required />
      <label class="label">Contraseña</label>
      <input class="input" type="password" name="password" required />
      <div class="row row--end" style="margin-top:14px;">
        <button type="submit" class="btn btn--primary">Entrar</button>
      </div>
    </form>
  </div>
</body>
</html>
