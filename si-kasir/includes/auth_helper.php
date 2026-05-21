<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool
{
    return isset($_SESSION['id_user']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /modules/auth/login.php');
        exit;
    }
}

function requireAdmin(): void
{
    requireLogin();

    if (($_SESSION['role'] ?? '') !== 'Admin') {
        header('Location: /modules/auth/login.php');
        exit;
    }
}

function requireKasir(): void
{
    requireLogin();

    if (($_SESSION['role'] ?? '') !== 'Kasir') {
        header('Location: /modules/auth/login.php');
        exit;
    }
}