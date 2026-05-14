<?php
// Authentication helper functions
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function require_role($required_role) {
    if (!isset($_SESSION['jawatan']) || $_SESSION['jawatan'] !== $required_role) {
        header('Location: login.php');
        exit;
    }
}

function require_any_role($allowed_roles) {
    if (!isset($_SESSION['jawatan']) || !in_array($_SESSION['jawatan'], $allowed_roles)) {
        header('Location: login.php');
        exit;
    }
}

function logout() {
    session_destroy();
    header('Location: login.php');
    exit;
}

function get_user_data() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'nama' => $_SESSION['nama'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'jawatan' => $_SESSION['jawatan'] ?? ''
    ];
}

function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_ic($ic) {
    return preg_match('/^\d{6}-\d{2}-\d{4}$/', $ic);
}
?>
