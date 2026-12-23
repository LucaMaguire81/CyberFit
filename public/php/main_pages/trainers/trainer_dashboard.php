<?php
/**
 * Dashboard do Treinador
 *
 * Este ficheiro apresenta o painel de controlo principal do treinador.
 * Permite gerir aulas de grupo (agendar, editar, eliminar), visualizar
 * sessões de personal training, consultar alunos inscritos e acompanhar
 * métricas de desempenho (inscrições, avaliações populares, média geral).
 *
 * Requer sessão autenticada com papel 'treinador'.
 */

require_once __DIR__ . '/../../../../database/config.php';

// Verificação de autenticação: redireciona para o login se o utilizador não for treinador
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'treinador') {
    header('Location: ../all_users/login.php');
    exit();
}

// Obtém o ID do treinador a partir da sessão
$userId = $_SESSION['user_id'];

// Flash messages: mensagens de sucesso/erro transmitidas por outras páginas via sessão
$flashSuccess = $_SESSION['trainer_flash_success'] ?? '';
$flashError = $_SESSION['trainer_flash_error'] ?? '';
// Limpa as flash messages da sessão para não serem exibidas novamente
unset($_SESSION['trainer_flash_success'], $_SESSION['trainer_flash_error']);

// Consulta: aulas de grupo agendadas para o futuro do treinador, ordenadas por data crescente
// Inclui contagem de inscritos confirmados e dados da aula do catálogo
$upcomingSessions = $pdo->prepare("
    SELECT cs.id, cs.start_datetime, cs.end_datetime, cs.max_capacity, cs.class_catalog_id,
           cc.title, cc.type,
           (SELECT COUNT(*) FROM ClassEnrollment ce WHERE ce.class_session_id = cs.id AND ce.status = 'confirmed') as enrolled_count
    FROM ClassSession cs
    JOIN ClassCatalog cc ON cs.class_catalog_id = cc.id
    WHERE cs.trainer_id = ? AND cs.start_datetime > datetime('now')
    ORDER BY cs.start_datetime ASC
");
$upcomingSessions->execute([$userId]);
$upcomingSessions = $upcomingSessions->fetchAll();

// Consulta: aulas de grupo já realizadas pelo treinador, ordenadas por data decrescente
// Limitada às 20 mais recentes
$pastSessions = $pdo->prepare("
    SELECT cs.id, cs.start_datetime, cs.end_datetime,
           cc.title, cc.type,
           (SELECT COUNT(*) FROM ClassEnrollment ce WHERE ce.class_session_id = cs.id AND ce.status = 'confirmed') as enrolled_count
    FROM ClassSession cs
    JOIN ClassCatalog cc ON cs.class_catalog_id = cc.id
    WHERE cs.trainer_id = ? AND cs.start_datetime <= datetime('now')
    ORDER BY cs.start_datetime DESC
    LIMIT 20
");
$pastSessions->execute([$userId]);
$pastSessions = $pastSessions->fetchAll();

// Consulta: sessões de personal training (1a1) atribuídas ao treinador
// Inclui dados do membro (nome, email) e filtra por estado agendado ou concluído
$ptSessions = $pdo->prepare("
    SELECT is2.id, is2.start_datetime, is2.end_datetime, is2.status,
           u.id as member_id, u.first_name, u.last_name, u.email
    FROM IndividualSession is2
    JOIN User u ON is2.member_id = u.id
    WHERE is2.trainer_id = ? AND is2.status IN ('scheduled','completed')
    ORDER BY is2.start_datetime ASC
");
$ptSessions->execute([$userId]);
$ptSessions = $ptSessions->fetchAll();

// Consulta: catálogo completo de aulas disponíveis (para preencher os seletores dos formulários)
$classCatalog = $pdo->query("SELECT id, title, type FROM ClassCatalog ORDER BY title ASC")->fetchAll();

// Cálculo de estatísticas resumidas para os cartões do dashboard
$totalUpcoming = count($upcomingSessions);  // Número de aulas futuras
$totalPast = count($pastSessions);          // Número de aulas já realizadas
$totalEnrolled = 0;                         // Total de inscrições confirmadas (futuras + passadas)
foreach ($upcomingSessions as $s) {
    $totalEnrolled += (int)$s['enrolled_count'];
}
foreach ($pastSessions as $s) {
    $totalEnrolled += (int)$s['enrolled_count'];
}

// Análise: as 5 aulas mais populares do treinador, ordenadas por número de inscrições confirmadas
$popularStmt = $pdo->prepare("
    SELECT cc.title, COUNT(ce.id) as enrollments
    FROM ClassSession cs
    JOIN ClassCatalog cc ON cs.class_catalog_id = cc.id
    LEFT JOIN ClassEnrollment ce ON cs.id = ce.class_session_id AND ce.status = 'confirmed'
    WHERE cs.trainer_id = ?
    GROUP BY cc.id
    ORDER BY enrollments DESC
    LIMIT 5
");
$popularStmt->execute([$userId]);
$popularClasses = $popularStmt->fetchAll(PDO::FETCH_ASSOC);

// Análise: média de avaliações e contagem de reviews por aula do treinador (apenas aulas com reviews)
$ratingsStmt = $pdo->prepare("
    SELECT cc.title, ROUND(AVG(r.rating), 1) as avg_rating, COUNT(r.id) as review_count
    FROM ClassSession cs
    JOIN ClassCatalog cc ON cs.class_catalog_id = cc.id
    JOIN Review r ON cs.id = r.class_session_id
    WHERE cs.trainer_id = ?
    GROUP BY cc.id
    HAVING review_count > 0
    ORDER BY avg_rating DESC
    LIMIT 5
");
$ratingsStmt->execute([$userId]);
$classRatings = $ratingsStmt->fetchAll(PDO::FETCH_ASSOC);

// Análise: média geral de avaliações e total de reviews de todas as aulas do treinador
$overallStmt = $pdo->prepare("
    SELECT ROUND(AVG(r.rating), 1) as overall_avg, COUNT(r.id) as total_reviews
    FROM ClassSession cs
    JOIN Review r ON cs.id = r.class_session_id
    WHERE cs.trainer_id = ?
");
$overallStmt->execute([$userId]);
$overallStats = $overallStmt->fetch(PDO::FETCH_ASSOC);
$overallAvg = $overallStats['overall_avg'] ?? 0;
$totalReviews = $overallStats['total_reviews'] ?? 0;

?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberFit - Dashboard do Treinador</title>
    <link rel="icon" type="image/png" href="../../../images/website_photo.png">
    <link rel="stylesheet" href="../../../css/style.css">
    <link rel="stylesheet" href="../../../css/trainer_dashboard.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
</head>
<body>
<!-- Cabeçalho da página: barra de navegação principal -->
<?php require_once __DIR__ . '/../../includes/nav.php'; ?>

    <main>
        <!-- Secção hero: título e descrição do dashboard -->
        <section class="section-block dashboard-hero">
            <div class="content-wrapper text-content">
                <h2>Dashboard do Treinador</h2>
                <p>Gerencie as suas aulas de grupo, visualize os seus alunos inscritos e acompanhe as sessões de personal training.</p>
            </div>
        </section>

        <!-- Flash messages: exibe mensagens de sucesso ou erro após ações do utilizador -->
        <?php if ($flashSuccess): ?>
            <div class="trainer-wrapper">
                <div class="success-message"><?= htmlspecialchars($flashSuccess) ?></div>
            </div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="trainer-wrapper">
                <div class="error-message"><?= htmlspecialchars($flashError) ?></div>
            </div>
        <?php endif; ?>

        <!-- Cartões de estatísticas: resumo de aulas futuras, inscrições, aulas realizadas e sessões PT -->
        <section class="section-block">
            <div class="trainer-wrapper">
                <div class="admin-stats">
                    <div class="stat-card">
                        <h2>Próximas Aulas</h2>
                        <p class="stat-number"><?= htmlspecialchars($totalUpcoming) ?></p>
                    </div>
                    <div class="stat-card">
                        <h2>Total de Inscrições</h2>
                        <p class="stat-number"><?= htmlspecialchars($totalEnrolled) ?></p>
                    </div>
                    <div class="stat-card">
                        <h2>Aulas Realizadas</h2>
                        <p class="stat-number"><?= htmlspecialchars($totalPast) ?></p>
                    </div>
                    <div class="stat-card">
                        <h2>Sessões PT</h2>
                        <p class="stat-number"><?= htmlspecialchars(count($ptSessions)) ?></p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Secção de aulas de grupo: tabela de aulas futuras com opções de gerir e tabela de aulas passadas -->
        <section class="section-block section-background-light">
            <div class="trainer-wrapper">
                <div class="module-panel">
                    <div class="section-header">
                        <h4>Próximas Aulas</h4>
                        <button type="button" class="btn-small btn-enroll" onclick="openAddClassModal()">+ Adicionar Aula</button>
                    </div>
                    <?php if (count($upcomingSessions) > 0): ?>
                        <table class="trainer-table">
                            <thead>
                                <tr>
                                    <th>Aula</th>
                                    <th>Tipo</th>
                                    <th>Data</th>
                                    <th>Hora</th>
                                    <th>Inscrições</th>
                                    <th>Capacidade</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcomingSessions as $session):
                                    $start = new DateTime($session['start_datetime']);
                                    $end = new DateTime($session['end_datetime']);
                                ?>
                                    <tr>
                                        <td data-label="Aula"><strong><?= htmlspecialchars($session['title']) ?></strong></td>
                                        <td data-label="Tipo"><?= htmlspecialchars($session['type']) ?></td>
                                        <td data-label="Data"><?= $start->format('d/m/Y') ?></td>
                                        <td data-label="Hora"><?= $start->format('H:i') ?> - <?= $end->format('H:i') ?></td>
                                        <td data-label="Inscrições"><?= htmlspecialchars($session['enrolled_count']) ?></td>
                                        <td data-label="Capacidade"><?= htmlspecialchars($session['max_capacity']) ?></td>
                                        <td data-label="Ações">
                                            <div class="actions-wrapper">
                                                <button type="button" class="btn-small btn-review" onclick="openStudentsModal(<?= htmlspecialchars($session['id'], ENT_QUOTES) ?>, '<?= htmlspecialchars($session['title'], ENT_QUOTES) ?>')">Inscritos</button>
                                                <button type="button" class="btn-small btn-enroll" onclick="openEditClassModal(<?= htmlspecialchars($session['id'], ENT_QUOTES) ?>, <?= htmlspecialchars($session['class_catalog_id'], ENT_QUOTES) ?>, '<?= htmlspecialchars($session['start_datetime'], ENT_QUOTES) ?>', '<?= htmlspecialchars($session['end_datetime'], ENT_QUOTES) ?>', <?= htmlspecialchars($session['max_capacity'], ENT_QUOTES) ?>)">Editar</button>
                                                <form method="post" action="../../ajax/trainer_delete_class.php" style="display:inline;" onsubmit="return confirm('Tem a certeza que deseja eliminar esta aula?');">
                                                    <?= csrfTokenField() ?>
                                                    <input type="hidden" name="session_id" value="<?= htmlspecialchars($session['id'], ENT_QUOTES) ?>">
                                                    <button type="submit" class="btn-small btn-cancel">Eliminar</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="empty-state">Não tem aulas agendadas para os próximos dias.</p>
                    <?php endif; ?>
                </div>

                <div class="module-panel">
                    <div class="section-header">
                        <h4>Aulas Realizadas</h4>
                    </div>
                    <?php if (count($pastSessions) > 0): ?>
                        <table class="trainer-table">
                            <thead>
                                <tr>
                                    <th>Aula</th>
                                    <th>Tipo</th>
                                    <th>Data</th>
                                    <th>Hora</th>
                                    <th>Inscrições</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pastSessions as $session):
                                    $start = new DateTime($session['start_datetime']);
                                    $end = new DateTime($session['end_datetime']);
                                ?>
                                    <tr>
                                        <td data-label="Aula"><strong><?= htmlspecialchars($session['title']) ?></strong></td>
                                        <td data-label="Tipo"><?= htmlspecialchars($session['type']) ?></td>
                                        <td data-label="Data"><?= $start->format('d/m/Y') ?></td>
                                        <td data-label="Hora"><?= $start->format('H:i') ?> - <?= $end->format('H:i') ?></td>
                                        <td data-label="Inscrições"><?= htmlspecialchars($session['enrolled_count']) ?></td>
                                        <td data-label="Ações">
                                            <div class="actions-wrapper">
                                                <button type="button" class="btn-small btn-review" onclick="openStudentsModal(<?= htmlspecialchars($session['id'], ENT_QUOTES) ?>, '<?= htmlspecialchars($session['title'], ENT_QUOTES) ?>')">Inscritos</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="empty-state">Ainda não realizou nenhuma aula.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Secção de personal training: lista de sessões 1a1 com membros, incluindo estado -->
        <section class="section-block">
            <div class="trainer-wrapper">
                <div class="module-panel">
                    <div class="section-header">
                        <h4>Sessões de Personal Training</h4>
                    </div>
                    <?php if (count($ptSessions) > 0): ?>
                        <table class="trainer-table">
                            <thead>
                                <tr>
                                    <th>Membro</th>
                                    <th>Data</th>
                                    <th>Hora</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ptSessions as $pt):
                                    $ptStart = new DateTime($pt['start_datetime']);
                                    $ptEnd = new DateTime($pt['end_datetime']);
                                    $isPast = $ptStart <= new DateTime();
                                ?>
                                    <tr>
                                        <td data-label="Membro"><strong><?= htmlspecialchars($pt['first_name'] . ' ' . $pt['last_name']) ?></strong><br><small><?= htmlspecialchars($pt['email']) ?></small></td>
                                        <td data-label="Data"><?= $ptStart->format('d/m/Y') ?></td>
                                        <td data-label="Hora"><?= $ptStart->format('H:i') ?> - <?= $ptEnd->format('H:i') ?></td>
                                        <td data-label="Estado">
                                            <?php if ($pt['status'] === 'scheduled'): ?>
                                                <?php if ($isPast): ?>
                                                    <span class="status-badge status-completed">Concluída</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-confirmed">Marcada</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="status-badge status-completed">Concluída</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="empty-state">Não tem sessões de personal training agendadas.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Secção de métricas: aulas mais populares, avaliações por aula e avaliação geral -->
        <section class="section-block section-background-muted">
            <div class="trainer-wrapper">
                <h3 style="text-align:center;margin-bottom:1.5rem;">Métricas das Minhas Aulas</h3>
                <div class="admin-analytics">
                    <div class="analytics-card">
                        <h2>Aulas Mais Populares</h2>
                        <?php if (!empty($popularClasses)): ?>
                            <ul class="analytics-list">
                                <?php $maxEnrollments = max(array_column($popularClasses, 'enrollments')) ?: 1; ?>
                                <?php foreach ($popularClasses as $pc): ?>
                                    <li>
                                        <span class="analytics-name"><?= htmlspecialchars($pc['title']) ?></span>
                                        <span class="analytics-value"><?= htmlspecialchars($pc['enrollments']) ?> inscrições</span>
                                        <div class="analytics-bar" style="width: <?= round($pc['enrollments'] / $maxEnrollments * 100) ?>%;"></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="empty-state">Sem dados de inscrições ainda.</p>
                        <?php endif; ?>
                    </div>

                    <div class="analytics-card">
                        <h2>Avaliações por Aula</h2>
                        <?php if (!empty($classRatings)): ?>
                            <ul class="analytics-list">
                                <?php foreach ($classRatings as $cr): ?>
                                    <li>
                                        <span class="analytics-name"><?= htmlspecialchars($cr['title']) ?></span>
                                        <span class="analytics-value">⭐ <?= htmlspecialchars($cr['avg_rating']) ?> (<?= htmlspecialchars($cr['review_count']) ?>)</span>
                                        <div class="analytics-bar" style="width: <?= round($cr['avg_rating'] / 5 * 100) ?>%; background: var(--accent-main);"></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="empty-state">Ainda não tem avaliações.</p>
                        <?php endif; ?>
                    </div>

                    <div class="analytics-card">
                        <h2>Avaliação Geral</h2>
                        <div class="retention-wrapper">
                            <div class="retention-circle" style="border-color: var(--accent-main);">
                                <span class="retention-rate" style="color: var(--accent-main);">⭐ <?= $overallAvg ?: 'N/A' ?></span>
                            </div>
                            <div class="retention-info">
                                <p>Total de Reviews: <strong><?= $totalReviews ?></strong></p>
                                <p>Total de Inscrições: <strong><?= $totalEnrolled ?></strong></p>
                                <p>Aulas Realizadas: <strong><?= $totalPast ?></strong></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Modal de alunos inscritos: mostra a lista de membros inscritos numa aula específica -->
    <div id="studentsModal" class="modal-overlay">
        <div class="modal-content">
            <button type="button" class="modal-close" onclick="closeStudentsModal()">&times;</button>
            <h4 id="studentsModalTitle">Alunos Inscritos</h4>
            <div id="studentsLoading" class="loading-spinner" style="display:none;">A carregar...</div>
            <div id="studentsError" class="error-message" style="display:none;"></div>
            <ul id="studentsList" class="student-list"></ul>
        </div>
    </div>

    <!-- Modal de adicionar aula: formulário para criar uma nova sessão de aula de grupo -->
    <div id="addClassModal" class="modal-overlay">
        <div class="modal-content">
            <button type="button" class="modal-close" onclick="closeAddClassModal()">&times;</button>
            <h4>Adicionar Nova Aula</h4>
            <form id="addClassForm">
                <?= csrfTokenField() ?>
                <div class="form-group">
                    <label for="addCatalogId">Aula</label>
                    <select name="class_catalog_id" id="addCatalogId" required>
                        <option value="">Selecione uma aula</option>
                        <?php foreach ($classCatalog as $cc): ?>
                            <option value="<?= htmlspecialchars($cc['id'], ENT_QUOTES) ?>"><?= htmlspecialchars($cc['title']) ?> (<?= htmlspecialchars($cc['type']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="addDate">Data</label>
                    <input type="date" name="date" id="addDate" required min="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label for="addStartTime">Hora de Início</label>
                    <input type="time" name="start_time" id="addStartTime" required>
                </div>
                <div class="form-group">
                    <label for="addEndTime">Hora de Fim</label>
                    <input type="time" name="end_time" id="addEndTime" required>
                </div>
                <div class="form-group">
                    <label for="addCapacity">Capacidade Máxima</label>
                    <input type="number" name="max_capacity" id="addCapacity" required min="1" max="100" value="20">
                </div>
                <div id="addClassError" class="error-message" style="display:none;"></div>
                <div id="addClassSuccess" class="success-message" style="display:none;"></div>
                <div class="form-actions">
                    <button type="submit" class="btn-small btn-enroll">Guardar</button>
                    <button type="button" class="btn-small btn-secondary" onclick="closeAddClassModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de editar aula: formulário para modificar os dados de uma sessão existente -->
    <div id="editClassModal" class="modal-overlay">
        <div class="modal-content">
            <button type="button" class="modal-close" onclick="closeEditClassModal()">&times;</button>
            <h4>Editar Aula</h4>
            <form id="editClassForm">
                <?= csrfTokenField() ?>
                <input type="hidden" name="session_id" id="editSessionId">
                <div class="form-group">
                    <label for="editCatalogId">Aula</label>
                    <select name="class_catalog_id" id="editCatalogId" required>
                        <option value="">Selecione uma aula</option>
                        <?php foreach ($classCatalog as $cc): ?>
                            <option value="<?= htmlspecialchars($cc['id'], ENT_QUOTES) ?>"><?= htmlspecialchars($cc['title']) ?> (<?= htmlspecialchars($cc['type']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="editDate">Data</label>
                    <input type="date" name="date" id="editDate" required>
                </div>
                <div class="form-group">
                    <label for="editStartTime">Hora de Início</label>
                    <input type="time" name="start_time" id="editStartTime" required>
                </div>
                <div class="form-group">
                    <label for="editEndTime">Hora de Fim</label>
                    <input type="time" name="end_time" id="editEndTime" required>
                </div>
                <div class="form-group">
                    <label for="editCapacity">Capacidade Máxima</label>
                    <input type="number" name="max_capacity" id="editCapacity" required min="1" max="100">
                </div>
                <div id="editClassError" class="error-message" style="display:none;"></div>
                <div id="editClassSuccess" class="success-message" style="display:none;"></div>
                <div class="form-actions">
                    <button type="submit" class="btn-small btn-enroll">Guardar Alterações</button>
                    <button type="button" class="btn-small btn-secondary" onclick="closeEditClassModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Rodapé do site -->
    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

    <!-- Script da aplicação principal -->
    <script src="../../../js/app.js"></script>
    <script>
        // Token CSRF para proteger os pedidos AJAX
        const csrfToken = <?= json_encode($_SESSION['csrf']) ?>;

        // Utilitário: escape de HTML para prevenir ataques XSS ao injetar conteúdo dinâmico
        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        // Modal de alunos inscritos: abre o modal e carrega a lista de alunos via AJAX
        function openStudentsModal(sessionId, title) {
            document.getElementById('studentsModalTitle').textContent = 'Alunos Inscritos - ' + title;
            document.getElementById('studentsModal').style.display = 'flex';
            document.getElementById('studentsList').innerHTML = '';
            document.getElementById('studentsError').style.display = 'none';
            document.getElementById('studentsLoading').style.display = 'block';

            fetch('../../ajax/get_enrolled_students.php?session_id=' + encodeURIComponent(sessionId))
                .then(r => r.json())
                .then(data => {
                    document.getElementById('studentsLoading').style.display = 'none';
                    const list = document.getElementById('studentsList');
                    if (data.error) {
                        document.getElementById('studentsError').textContent = data.error;
                        document.getElementById('studentsError').style.display = 'block';
                        return;
                    }
                    if (!data.students || data.students.length === 0) {
                        list.innerHTML = '<li class="empty-state">Nenhum aluno inscrito nesta aula.</li>';
                        return;
                    }
                    list.innerHTML = data.students.map(s => `
                        <li>
                            <img class="student-photo" src="../../../images/uploads/${escapeHtml(s.profile_photo_url || 'profile_picture.jpg')}" alt="">
                            <div class="student-info">
                                <span class="student-name">${escapeHtml(s.first_name)} ${escapeHtml(s.last_name)}</span>
                                <span class="student-email">${escapeHtml(s.email)}</span>
                            </div>
                        </li>
                    `).join('');
                })
                .catch(() => {
                    document.getElementById('studentsLoading').style.display = 'none';
                    document.getElementById('studentsError').textContent = 'Erro ao carregar alunos.';
                    document.getElementById('studentsError').style.display = 'block';
                });
        }

        // Fecha o modal de alunos inscritos
        function closeStudentsModal() {
            document.getElementById('studentsModal').style.display = 'none';
        }

        // Modal de adicionar aula: abre o modal e reinicia o formulário
        function openAddClassModal() {
            document.getElementById('addClassModal').style.display = 'flex';
            document.getElementById('addClassError').style.display = 'none';
            document.getElementById('addClassSuccess').style.display = 'none';
            document.getElementById('addClassForm').reset();
        }

        // Fecha o modal de adicionar aula
        function closeAddClassModal() {
            document.getElementById('addClassModal').style.display = 'none';
        }

        // Submissão do formulário de adicionar aula: envia dados via AJAX e recarrega a página em caso de sucesso
        document.getElementById('addClassForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            document.getElementById('addClassError').style.display = 'none';
            document.getElementById('addClassSuccess').style.display = 'none';

            fetch('../../ajax/trainer_add_class.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    document.getElementById('addClassError').textContent = data.error;
                    document.getElementById('addClassError').style.display = 'block';
                } else {
                    document.getElementById('addClassSuccess').textContent = data.message;
                    document.getElementById('addClassSuccess').style.display = 'block';
                    setTimeout(() => location.reload(), 1000);
                }
            })
            .catch(() => {
                document.getElementById('addClassError').textContent = 'Erro de comunicação com o servidor.';
                document.getElementById('addClassError').style.display = 'block';
            });
        });

        // Modal de editar aula: abre o modal e preenche os campos com os dados da sessão selecionada
        function openEditClassModal(sessionId, catalogId, startDatetime, endDatetime, maxCapacity) {
            document.getElementById('editSessionId').value = sessionId;
            document.getElementById('editCatalogId').value = catalogId;
            document.getElementById('editCapacity').value = maxCapacity;

            const [startDate, startTime] = startDatetime.split(' ');
            const [, endTime] = endDatetime.split(' ');

            document.getElementById('editDate').value = startDate;
            document.getElementById('editStartTime').value = startTime.slice(0,5);
            document.getElementById('editEndTime').value = endTime.slice(0,5);

            document.getElementById('editClassModal').style.display = 'flex';
            document.getElementById('editClassError').style.display = 'none';
            document.getElementById('editClassSuccess').style.display = 'none';
        }

        // Fecha o modal de editar aula
        function closeEditClassModal() {
            document.getElementById('editClassModal').style.display = 'none';
        }

        // Submissão do formulário de editar aula: envia dados via AJAX e recarrega a página em caso de sucesso
        document.getElementById('editClassForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            document.getElementById('editClassError').style.display = 'none';
            document.getElementById('editClassSuccess').style.display = 'none';

            fetch('../../ajax/trainer_edit_class.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    document.getElementById('editClassError').textContent = data.error;
                    document.getElementById('editClassError').style.display = 'block';
                } else {
                    document.getElementById('editClassSuccess').textContent = data.message;
                    document.getElementById('editClassSuccess').style.display = 'block';
                    setTimeout(() => location.reload(), 1000);
                }
            })
            .catch(() => {
                document.getElementById('editClassError').textContent = 'Erro de comunicação com o servidor.';
                document.getElementById('editClassError').style.display = 'block';
            });
        });

        // O fecho de modais ao clicar no fundo é tratado pelo app.js
    </script>
</body>
</html>
