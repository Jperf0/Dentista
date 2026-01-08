<?php
require __DIR__ . "/config/auth.php";
require_login();

$page = $_GET["p"] ?? "dashboard";

$allowed = ["dashboard", "pacientes", "citas"];
if (!in_array($page, $allowed, true)) {
  $page = "dashboard";
}

require __DIR__ . "/partials/header.php";
require __DIR__ . "/partials/sidebar.php";

echo '<main class="main">';
require __DIR__ . "/pages/{$page}.php";
echo '</main>';

require __DIR__ . "/partials/chatbot.php";
?>
<script src="/Dentista/assets/js/app.js"></script>
</body>
</html>