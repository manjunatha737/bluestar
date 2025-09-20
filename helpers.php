<?php
session_start();

function current_user() {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(){
    return isset($_SESSION['user']);
}

function csrf_token(){
    if(empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function validate_csrf($token){
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function e($str){
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
