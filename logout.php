<?php
session_start();
session_destroy();
header('Location: /price_monitoring/index.php');
exit;
?>

