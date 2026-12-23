<?php
require_once __DIR__ . '/../../../../database/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../all_users/login.php');
    exit();
}

$success = $_SESSION['create_user_success'] ?? '';
$error = $_SESSION['create_user_error'] ?? '';
unset($_SESSION['create_user_success'], $_SESSION['create_user_error']);

$plan_tiers = $pdo->query("SELECT id, name FROM PlanTier ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <title>CyberFit - Criar Utilizador</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/png" href="../../../images/website_photo.png">
  <link rel="stylesheet" href="../../../css/style.css">
  <link rel="stylesheet" href="../../../css/edit_profile.css">
  <link rel="stylesheet" href="../../../css/members.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  <style>
    .create-user-wrapper { max-width: 600px; margin: 3rem auto; padding: 2rem; background: #fff; border-radius: 20px; border: 1px solid #d7dde3; }
    .create-user-wrapper h1 { font-family: "Oswald", sans-serif; color: var(--text-main); text-align: center; margin-bottom: 2rem; }
    .create-user-wrapper .edit-box { margin-bottom: 1.25rem; }
    .create-user-wrapper .edit-input { width: 100%; padding: 0.75rem; border: 1px solid #d0d0d0; border-radius: 10px; font-family: "Montserrat", sans-serif; font-size: 1rem; }
    .create-user-wrapper .save-btn-container { margin-top: 1.5rem; }
    .back-link { display: inline-block; margin-bottom: 1rem; color: var(--brand-primary); text-decoration: none; font-family: "Oswald", sans-serif; }
    .back-link:hover { text-decoration: underline; }
    body { background-color: var(--brand-light); padding-bottom: 70px; }
  </style>
</head>
<body>
<?php require_once __DIR__ . '/../../includes/nav.php'; ?>

    <div style="max-width:600px;margin:1rem auto 0;padding:0 1rem;">
        <a href="admin_dashboard.php" class="back-link">← Voltar ao Dashboard</a>
    </div>

    <div class="create-user-wrapper">

        <h1>Criar Utilizador</h1>

        <?php if ($success): ?><div class="success-message"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="error-message"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <div id="ajaxFeedback" class="feedback" style="display:none;padding:0.8rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.9rem;"></div>

        <form id="createUserForm">
            <p class="edit-box">
                <strong>Primeiro Nome:</strong>
                <input type="text" name="first_name" class="edit-input" required>
            </p>

            <p class="edit-box">
                <strong>Último Nome:</strong>
                <input type="text" name="last_name" class="edit-input" required>
            </p>

            <p class="edit-box">
                <strong>Username:</strong>
                <input type="text" name="username" class="edit-input" required>
            </p>

            <p class="edit-box">
                <strong>Email:</strong>
                <input type="email" name="email" class="edit-input" required>
            </p>

            <p class="edit-box">
                <strong>Password:</strong>
                <input type="password" name="password" class="edit-input" required minlength="8">
            </p>

            <p class="edit-box">
                <strong>Função:</strong>
                <select name="role" class="edit-input" id="role-select">
                    <option value="membro">Membro</option>
                    <option value="treinador">Treinador</option>
                    <option value="admin">Admin</option>
                </select>
            </p>

            <p class="edit-box" id="plan-field">
                <strong>Tipo de Plano:</strong>
                <select name="plan_tier_id" class="edit-input">
                    <?php foreach ($plan_tiers as $tier): ?>
                        <option value="<?= $tier['id'] ?>"><?= htmlspecialchars($tier['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>

            <div class="save-btn-container">
                <button type="submit" id="dashboard-button" style="width:100%;display:block;text-align:center;">Criar Utilizador</button>
            </div>
        </form>

    </div>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

    <script src="../../../js/app.js"></script>
    <script>
        const csrfToken = <?= json_encode($_SESSION['csrf']) ?>;
        const feedback = document.getElementById('ajaxFeedback');

        function showFeedback(message, isError) {
            feedback.style.display = 'block';
            feedback.textContent = message;
            feedback.style.background = isError ? '#f8d7da' : '#d4edda';
            feedback.style.border = '1px solid ' + (isError ? '#f5c6cb' : '#c3e6cb');
            feedback.style.color = isError ? '#721c24' : '#155724';
            setTimeout(() => { feedback.style.display = 'none'; }, 4000);
        }

        document.getElementById('role-select').addEventListener('change', function() {
            document.getElementById('plan-field').style.display = this.value === 'membro' ? '' : 'none';
        });

        document.getElementById('createUserForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;

            const fd = new FormData(this);
            fd.append('csrf', csrfToken);

            try {
                const res = await fetch('../../ajax/admin_create_user.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (!res.ok || data.error) {
                    showFeedback(data.error || 'Erro inesperado.', true);
                } else {
                    showFeedback(data.message, false);
                    this.reset();
                    document.getElementById('plan-field').style.display = '';
                }
            } catch (e) {
                showFeedback('Erro de comunicação com o servidor.', true);
            } finally {
                submitBtn.disabled = false;
            }
        });
    </script>

</body>
</html>
