<?php
session_start();
unset($_SESSION['tmD2025_adm']);
session_destroy();
header("Location: Login.php");
exit();