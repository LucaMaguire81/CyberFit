<?php
require_once __DIR__ . '/../../../../database/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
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

$tipo_de_plano = 'N/A';
$planStmt = $pdo->prepare("SELECT pt.name FROM Member m JOIN PlanTier pt ON m.plan_tier_id = pt.id WHERE m.user_id = ?");
$planStmt->execute([$user_id]);
$planRow = $planStmt->fetch(PDO::FETCH_ASSOC);
if ($planRow) {
    $tipo_de_plano = $planRow['name'];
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

    <main>

        <section class="section-block section-background-light profile-hero">
            <div class="content-wrapper">

                <div class="profile-photo">
                    <img src="../../../images/uploads/<?= htmlspecialchars($dados['profile_photo_url'] ?? 'profile_picture.jpg') ?>" alt="">
                </div>

                <h2><?= htmlspecialchars($dados['username'] ?? 'Utilizador') ?></h2>

                <div class="profile-buttons">
                    <a href="edit_profile.php" class="edit-btn">Editar Perfil</a>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>

            </div>
        </section>

        <section class="section-block section-background-muted">
            <div class="content-wrapper">

                <h3 style="text-align:center;">Dados do Utilizador</h3>

                <div class="information">
                    <p>Primeiro Nome: <span><strong><?= htmlspecialchars($dados['first_name'] ?? '') ?></strong></span></p>
                    <p>Último Nome: <span><strong><?= htmlspecialchars($dados['last_name'] ?? '') ?></strong></span></p>
                    <p>Username: <span><strong><?= htmlspecialchars($dados['username'] ?? '') ?></strong></span></p>
                    <p>Email: <span><strong><?= htmlspecialchars($dados['email'] ?? '') ?></strong></span></p>
                    <p>Password: <span id="password">••••••••</span></p>
                    <p>Tipo de Plano: <span id="tipo_de_plano"><strong><?= htmlspecialchars($tipo_de_plano ?? 'N/A') ?></strong></span></p>
                    <p>Cargo: <span id="cargo"><strong><?= htmlspecialchars($cargo ?? 'N/A') ?></strong></span></p>
                </div>

            </div>
        </section>

    </main>

    <script src="../../../js/app.js"></script>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

</body>

</html>