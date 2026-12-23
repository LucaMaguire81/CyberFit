<?php
/**
 * Endpoint AJAX para cancelar uma sessão de personal training.
 *
 * Permite a um membro autenticado cancelar uma sessão individual agendada
 * ou confirmada, desde que a sessão ainda não tenha começado.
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

$memberId = $_SESSION['user_id'];

// Verificar se o utilizador é efetivamente um membro
$memberCheck = $pdo->prepare("SELECT user_id FROM Member WHERE user_id = ?");
$memberCheck->execute([$memberId]);
if (!$memberCheck->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Apenas membros podem cancelar sessões.']);
    exit();
}

// Obter e validar o ID da sessão a cancelar
$sessionId = filter_input(INPUT_POST, 'session_id', FILTER_VALIDATE_INT);
if (!$sessionId) {
    http_response_code(400);
    echo json_encode(['error' => 'Sessão inválida.']);
    exit();
}

// Verificar se a sessão existe, pertence ao membro e está ativa (agendada ou confirmada)
$sessionStmt = $pdo->prepare("
    SELECT id, start_datetime, status FROM IndividualSession
    WHERE id = ? AND member_id = ? AND status IN ('scheduled', 'confirmed')
");
$sessionStmt->execute([$sessionId, $memberId]);
$session = $sessionStmt->fetch();

if (!$session) {
    http_response_code(404);
    echo json_encode(['error' => 'Sessão não encontrada ou já cancelada.']);
    exit();
}

// Impedir o cancelamento se a sessão já tiver começado
if ((new DateTime($session['start_datetime'])) <= new DateTime()) {
    http_response_code(400);
    echo json_encode(['error' => 'Não pode cancelar uma sessão que já começou.']);
    exit();
}

// Atualizar o estado da sessão para cancelado
$pdo->prepare("UPDATE IndividualSession SET status = 'cancelled' WHERE id = ?")->execute([$sessionId]);

// Devolver mensagem de sucesso
echo json_encode(['success' => true, 'message' => 'Sessão cancelada com sucesso.']);
