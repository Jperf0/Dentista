<?php
require_once __DIR__ . "/../config/db.php";
$pdo = db();

$patients = (int)$pdo->query("SELECT COUNT(*) c FROM patients")->fetch()["c"];
$appts    = (int)$pdo->query("SELECT COUNT(*) c FROM appointments")->fetch()["c"];

$next = $pdo->query("
  SELECT a.id, a.starts_at, a.status, a.reason,
         p.first_name, p.last_name
  FROM appointments a
  JOIN patients p ON p.id = a.patient_id
  ORDER BY a.starts_at ASC
  LIMIT 6
")->fetchAll();
?>

<section class="content">
  <h1 class="h1">Dashboard</h1>

  <div class="cards">
    <div class="card">
      <div class="card__title">Pacientes</div>
      <div class="card__value"><?= $patients ?></div>
      <div class="card__hint">Total registrados</div>
    </div>
    <div class="card">
      <div class="card__title">Citas</div>
      <div class="card__value"><?= $appts ?></div>
      <div class="card__hint">Total en el sistema</div>
    </div>
    <div class="card card--accent">
      <div class="card__title">Tip</div>
      <div class="card__value">Chatbot</div>
      <div class="card__hint">Úsalo para agendar y orientar</div>
    </div>
  </div>

  <div class="panel">
    <div class="panel__header">
      <h2 class="h2">Próximas citas</h2>
      <a class="btn" href="/Dentista/index.php?p=citas">Ver todas</a>
    </div>

    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Fecha</th>
            <th>Paciente</th>
            <th>Motivo</th>
            <th>Estatus</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$next): ?>
            <tr><td colspan="5" class="muted">No hay citas registradas.</td></tr>
          <?php endif; ?>
          <?php foreach ($next as $r): ?>
            <?php 
              $dt = new DateTime($r["starts_at"]);
              $status = $r["status"] ?? "";
              $statusText = [
                "programada" => "Programada",
                "confirmada" => "Confirmada",
                "completada" => "Completada",
                "cancelada" => "Cancelada",
                "no_asistio" => "No asistió"
              ][$status] ?? $status;
            ?>
            <tr>
              <td>#<?= (int)$r["id"] ?></td>
              <td><?= htmlspecialchars($dt->format("d/m/Y H:i")) ?></td>
              <td><?= htmlspecialchars($r["first_name"] . " " . $r["last_name"]) ?></td>
              <td><?= htmlspecialchars($r["reason"] ?? "-") ?></td>
              <td><span class="badge badge--<?= htmlspecialchars($status) ?>"><?= htmlspecialchars($statusText) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>