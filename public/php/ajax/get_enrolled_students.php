<?php
/**
 * get_enrolled_students.php
 * 
 * Endpoint AJAX para obter a lista de estudantes inscritos numa sessão de aula de grupo.
 * Apenas treinadores podem aceder a esta informação, e apenas para as suas próprias aulas.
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

// Obtém o ID da sessão a partir dos parâmetros GET, validando que é numérico
$sessionId = isset($_GET['session_id']) && ctype_digit($_GET['session_id']) ? (int)$_GET['session_id'] : 0;

// Valida que o ID da sessão foi fornecido e é válido
if (!$sessionId) {
    http_response_code(400);
    echo json_encode(['error' => 'ID da sessão inválido.']);
    exit();
}

// Verifica se a sessão pertence ao treinador autenticado
$check = $pdo->prepare("SELECT id FROM ClassSession WHERE id = ? AND trainer_id = ?");
$check->execute([$sessionId, $_SESSION['user_id']]);
if (!$check->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Aula não encontrada ou não pertence a este treinador.']);
    exit();
}

// Consulta os estudantes inscritos com inscrição confirmada, ordenados por nome
$stmt = $pdo->prepare("
    SELECT u.id, u.first_name, u.last_name, u.email, u.profile_photo_url
    FROM ClassEnrollment ce
    JOIN Member m ON ce.member_id = m.user_id
    JOIN User u ON m.user_id = u.id
    WHERE ce.class_session_id = ? AND ce.status = 'confirmed'
    ORDER BY u.first_name, u.last_name
");
$stmt->execute([$sessionId]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retorna a lista de estudantes em formato JSON
echo json_encode(['students' => $students]);
