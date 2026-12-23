<?php
/**
 * admin_catalog.php
 *
 * Endpoint AJAX para gestão do catálogo de aulas pelo administrador.
 * Suporta as ações: criar, editar e eliminar aulas do catálogo.
 * Inclui suporte para tipos personalizados ("Outro"), validação
 * de dados e verificação de dependências antes de eliminação.
 */

// Inclui o ficheiro de configuração da base de dados (ligação PDO, sessão, etc.)
require_once __DIR__ . '/../../../database/config.php';

// Define o tipo de resposta como JSON para o cliente AJAX
header('Content-Type: application/json');

// === Verificação de autenticação e autorização ===
// Apenas administradores podem gerir o catálogo de aulas
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso não autorizado.']);
    exit();
}

// === Validação do token CSRF ===
// Previne ataques de falsificação de pedido entre sites
if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Pedido inválido. Tente novamente.']);
    exit();
}

// === Determinação da ação solicitada ===
$action = $_POST['action'] ?? '';

// === Ação: Criar ou editar aula no catálogo ===
if ($action === 'create' || $action === 'edit') {
    // Sanitização dos campos de texto (permite letras, números, espaços e pontuação básica)
    $title = preg_replace("/[^a-zA-ZÀ-ÿ0-9\s.,!?\-]/", '', trim($_POST['title'] ?? ''));
    $description = preg_replace("/[^a-zA-ZÀ-ÿ0-9\s.,!?\-]/", '', trim($_POST['description'] ?? ''));
    // Tipo da aula: selecionado na lista ou definido como personalizado
    $type_raw = trim($_POST['type'] ?? '');
    $type_custom = trim($_POST['type_custom'] ?? '');
    // Se o tipo selecionado for "Outro", utiliza o valor personalizado fornecido
    if ($type_raw === 'Outro') {
        $type = !empty($type_custom) ? preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', $type_custom) : '';
    } else {
        // Caso contrário, sanitiza o tipo selecionado na lista
        $type = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', $type_raw);
    }

    // Título e tipo são campos obrigatórios
    if (empty($title) || empty($type)) {
        http_response_code(400);
        echo json_encode(['error' => 'Título e tipo são obrigatórios.']);
        exit();
    }

    // === Criação de nova aula no catálogo ===
    if ($action === 'create') {
        try {
            // Insere a nova aula na tabela ClassCatalog
            $stmt = $pdo->prepare("INSERT INTO ClassCatalog (title, description, type) VALUES (?, ?, ?)");
            $stmt->execute([$title, $description, $type]);
            echo json_encode(['success' => true, 'message' => 'Aula criada com sucesso.']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao criar aula.']);
        }
        exit();
    }

    // === Edição de aula existente no catálogo ===
    // Validação do ID da aula a editar
    $id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de aula inválido.']);
        exit();
    }
    try {
        // Atualiza os dados da aula na base de dados
        $stmt = $pdo->prepare("UPDATE ClassCatalog SET title = ?, description = ?, type = ? WHERE id = ?");
        $stmt->execute([$title, $description, $type, $id]);
        echo json_encode(['success' => true, 'message' => 'Aula atualizada com sucesso.']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar aula.']);
    }
    exit();
}

// === Ação: Eliminar aula do catálogo ===
if ($action === 'delete') {
    // Validação do ID da aula a eliminar
    $id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de aula inválido.']);
        exit();
    }

    // === Verificação de dependências ===
    // Verifica se existem sessões associadas a esta aula no catálogo
    $sessionCount = $pdo->prepare("SELECT COUNT(*) FROM ClassSession WHERE class_catalog_id = ?");
    $sessionCount->execute([$id]);
    if ((int)$sessionCount->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Não é possível remover: existem sessões associadas a esta aula. Elimine primeiro as sessões.']);
        exit();
    }

    try {
        // Remove os favoritos dos membros associados a esta aula (chave estrangeira)
        $pdo->prepare("DELETE FROM MemberFavourite WHERE class_catalog_id = ?")->execute([$id]);
        // Remove a aula do catálogo
        $pdo->prepare("DELETE FROM ClassCatalog WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Aula removida com sucesso.']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao remover aula. Verifique se existem dependências ativas.']);
    }
    exit();
}

// === Ação não reconhecida ===
http_response_code(400);
echo json_encode(['error' => 'Ação inválida.']);
