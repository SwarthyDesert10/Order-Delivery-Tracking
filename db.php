<?php
$pdo = new PDO(
    'mysql:host=localhost; dbname=TechGo; charset=utf8mb4',
    'techgo',
    '', //make your own password
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
