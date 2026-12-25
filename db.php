<?php
$pdo = new PDO(
    'mysql:host=localhost; dbname=TechGo; charset=utf8mb4',
    'techgo',
    '12345',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);