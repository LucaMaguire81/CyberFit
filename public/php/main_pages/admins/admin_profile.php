<?php
/**
 * Página de Perfil do Administrador
 *
 * Este ficheiro exibe o perfil do administrador autenticado,
 * incluindo dados pessoais e informações da conta.
 * Apenas utilizadores com o papel 'admin' podem aceder a esta página.
 */

require_once __DIR__ . '/../../../../database/config.php';

// Verificação de autenticação e autorização: redireciona para o login se o utilizador não for admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /php/main_pages/all_users/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$query = "SELECT first_name, last_name, username, email, profile_photo_url FROM User WHERE id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$dados = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$dados) {
    $dados = ['first_name' => '', 'last_name' => '', 'username' => 'Utilizador', 'email' => ''];
}

$roleMap = [
    'admin' => 'Administrador',
    'treinador' => 'Treinador',
    'membro' => 'Membro',
];
$cargo = $roleMap[$_SESSION['role'] ?? ''] ?? 'Utilizador';
?>

<!DOCTYPE html>
<html lang="pt-PT">

<head>
  
  <title>CyberFit - Profile Page</title>

  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link rel="icon" type="image/png" href="../../../images/website_photo.png">
  <link rel="stylesheet" href="../../../css/style.css">
  <link rel="stylesheet" href="../../../css/profile.css">
  
  <!-- Oswald -->
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  
  <!-- Orbitron -->
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  
  <!-- Montserrat -->
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  
</head>

<body>

<?php require_once __DIR__ . '/../../includes/nav.php'; ?>

    <div class="content">

        <div class="left-side">

            <div class="profile-photo">

                <img src="../../../images/uploads/<?= htmlspecialchars($dados['profile_photo_url'] ?? 'profile_picture.jpg') ?>" alt="">

            </div>

            <h2 class="user-fullname"><?= htmlspecialchars($dados['username'] ?? 'Utilizador') ?></h2> 

            <div class="buttons">

                <a href="../all_users/edit_profile.php" id="edit-button" style="text-decoration: none; text-align: center; display: block; box-sizing: border-box;"> Editar Perfil </a>

                <a href="admin_dashboard.php" id="dashboard-button" style="text-decoration: none; text-align: center; display: block; box-sizing: border-box;"> Painel de Gestão </a>

                <a href="../all_users/logout.php" id="logout-button" style="text-decoration: none; text-align: center; display: block;"> Logout </a>

            </div>

        </div>

        <div class="right-side">

            <h1> Dados do Utilizador </h1>

            <div class="information">

                <p>Primeiro Nome: <span><strong><?= htmlspecialchars($dados['first_name'] ?? '') ?></strong></span></p>
                <p>Último Nome: <span><strong><?= htmlspecialchars($dados['last_name'] ?? '') ?></strong></span></p>
                <p>Username: <span><strong><?= htmlspecialchars($dados['username'] ?? '') ?></strong></span></p>
                <p>Email: <span><strong><?= htmlspecialchars($dados['email'] ?? '') ?></strong></span></p>
                
                <p>Password: <span id="password">••••••••</span></p>
                <p>Cargo: <span id="cargo"><strong><?= htmlspecialchars($cargo ?? 'N/A') ?></strong></span></p>

            </div>

        </div>

    </div>

    <script src="../../../js/app.js"></script>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

</body>

</html>