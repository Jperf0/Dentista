<?php
require __DIR__ . "/config/auth.php";
logout_user();
header("Location: /Dentista/login.php");
exit;
