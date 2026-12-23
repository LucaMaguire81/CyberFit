<?php
/**
 * admin_equipment.php
 *
 * Endpoint AJAX para gestão de equipamentos pelo administrador.
 * Suporta as ações: criar, editar e eliminar equipamentos.
 * Inclui validação de dados, verificação de dependências antes
 * de eliminação e tratamento de erros robusto.
 */

// Inclui o ficheiro de configuração da base de dados (ligação PDO, sessão, etc.)
require_once __DIR__ . '/../../../database/config.php';

// Define o tipo de resposta como JSON para o cliente AJAX
header('Content-Type: application/json');

// === Verificação de autenticação e autorização ===
// Apenas administradores podem gerir equipamentos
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
// Lista de estados válidos para equipamento
$validStatuses = ['available', 'in_use', 'maintenance', 'out_of_order'];

// === Ação: Criar ou editar equipamento ===
if ($action === 'create' || $action === 'edit') {
    // Sanitização dos campos de texto (permite letras, números, espaços e pontuação básica)
    $name = preg_replace("/[^a-zA-ZÀ-ÿ0-9\s.,!?\-]/", '', trim($_POST['name'] ?? ''));
    $description = preg_replace("/[^a-zA-ZÀ-ÿ0-9\s.,!?\-]/", '', trim($_POST['description'] ?? ''));
    // Estado do equipamento: apenas letras minúsculas e underscores
    $status = preg_replace("/[^a-z_]/", '', trim($_POST['status'] ?? 'available'));
    // Se o estado fornecido não for válido, assume-se 'available'
    if (!in_array($status, $validStatuses)) $status = 'available';

    // O nome do equipamento é obrigatório
    if (empty($name)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nome do equipamento é obrigatório.']);
        exit();
    }

    // === Criação de novo equipamento ===
    if ($action === 'create') {
        try {
            // Insere o novo equipamento na tabela Equipment
            $stmt = $pdo->prepare("INSERT INTO Equipment (name, description, current_status) VALUES (?, ?, ?)");
            $stmt->execute([$name, $description, $status]);
            echo json_encode(['success' => true, 'message' => 'Equipamento adicionado com sucesso.']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao adicionar equipamento.']);
        }
        exit();
    }

    // === Edição de equipamento existente ===
    // Validação do ID do equipamento a editar
    $id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de equipamento inválido.']);
        exit();
    }
    try {
        // Atualiza os dados do equipamento na base de dados
        $stmt = $pdo->prepare("UPDATE Equipment SET name = ?, description = ?, current_status = ? WHERE id = ?");
        $stmt->execute([$name, $description, $status, $id]);
        echo json_encode(['success' => true, 'message' => 'Equipamento atualizado com sucesso.']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar equipamento.']);
    }
    exit();
}

// === Ação: Eliminar equipamento ===
if ($action === 'delete') {
    // Validação do ID do equipamento a eliminar
    $id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de equipamento inválido.']);
        exit();
    }

    // === Verificação de dependências ===
    // Verifica se o equipamento está atualmente em uso (checkout sem devolução)
    $openCheckout = $pdo->prepare("SELECT eul.id, u.first_name, u.last_name FROM EquipmentUsageLog eul JOIN User u ON eul.member_id = u.id WHERE eul.equipment_id = ? AND eul.end_time IS NULL");
    $openCheckout->execute([$id]);
    $checkout = $openCheckout->fetch();
    if ($checkout) {
        http_response_code(409);
        echo json_encode(['error' => 'Não é possível remover: o equipamento está atualmente em uso por ' . htmlspecialchars($checkout['first_name'] . ' ' . $checkout['last_name']) . '. Solicite a devolução primeiro.']);
        exit();
    }

    try {
        // Remove todos os registos de uso do equipamento primeiro (chave estrangeira)
        $pdo->prepare("DELETE FROM EquipmentUsageLog WHERE equipment_id = ?")->execute([$id]);
        // Remove o equipamento da tabela Equipment
        $pdo->prepare("DELETE FROM Equipment WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Equipamento removido com sucesso.']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao remover equipamento.']);
    }
    exit();
}

// === Ação não reconhecida ===
http_response_code(400);
echo json_encode(['error' => 'Ação inválida.']);
