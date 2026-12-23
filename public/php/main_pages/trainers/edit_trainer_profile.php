<?php
/**
 * Página de Edição de Perfil de Treinador
 *
 * Este ficheiro permite a um treinador autenticado editar os seus dados pessoais
 * e informações profissionais (biografia, especializações, certificações).
 * Apenas utilizadores com o papel 'treinador' podem aceder a esta página.
 * Inclui validação CSRF, sanitização de inputs e tratamento de upload de foto de perfil.
 */

// Inclui as configurações da base de dados (ligação PDO, sessões, etc.)
require_once __DIR__ . '/../../../../database/config.php';

// Verifica se o utilizador está autenticado e é treinador; redireciona para o login caso contrário
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'treinador') {
    header('Location: ../all_users/login.php');
    exit();
}

// Obtém o ID do utilizador a partir da sessão
$user_id = $_SESSION['user_id'];

// Configura o modo de erro do PDO para lançar exceções
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {

    // Consulta os dados do utilizador e do treinador (LEFT JOIN para incluir treinadores sem dados adicionais)
    $query = "SELECT u.first_name, u.last_name, u.username, u.email, u.profile_photo_url, t.bio, t.specializations, t.certifications 
              FROM User u LEFT JOIN Trainer t ON u.id = t.user_id WHERE u.id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user_id]);
    $dados = $stmt->fetch(PDO::FETCH_ASSOC);

    // Obtém a foto de perfil atual; usa uma imagem por defeito caso não exista
    $foto_atual = $dados['profile_photo_url'] ?? '';
    $foto_src = $foto_atual ?: 'profile_picture.jpg';

    // Processa o formulário apenas quando o método é POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Valida o token CSRF para prevenir ataques de falsificação de pedidos
        if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
            header('Location: trainer_profile.php');
            exit();
        }

        // Sanitiza e limpa os campos de texto do formulário
        $novo_primeiro_nome = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_POST['first_name']));
        $novo_ultimo_nome = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_POST['last_name']));
        $novo_username = preg_replace("/[^a-zA-Z0-9_\-]/", '', trim($_POST['username']));
        $novo_email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $nova_password = $_POST['password'];

        // Mantém a foto de perfil atual (sanitizada) caso não seja carregada uma nova
        $foto_perfil = preg_replace("/[^a-zA-Z0-9_\.\-]/", '', $_POST['foto_atual']); 

        // Verifica se os campos obrigatórios estão preenchidos
        if (empty($novo_primeiro_nome) || empty($novo_ultimo_nome) || empty($novo_username)) {
            header('Location: trainer_profile.php');
            exit();
        }

        // Valida o formato do email; mantém o email anterior caso seja inválido
        if (!filter_var($novo_email, FILTER_VALIDATE_EMAIL)) {
            $novo_email = $dados['email'] ?? '';
        }

        // Rejeita passwords com menos de 8 caracteres
        if (!empty($nova_password) && strlen($nova_password) < 8) {
            $nova_password = '';
        }

        // Trata o upload de uma nova foto de perfil
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {

            // Obtém a extensão do ficheiro e verifica se é permitida
            $extensao = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
            $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
            
            // Move o ficheiro para o diretório de uploads caso a extensão seja válida
            if (in_array($extensao, $extensoes_permitidas)) {

                // Gera um nome único para o ficheiro usando o ID do utilizador e timestamp
                $novo_nome = 'user_' . $user_id . '_' . time() . '.' . $extensao;
                $caminho_destino = __DIR__ . '/../../../images/uploads/' . $novo_nome;
                
                // Move o ficheiro temporário para o destino final
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $caminho_destino)) {
                    $foto_perfil = $novo_nome; 
                }

            }

        }

        // Atualiza os dados do utilizador na base de dados
        if (!empty($nova_password)) {

            // Caso tenha sido fornecida uma nova password, faz o hash e atualiza todos os campos incluindo a password
            $hashed_password = password_hash($nova_password, PASSWORD_BCRYPT, ['cost' => 12]);
            $query = "UPDATE User SET first_name = ?, last_name = ?, username = ?, email = ?, password_hash = ?, profile_photo_url = ? WHERE id = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$novo_primeiro_nome, $novo_ultimo_nome, $novo_username, $novo_email, $hashed_password, $foto_perfil, $user_id]);

        } else {

            // Sem nova password: atualiza os dados pessoais sem alterar o hash da password
            $query = "UPDATE User SET first_name = ?, last_name = ?, username = ?, email = ?, profile_photo_url = ? WHERE id = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$novo_primeiro_nome, $novo_ultimo_nome, $novo_username, $novo_email, $foto_perfil, $user_id]);

        }

        // Insere ou atualiza os dados específicos do treinador (upsert)
        $queryTrainer = "INSERT INTO Trainer (user_id, bio, specializations, certifications) VALUES (?, ?, ?, ?) 
                         ON CONFLICT(user_id) DO UPDATE SET bio=excluded.bio, specializations=excluded.specializations, certifications=excluded.certifications";
        $stmtTrainer = $pdo->prepare($queryTrainer);

        // Usa HTMLPurifier para sanitizar o conteúdo HTML dos campos de biografia e informações profissionais
        $purifier = new HTMLPurifier(HTMLPurifier_Config::createDefault());
        $bio = $purifier->purify(trim($_POST['bio'] ?? ''));
        $specializations = $purifier->purify(trim($_POST['specializations'] ?? ''));
        $certifications = $purifier->purify(trim($_POST['certifications'] ?? ''));
        $stmtTrainer->execute([$user_id, $bio, $specializations, $certifications]);

        // Redireciona para a página de perfil após guardar com sucesso
        header('Location: trainer_profile.php');
        exit();

    }

} catch (PDOException $e) {
    // Exibe mensagem de erro caso ocorra uma falha na base de dados
    echo "Error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES);
}

?>

<!DOCTYPE html>
<!-- Página de Edição de Perfil de Treinador - CyberFit -->
<html lang="pt-PT">

<head>

  <!-- Metadados da página -->
  <title>CyberFit - Editar Perfil de Treinador</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Favicon e folhas de estilo -->
  <link rel="icon" type="image/png" href="../../../images/website_photo.png">
  <link rel="stylesheet" href="../../../css/style.css">
  <link rel="stylesheet" href="../../../css/profile.css">
  <link rel="stylesheet" href="../../../css/edit_profile.css">
  
  <!-- Google Fonts: Montserrat e Oswald -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&family=Oswald:wght@200..700&display=swap" rel="stylesheet">
  
</head>

<body>

<!-- Barra de navegação do site -->
<?php require_once __DIR__ . '/../../includes/nav.php'; ?>

    <main>

        <!-- Secção superior: foto de perfil, nome de utilizador e botões de ação -->
        <section class="section-block section-background-light profile-hero">
            <div class="content-wrapper">

                <!-- Exibição da foto de perfil atual do treinador -->
                <div class="profile-photo">
                    <img src="../../../images/uploads/<?= htmlspecialchars($foto_src) ?>" alt="Foto de Perfil">
                </div>

                <!-- Nome de utilizador do treinador -->
                <h2><?= htmlspecialchars($dados['username'] ?? '') ?></h2>

                <!-- Botões para carregar nova foto e cancelar a edição -->
                <div class="profile-buttons">
                    <label for="foto_input" class="upload-button-label">
                        <button type="button" id="upload-button">Carregar Foto</button>
                    </label>
                    <a href="trainer_profile.php" class="logout-btn">Cancelar Edição</a>
                </div>

            </div>
        </section>

        <!-- Secção do formulário de edição do perfil -->
        <section class="section-block section-background-muted">
            <div class="content-wrapper">

                <h3 style="text-align:center;">Editar Perfil de Treinador</h3>

                <!-- Formulário de edição com suporte a upload de imagem -->
                <form method="POST" action="edit_trainer_profile.php" enctype="multipart/form-data">

                    <!-- Campo de upload de foto (oculto, ativado pelo botão) -->
                    <input type="file" name="profile_photo" id="foto_input" accept="image/*" style="display: none;">
                    <!-- Campo oculto com o nome da foto de perfil atual -->
                    <input type="hidden" name="foto_atual" value="<?= htmlspecialchars($foto_atual)?>">
                    <!-- Token CSRF para proteção contra falsificação de pedidos -->
                    <?= csrfTokenField() ?>

                    <!-- Campos de edição do perfil -->
                    <div class="information">

                        <!-- Campo: Primeiro Nome -->
                        <p class="edit-box">
                            <strong>Primeiro Nome:</strong>
                            <input type="text" name="first_name" class="edit-input" value="<?= htmlspecialchars($dados['first_name'] ?? '') ?>" required>
                        </p>

                        <!-- Campo: Último Nome -->
                        <p class="edit-box">
                            <strong>Último Nome:</strong>
                            <input type="text" name="last_name" class="edit-input" value="<?= htmlspecialchars($dados['last_name'] ?? '') ?>" required>
                        </p>

                        <!-- Campo: Nome de Utilizador -->
                        <p class="edit-box">
                            <strong>Username:</strong>
                            <input type="text" name="username" class="edit-input" value="<?= htmlspecialchars($dados['username'] ?? '') ?>" required>
                        </p>

                        <!-- Campo: Email -->
                        <p class="edit-box">
                            <strong>Email:</strong>
                            <input type="email" name="email" class="edit-input" value="<?= htmlspecialchars($dados['email'] ?? '') ?>" required>
                        </p>

                        <!-- Campo: Nova Password (opcional - deixar em branco para não alterar) -->
                        <p class="edit-box">
                            <strong>Nova Password:</strong>
                            <input type="password" name="password" class="edit-input" placeholder="(deixa em branco para não alterar)">
                        </p>

                        <!-- Campo: Especializações do treinador -->
                        <p class="edit-box">
                            <strong>Especializações:</strong>
                            <input type="text" name="specializations" class="edit-input" value="<?= htmlspecialchars($dados['specializations'] ?? '') ?>">
                        </p>

                        <!-- Campo: Certificações do treinador -->
                        <p class="edit-box">
                            <strong>Certificações:</strong>
                            <input type="text" name="certifications" class="edit-input" value="<?= htmlspecialchars($dados['certifications'] ?? '') ?>">
                        </p>

                        <!-- Campo: Biografia do treinador (área de texto) -->
                        <p class="edit-box">
                            <strong>Biografia:</strong>
                            <textarea name="bio" class="edit-input" rows="4" style="resize: vertical;"><?= htmlspecialchars($dados['bio'] ?? '') ?></textarea>
                        </p>

                        <!-- Botão de submissão do formulário -->
                        <div class="save-btn-container">
                            <button type="submit" id="dashboard-button" style="width: 100%; display: block; text-align: center;"> Guardar Alterações </button>
                        </div>

                    </div>

                </form>

            </div>
        </section>

    </main>

    <!-- Script principal da aplicação -->
    <script src="../../../js/app.js"></script>
    <!-- Script para ativar o upload de foto via clique no botão -->
    <script>
        document.getElementById('upload-button').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('foto_input').click();
        });
    </script>

    <!-- Rodapé do site -->
    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

</body>

</html>
