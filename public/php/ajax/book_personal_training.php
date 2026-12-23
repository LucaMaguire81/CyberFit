<?php
/**
 * Endpoint AJAX para marcar uma sessão de personal training.
 *
 * Perite a um membro autenticado marcar uma sessão individual com um treinador,
 * verificando a subscrição do plano, a validade dos dados, a existência do
 * treinador e a inexistência de conflitos de horário.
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
    echo json_encode(['error' => 'Apenas membros podem marcar sessões.']);
    exit();
}

// Verificar se o plano do membro inclui personal training (plano Platinum, id = 3)
$planCheck = $pdo->prepare("SELECT pt.id FROM Member m JOIN PlanTier pt ON m.plan_tier_id = pt.id WHERE m.user_id = ?");
$planCheck->execute([$memberId]);
$plan = $planCheck->fetch(PDO::FETCH_ASSOC);
if ($plan && $plan['id'] != 3) {
    http_response_code(403);
    echo json_encode(['error' => 'O seu plano não inclui sessões de personal training.']);
    exit();
}

// Obter os dados enviados via POST
$trainerId = $_POST['trainer_id'] ?? '';
$date = $_POST['date'] ?? '';
$startTime = $_POST['start_time'] ?? '';
$endTime = $_POST['end_time'] ?? '';

// Validar que todos os campos obrigatórios foram fornecidos
if (empty($trainerId) || empty($date) || empty($startTime) || empty($endTime)) {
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

// Construir os datetime completos para início e fim da sessão
$startDatetime = $date . ' ' . $startTime . ':00';
$endDatetime = $date . ' ' . $endTime . ':00';

// Verificar o limite mensal de sessões para o plano Platinum (máximo 2 por mês)
if ($plan && $plan['id'] == 3) {
    $monthStart = date('Y-m-01', strtotime($startDatetime));
    $monthEnd = date('Y-m-01', strtotime('+1 month', strtotime($monthStart)));

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM IndividualSession WHERE member_id = ? AND status IN ('scheduled', 'confirmed') AND start_datetime >= ? AND start_datetime < ?");
    $countStmt->execute([$memberId, $monthStart, $monthEnd]);
    if ($countStmt->fetchColumn() >= 2) {
        http_response_code(403);
        echo json_encode(['error' => 'O seu plano permite apenas 2 sessões de personal training por mês.']);
        exit();
    }
}

// Verificar se o treinador existe na base de dados
$trainerCheck = $pdo->prepare("SELECT user_id FROM Trainer WHERE user_id = ?");
$trainerCheck->execute([$trainerId]);
if (!$trainerCheck->fetch()) {
    http_response_code(400);
    echo json_encode(['error' => 'Treinador não encontrado.']);
    exit();
}

// Verificar se a hora de fim é posterior à hora de início
if (strtotime($endDatetime) <= strtotime($startDatetime)) {
    http_response_code(400);
    echo json_encode(['error' => 'A hora de fim deve ser posterior à hora de início.']);
    exit();
}

// Verificar se o treinador já tem uma sessão individual nesse horário
$overlapStmt = $pdo->prepare("
    SELECT COUNT(*) FROM IndividualSession
    WHERE trainer_id = ? AND date(start_datetime) = ? AND status IN ('scheduled','confirmed')
    AND start_datetime < ? AND end_datetime > ?
");
$overlapStmt->execute([$trainerId, $date, $endDatetime, $startDatetime]);
if ($overlapStmt->fetchColumn() > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'O treinador já tem uma sessão neste horário.']);
    exit();
}

// Verificar se o treinador já tem uma aula de grupo nesse horário
$classOverlap = $pdo->prepare("
    SELECT COUNT(*) FROM ClassSession
    WHERE trainer_id = ? AND date(start_datetime) = ?
    AND start_datetime < ? AND end_datetime > ?
");
$classOverlap->execute([$trainerId, $date, $endDatetime, $startDatetime]);
if ($classOverlap->fetchColumn() > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'O treinador tem uma aula de grupo neste horário.']);
    exit();
}

// Verificar se o membro já tem uma sessão individual nesse horário
$memberOverlap = $pdo->prepare("
    SELECT COUNT(*) FROM IndividualSession
    WHERE member_id = ? AND date(start_datetime) = ? AND status IN ('scheduled','confirmed')
    AND start_datetime < ? AND end_datetime > ?
");
$memberOverlap->execute([$memberId, $date, $endDatetime, $startDatetime]);
if ($memberOverlap->fetchColumn() > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'Já tem uma sessão personalizada neste horário.']);
    exit();
}

// Inserir a nova sessão individual na base de dados
$insert = $pdo->prepare("
    INSERT INTO IndividualSession (member_id, trainer_id, start_datetime, end_datetime, status)
    VALUES (?, ?, ?, ?, 'scheduled')
");
$insert->execute([$memberId, $trainerId, $startDatetime, $endDatetime]);

// Devolver mensagem de sucesso
echo json_encode(['success' => true, 'message' => 'Sessão personalizada marcada com sucesso!']);
