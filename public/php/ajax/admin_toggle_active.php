<?php
/**
 * admin_toggle_active.php
 *
 * Endpoint AJAX que permite a um administrador ativar ou desativar a
 * conta de um utilizador. Inclui verificações de segurança para evitar
 * que o administrador desative a sua própria conta e para garantir
 * que não é possível desativar utilizadores com dependências ativas
 * (equipamento por devolver, inscrições em aulas futuras ou sessões
 * de personal training futuras).
 */

// Inclui o ficheiro de configuração da base de dados (ligação PDO, sessão, etc.)
require_once __DIR__ . '/../../../database/config.php';

// Define o tipo de resposta como JSON para o cliente AJAX
header('Content-Type: application/json');

// === Verificação de autenticação e autorização ===
// Apenas administradores podem alterar o estado de contas de outros utilizadores
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso não autorizado.']);
    exit();
}

// === Validação do token CSRF ===
// Previne ataques de falsificação de pedido entre sites
if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Pedido inválido. Tente novamente.']);
    exit();
}

// === Validação do ID do utilizador alvo ===
// O ID deve ser um número inteiro positivo
$target_id = isset($_POST['user_id']) && ctype_digit($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
if ($target_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de utilizador inválido.']);
    exit();
}

// === Proteção contra auto-modificação ===
// O administrador não pode alterar o estado da sua própria conta
if ($target_id === (int)$_SESSION['user_id']) {
    http_response_code(400);
    echo json_encode(['error' => 'Não pode alterar o estado da sua própria conta.']);
    exit();
}

// === Verificação da existência do utilizador ===
$current = $pdo->prepare("SELECT is_active FROM User WHERE id = ?");
$current->execute([$target_id]);
$row = $current->fetch();
if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'Utilizador não encontrado.']);
    exit();
}

// Obtém o estado atual de atividade do utilizador (1 = ativo, 0 = inativo)
$is_active = (int)$row['is_active'];

// === Verificação de dependências antes de desativar ===
// Só é necessário verificar se o utilizador estiver ativo (a ser desativado)
if ($is_active === 1) {
    $deps = [];

    // Verifica se o utilizador tem equipamento por devolver (checkout em curso)
    $eqCheck = $pdo->prepare("SELECT COUNT(*) FROM EquipmentUsageLog WHERE member_id = ? AND end_time IS NULL");
    $eqCheck->execute([$target_id]);
    if ((int)$eqCheck->fetchColumn() > 0) $deps[] = 'equipamento por devolver';

    // Verifica se o utilizador tem inscrições confirmadas em aulas futuras
    $enrollCheck = $pdo->prepare("SELECT COUNT(*) FROM ClassEnrollment ce JOIN ClassSession cs ON ce.class_session_id = cs.id WHERE ce.member_id = ? AND ce.status = 'confirmed' AND cs.start_datetime > datetime('now')");
    $enrollCheck->execute([$target_id]);
    if ((int)$enrollCheck->fetchColumn() > 0) $deps[] = 'inscrições em aulas futuras';

    // Verifica se o utilizador tem sessões de personal training agendadas no futuro
    $ptCheck = $pdo->prepare("SELECT COUNT(*) FROM IndividualSession WHERE member_id = ? AND start_datetime > datetime('now') AND status = 'scheduled'");
    $ptCheck->execute([$target_id]);
    if ((int)$ptCheck->fetchColumn() > 0) $deps[] = 'sessões de personal training futuras';

    // Se existirem dependências, impede a desativação e informa o administrador
    if (!empty($deps)) {
        http_response_code(409);
        echo json_encode(['error' => 'Não é possível desativar: o utilizador tem ' . implode(', ', $deps) . '. Resolva primeiro essas dependências.']);
        exit();
    }
}

// === Alternância do estado de atividade ===
// Inverte o valor de is_active: se era 1 passa a 0, e vice-versa
$stmt = $pdo->prepare("UPDATE User SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?");
$stmt->execute([$target_id]);

// Calcula o novo estado para incluir na resposta JSON
$new_active = $is_active === 1 ? 0 : 1;
echo json_encode([
    'success' => true,
    'message' => $new_active === 0 ? 'Conta desativada com sucesso.' : 'Conta reativada com sucesso.',
    'is_active' => $new_active
]);
