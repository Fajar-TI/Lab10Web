<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Aplikasi Modular</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>
<header><h1>Aplikasi Modular PHP</h1><?php if (Auth::check()): ?><small>Masuk sebagai <?= e(Auth::user()["nama"]) ?> (<?= e(Auth::user()["role"]) ?>)</small><?php endif; ?></header>
<div class="layout">
<?php include __DIR__ . "/sidebar.php"; ?>
<main>
