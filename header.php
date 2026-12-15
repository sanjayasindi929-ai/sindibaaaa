<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#1f5130">
  <title>Salad IPK | Fresh Your Day, Boost Your Mood!</title>
  <link rel="icon" type="image/png" href="<?= BASE ?>/assets/images/logo.png">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
  <noscript><style>.reveal{opacity:1!important;transform:none!important}</style></noscript>
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<?php if ($f = flash()): ?><div id="flash" data-type="<?= e($f[1]) ?>" data-msg="<?= e($f[0]) ?>" hidden></div><?php endif; ?>
<div id="toast" role="status" aria-live="polite"></div>
<main>
