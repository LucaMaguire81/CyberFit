<?php
/**
 * reserve_equipment.php
 *
 * Script AJAX para reserva de equipamentos por parte dos membros do ginásio.
 * Valida o plano do membro, a disponibilidade do equipamento e os horários
 * antes de criar a reserva. Utiliza transações para garantir a integridade dos dados.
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

// Verificar se o utilizador é membro (apenas membros podem reservar equipamentos)
$memberCheck = $pdo->prepare("SELECT user_id FROM Member WHERE user_id = ?");
$memberCheck->execute([$memberId]);
if (!$memberCheck->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Apenas membros podem reservar equipamentos.']);
    exit();
}

// Verificar se o plano do membro permite reservar equipamentos (plano ID 1 não permite)
$planCheck = $pdo->prepare("SELECT pt.id FROM Member m JOIN PlanTier pt ON m.plan_tier_id = pt.id WHERE m.user_id = ?");
$planCheck->execute([$memberId]);
$plan = $planCheck->fetch(PDO::FETCH_ASSOC);
if ($plan && $plan['id'] == 1) {
    http_response_code(403);
    echo json_encode(['error' => 'O seu plano não permite reservar equipamentos.']);
    exit();
}

// Obter os dados da reserva a partir do pedido POST
$equipmentId = $_POST['equipment_id'] ?? '';
$date = $_POST['date'] ?? '';
$startTime = $_POST['start_time'] ?? '';
$endTime = $_POST['end_time'] ?? '';

// Validar que todos os campos obrigatórios foram fornecidos
if (empty($equipmentId) || empty($date) || empty($startTime) || empty($endTime)) {
    http_response_code(400);
    echo json_encode(['error' => 'Todos os campos são obrigatórios.']);
    exit();
}

// Validar o formato da data (AAAA-MM-DD) e das horas (HH:MM)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $startTime) || !preg_match('/^\d{2}:\d{2}$/', $endTime)) {
    http_response_code(400);
    echo json_encode(['error' => 'Formato de data ou hora inválido.']);
    exit();
}

// Verificar se o equipamento existe na base de dados
$eqCheck = $pdo->prepare("SELECT id, current_status FROM Equipment WHERE id = ?");
$eqCheck->execute([$equipmentId]);
$equipment = $eqCheck->fetch();

if (!$equipment) {
    http_response_code(404);
    echo json_encode(['error' => 'Equipamento não encontrado.']);
    exit();
}

// Verificar se o equipamento está disponível para reserva
if ($equipment['current_status'] !== 'available') {
    http_response_code(409);
    echo json_encode(['error' => 'Este equipamento não está disponível para reserva.']);
    exit();
}

// Construir os datetime completos para início e fim da reserva
$startDatetime = $date . ' ' . $startTime . ':00';
$endDatetime = $date . ' ' . $endTime . ':00';

// Validar que a hora de fim é posterior à hora de início
if (strtotime($endDatetime) <= strtotime($startDatetime)) {
    http_response_code(400);
    echo json_encode(['error' => 'A hora de fim deve ser posterior à hora de início.']);
    exit();
}

// Verificar se já existe uma reserva para este equipamento no mesmo horário (conflito)
$overlapStmt = $pdo->prepare("
    SELECT COUNT(*) FROM EquipmentUsageLog
    WHERE equipment_id = ? AND date(start_time) = ?
    AND (end_time IS NULL OR end_time > ?)
    AND start_time < ?
");
$overlapStmt->execute([$equipmentId, $date, $startDatetime, $endDatetime]);
if ($overlapStmt->fetchColumn() > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'Este equipamento já está reservado neste horário.']);
    exit();
}

// Criar a reserva dentro de uma transação para garantir atomicidade
$pdo->beginTransaction();
try {
    // Registar a utilização do equipamento na tabela de histórico
    $insert = $pdo->prepare("
        INSERT INTO EquipmentUsageLog (equipment_id, member_id, start_time, end_time)
        VALUES (?, ?, ?, ?)
    ");
    $insert->execute([$equipmentId, $memberId, $startDatetime, $endDatetime]);

    // Atualizar o estado do equipamento para 'em uso'
    $update = $pdo->prepare("UPDATE Equipment SET current_status = 'in_use' WHERE id = ?");
    $update->execute([$equipmentId]);

    // Confirmar a transação
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Equipamento reservado com sucesso!']);
} catch (Exception $e) {
    // Em caso de erro, reverter a transação
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao processar a reserva.']);
}
