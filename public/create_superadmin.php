<?php
require_once 'db.php';
$db = getDb();
$name = 'Daniel11Broker';
$email = 'Daniel11Broker';
$password = '001614Da';
$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO superadmins (name, email, password) VALUES (?, ?, ?)");
$stmt->execute([$name, $email, $hashed]);
echo "Superadmin creado correctamente.";
?>
