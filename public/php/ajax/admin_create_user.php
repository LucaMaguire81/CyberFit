<?php
/**
 * admin_create_user.php
 *
 * Endpoint AJAX que permite a um administrador criar novos utilizadores
 * no sistema. Suporta a criação de contas com os papéis: membro, treinador
 * e admin. Inclui validação de dados, verificação de duplicatas e
 * inserção segura na base de dados dentro de uma transação.
 */

// Inclui o ficheiro de configuração da base de dados (ligação PDO, sessão, etc.)
require_once __DIR__ . '/../../../database/config.php';

// Define o tipo de resposta como JSON para o cliente AJAX
header('Content-Type: application/json');

// === Verificação de autenticação e autorização ===
// Apenas utilizadores com papel 'admin' podem aceder a este endpoint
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

// === Validação e sanitização dos dados do formulário ===
// Remove caracteres não permitidos dos campos de texto (apenas letras, espaços e acentos)
$first_name = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_POST['first_name'] ?? ''));
$last_name = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_POST['last_name'] ?? ''));
// Username: apenas letras, números, underscores e hífens
$username = preg_replace("/[^a-zA-Z0-9_\-]/", '', trim($_POST['username'] ?? ''));
// Email: sanitizado com filtro nativo do PHP
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
// Password: recebida em texto plano (será hasheada antes de armazenar)
$password = $_POST['password'] ?? '';
// Papel do utilizador: membro, treinador ou admin (por defeito: membro)
$role = $_POST['role'] ?? 'membro';

// === Verificação de campos obrigatórios ===
// Todos os campos devem ser preenchidos
if (empty($first_name) || empty($last_name) || empty($username) || empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['error' => 'Todos os campos são obrigatórios.']);
    exit();
}

// === Validação do formato do email ===
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Email inválido.']);
    exit();
}

// === Validação do comprimento da password ===
// A password deve ter pelo menos 8 caracteres
if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['error' => 'A password deve ter pelo menos 8 caracteres.']);
    exit();
}

// === Normalização do papel do utilizador ===
// Se o papel fornecido não for válido, assume-se 'membro'
if (!in_array($role, ['membro', 'treinador', 'admin'])) {
    $role = 'membro';
}

try {
    // === Verificação de duplicatas ===
    // Verifica se já existe um utilizador com o mesmo email ou username
    $stmt = $pdo->prepare('SELECT id FROM User WHERE email = ? OR username = ?');
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Email ou username já existe!']);
        exit();
    }

    // === Hash da password ===
    // Utiliza o algoritmo BCRYPT com custo 12 para hash seguro da password
    $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    // === Início da transação ===
    // Garante que a criação do utilizador e a inserção do papel são atómicas
    $pdo->beginTransaction();

    // Insere o novo utilizador na tabela User
    $stmt = $pdo->prepare('INSERT INTO User (username, email, password_hash, first_name, last_name) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$username, $email, $password_hash, $first_name, $last_name]);
    $userId = $pdo->lastInsertId();

    // === Inserção na tabela correspondente ao papel ===
    if ($role === 'admin') {
        // Insere registo na tabela Admin
        $pdo->prepare('INSERT INTO Admin (user_id) VALUES (?)')->execute([$userId]);
    } elseif ($role === 'treinador') {
        // Insere registo na tabela Trainer
        $pdo->prepare('INSERT INTO Trainer (user_id) VALUES (?)')->execute([$userId]);
    } else {
        // Para membros, insere na tabela Member com o plano indicado (por defeito: plano 1)
        $plan_tier_id = isset($_POST['plan_tier_id']) && ctype_digit($_POST['plan_tier_id']) ? (int)$_POST['plan_tier_id'] : 1;
        $pdo->prepare('INSERT INTO Member (user_id, plan_tier_id) VALUES (?, ?)')->execute([$userId, $plan_tier_id]);
    }

    // Confirma a transação
    $pdo->commit();
    // Mapeia o papel para o rótulo apresentado na resposta
    $roleLabel = $role === 'admin' ? 'Admin' : ($role === 'treinador' ? 'Treinador' : 'Membro');
    echo json_encode(['success' => true, 'message' => 'Utilizador criado com sucesso como ' . $roleLabel . '.']);
} catch (PDOException $e) {
    // Em caso de erro, reverte todas as alterações feitas na transação
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao criar utilizador.']);
}
