<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Consultorio Dental</title>
  <link rel="stylesheet" href="/Dentista/assets/css/styles.css" />
</head>
<body>
<header class="topbar">
  <div class="brand">
    <div class="logo">🦷</div>
    <div>
      <div class="brand__name">Consultorio Dental</div>
      <div class="brand__sub">Pacientes • Citas • Asistente</div>
    </div>
  </div>

  <div class="topbar__right">
      <span class="topbar__date" id="todayText"></span>
      <?php if (function_exists('current_user') && current_user()): ?>
        <span class="small">Hola, <?php echo htmlspecialchars(current_user()['name']); ?> (<?php echo htmlspecialchars(current_user()['role']); ?>)</span>
        <?php if (current_user()['role'] === 'admin'): ?>
  <a class="btn" href="/Dentista/register.php">+ Usuario</a>
<?php endif; ?>
        <a class="btn" href="/Dentista/logout.php">Cerrar sesión</a>
      <?php endif; ?>
  </div>
</header>