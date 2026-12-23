<?php

require_once __DIR__ . '/../../../../database/config.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../all_users/login.php');
    exit();
}

// Only members can cancel enrollments
$memberStmt = $pdo->prepare('SELECT user_id FROM Member WHERE user_id = ?');
$memberStmt->execute([$_SESSION['user_id']]);
if (!$memberStmt->fetch()) { $_SESSION['enroll_error'] = 'Apenas membros podem cancelar inscrições.'; header('Location: reservations.php'); exit(); }

// Must have session_id in POST
if (!isset($_POST['session_id'])) { header('Location: reservations.php'); exit(); }

if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
    $_SESSION['enroll_error'] = 'Pedido inválido. Tente novamente.';
    header('Location: reservations.php');
    exit();
}

$sessionId = (int)$_POST['session_id'];
$memberId = $_SESSION['user_id'];

// Fetch the enrollment record (must belong to this member and be confirmed)
$enrollment = $pdo->prepare("SELECT ce.id, cs.start_datetime FROM ClassEnrollment ce JOIN ClassSession cs ON ce.class_session_id = cs.id WHERE ce.member_id = ? AND ce.class_session_id = ? AND ce.status = 'confirmed'");
$enrollment->execute([$memberId, $sessionId]);
$enrollment = $enrollment->fetch();

if (!$enrollment) { $_SESSION['enroll_error'] = 'Inscrição não encontrada.'; header('Location: reservations.php'); exit(); }

// Cannot cancel a session that already started
if ((new DateTime($enrollment['start_datetime'])) <= new DateTime()) { $_SESSION['enroll_error'] = 'Não pode cancelar uma aula que já começou.'; header('Location: reservations.php'); exit(); }

// Soft delete - set status to 'cancelled' instead of physically deleting the row
$pdo->prepare("UPDATE ClassEnrollment SET status = 'cancelled' WHERE id = ?")->execute([$enrollment['id']]);

// Check waitlist for this class
$waitlistStmt = $pdo->prepare("SELECT id, member_id FROM ClassWaitlist WHERE class_session_id = ? ORDER BY joined_at ASC LIMIT 1");
$waitlistStmt->execute([$sessionId]);
$waitlisted = $waitlistStmt->fetch();

if ($waitlisted) {
    // Remove from waitlist
    $pdo->prepare("DELETE FROM ClassWaitlist WHERE id = ?")->execute([$waitlisted['id']]);
    
    // Enroll the member (either insert new or update existing cancelled record)
    $checkExisting = $pdo->prepare("SELECT id FROM ClassEnrollment WHERE member_id = ? AND class_session_id = ?");
    $checkExisting->execute([$waitlisted['member_id'], $sessionId]);
    $existing = $checkExisting->fetch();
    
    if ($existing) {
        $pdo->prepare("UPDATE ClassEnrollment SET status = 'confirmed' WHERE id = ?")->execute([$existing['id']]);
    } else {
        $pdo->prepare("INSERT INTO ClassEnrollment (member_id, class_session_id, status) VALUES (?, ?, 'confirmed')")->execute([$waitlisted['member_id'], $sessionId]);
    }
}

$_SESSION['enroll_success'] = 'Inscrição cancelada com sucesso.';
header('Location: reservations.php');
exit();
