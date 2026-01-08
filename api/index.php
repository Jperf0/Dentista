<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

header("Content-Type: application/json; charset=utf-8");

// API protegida por sesión
if (!current_user()) {
  http_response_code(401);
  echo json_encode(["ok" => false, "error" => "No autorizado"]);
  exit;
}

// Si NO estás consumiendo desde otro dominio, NO necesitas CORS.
// (Deja OPTIONS solo por si algún día lo usas con fetch cross-site)
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
  http_response_code(204);
  exit;
}

if (isset($_GET["ping"])) {
  echo json_encode(["ok" => true, "service" => "dental-api"]);
  exit;
}

$pdo = db();

$method = $_SERVER["REQUEST_METHOD"];
$path = $_GET["path"] ?? ""; // e.g. patients, patients/1, appointments, appointments/2
$parts = array_values(array_filter(explode("/", $path)));

$resource = $parts[0] ?? "";
$id = isset($parts[1]) ? (int)$parts[1] : null;

function json_error(int $code, string $message): void {
  http_response_code($code);
  echo json_encode(["ok" => false, "error" => $message]);
  exit;
}

function body_json(): array {
  $raw = file_get_contents("php://input");
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

try {
  // =========================
  // PATIENTS
  // =========================
  if ($resource === "patients") {
    if ($method === "GET") {
      if ($id) {
        $st = $pdo->prepare("SELECT * FROM patients WHERE id=?");
        $st->execute([$id]);
        $row = $st->fetch();
        echo json_encode(["ok"=>true, "data"=>$row]);
      } else {
        $q = $_GET["q"] ?? "";
        if ($q !== "") {
          $like = "%" . $q . "%";
          $st = $pdo->prepare("
            SELECT * FROM patients
            WHERE first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR email LIKE ?
            ORDER BY id DESC
            LIMIT 200
          ");
          $st->execute([$like,$like,$like,$like]);
          $rows = $st->fetchAll();
        } else {
          $rows = $pdo->query("SELECT * FROM patients ORDER BY id DESC LIMIT 200")->fetchAll();
        }
        echo json_encode(["ok"=>true, "data"=>$rows]);
      }
      exit;
    }

    if ($method === "POST") {
      $b = body_json();
      $first = trim($b["first_name"] ?? "");
      $last  = trim($b["last_name"] ?? "");
      $email = trim($b["email"] ?? "");

      if ($first === "" || $last === "") json_error(400, "El nombre y los apellidos son obligatorios");
      if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_error(400, "El correo no tiene un formato válido");

      $st = $pdo->prepare("
        INSERT INTO patients (first_name,last_name,phone,email,birth_date,address,notes)
        VALUES (?,?,?,?,?,?,?)
      ");
      $st->execute([
        $first,
        $last,
        $b["phone"] ?? null,
        $email ?: null,
        $b["birth_date"] ?? null,
        $b["address"] ?? null,
        $b["notes"] ?? null
      ]);

      echo json_encode(["ok"=>true, "id" => (int)$pdo->lastInsertId()]);
      exit;
    }

    if ($method === "PUT" && $id) {
      $b = body_json();
      $first = trim($b["first_name"] ?? "");
      $last  = trim($b["last_name"] ?? "");
      $email = trim($b["email"] ?? "");

      if ($first === "" || $last === "") json_error(400, "El nombre y los apellidos son obligatorios");
      if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_error(400, "El correo no tiene un formato válido");

      $st = $pdo->prepare("
        UPDATE patients
        SET first_name=?, last_name=?, phone=?, email=?, birth_date=?, address=?, notes=?
        WHERE id=?
      ");
      $st->execute([
        $first,
        $last,
        $b["phone"] ?? null,
        $email ?: null,
        $b["birth_date"] ?? null,
        $b["address"] ?? null,
        $b["notes"] ?? null,
        $id
      ]);

      echo json_encode(["ok"=>true]);
      exit;
    }

    if ($method === "DELETE" && $id) {
      $st = $pdo->prepare("DELETE FROM patients WHERE id=?");
      $st->execute([$id]);
      echo json_encode(["ok"=>true]);
      exit;
    }
  }

  // =========================
  // APPOINTMENTS
  // =========================
  if ($resource === "appointments") {
    if ($method === "GET") {
      if ($id) {
        $st = $pdo->prepare("
          SELECT a.*, CONCAT(p.first_name,' ',p.last_name) AS patient_name
          FROM appointments a
          JOIN patients p ON p.id = a.patient_id
          WHERE a.id=?
        ");
        $st->execute([$id]);
        $row = $st->fetch();
        echo json_encode(["ok"=>true, "data"=>$row]);
      } else {
        $q = $_GET["q"] ?? "";
        if ($q !== "") {
          $like = "%" . $q . "%";
          $st = $pdo->prepare("
            SELECT a.*, CONCAT(p.first_name,' ',p.last_name) AS patient_name
            FROM appointments a
            JOIN patients p ON p.id = a.patient_id
            WHERE p.first_name LIKE ? OR p.last_name LIKE ? OR a.reason LIKE ?
            ORDER BY a.starts_at DESC
            LIMIT 300
          ");
          $st->execute([$like,$like,$like]);
          $rows = $st->fetchAll();
        } else {
          $rows = $pdo->query("
            SELECT a.*, CONCAT(p.first_name,' ',p.last_name) AS patient_name
            FROM appointments a
            JOIN patients p ON p.id = a.patient_id
            ORDER BY a.starts_at DESC
            LIMIT 300
          ")->fetchAll();
        }
        echo json_encode(["ok"=>true, "data"=>$rows]);
      }
      exit;
    }

    if ($method === "POST") {
      $b = body_json();
      $patientId = (int)($b["patient_id"] ?? 0);
      $starts = trim($b["starts_at"] ?? "");
      $status = $b["status"] ?? "programada";
      $allowedStatus = ["programada","confirmada","completada","cancelada","no_asistio"];

      if ($patientId <= 0) json_error(400, "Debe seleccionarse un paciente");
      if ($starts === "") json_error(400, "La fecha y hora son obligatorias");
      if (!in_array($status, $allowedStatus, true)) json_error(400, "Estatus inválido");

      $exists = $pdo->prepare("SELECT id FROM patients WHERE id=? LIMIT 1");
      $exists->execute([$patientId]);
      if (!$exists->fetch()) json_error(400, "El paciente indicado no existe");

      $st = $pdo->prepare("
        INSERT INTO appointments (patient_id, starts_at, reason, status, notes)
        VALUES (?,?,?,?,?)
      ");
      $st->execute([
        $patientId,
        $starts,
        $b["reason"] ?? null,
        $status,
        $b["notes"] ?? null
      ]);

      echo json_encode(["ok"=>true, "id" => (int)$pdo->lastInsertId()]);
      exit;
    }

    if ($method === "PUT" && $id) {
      $b = body_json();
      $patientId = (int)($b["patient_id"] ?? 0);
      $starts = trim($b["starts_at"] ?? "");
      $status = $b["status"] ?? "programada";
      $allowedStatus = ["programada","confirmada","completada","cancelada","no_asistio"];

      if ($patientId <= 0) json_error(400, "Debe seleccionarse un paciente");
      if ($starts === "") json_error(400, "La fecha y hora son obligatorias");
      if (!in_array($status, $allowedStatus, true)) json_error(400, "Estatus inválido");

      $exists = $pdo->prepare("SELECT id FROM patients WHERE id=? LIMIT 1");
      $exists->execute([$patientId]);
      if (!$exists->fetch()) json_error(400, "El paciente indicado no existe");

      $st = $pdo->prepare("
        UPDATE appointments
        SET patient_id=?, starts_at=?, reason=?, status=?, notes=?
        WHERE id=?
      ");
      $st->execute([
        $patientId,
        $starts,
        $b["reason"] ?? null,
        $status,
        $b["notes"] ?? null,
        $id
      ]);

      echo json_encode(["ok"=>true]);
      exit;
    }

    if ($method === "DELETE" && $id) {
      $st = $pdo->prepare("DELETE FROM appointments WHERE id=?");
      $st->execute([$id]);
      echo json_encode(["ok"=>true]);
      exit;
    }
  }

  // =========================
  // CLINICAL RECORDS
  // =========================
  if ($resource === "clinical_records") {
    if ($method === "GET") {
      $pid = (int)($_GET["patient_id"] ?? 0);
      if ($pid <= 0) json_error(400, "patient_id requerido");

      $st = $pdo->prepare("SELECT * FROM clinical_records WHERE patient_id=? ORDER BY created_at DESC LIMIT 200");
      $st->execute([$pid]);
      $rows = $st->fetchAll();
      echo json_encode(["ok"=>true, "data"=>$rows]);
      exit;
    }

    if ($method === "POST") {
      $b = body_json();
      $pid = (int)($b["patient_id"] ?? 0);
      $diag = trim($b["diagnosis"] ?? "");
      $treat = trim($b["treatment"] ?? "");
      $notes = trim($b["notes"] ?? "");

      if ($pid <= 0) json_error(400, "patient_id requerido");
      if ($diag === "" && $treat === "" && $notes === "") json_error(400, "Completa al menos un campo");

      $exists = $pdo->prepare("SELECT id FROM patients WHERE id=? LIMIT 1");
      $exists->execute([$pid]);
      if (!$exists->fetch()) json_error(404, "Paciente no existe");

      $st = $pdo->prepare("INSERT INTO clinical_records (patient_id, diagnosis, treatment, notes) VALUES (?,?,?,?)");
      $st->execute([$pid, $diag ?: null, $treat ?: null, $notes ?: null]);

      echo json_encode(["ok"=>true, "id" => (int)$pdo->lastInsertId()]);
      exit;
    }

    json_error(405, "Método no permitido");
  }

  http_response_code(404);
  echo json_encode(["ok"=>false, "error"=>"Not found"]);
} catch (Throwable $e) {
  // No revelar detalles internos
  http_response_code(500);
  echo json_encode(["ok"=>false, "error"=>"Server error"]);
}