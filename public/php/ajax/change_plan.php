<?php
/**
 * Endpoint AJAX para alterar o plano de subscrição de um membro.
 *
 * Permite a um membro autenticado mudar o seu plano de subscrição
 * (Básico, Standard ou Platinum), com validação CSRF e verificação
 * da existência do plano na base de dados.
 */

require_once __DIR__ . '/../../../database/config.php';

// Definir o tipo de resposta como JSON
header('Content-Type: application/json');

// Verificar se o utilizador está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autenticado.']);
    exit();
}

// Verificar se o utilizador é efetivamente um membro
$memberStmt = $pdo->prepare('SELECT user_id FROM Member WHERE user_id = ?');
$memberStmt->execute([$_SESSION['user_id']]);
if (!$memberStmt->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Apenas membros podem alterar o plano.']);
    exit();
}

// Validar o token CSRF para prevenir ataques de falsificação de pedidos
if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Pedido inválido. Tente novamente.']);
    exit();
}

// Obter e validar o ID do novo plano (deve ser 1, 2 ou 3)
$planTierId = filter_input(INPUT_POST, 'plan_tier_id', FILTER_VALIDATE_INT);
if (!$planTierId || $planTierId < 1 || $planTierId > 3) {
    http_response_code(400);
    echo json_encode(['error' => 'Plano inválido.']);
    exit();
}

// Verificar se o plano existe na base de dados
$planStmt = $pdo->prepare("SELECT id, name FROM PlanTier WHERE id = ?");
$planStmt->execute([$planTierId]);
$plan = $planStmt->fetch(PDO::FETCH_ASSOC);

if (!$plan) {
    http_response_code(400);
    echo json_encode(['error' => 'Plano não encontrado.']);
    exit();
}

// Atualizar o plano do membro na base de dados
$pdo->prepare("UPDATE Member SET plan_tier_id = ? WHERE user_id = ?")->execute([$planTierId, $_SESSION['user_id']]);

// Devolver mensagem de sucesso com os dados do novo plano
echo json_encode([
    'success' => true,
    'message' => 'Plano alterado para ' . $plan['name'] . ' com sucesso!',
    'plan_id' => (int)$plan['id'],
    'plan_name' => $plan['name']
]);
