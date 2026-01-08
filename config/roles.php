<?php
require_once __DIR__ . "/auth.php";

function require_role(array $roles): void {
  $u = current_user();
  if (!$u) {
    header("Location: /Dentista/login.php");
    exit;
  }
  if (!in_array($u["role"], $roles, true)) {
    http_response_code(403);
    echo "Acceso denegado (rol insuficiente).";
    exit;
  }
}