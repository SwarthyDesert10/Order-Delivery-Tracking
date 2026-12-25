<?php
require 'includes/start.php';

$user = new Customer($pdo);
$user->logOut();

redirect('login.php');
