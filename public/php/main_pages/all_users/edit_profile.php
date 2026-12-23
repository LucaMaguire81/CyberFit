<?php
require_once __DIR__ . '/../../../../database/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$editing_user_id = $_SESSION['user_id'];
$is_admin_editing = false;

if (isset($_GET['user_id']) && ctype_digit($_GET['user_id']) && $_SESSION['role'] === 'admin') {
    $editing_user_id = (int)$_GET['user_id'];
    $is_admin_editing = true;
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function getCurrentRole($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT 1 FROM Admin WHERE user_id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->fetch()) return 'admin';
    $stmt = $pdo->prepare("SELECT 1 FROM Trainer WHERE user_id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->fetch()) return 'treinador';
    return 'membro';
}

try {
    $query = "SELECT first_name, last_name, username, email, profile_photo_url, is_active FROM User WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$editing_user_id]);
    $dados = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$dados) {
        header('Location: profile.php');
        exit();
    }

    $current_role = getCurrentRole($pdo, $editing_user_id);

    $stmt = $pdo->prepare("SELECT bio FROM Trainer WHERE user_id = ?");
    $stmt->execute([$editing_user_id]);
    $trainer_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $current_bio = $trainer_data['bio'] ?? '';

    $stmt = $pdo->prepare("SELECT plan_tier_id FROM Member WHERE user_id = ?");
    $stmt->execute([$editing_user_id]);
    $member_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $current_plan_tier_id = $member_data['plan_tier_id'] ?? 1;

    $plan_tiers = $pdo->query("SELECT id, name FROM PlanTier ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

    $foto_atual = $dados['profile_photo_url'] ?? '';
    $foto_src = $foto_atual ?: 'profile_picture.jpg';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if ($_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
            $redirect = $is_admin_editing ? '../admins/admin_dashboard.php' : 'profile.php';
            header("Location: $redirect");
            exit();
        }

        if ($is_admin_editing && isset($_POST['delete_account'])) {
            try {
                $pdo->prepare("DELETE FROM ClassSession WHERE trainer_id = ?")->execute([$editing_user_id]);
                $pdo->prepare("DELETE FROM IndividualSession WHERE trainer_id = ?")->execute([$editing_user_id]);
                $pdo->prepare("DELETE FROM User WHERE id = ?")->execute([$editing_user_id]);
                header('Location: ../admins/admin_dashboard.php');
                exit();
            } catch (PDOException $e) {
                $delete_error = 'Nao foi possivel eliminar a conta. Verifique se o utilizador tem dependencias ativas.';
            }
        }

        $novo_primeiro_nome = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_POST['first_name']));
        $novo_ultimo_nome = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_POST['last_name']));
        $novo_username = preg_replace("/[^a-zA-Z0-9_\-]/", '', trim($_POST['username']));
        $novo_email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $nova_password = $_POST['password'];

        $foto_perfil = preg_replace("/[^a-zA-Z0-9_\.\-]/", '', $_POST['foto_atual']);

        if (empty($novo_primeiro_nome) || empty($novo_ultimo_nome) || empty($novo_username)) {
            $redirect = $is_admin_editing ? '../admins/admin_dashboard.php' : 'profile.php';
            header("Location: $redirect");
            exit();
        }

        if (!filter_var($novo_email, FILTER_VALIDATE_EMAIL)) {
            $novo_email = $dados['email'] ?? '';
        }

        if (!empty($nova_password) && strlen($nova_password) < 8) {
            $nova_password = '';
        }

        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {

            $extensao = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
            $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($extensao, $extensoes_permitidas)) {

                $novo_nome = 'user_' . $editing_user_id . '_' . time() . '.' . $extensao;
                $caminho_destino = __DIR__ . '/../../../images/uploads/' . $novo_nome;
                
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $caminho_destino)) {
                    $foto_perfil = $novo_nome; 
                }

            }

        }

        $pdo->beginTransaction();

        if (!empty($nova_password)) {
            $hashed_password = password_hash($nova_password, PASSWORD_BCRYPT, ['cost' => 12]);
            $query = "UPDATE User SET first_name = ?, last_name = ?, username = ?, email = ?, password_hash = ?, profile_photo_url = ? WHERE id = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$novo_primeiro_nome, $novo_ultimo_nome, $novo_username, $novo_email, $hashed_password, $foto_perfil, $editing_user_id]);
        } else {
            $query = "UPDATE User SET first_name = ?, last_name = ?, username = ?, email = ?, profile_photo_url = ? WHERE id = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$novo_primeiro_nome, $novo_ultimo_nome, $novo_username, $novo_email, $foto_perfil, $editing_user_id]);
        }

        if ($is_admin_editing) {
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            $pdo->prepare("UPDATE User SET is_active = ? WHERE id = ?")->execute([$is_active, $editing_user_id]);
        }

        if ($is_admin_editing && isset($_POST['role'])) {
            $nova_role = $_POST['role'];

            $pdo->prepare("DELETE FROM Admin WHERE user_id = ?")->execute([$editing_user_id]);

            if ($nova_role !== 'treinador') {
                try {
                    $pdo->prepare("DELETE FROM Trainer WHERE user_id = ?")->execute([$editing_user_id]);
                } catch (PDOException $e) {
                }
            }

            $pdo->prepare("DELETE FROM Member WHERE user_id = ?")->execute([$editing_user_id]);

            if ($nova_role === 'admin') {
                $pdo->prepare("INSERT OR IGNORE INTO Admin (user_id) VALUES (?)")->execute([$editing_user_id]);
            } elseif ($nova_role === 'treinador') {
                $bio = preg_replace("/[^a-zA-ZÀ-ÿ0-9\s.,!?\-]/", '', trim($_POST['bio'] ?? ''));
                $pdo->prepare("INSERT INTO Trainer (user_id, bio) VALUES (?, ?) ON CONFLICT(user_id) DO UPDATE SET bio = excluded.bio")->execute([$editing_user_id, $bio]);
            } elseif ($nova_role === 'membro') {
                $plan_tier_id = isset($_POST['plan_tier_id']) && ctype_digit($_POST['plan_tier_id']) ? (int)$_POST['plan_tier_id'] : 1;
                $pdo->prepare("INSERT INTO Member (user_id, plan_tier_id) VALUES (?, ?) ON CONFLICT(user_id) DO UPDATE SET plan_tier_id = excluded.plan_tier_id")->execute([$editing_user_id, $plan_tier_id]);
            }
        }

        $pdo->commit();

        $redirect = $is_admin_editing ? '../admins/admin_dashboard.php' : 'profile.php';
        header("Location: $redirect");
        exit();

    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES);
}

$back_link = $is_admin_editing ? '../admins/admin_dashboard.php' : 'profile.php';
$form_action = $is_admin_editing ? 'edit_profile.php?user_id=' . $editing_user_id : 'edit_profile.php';
?>

<!DOCTYPE html>
<html lang="pt-PT">

<head>

  <title>CyberFit</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link rel="icon" type="image/png" href="../../../images/website_photo.png">
  <link rel="stylesheet" href="../../../css/style.css">
  <link rel="stylesheet" href="../../../css/profile.css">
  <link rel="stylesheet" href="../../../css/edit_profile.css">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&display=swap" rel="stylesheet">
  
</head>

<body>

<?php require_once __DIR__ . '/../../includes/nav.php'; ?>

    <main>

        <section class="section-block section-background-light profile-hero">
            <div class="content-wrapper">

                <div class="profile-photo">
                    <img src="../../../images/uploads/<?= htmlspecialchars($foto_src) ?>" alt="Foto de Perfil">
                </div>

                <h2><?= htmlspecialchars($dados['username'] ?? '') ?></h2>

                <div class="profile-buttons">
                    <label for="foto_input" class="upload-button-label">
                        <button type="button" id="upload-button">Carregar Foto</button>
                    </label>
                    <a href="<?= $back_link ?>" class="logout-btn">Cancelar Edição</a>
                </div>

            </div>
        </section>

        <section class="section-block section-background-muted">
            <div class="content-wrapper">

                <h3 style="text-align:center;">Editar Dados do Utilizador</h3>

                <form method="POST" action="<?= $form_action ?>" enctype="multipart/form-data">

                    <input type="file" name="profile_photo" id="foto_input" accept="image/*" style="display: none;">
                    <input type="hidden" name="foto_atual" value="<?= htmlspecialchars($foto_atual)?>">
                    <?= csrfTokenField() ?>

                    <div class="information">

                        <p class="edit-box">
                            <strong>Primeiro Nome:</strong>
                            <input type="text" name="first_name" class="edit-input" value="<?= htmlspecialchars($dados['first_name'] ?? '') ?>" required>
                        </p>

                        <p class="edit-box">
                            <strong>Último Nome:</strong>
                            <input type="text" name="last_name" class="edit-input" value="<?= htmlspecialchars($dados['last_name'] ?? '') ?>" required>
                        </p>

                        <p class="edit-box">
                            <strong>Username:</strong>
                            <input type="text" name="username" class="edit-input" value="<?= htmlspecialchars($dados['username'] ?? '') ?>" required>
                        </p>

                        <p class="edit-box">
                            <strong>Email:</strong>
                            <input type="email" name="email" class="edit-input" value="<?= htmlspecialchars($dados['email'] ?? '') ?>" required>
                        </p>

                        <p class="edit-box">
                            <strong>Nova Password:</strong>
                            <input type="password" name="password" class="edit-input" placeholder="(deixa em branco para não alterar)">
                        </p>

                        <?php if ($is_admin_editing): ?>

                            <p class="edit-box" style="flex-direction:row;align-items:center;gap:0.75rem;">
                                <strong>Conta Ativa:</strong>
                                <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;">
                                    <input type="checkbox" name="is_active" value="1" <?= (int)($dados['is_active'] ?? 1) === 1 ? 'checked' : '' ?> style="width:auto;">
                                    <span style="font-size:0.9rem;color:<?= (int)($dados['is_active'] ?? 1) === 1 ? '#155724' : '#721c24' ?>;font-weight:600;"><?= (int)($dados['is_active'] ?? 1) === 1 ? 'Ativo' : 'Desativado' ?></span>
                                </label>
                            </p>

                            <p class="edit-box">
                                <strong>Função:</strong>
                                <select name="role" class="edit-input" id="role-select">
                                    <option value="membro" <?= $current_role === 'membro' ? 'selected' : '' ?>>Membro</option>
                                    <option value="treinador" <?= $current_role === 'treinador' ? 'selected' : '' ?>>Treinador</option>
                                    <option value="admin" <?= $current_role === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </p>

                            <p class="edit-box" id="bio-field" style="<?= $current_role === 'treinador' ? '' : 'display: none;' ?>">
                                <strong>Biografia:</strong>
                                <textarea name="bio" class="edit-input" rows="4" style="resize: vertical;"><?= htmlspecialchars($current_bio) ?></textarea>
                            </p>

                            <p class="edit-box" id="plan-field" style="<?= $current_role === 'membro' ? '' : 'display: none;' ?>">
                                <strong>Tipo de Plano:</strong>
                                <select name="plan_tier_id" class="edit-input">
                                    <?php foreach ($plan_tiers as $tier): ?>
                                        <option value="<?= $tier['id'] ?>" <?= $current_plan_tier_id == $tier['id'] ? 'selected' : '' ?>><?= htmlspecialchars($tier['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </p>

                        <?php else: ?>

                            <p class="edit-box">
                                <strong>Tipo de Plano:</strong>
                                <span style="padding-top: 8px;"><?= htmlspecialchars($plan_tiers[array_search($current_plan_tier_id, array_column($plan_tiers, 'id'))]['name'] ?? 'Essencial') ?></span>
                            </p>

                        <?php endif; ?>

                        <div class="save-btn-container">
                            <button type="submit" id="dashboard-button" style="width: 100%; display: block; text-align: center;"> Guardar Alterações </button>
                        </div>

                    </div>

                </form>

                <?php if ($is_admin_editing): ?>
                    <?php if (isset($delete_error)): ?>
                        <p class="delete-error"><?= htmlspecialchars($delete_error) ?></p>
                    <?php endif; ?>
                    <form method="POST" action="<?= $form_action ?>" onsubmit="return confirm('Tem a certeza que pretende eliminar esta conta? Esta ação é irreversível.');" style="margin-top: 1rem;">
                        <?= csrfTokenField() ?>
                        <button type="submit" name="delete_account" class="delete-account-btn">Eliminar Conta</button>
                    </form>
                <?php endif; ?>

            </div>
        </section>

    </main>

    <script src="../../../js/app.js"></script>
    <script>
        document.getElementById('upload-button').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('foto_input').click();
        });

        <?php if ($is_admin_editing): ?>
        document.getElementById('role-select').addEventListener('change', function() {
            document.getElementById('bio-field').style.display = this.value === 'treinador' ? '' : 'none';
            document.getElementById('plan-field').style.display = this.value === 'membro' ? '' : 'none';
        });
        <?php endif; ?>
    </script>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

</body>

</html>
