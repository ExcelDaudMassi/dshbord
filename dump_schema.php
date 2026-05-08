<?php
require 'config/database.php';
$stmt = $pdo->query('SHOW CREATE TABLE participants');
$res = $stmt->fetch();
file_put_contents('participants_schema.txt', $res[1]);
