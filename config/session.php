<?php

session_start();

function appBasePath() {
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $applicationRoot = realpath(dirname(__DIR__));

    if ($documentRoot === false || $applicationRoot === false) {
        return '';
    }

    $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
    $applicationRoot = str_replace('\\', '/', $applicationRoot);
    if (strcasecmp($applicationRoot, $documentRoot) === 0) {
        return '';
    }

    $documentPrefix = $documentRoot . '/';
    if (stripos($applicationRoot, $documentPrefix) !== 0) {
        return '';
    }

    return '/' . trim(substr($applicationRoot, strlen($documentRoot)), '/');
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function isValidCsrfToken($token) {
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isPenghuni() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'penghuni';
}

// Redirect jika belum login
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: " . appBasePath() . "/login.php");
        exit;
    }
}

// Redirect jika bukan admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: " . appBasePath() . "/penghuni/dashboard.php");
        exit;
    }
}

// Redirect jika bukan penghuni
function requirePenghuni() {
    requireLogin();
    if (!isPenghuni()) {
        header("Location: " . appBasePath() . "/admin/dashboard.php");
        exit;
    }
}
