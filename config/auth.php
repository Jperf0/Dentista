<?php
// Simple auth helpers
session_start();

function current_user(): ?array {
  return $_SESSION["user"] ?? null;
}

function require_login(): void {
  if (!current_user()) {
    header("Location: /Dentista/login.php");
    exit;
  }
}

function login_user(array $user): void {
  $_SESSION["user"] = [
    "id" => (int)$user["id"],
    "email" => $user["email"],
    "name" => $user["name"],
    "role" => $user["role"]
  ];
}

function logout_user(): void {
  $_SESSION = [];
  if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
  }
  session_destroy();
}
