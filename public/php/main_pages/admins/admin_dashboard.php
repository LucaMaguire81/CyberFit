<?php
require_once __DIR__ . '/../../../../database/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /php/main_pages/all_users/login.php');
    exit();
}

$success = $_SESSION['admin_success'] ?? '';
$error = $_SESSION['admin_error'] ?? '';
unset($_SESSION['admin_success'], $_SESSION['admin_error']);

$search = preg_replace("/[^a-zA-Z0-9\s@._\-]/", '', trim($_GET['search'] ?? ''));
$role_filter = $_GET['role'] ?? '';
$selected_user_id = isset($_GET['user_id']) && ctype_digit($_GET['user_id']) ? (int)$_GET['user_id'] : null;

$conditions = [];
$params = [];

if (!empty($search)) {
    $conditions[] = "(u.username LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($role_filter)) {
    if ($role_filter === 'member') {
        $conditions[] = "m.user_id IS NOT NULL";
    } elseif ($role_filter === 'trainer') {
        $conditions[] = "t.user_id IS NOT NULL";
    } elseif ($role_filter === 'admin') {
        $conditions[] = "a.user_id IS NOT NULL";
    }
}

$where = '';
if (!empty($conditions)) {
    $where = 'WHERE ' . implode(' AND ', $conditions);
}

$query = "SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.profile_photo_url, u.is_active,
          CASE
            WHEN a.user_id IS NOT NULL THEN 'admin'
            WHEN t.user_id IS NOT NULL THEN 'trainer'
            WHEN m.user_id IS NOT NULL THEN 'member'
            ELSE 'user'
          END as role
          FROM User u
          LEFT JOIN Member m ON u.id = m.user_id
          LEFT JOIN Trainer t ON u.id = t.user_id
          LEFT JOIN Admin a ON u.id = a.user_id
          $where
          ORDER BY u.username ASC
          LIMIT 50";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selected_user = null;
if ($selected_user_id) {
    $query = "SELECT u.*,
              CASE
                WHEN a.user_id IS NOT NULL THEN 'admin'
                WHEN t.user_id IS NOT NULL THEN 'trainer'
                WHEN m.user_id IS NOT NULL THEN 'member'
                ELSE 'user'
              END as role,
              pt.name as plan_tier_name,
              t.bio
              FROM User u
              LEFT JOIN Member m ON u.id = m.user_id
              LEFT JOIN PlanTier pt ON m.plan_tier_id = pt.id
              LEFT JOIN Trainer t ON u.id = t.user_id
              LEFT JOIN Admin a ON u.id = a.user_id
              WHERE u.id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$selected_user_id]);
    $selected_user = $stmt->fetch(PDO::FETCH_ASSOC);
}

$total_members = $pdo->query("SELECT COUNT(*) FROM Member")->fetchColumn();
$total_trainers = $pdo->query("SELECT COUNT(*) FROM Trainer")->fetchColumn();
$total_admins = $pdo->query("SELECT COUNT(*) FROM Admin")->fetchColumn();

$popularClassesStmt = $pdo->query("
    SELECT cc.title, COUNT(ce.id) as enrollments 
    FROM ClassCatalog cc 
    JOIN ClassSession cs ON cc.id = cs.class_catalog_id 
    LEFT JOIN ClassEnrollment ce ON cs.id = ce.class_session_id AND ce.status = 'confirmed' 
    GROUP BY cc.id 
    ORDER BY enrollments DESC 
    LIMIT 5
");
$popularClasses = $popularClassesStmt->fetchAll(PDO::FETCH_ASSOC);

$equipmentUsageStmt = $pdo->query("
    SELECT e.name, COUNT(eul.id) as usages 
    FROM Equipment e 
    LEFT JOIN EquipmentUsageLog eul ON e.id = eul.equipment_id 
    GROUP BY e.id 
    ORDER BY usages DESC 
    LIMIT 5
");
$equipmentUsage = $equipmentUsageStmt->fetchAll(PDO::FETCH_ASSOC);

$newMembers = $pdo->query("SELECT COUNT(*) FROM Member m JOIN User u ON m.user_id = u.id WHERE u.created_at >= date('now', '-30 days')")->fetchColumn();
$retentionRate = $total_members > 0 ? round((($total_members - $newMembers) / $total_members) * 100, 1) : 0;

function getRoleLabel($role) {
    return match($role) {
        'admin' => 'Admin',
        'trainer' => 'Treinador',
        'member' => 'Membro',
        default => 'Utilizador'
    };
}

function getRoleClass($role) {
    return match($role) {
        'admin' => 'role-admin',
        'trainer' => 'role-trainer',
        'member' => 'role-member',
        default => 'role-user'
    };
}
?>

<!DOCTYPE html>
<html lang="pt-PT">

<head>
  
  <title>CyberFit - Admin Panel</title>

  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link rel="icon" type="image/png" href="../../../images/website_photo.png">
  <link rel="stylesheet" href="../../../css/style.css">
  <link rel="stylesheet" href="../../../css/admin_dashboard.css">
  <link rel="stylesheet" href="../../../css/members.css">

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

        <section class="section-block section-background-light">
            <div class="content-wrapper">

                <h2 class="dashboard-title">Dashboard</h2>

                <section class="admin-stats">
                    <div class="stat-card">
                        <h2>Members</h2>
                        <p class="stat-number"><?= htmlspecialchars($total_members, ENT_QUOTES) ?></p>
                    </div>
                    <div class="stat-card">
                        <h2>Trainers</h2>
                        <p class="stat-number"><?= htmlspecialchars($total_trainers, ENT_QUOTES) ?></p>
                    </div>
                    <div class="stat-card">
                        <h2>Admins</h2>
                        <p class="stat-number"><?= htmlspecialchars($total_admins, ENT_QUOTES) ?></p>
                    </div>
                </section>

                <div class="admin-quick-actions">
                    <a href="admin_catalog.php">Gerir Aulas</a>
                    <a href="admin_equipment.php">Gerir Equipamentos</a>
                    <a href="admin_create_user.php" class="secondary-link">+ Criar Utilizador</a>
                </div>

            </div>
        </section>

        <section class="section-block section-background-muted">
            <div class="content-wrapper">

                <?php if ($success): ?><div class="success-message"><?= htmlspecialchars($success) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="error-message"><?= htmlspecialchars($error) ?></div><?php endif; ?>

                <section class="admin">

                    <div class="admin-left">

                        <section class="user-search-section">
                            <form method="GET">
                                <div class="group_1">
                                    <div class="form-group">
                                        <label for="search">Procurar Utilizador</label>
                                        <input type="text" id="search" name="search" placeholder="Search by username or email..." value="<?= htmlspecialchars($search) ?>">
                                    </div>
                                    <div class="form-group">
                                        <label for="role">Função</label>
                                        <select name="role" id="role">
                                            <option value="">Todos</option>
                                            <option value="member" <?= $role_filter === 'member' ? 'selected' : '' ?>>Membros</option>
                                            <option value="trainer" <?= $role_filter === 'trainer' ? 'selected' : '' ?>>Treinadores</option>
                                            <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Admins</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="submit-group">
                                    <button type="submit">Procurar</button>
                                </div>
                            </form>
                        </section>

                        <?php if (!empty($search) || !empty($role_filter)): ?>
                            <section class="user-results">
                                <?php if (count($users) > 0): ?>
                                    <h3>Resultados (<?= count($users) ?>)</h3>
                                    <ul class="user-list">
                                        <?php foreach ($users as $user): ?>
                                            <li>
                                                <a href="?search=<?= urlencode($search) ?>&role=<?= urlencode($role_filter) ?>&user_id=<?= htmlspecialchars($user['id'], ENT_QUOTES) ?>" class="user-list-item <?= $selected_user_id == $user['id'] ? 'selected' : '' ?>">
                                                    <div class="user-list-photo">
                                                        <img src="../../../images/uploads/<?= htmlspecialchars($user['profile_photo_url'] ?? 'profile_picture.jpg') ?>" alt="">
                                                    </div>
                                                    <div class="user-list-info">
                                                        <span class="user-list-name"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></span>
                                                        <span class="user-list-email"><?= htmlspecialchars($user['email']) ?></span>
                                                        <span class="user-list-role <?= getRoleClass($user['role']) ?>"><?= getRoleLabel($user['role']) ?></span>
                                                        <?php if ((int)($user['is_active'] ?? 1) === 0): ?>
                                                            <span class="user-list-role" style="background:#e74c3c;color:#fff;">Desativado</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="no-results">Nenhum utilizador encontrado.</p>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>

                    </div>

                    <div class="admin-right">
                        <?php if ($selected_user): ?>
                            <div class="profile-display">
                                <div class="profile-display-left">
                                    <div class="profile-display-photo">
                                        <img src="../../../images/uploads/<?= htmlspecialchars($selected_user['profile_photo_url'] ?? 'profile_picture.jpg') ?>" alt="">
                                    </div>
                                    <h2 class="profile-display-username"><?= htmlspecialchars($selected_user['username']) ?></h2>
                                    <span class="profile-display-role <?= getRoleClass($selected_user['role']) ?>"><?= getRoleLabel($selected_user['role']) ?></span>
                                    <a href="../all_users/edit_profile.php?user_id=<?= $selected_user['id'] ?>" class="edit-profile-btn">Editar Perfil</a>
                                </div>
                                <div class="profile-display-right">
                                    <h1>Dados do Utilizador</h1>
                                    <div class="profile-display-info">
                                        <p>Primeiro Nome: <span><strong><?= htmlspecialchars($selected_user['first_name'] ?? '') ?></strong></span></p>
                                        <p>Último Nome: <span><strong><?= htmlspecialchars($selected_user['last_name'] ?? '') ?></strong></span></p>
                                        <p>Username: <span><strong><?= htmlspecialchars($selected_user['username'] ?? '') ?></strong></span></p>
                                        <p>Email: <span><strong><?= htmlspecialchars($selected_user['email'] ?? '') ?></strong></span></p>
                                        <p>Estado: <span><strong><?= (int)$selected_user['is_active'] === 1 ? 'Ativo' : 'Desativado' ?></strong></span></p>
                                        <?php if ($selected_user['role'] === 'member'): ?>
                                            <p>Tipo de Plano: <span><strong><?= htmlspecialchars($selected_user['plan_tier_name'] ?? 'N/A') ?></strong></span></p>
                                        <?php endif; ?>
                                        <?php if ($selected_user['role'] === 'trainer' && !empty($selected_user['bio'])): ?>
                                            <p class="profile-display-bio">Bio: <span><strong><?= nl2br(htmlspecialchars($selected_user['bio'])) ?></strong></span></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ((int)$selected_user['is_active'] === 0): ?>
                                        <button type="button" class="edit-profile-btn toggle-active-btn" style="background:#2ecc71;margin-top:1rem;" data-user-id="<?= $selected_user['id'] ?>">Reativar Conta</button>
                                    <?php elseif ((int)$selected_user['id'] !== (int)$_SESSION['user_id']): ?>
                                        <button type="button" class="edit-profile-btn toggle-active-btn" style="background:#e74c3c;margin-top:1rem;" data-user-id="<?= $selected_user['id'] ?>">Desativar Conta</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <p>Seleciona um utilizador para ver o perfil</p>
                        <?php endif; ?>
                    </div>

                </section>

            </div>
        </section>

        <section class="section-block section-background-light">
            <div class="content-wrapper">

                <h2 class="dashboard-title">Métricas do Ginásio</h2>

                <section class="admin-analytics">
                    <div class="analytics-card">
                        <h2>Aulas Mais Populares</h2>
                        <ul class="analytics-list">
                            <?php foreach ($popularClasses as $pc): ?>
                                <li>
                                    <span class="analytics-name"><?= htmlspecialchars($pc['title']) ?></span>
                                    <span class="analytics-value"><?= htmlspecialchars($pc['enrollments']) ?> inscrições</span>
                                    <div class="analytics-bar" style="width: <?= min(100, max(5, $pc['enrollments'] * 5)) ?>%;"></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="analytics-card">
                        <h2>Uso de Equipamentos</h2>
                        <ul class="analytics-list">
                            <?php foreach ($equipmentUsage as $eq): ?>
                                <li>
                                    <span class="analytics-name"><?= htmlspecialchars($eq['name']) ?></span>
                                    <span class="analytics-value"><?= htmlspecialchars($eq['usages']) ?> usos</span>
                                    <div class="analytics-bar" style="width: <?= min(100, max(5, $eq['usages'] * 5)) ?>%;"></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="analytics-card">
                        <h2>Membros Antigos</h2>
                        <div class="retention-wrapper">
                            <div class="retention-circle">
                                <span class="retention-rate"><?= $retentionRate ?>%</span>
                            </div>
                            <div class="retention-info">
                                <p>Membros Ativos (Total): <strong><?= $total_members ?></strong></p>
                                <p>Novos Membros (30 dias): <strong><?= $newMembers ?></strong></p>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </section>

    </main>

    <script src="../../../js/app.js"></script>
    <script>
        const csrfToken = <?= json_encode($_SESSION['csrf']) ?>;
        document.querySelectorAll('.toggle-active-btn').forEach(btn => {
            btn.addEventListener('click', async function() {
                const userId = this.dataset.userId;
                const isReactivate = this.textContent.includes('Reativar');
                const confirmMsg = isReactivate ? 'Reativar a conta deste utilizador?' : 'Tem a certeza que pretende desativar esta conta? O utilizador não poderá fazer login.';
                if (!confirm(confirmMsg)) return;

                this.disabled = true;
                const originalText = this.textContent;
                this.textContent = isReactivate ? 'A reativar...' : 'A desativar...';

                try {
                    const res = await fetch('../../ajax/admin_toggle_active.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({ csrf: csrfToken, user_id: userId })
                    });
                    const data = await res.json();
                    if (!res.ok || data.error) {
                        alert(data.error || 'Erro inesperado.');
                    } else {
                        const estado = document.querySelector('.profile-display-info p:nth-child(5) strong');
                        if (estado) estado.textContent = data.is_active === 1 ? 'Ativo' : 'Desativado';

                        if (data.is_active === 1) {
                            this.style.background = '#e74c3c';
                            this.textContent = 'Desativar Conta';
                        } else {
                            this.style.background = '#2ecc71';
                            this.textContent = 'Reativar Conta';
                        }

                        const userItem = document.querySelector('.user-list-item.selected');
                        if (userItem) {
                            const inactiveBadge = userItem.querySelector('[style*="background:#e74c3c"]');
                            if (data.is_active === 0 && !inactiveBadge) {
                                const badge = document.createElement('span');
                                badge.className = 'user-list-role';
                                badge.style.cssText = 'background:#e74c3c;color:#fff;';
                                badge.textContent = 'Desativado';
                                userItem.querySelector('.user-list-info').appendChild(badge);
                            } else if (data.is_active === 1 && inactiveBadge) {
                                inactiveBadge.remove();
                            }
                        }
                    }
                } catch (e) {
                    alert('Erro de comunicação com o servidor.');
                } finally {
                    this.disabled = false;
                }
            });
        });

    </script>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

</body>

</html>
