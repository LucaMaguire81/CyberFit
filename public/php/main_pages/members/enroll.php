<?php

require_once __DIR__ . '/../../../../database/config.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../all_users/login.php');
    exit();
}

// Only actual "Member" role users can enroll (check Member table)
$memberStmt = $pdo->prepare('SELECT user_id FROM Member WHERE user_id = ?');
$memberStmt->execute([$_SESSION['user_id']]);
if (!$memberStmt->fetch()) {
    $_SESSION['enroll_error'] = 'Apenas membros podem inscrever-se em aulas.';
    header('Location: reservations.php');
    exit();
}

// Must come from a form POST with session_id
if (!isset($_POST['session_id'])) { header('Location: reservations.php'); exit(); }

if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
    $_SESSION['enroll_error'] = 'Pedido inválido. Tente novamente.';
    header('Location: reservations.php');
    exit();
}

$sessionId = (int)$_POST['session_id'];
$memberId = $_SESSION['user_id'];

// Fetch the session with current enrollment count via subquery
$session = $pdo->prepare("SELECT cs.id, cs.max_capacity, cs.start_datetime, (SELECT COUNT(*) FROM ClassEnrollment WHERE class_session_id = cs.id AND status = 'confirmed') as enrolled_count FROM ClassSession cs WHERE cs.id = ?");
$session->execute([$sessionId]);
$session = $session->fetch();

// Validate session exists
if (!$session) { $_SESSION['enroll_error'] = 'Sessão não encontrada.'; header('Location: reservations.php'); exit(); }

// Cannot enroll in past or ongoing sessions
if ((new DateTime($session['start_datetime'])) <= new DateTime()) { $_SESSION['enroll_error'] = 'Não pode inscrever-se numa aula que já começou.'; header('Location: reservations.php'); exit(); }

// Prevent duplicate enrollment
$check = $pdo->prepare("SELECT id FROM ClassEnrollment WHERE member_id = ? AND class_session_id = ? AND status = 'confirmed'");
$check->execute([$memberId, $sessionId]);
if ($check->fetch()) { $_SESSION['enroll_error'] = 'Já está inscrito nesta aula.'; header('Location: reservations.php'); exit(); }

// Check if already on waitlist
$checkWaitlist = $pdo->prepare("SELECT id FROM ClassWaitlist WHERE member_id = ? AND class_session_id = ?");
$checkWaitlist->execute([$memberId, $sessionId]);
if ($checkWaitlist->fetch()) { $_SESSION['enroll_error'] = 'Já está na lista de espera para esta aula.'; header('Location: reservations.php'); exit(); }

// Check capacity
if ($session['enrolled_count'] >= $session['max_capacity']) { 
    // Add to waitlist
    $pdo->prepare("INSERT INTO ClassWaitlist (member_id, class_session_id) VALUES (?, ?)")->execute([$memberId, $sessionId]);
    $_SESSION['enroll_success'] = 'Aula lotada. Foi adicionado à lista de espera!'; 
    header('Location: reservations.php'); 
    exit(); 
}

// All checks passed - insert or re-activate cancelled enrollment with 'confirmed' status
$existing = $pdo->prepare("SELECT id FROM ClassEnrollment WHERE member_id = ? AND class_session_id = ?");
$existing->execute([$memberId, $sessionId]);
$existingRow = $existing->fetch();

if ($existingRow) {
    $pdo->prepare("UPDATE ClassEnrollment SET status = 'confirmed' WHERE id = ?")->execute([$existingRow['id']]);
} else {
    $pdo->prepare("INSERT INTO ClassEnrollment (member_id, class_session_id, status) VALUES (?, ?, 'confirmed')")->execute([$memberId, $sessionId]);
}
$_SESSION['enroll_success'] = 'Inscrição realizada com sucesso!';
header('Location: reservations.php');
exit();
