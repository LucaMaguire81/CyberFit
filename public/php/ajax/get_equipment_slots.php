<?php
/**
 * get_equipment_slots.php
 * 
 * Endpoint AJAX para obter os horários disponíveis para reserva de um equipamento numa data específica.
 * Calcula slots de 1 hora com base no horário de funcionamento do ginásio,
 * excluindo períodos em que o equipamento está em uso registado no EquipmentUsageLog.
 */

// Carrega a configuração da base de dados e sessões
require_once __DIR__ . '/../../../database/config.php';

// Define o tipo de resposta como JSON
header('Content-Type: application/json');

// Verifica se o utilizador está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autenticado.']);
    exit();
}

// Obtém os parâmetros obrigatórios: ID do equipamento e data
$equipmentId = $_GET['equipment_id'] ?? '';
$date = $_GET['date'] ?? '';

// Valida que os parâmetros obrigatórios foram fornecidos
if (empty($equipmentId) || empty($date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Parâmetros obrigatórios em falta.']);
    exit();
}

// Valida o formato da data (AAAA-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Formato de data inválido.']);
    exit();
}

// Verifica se o equipamento existe na base de dados
$eqStmt = $pdo->prepare("SELECT current_status FROM Equipment WHERE id = ?");
$eqStmt->execute([$equipmentId]);
$equipment = $eqStmt->fetch();
if (!$equipment) {
    http_response_code(404);
    echo json_encode(['error' => 'Equipamento não encontrado.']);
    exit();
}
// Verifica se o equipamento está disponível para reserva
if ($equipment['current_status'] !== 'available') {
    echo json_encode(['slots' => [], 'message' => 'Equipamento indisponível para reserva.', 'date' => $date]);
    exit();
}

// Determina o dia da semana e define o horário de funcionamento do ginásio
$dayOfWeek = (int)date('w', strtotime($date));

// Domingo: 09:00 - 12:30
if ($dayOfWeek === 0) {
    $open = '09:00'; $close = '12:30';
// Sábado: 09:00 - 17:30
} elseif ($dayOfWeek === 6) {
    $open = '09:00'; $close = '17:30';
// Dias úteis: 07:00 - 22:30
} else {
    $open = '07:00'; $close = '22:30';
}

// Obtém os períodos em que o equipamento está ocupado (reservas ativas ou futuras)
$busyStmt = $pdo->prepare("
    SELECT start_time, end_time FROM EquipmentUsageLog
    WHERE equipment_id = ? AND date(start_time) = ? AND (end_time IS NULL OR end_time > datetime('now'))
    ORDER BY start_time
");
$busyStmt->execute([$equipmentId, $date]);
$busyPeriods = $busyStmt->fetchAll(PDO::FETCH_ASSOC);

// Converte horários de abertura, fecho e momento atual para timestamps
$openTs = strtotime($date . ' ' . $open);
$closeTs = strtotime($date . ' ' . $close);
$nowTs = time();

// Gera slots de 1 hora (3600 segundos) com passo de 30 minutos (1800 segundos)
$slots = [];
for ($t = $openTs; $t + 1800 <= $closeTs; $t += 1800) {
    $slotStart = $t;
    $slotEnd = $t + 3600;

    // Para o dia atual, ignora slots que já começaram
    if ($date === date('Y-m-d') && $slotStart <= $nowTs) continue;

    // Verifica se o slot sobrepõe com algum período de uso do equipamento
    $overlap = false;
    foreach ($busyPeriods as $bp) {
        $bpStart = strtotime($bp['start_time']);
        $bpEnd = $bp['end_time'] ? strtotime($bp['end_time']) : $closeTs;
        if ($slotStart < $bpEnd && $slotEnd > $bpStart) {
            $overlap = true;
            break;
        }
    }
    // Adiciona o slot à lista se não houver sobreposição
    if (!$overlap) {
        $slots[] = [
            'start' => date('H:i', $slotStart),
            'end' => date('H:i', $slotEnd)
        ];
    }
}

// Retorna os slots disponíveis e a data consultada em formato JSON
echo json_encode(['slots' => $slots, 'date' => $date]);
