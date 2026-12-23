<?php
/**
 * Página de Perfil do Treinador
 *
 * Este ficheiro exibe o perfil do treinador autenticado,
 * incluindo dados pessoais, especializações e certificações.
 * Apenas utilizadores com o papel 'treinador' podem aceder a esta página.
 */

// Inclusão do ficheiro de configuração da base de dados
require_once __DIR__ . '/../../../../database/config.php';

// Verificação de autenticação e autorização: redireciona para o login se o utilizador não estiver autenticado ou não for treinador
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'treinador') {
    header('Location: ../all_users/login.php');
    exit();
}

// Obtenção do ID do utilizador a partir da sessão
$user_id = $_SESSION['user_id'];

// Consulta à base de dados para obter os dados do utilizador e do treinador
// Faz um LEFT JOIN com a tabela Trainer para obter informações específicas do treinador
$query = "SELECT u.first_name, u.last_name, u.username, u.email, u.profile_photo_url, t.bio, t.specializations, t.certifications 
          FROM User u LEFT JOIN Trainer t ON u.id = t.user_id WHERE u.id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$d = $stmt->fetch(PDO::FETCH_ASSOC);

// Se não forem encontrados dados, utiliza valores por omissão para evitar erros
if (!$d) {
    $d = ['first_name' => '', 'last_name' => '', 'username' => 'Utilizador', 'email' => '',
          'bio' => '', 'specializations' => '', 'certifications' => ''];
}

?>

<!DOCTYPE html>
<html lang="pt-PT">

<head>
  
  <title>CyberFit - Trainer Profile Page</title>

  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Favicon do website -->
  <link rel="icon" type="image/png" href="../../../images/website_photo.png">
  <!-- Folhas de estilos principais -->
  <link rel="stylesheet" href="../../../css/style.css">
  <link rel="stylesheet" href="../../../css/profile.css">
  
  <!-- Carregamento das fontes Google Fonts (Oswald, Ruda, Imperial Script) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  
  <!-- Carregamento adicional da fonte Orbitron -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  
  <!-- Carregamento adicional da fonte Montserrat -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  
</head>

<body>

<!-- Inclusão da barra de navegação -->
<?php require_once __DIR__ . '/../../includes/nav.php'; ?>

    <main>

        <!-- Secção principal do perfil: foto, username e botões de ação -->
        <section class="section-block section-background-light profile-hero">
            <div class="content-wrapper">

                <!-- Fotografia de perfil do treinador -->
                <div class="profile-photo">
                    <img src="../../../images/uploads/<?= htmlspecialchars($d['profile_photo_url'] ?? 'profile_picture.jpg') ?>" alt="">
                </div>

                <!-- Nome de utilizador do treinador -->
                <h2><?= htmlspecialchars($d['username'] ?? 'Utilizador') ?></h2>

                <!-- Botões de ação: gerir aulas, editar perfil e logout -->
                <div class="profile-buttons">
                    <a href="trainer_dashboard.php" class="edit-btn">Gerir Aulas e Horários</a>
                    <a href="edit_trainer_profile.php" class="edit-btn">Editar Perfil</a>
                    <a href="../all_users/logout.php" class="logout-btn">Logout</a>
                </div>

            </div>
        </section>

        <!-- Secção de informações detalhadas do perfil do treinador -->
        <section class="section-block section-background-muted">
            <div class="content-wrapper">

                <!-- Título da secção de perfil -->
                <h3 style="text-align:center;">Perfil de Treinador</h3>

                <!-- Dados pessoais e profissionais do treinador -->
                <div class="information">
                    <p>Primeiro Nome: <span><strong><?= htmlspecialchars($d['first_name'] ?? '') ?></strong></span></p>
                    <p>Último Nome: <span><strong><?= htmlspecialchars($d['last_name'] ?? '') ?></strong></span></p>
                    <p>Username: <span><strong><?= htmlspecialchars($d['username'] ?? '') ?></strong></span></p>
                    <p>Email: <span><strong><?= htmlspecialchars($d['email'] ?? '') ?></strong></span></p>
                    <p>Especializações: <span><strong><?= htmlspecialchars($d['specializations'] ?? '') ?></strong></span></p>
                    <p>Certificações: <span><strong><?= htmlspecialchars($d['certifications'] ?? '') ?></strong></span></p>
                    <p>Biografia: <span><strong><?= htmlspecialchars($d['bio'] ?? '') ?></strong></span></p>
                </div>

            </div>
        </section>

    </main>

    <!-- Script principal da aplicação -->
    <script src="../../../js/app.js"></script>

    <!-- Rodapé do website -->
    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

</body>

</html>
