<?php
function getDb() {
    $db = new PDO('sqlite:/var/www/proyecto/public/database.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $db;
}
?>
