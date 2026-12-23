<?php
/**
 * trainer_delete_class.php
 * 
 * Script para permitir que um treinador elimine uma sessão de aula de grupo existente.
 * Redireciona para o dashboard do treinador após a operação, com mensagem de sucesso ou erro.
 */

// Carrega a configuração da base de dados e sessões
require_once __DIR__ . '/../../../database/config.php';

// Verifica se o utilizador está autenticado e tem perfil de treinador
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'treinador') {
    header('Location: /php/main_pages/all_users/login.php');
    exit();
}

// Obtém o ID do treinador a partir da sessão
$trainerId = $_SESSION['user_id'];

// Verificação do token CSRF para prevenir ataques de falsificação de pedidos
if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf'] ?? '')) {
    $_SESSION['trainer_flash_error'] = 'Token CSRF inválido.';
    header('Location: /php/main_pages/trainers/trainer_dashboard.php');
    exit();
}

// Obtém o ID da sessão de aula a eliminar
$sessionId = $_POST['session_id'] ?? '';

// Valida que o ID da sessão é numérico
if (!ctype_digit($sessionId)) {
    $_SESSION['trainer_flash_error'] = 'ID da sessão inválido.';
    header('Location: /php/main_pages/trainers/trainer_dashboard.php');
    exit();
}

// Verifica se a sessão pertence a este treinador e é no futuro
$check = $pdo->prepare("SELECT id FROM ClassSession WHERE id = ? AND trainer_id = ? AND start_datetime > datetime('now')");
$check->execute([$sessionId, $trainerId]);
if (!$check->fetch()) {
    $_SESSION['trainer_flash_error'] = 'Aula não encontrada, não pertence a este treinador, ou já foi realizada.';
    header('Location: /php/main_pages/trainers/trainer_dashboard.php');
    exit();
}

// Elimina a sessão de aula da base de dados
$delete = $pdo->prepare("DELETE FROM ClassSession WHERE id = ? AND trainer_id = ?");
$delete->execute([$sessionId, $trainerId]);

// Define mensagem de sucesso e redireciona para o dashboard do treinador
$_SESSION['trainer_flash_success'] = 'Aula eliminada com sucesso!';
header('Location: /php/main_pages/trainers/trainer_dashboard.php');
exit();
