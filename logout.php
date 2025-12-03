<?php
// logout.php
session_start(); // bayi: "mulai session biar bisa dihapus"
session_unset(); // bayi: "hapus data sesi"
session_destroy(); // bayi: "hancurkan sesi"
header('Location: index.php'); // bayi: "balik ke home"
exit;
?>