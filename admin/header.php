<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Текущата страница за подсветка на навигацията
$current = basename($_SERVER['SCRIPT_NAME'], '.php');

$nav = [
    'routes'       => 'Маршрути',
    'import'       => 'Импорт',
    'discounts'    => 'Отстъпки',
    'reservations' => 'Резервации',
    'report'       => 'Справка продажби',
];
?>
<!DOCTYPE html>
<html lang="bg">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Административен панел · BilletGroup</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="logo">🚆 BilletGroup · Админ</div>
  <nav>
    <?php foreach ($nav as $file => $label): ?>
      <a href="<?= $file ?>.php" class="<?= $current === $file ? 'active' : '' ?>"><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<main>
