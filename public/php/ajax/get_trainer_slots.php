<?php
/**
 * get_trainer_slots.php
 * 
 * Endpoint AJAX para obter os horários disponíveis de um treinador numa data específica.
 * Calcula slots de 1 hora com base no horário de funcionamento do ginásio,
 * excluindo períodos ocupados por aulas de grupo ou personal training.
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

// Obtém os parâmetros obrigatórios: ID do treinador e data
$trainerId = $_GET['trainer_id'] ?? '';
$date = $_GET['date'] ?? '';

// Valida que os parâmetros obrigatórios foram fornecidos
if (empty($trainerId) || empty($date)) {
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

// Obtém todos os períodos ocupados do treinador (aulas de grupo e personal training)
$busyStmt = $pdo->prepare("
    SELECT start_datetime, end_datetime FROM IndividualSession
    WHERE trainer_id = ? AND date(start_datetime) = ? AND status IN ('scheduled','confirmed')
    UNION
    SELECT start_datetime, end_datetime FROM ClassSession
    WHERE trainer_id = ? AND date(start_datetime) = ?
    ORDER BY start_datetime
");
$busyStmt->execute([$trainerId, $date, $trainerId, $date]);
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

    // Verifica se o slot sobrepõe com algum período ocupado
    $overlap = false;
    foreach ($busyPeriods as $bp) {
        $bpStart = strtotime($bp['start_datetime']);
        $bpEnd = strtotime($bp['end_datetime']);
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
