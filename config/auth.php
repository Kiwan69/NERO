<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/koneksi.php';

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function require_login()
{
    if (!current_user()) {
        redirect('login.php');
    }
}

function require_owner()
{
    require_login();
    if (!is_owner()) {
        set_flash('danger', 'Halaman tersebut hanya dapat diakses oleh Owner.');
        redirect('index.php');
    }
}

function is_owner()
{
    return current_user() && current_user()['role'] === 'owner';
}
