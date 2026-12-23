<?php
/**
 * enroll_session.php
 *
 * Script AJAX para gerir a inscrição de membros em sessões de aulas de grupo.
 * Permite inscrever-se, cancelar inscrição e adicionar à lista de espera.
 * Apenas membros autenticados com um plano válido podem utilizar este endpoint.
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

// Verificar se o utilizador é membro (apenas membros podem inscrever-se em aulas)
$memberStmt = $pdo->prepare('SELECT user_id FROM Member WHERE user_id = ?');
$memberStmt->execute([$_SESSION['user_id']]);
if (!$memberStmt->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Apenas membros podem inscrever-se em aulas.']);
    exit();
}

// Validar o token CSRF para prevenir ataques de falsificação de pedidos
if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Pedido inválido. Tente novamente.']);
    exit();
}

// Obter e validar o ID da sessão de aula a partir do pedido POST
$sessionId = filter_input(INPUT_POST, 'session_id', FILTER_VALIDATE_INT);
if (!$sessionId) {
    http_response_code(400);
    echo json_encode(['error' => 'Sessão inválida.']);
    exit();
}

// Determinar a ação pretendida (inscrição por omissão, ou cancelamento)
$action = $_POST['action'] ?? 'enroll';
$memberId = $_SESSION['user_id'];

// Obter o plano do membro para verificar o limite de aulas por semana
$planCheck = $pdo->prepare("SELECT pt.id, pt.classes_per_week_limit FROM Member m JOIN PlanTier pt ON m.plan_tier_id = pt.id WHERE m.user_id = ?");
$planCheck->execute([$memberId]);
$memberPlan = $planCheck->fetch(PDO::FETCH_ASSOC);

// --- Lógica de cancelamento de inscrição ---
if ($action === 'cancel') {
    // Verificar se o membro tem uma inscrição confirmada nesta sessão
    $enrollment = $pdo->prepare("SELECT ce.id, cs.start_datetime FROM ClassEnrollment ce JOIN ClassSession cs ON ce.class_session_id = cs.id WHERE ce.member_id = ? AND ce.class_session_id = ? AND ce.status = 'confirmed'");
    $enrollment->execute([$memberId, $sessionId]);
    $enrollment = $enrollment->fetch();

    if (!$enrollment) {
        http_response_code(400);
        echo json_encode(['error' => 'Inscrição não encontrada.']);
        exit();
    }

    // Não permitir cancelar uma aula que já começou
    if ((new DateTime($enrollment['start_datetime'])) <= new DateTime()) {
        http_response_code(400);
        echo json_encode(['error' => 'Não pode cancelar uma aula que já começou.']);
        exit();
    }

    // Marcar a inscrição como cancelada
    $pdo->prepare("UPDATE ClassEnrollment SET status = 'cancelled' WHERE id = ?")->execute([$enrollment['id']]);

    // Verificar se existe alguém na lista de espera para esta sessão
    $waitlistStmt = $pdo->prepare("SELECT id, member_id FROM ClassWaitlist WHERE class_session_id = ? ORDER BY joined_at ASC LIMIT 1");
    $waitlistStmt->execute([$sessionId]);
    $waitlisted = $waitlistStmt->fetch();

    if ($waitlisted) {
        // Remover o primeiro membro da lista de espera
        $pdo->prepare("DELETE FROM ClassWaitlist WHERE id = ?")->execute([$waitlisted['id']]);

        // Verificar se o membro da lista de espera já tem uma inscrição (cancelada) para esta sessão
        $checkExisting = $pdo->prepare("SELECT id FROM ClassEnrollment WHERE member_id = ? AND class_session_id = ?");
        $checkExisting->execute([$waitlisted['member_id'], $sessionId]);
        $existing = $checkExisting->fetch();

        if ($existing) {
            // Reativar a inscrição existente como confirmada
            $pdo->prepare("UPDATE ClassEnrollment SET status = 'confirmed' WHERE id = ?")->execute([$existing['id']]);
        } else {
            // Criar uma nova inscrição confirmada para o membro da lista de espera
            $pdo->prepare("INSERT INTO ClassEnrollment (member_id, class_session_id, status) VALUES (?, ?, 'confirmed')")->execute([$waitlisted['member_id'], $sessionId]);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Inscrição cancelada com sucesso.']);
    exit();
}

// --- Verificação do limite de aulas por semana do plano do membro ---
if ($memberPlan && $memberPlan['classes_per_week_limit'] > 0) {
    // Contar o número de inscrições confirmadas nas próximas 7 dias
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM ClassEnrollment ce JOIN ClassSession cs ON ce.class_session_id = cs.id WHERE ce.member_id = ? AND ce.status = 'confirmed' AND cs.start_datetime > datetime('now') AND cs.start_datetime <= datetime('now', '+7 days')");
    $countStmt->execute([$memberId]);
    $enrolledCount = $countStmt->fetchColumn();
    if ($enrolledCount >= $memberPlan['classes_per_week_limit']) {
        http_response_code(403);
        echo json_encode(['error' => 'O seu plano permite apenas ' . $memberPlan['classes_per_week_limit'] . ' aulas de grupo por semana.']);
        exit();
    }
}

// --- Lógica de inscrição em sessão ---
// Obter os detalhes da sessão, incluindo capacidade máxima e número de inscritos
$session = $pdo->prepare("SELECT cs.id, cs.max_capacity, cs.start_datetime, (SELECT COUNT(*) FROM ClassEnrollment WHERE class_session_id = cs.id AND status = 'confirmed') as enrolled_count FROM ClassSession cs WHERE cs.id = ?");
$session->execute([$sessionId]);
$session = $session->fetch();

// Verificar se a sessão existe
if (!$session) {
    http_response_code(404);
    echo json_encode(['error' => 'Sessão não encontrada.']);
    exit();
}

// Não permitir inscrever-se numa aula que já começou
if ((new DateTime($session['start_datetime'])) <= new DateTime()) {
    http_response_code(400);
    echo json_encode(['error' => 'Não pode inscrever-se numa aula que já começou.']);
    exit();
}

// Verificar se o membro já está inscrito nesta sessão
$check = $pdo->prepare("SELECT id FROM ClassEnrollment WHERE member_id = ? AND class_session_id = ? AND status = 'confirmed'");
$check->execute([$memberId, $sessionId]);
if ($check->fetch()) {
    http_response_code(400);
    echo json_encode(['error' => 'Já está inscrito nesta aula.']);
    exit();
}

// Verificar se o membro já está na lista de espera para esta sessão
$checkWaitlist = $pdo->prepare("SELECT id FROM ClassWaitlist WHERE member_id = ? AND class_session_id = ?");
$checkWaitlist->execute([$memberId, $sessionId]);
if ($checkWaitlist->fetch()) {
    http_response_code(400);
    echo json_encode(['error' => 'Já está na lista de espera para esta aula.']);
    exit();
}

// Se a sessão estiver lotada, adicionar o membro à lista de espera
if ($session['enrolled_count'] >= $session['max_capacity']) {
    $pdo->prepare("INSERT INTO ClassWaitlist (member_id, class_session_id) VALUES (?, ?)")->execute([$memberId, $sessionId]);
    echo json_encode(['success' => true, 'waitlisted' => true, 'message' => 'Aula lotada. Foi adicionado à lista de espera!']);
    exit();
}

// Verificar se já existe um registo de inscrição (ex: cancelado) para reativar
$existing = $pdo->prepare("SELECT id FROM ClassEnrollment WHERE member_id = ? AND class_session_id = ?");
$existing->execute([$memberId, $sessionId]);
$existingRow = $existing->fetch();

if ($existingRow) {
    // Reativar a inscrição anterior como confirmada
    $pdo->prepare("UPDATE ClassEnrollment SET status = 'confirmed' WHERE id = ?")->execute([$existingRow['id']]);
} else {
    // Criar uma nova inscrição confirmada
    $pdo->prepare("INSERT INTO ClassEnrollment (member_id, class_session_id, status) VALUES (?, ?, 'confirmed')")->execute([$memberId, $sessionId]);
}

echo json_encode(['success' => true, 'enrolled' => true, 'message' => 'Inscrição realizada com sucesso!']);
