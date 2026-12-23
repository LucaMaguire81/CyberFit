<?php
/**
 * toggle_favourite.php
 *
 * Script AJAX para alternar o estado de favorito de uma aula para um membro.
 * Se a aula já estiver nos favoritos, remove-a; caso contrário, adiciona-a.
 * Apenas membros autenticados podem utilizar este endpoint.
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

// Validar o token CSRF para prevenir ataques de falsificação de pedidos
if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Pedido inválido. Tente novamente.']);
    exit();
}

// Obter o ID do membro a partir da sessão
$memberId = (int)$_SESSION['user_id'];

// Verificar se o utilizador é membro (apenas membros podem guardar favoritos)
$memberCheck = $pdo->prepare('SELECT user_id FROM Member WHERE user_id = ?');
$memberCheck->execute([$memberId]);
if (!$memberCheck->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Apenas membros podem guardar favoritos.']);
    exit();
}

// Obter e validar o ID do catálogo de aula a partir do pedido POST
$catalogId = filter_input(INPUT_POST, 'class_catalog_id', FILTER_VALIDATE_INT);
if (!$catalogId) {
    http_response_code(400);
    echo json_encode(['error' => 'Aula inválida.']);
    exit();
}

// Verificar se a aula existe no catálogo
$catalogCheck = $pdo->prepare('SELECT id FROM ClassCatalog WHERE id = ?');
$catalogCheck->execute([$catalogId]);
if (!$catalogCheck->fetch()) {
    http_response_code(404);
    echo json_encode(['error' => 'Aula não encontrada.']);
    exit();
}

// Verificar se o membro já tem esta aula nos favoritos
$existing = $pdo->prepare('SELECT 1 FROM MemberFavourite WHERE member_id = ? AND class_catalog_id = ?');
$existing->execute([$memberId, $catalogId]);

if ($existing->fetch()) {
    // Se já existir, remover dos favoritos (desfavoritar)
    $delete = $pdo->prepare('DELETE FROM MemberFavourite WHERE member_id = ? AND class_catalog_id = ?');
    $delete->execute([$memberId, $catalogId]);
    echo json_encode(['success' => true, 'favourited' => false]);
    exit();
}

// Se não existir, adicionar aos favoritos
$insert = $pdo->prepare('INSERT INTO MemberFavourite (member_id, class_catalog_id) VALUES (?, ?)');
$insert->execute([$memberId, $catalogId]);

echo json_encode(['success' => true, 'favourited' => true]);
