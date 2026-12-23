<?php
/**
 * trainer_edit_class.php
 * 
 * Endpoint AJAX para permitir que um treinador edite uma sessão de aula de grupo existente.
 * Valida dados de entrada, verifica conflitos de horário e atualiza a base de dados.
 */

// Carrega a configuração da base de dados e sessões
require_once __DIR__ . '/../../../database/config.php';

// Define o tipo de resposta como JSON
header('Content-Type: application/json');

// Verifica se o utilizador está autenticado e tem perfil de treinador
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'treinador') {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado.']);
    exit();
}

// Obtém o ID do treinador a partir da sessão
$trainerId = $_SESSION['user_id'];

// Verificação do token CSRF para prevenir ataques de falsificação de pedidos
if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Token CSRF inválido.']);
    exit();
}

// Extrai os dados enviados via POST com valores por defeito vazios
$sessionId = $_POST['session_id'] ?? '';
$catalogId = $_POST['class_catalog_id'] ?? '';
$date = $_POST['date'] ?? '';
$startTime = $_POST['start_time'] ?? '';
$endTime = $_POST['end_time'] ?? '';
$maxCapacity = $_POST['max_capacity'] ?? '';

// Valida que todos os campos obrigatórios foram fornecidos
if (empty($sessionId) || empty($catalogId) || empty($date) || empty($startTime) || empty($endTime) || $maxCapacity === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Todos os campos são obrigatórios.']);
    exit();
}

// Valida que IDs são numéricos e capacidade é pelo menos 1
if (!ctype_digit($sessionId) || !ctype_digit($catalogId) || !ctype_digit($maxCapacity) || (int)$maxCapacity < 1) {
    http_response_code(400);
    echo json_encode(['error' => 'Dados inválidos.']);
    exit();
}

// Valida o formato da data (AAAA-MM-DD) e das horas (HH:MM)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $startTime) || !preg_match('/^\d{2}:\d{2}$/', $endTime)) {
    http_response_code(400);
    echo json_encode(['error' => 'Formato de data ou hora inválido.']);
    exit();
}

// Verifica se a sessão pertence a este treinador e é no futuro
$check = $pdo->prepare("SELECT id FROM ClassSession WHERE id = ? AND trainer_id = ? AND start_datetime > datetime('now')");
$check->execute([$sessionId, $trainerId]);
if (!$check->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Aula não encontrada, não pertence a este treinador, ou já foi realizada.']);
    exit();
}

// Combina data e hora para criar datetime completo
$startDatetime = $date . ' ' . $startTime . ':00';
$endDatetime = $date . ' ' . $endTime . ':00';

// Valida que a hora de fim é posterior à hora de início
if (strtotime($endDatetime) <= strtotime($startDatetime)) {
    http_response_code(400);
    echo json_encode(['error' => 'A hora de fim deve ser posterior à hora de início.']);
    exit();
}

// Verifica se o catálogo de aulas existe
$catalogCheck = $pdo->prepare("SELECT id FROM ClassCatalog WHERE id = ?");
$catalogCheck->execute([$catalogId]);
if (!$catalogCheck->fetch()) {
    http_response_code(400);
    echo json_encode(['error' => 'Aula inválida.']);
    exit();
}

// Verifica conflitos com outras aulas de grupo (excluindo esta)
$overlapStmt = $pdo->prepare("
    SELECT COUNT(*) FROM ClassSession
    WHERE trainer_id = ? AND date(start_datetime) = ? AND id != ?
    AND start_datetime < ? AND end_datetime > ?
");
$overlapStmt->execute([$trainerId, $date, $sessionId, $endDatetime, $startDatetime]);
if ($overlapStmt->fetchColumn() > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'Já tem uma aula de grupo neste horário.']);
    exit();
}

// Verifica conflitos com sessões de personal training
$ptOverlap = $pdo->prepare("
    SELECT COUNT(*) FROM IndividualSession
    WHERE trainer_id = ? AND date(start_datetime) = ? AND status IN ('scheduled','completed')
    AND start_datetime < ? AND end_datetime > ?
");
$ptOverlap->execute([$trainerId, $date, $endDatetime, $startDatetime]);
if ($ptOverlap->fetchColumn() > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'Já tem uma sessão de personal training neste horário.']);
    exit();
}

// Verifica se a nova capacidade não é inferior às inscrições atuais
$enrolledStmt = $pdo->prepare("SELECT COUNT(*) FROM ClassEnrollment WHERE class_session_id = ? AND status = 'confirmed'");
$enrolledStmt->execute([$sessionId]);
$enrolledCount = (int)$enrolledStmt->fetchColumn();
if ((int)$maxCapacity < $enrolledCount) {
    http_response_code(409);
    echo json_encode(['error' => 'A capacidade não pode ser menor que o número de inscrições confirmadas (' . $enrolledCount . ').']);
    exit();
}

// Atualiza a sessão de aula na base de dados
try {
    $update = $pdo->prepare("
        UPDATE ClassSession
        SET class_catalog_id = ?, start_datetime = ?, end_datetime = ?, max_capacity = ?
        WHERE id = ? AND trainer_id = ?
    ");
    $update->execute([$catalogId, $startDatetime, $endDatetime, (int)$maxCapacity, $sessionId, $trainerId]);
    echo json_encode(['success' => true, 'message' => 'Aula atualizada com sucesso!']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao atualizar a aula.']);
}
