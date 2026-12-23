<?php

require_once __DIR__ . '/../../../../database/config.php'; // Connection to the database

if (isset($_POST['register'])) {

    if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        $_SESSION['register_error'] = 'Pedido inválido. Tente novamente.';
        header('Location: signup.php');
        exit();
    }

    $first_name = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_POST['first_name']));
    $last_name  = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_POST['last_name'] ?? ''));
    $username   = preg_replace("/[^a-zA-Z0-9_\-]/", '', trim($_POST['username']));
    $email      = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password   = $_POST['password'];

    if (empty($first_name) || empty($last_name) || empty($username) || empty($email)) {
        $_SESSION['register_error'] = 'Todos os campos são obrigatórios.';
        header('Location: signup.php');
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['register_error'] = 'Email inválido.';
        header('Location: signup.php');
        exit();
    }

    if (strlen($password) < 8) {
        $_SESSION['register_error'] = 'A password deve ter pelo menos 8 caracteres.';
        header('Location: signup.php');
        exit();
    }

    $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $pdo->prepare('SELECT id FROM User WHERE email = ? OR username = ?');
    $stmt->execute([$email, $username]);

    if ($stmt->fetch()) {

        $_SESSION['register_error'] = 'Email ou username já existe!';
        header('Location: signup.php');
        exit();

    }

    $stmt = $pdo->prepare('INSERT INTO User (username, email, password_hash, first_name, last_name) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$username, $email, $password_hash, $first_name, $last_name]);

    $userId = $pdo->lastInsertId();

    $stmt = $pdo->prepare('INSERT INTO Member (user_id, plan_tier_id) VALUES (?, 1)');
    $stmt->execute([$userId]);

    header('Location: login.php');
    exit();

}

if (isset($_POST['login'])) {

    if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        $_SESSION['login_error'] = 'Pedido inválido. Tente novamente.';
        $_SESSION['active_form'] = 'login';
        header('Location: login.php');
        exit();
    }

    $email    = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['login_error'] = 'Email inválido.';
        $_SESSION['active_form'] = 'login';
        header('Location: login.php');
        exit();
    }

    $stmt = $pdo->prepare('SELECT * FROM User WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && (int)$user['is_active'] === 0) {
        $_SESSION['login_error'] = 'Conta desativada. Contacte um administrador.';
        $_SESSION['active_form'] = 'login';
        header('Location: login.php');
        exit();
    }

    if ($user && password_verify($password, $user['password_hash'])) { 

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];

        $stmtAdmin = $pdo->prepare('SELECT user_id FROM Admin WHERE user_id = ?');
        $stmtAdmin->execute([$user['id']]);

        $stmtTrainer = $pdo->prepare('SELECT user_id FROM Trainer WHERE user_id = ?');
        $stmtTrainer->execute([$user['id']]);

        if ($stmtAdmin->fetch()) { 

            $_SESSION['role'] = 'admin';
            header('Location: index.php');

        } 
        
        else if ($stmtTrainer->fetch()) {

            $_SESSION['role'] = 'treinador';
            header('Location: index.php');

        } 
        
        else {

            $_SESSION['role'] = 'membro';
            header('Location: index.php');

        }

        exit();

    }

    $_SESSION['login_error'] = 'Credenciais incorretas!';
    $_SESSION['active_form'] = 'login';

    header('Location: login.php');
    exit();

}

?>