<?php

$page_title = $page_title ?? 'Comfy Kos';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Sistem pengelolaan manajemen kos">
  <title><?= htmlspecialchars($page_title) ?> — Comfy Kos</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <!-- Sesuaikan path sesuai kedalaman folder -->
  <link rel="stylesheet" href="<?= $css_path ?? '../../' ?>assets/css/style.css">
</head>
<body>
