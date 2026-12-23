<?php

require_once __DIR__ . '/../../../../database/config.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../all_users/login.php');
    exit();
}

// Only members can submit reviews
$memberStmt = $pdo->prepare('SELECT user_id FROM Member WHERE user_id = ?');
$memberStmt->execute([$_SESSION['user_id']]);
if (!$memberStmt->fetch()) { $_SESSION['review_error'] = 'Apenas membros podem avaliar aulas.'; header('Location: reservations.php'); exit(); }

// Must be a POST request with session_id
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['session_id'])) { header('Location: reservations.php'); exit(); }

if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
    $_SESSION['review_error'] = 'Pedido inválido. Tente novamente.';
    header('Location: reservations.php');
    exit();
}

$sessionId = (int)$_POST['session_id'];
$rating = (int)($_POST['rating'] ?? 0);
$purifier = new HTMLPurifier(HTMLPurifier_Config::createDefault());
$comment = $purifier->purify(trim($_POST['comment'] ?? ''));
$memberId = $_SESSION['user_id'];

// Validate rating range
if ($rating < 1 || $rating > 5) { $_SESSION['review_error'] = 'Avaliação deve ser entre 1 e 5.'; header('Location: reservations.php'); exit(); }

// Must be a confirmed enrollment AND session must have ended
$check = $pdo->prepare("SELECT ce.id FROM ClassEnrollment ce JOIN ClassSession cs ON ce.class_session_id = cs.id WHERE ce.member_id = ? AND ce.class_session_id = ? AND ce.status = 'confirmed' AND cs.end_datetime < datetime('now')");
$check->execute([$memberId, $sessionId]);
if (!$check->fetch()) { $_SESSION['review_error'] = 'Só pode avaliar aulas em que esteve inscrito e que já terminaram.'; header('Location: reservations.php'); exit(); }

// Check if this member already reviewed this session - update if so, insert if not
$existing = $pdo->prepare("SELECT id FROM Review WHERE member_id = ? AND class_session_id = ?");
$existing->execute([$memberId, $sessionId]);
if ($existing->fetch()) {
    $pdo->prepare("UPDATE Review SET rating = ?, comment = ?, created_at = CURRENT_TIMESTAMP WHERE member_id = ? AND class_session_id = ?")->execute([$rating, $comment, $memberId, $sessionId]);
    $_SESSION['review_success'] = 'Avaliação atualizada!';
} else {
    $pdo->prepare("INSERT INTO Review (member_id, class_session_id, rating, comment) VALUES (?, ?, ?, ?)")->execute([$memberId, $sessionId, $rating, $comment]);
    $_SESSION['review_success'] = 'Avaliação submetida!';
}
header('Location: reservations.php');
exit();
