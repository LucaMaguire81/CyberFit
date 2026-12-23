<?php

require_once __DIR__ . '/../../../../database/config.php';

$userId = $_SESSION['user_id'] ?? null;

// Check if the logged-in user is a Member (has row in Member table)
$memberStmt = $pdo->prepare('SELECT user_id FROM Member WHERE user_id = ?');
$isMember = $userId ? (bool)$memberStmt->execute([$userId]) && $memberStmt->fetch() : false;

$currentPlanId = null;
$currentPlanName = null;
if ($isMember) {
    $planStmt = $pdo->prepare("SELECT pt.id, pt.name FROM Member m JOIN PlanTier pt ON m.plan_tier_id = pt.id WHERE m.user_id = ?");
    $planStmt->execute([$userId]);
    $planRow = $planStmt->fetch(PDO::FETCH_ASSOC);
    if ($planRow) {
        $currentPlanId = (int)$planRow['id'];
        $currentPlanName = $planRow['name'];
    }
}

// Read flash messages from session (set by enroll/cancel/review handlers) then clear them
$enrollSuccess = $_SESSION['enroll_success'] ?? '';
$enrollError = $_SESSION['enroll_error'] ?? '';
$reviewSuccess = $_SESSION['review_success'] ?? '';
$reviewError = $_SESSION['review_error'] ?? '';
unset($_SESSION['enroll_success'], $_SESSION['enroll_error'], $_SESSION['review_success'], $_SESSION['review_error']);

$enrolledIds = [];
$waitlistedIds = [];
$favouriteCatalogIds = [];
$favouriteClasses = [];
$pastSessions = [];
$pastReviews = [];
if ($isMember) {
    // IDs of sessions this member is enrolled in (for showing "Inscrito" badge)
    $eStmt = $pdo->prepare("SELECT class_session_id FROM ClassEnrollment WHERE member_id = ? AND status = 'confirmed'");
    $eStmt->execute([$userId]);
    $enrolledIds = $eStmt->fetchAll(PDO::FETCH_COLUMN);

    // IDs of sessions this member is waitlisted in
    $wStmt = $pdo->prepare("SELECT class_session_id FROM ClassWaitlist WHERE member_id = ?");
    $wStmt->execute([$userId]);
    $waitlistedIds = $wStmt->fetchAll(PDO::FETCH_COLUMN);

    // Class catalog entries saved by this member as favourites.
    $fStmt = $pdo->prepare("SELECT class_catalog_id FROM MemberFavourite WHERE member_id = ?");
    $fStmt->execute([$userId]);
    $favouriteCatalogIds = array_map('intval', $fStmt->fetchAll(PDO::FETCH_COLUMN));

    $favStmt = $pdo->prepare("
        SELECT
            cc.id,
            cc.title,
            cc.type,
            cc.description,
            MIN(cs.start_datetime) as next_start
        FROM MemberFavourite mf
        JOIN ClassCatalog cc ON mf.class_catalog_id = cc.id
        LEFT JOIN ClassSession cs ON cs.class_catalog_id = cc.id AND cs.start_datetime > datetime('now')
        WHERE mf.member_id = ?
        GROUP BY cc.id, cc.title, cc.type, cc.description
        ORDER BY next_start IS NULL, next_start ASC, cc.title ASC
    ");
    $favStmt->execute([$userId]);
    $favouriteClasses = $favStmt->fetchAll();

    // Past (completed) sessions the member attended, newest first
    $pStmt = $pdo->prepare("SELECT cs.id, cs.start_datetime, cs.end_datetime, cc.title, cc.type, u.first_name, u.last_name FROM ClassEnrollment ce JOIN ClassSession cs ON ce.class_session_id = cs.id JOIN ClassCatalog cc ON cs.class_catalog_id = cc.id JOIN User u ON cs.trainer_id = u.id WHERE ce.member_id = ? AND ce.status = 'confirmed' AND cs.end_datetime < datetime('now') ORDER BY cs.start_datetime DESC");
    $pStmt->execute([$userId]);
    $pastSessions = $pStmt->fetchAll();

    // Existing reviews by this member, keyed by session_id
    $rStmt = $pdo->prepare("SELECT class_session_id, rating, comment FROM Review WHERE member_id = ?");
    $rStmt->execute([$userId]);
    foreach ($rStmt->fetchAll() as $r) { $pastReviews[$r['class_session_id']] = $r; }
}

// Read filter values from GET parameters
$selectedType = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_GET['type'] ?? ''));
$selectedTrainer = isset($_GET['trainer_id']) && ctype_digit($_GET['trainer_id']) ? (int)$_GET['trainer_id'] : '';
$selectedDay = preg_replace("/[^0-9\-]/", '', trim($_GET['day'] ?? ''));
$selectedTime = preg_replace("/[^0-9:]/", '', trim($_GET['time'] ?? ''));

// Data for filter dropdowns
$types = $pdo->query('SELECT DISTINCT type FROM ClassCatalog ORDER BY type')->fetchAll(PDO::FETCH_COLUMN);
$trainers = $pdo->query("SELECT u.id, u.first_name, u.last_name FROM User u JOIN Trainer t ON u.id = t.user_id ORDER BY u.first_name")->fetchAll();

// Build dynamic WHERE clause for upcoming sessions (start > now)
$conditions = ["cs.start_datetime > datetime('now')"];
$params = [];
if (!empty($selectedType)) { $conditions[] = "cc.type = ?"; $params[] = $selectedType; }
if (!empty($selectedTrainer)) { $conditions[] = "cs.trainer_id = ?"; $params[] = $selectedTrainer; }
if (!empty($selectedDay)) { $conditions[] = "date(cs.start_datetime) = ?"; $params[] = $selectedDay; }
if (!empty($selectedTime)) { $conditions[] = "time(cs.start_datetime) >= ?"; $params[] = $selectedTime; }

// Fetch all upcoming sessions
$sessions = $pdo->prepare("SELECT cs.id, cs.class_catalog_id, cs.start_datetime, cs.end_datetime, cs.max_capacity, cc.title, cc.type, cc.description, u.id as trainer_id, u.first_name, u.last_name, (SELECT COUNT(*) FROM ClassEnrollment ce2 WHERE ce2.class_session_id = cs.id AND ce2.status = 'confirmed') as enrolled_count FROM ClassSession cs JOIN ClassCatalog cc ON cs.class_catalog_id = cc.id JOIN User u ON cs.trainer_id = u.id WHERE " . implode(' AND ', $conditions) . " ORDER BY cs.start_datetime ASC");
$sessions->execute($params);
$sessions = $sessions->fetchAll();

?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberFit - Reservas e Planos</title>
    <link rel="icon" type="image/png" href="../../../images/website_photo.png">
    <link rel="stylesheet" href="../../../css/style.css">
    <link rel="stylesheet" href="../../../css/reservations.css">
    <link rel="stylesheet" href="../../../css/members.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
</head>
<body>

<?php require_once __DIR__ . '/../../includes/nav.php'; ?>

    <main>

        <section class="section-block section-background-light reservations-hero">
            <div class="content-wrapper text-content">
                <h2>Reservas e Planos</h2>
                <p>Este é o centro operacional da sua experiência CyberFit. Aqui pode reservar aulas de grupo, marcar espaços e equipamentos para treino individual e escolher o plano de subscrição mais alinhado com os seus objetivos.</p>
            </div>
        </section>

        <section class="section-block section-background-muted booking-section">
            <div class="content-wrapper">

                <h3>Gestão de Reservas</h3>

                <!-- Flash messages from enroll/cancel/review handlers -->
                <?php if ($enrollSuccess): ?><div class="success-message"><?= htmlspecialchars($enrollSuccess) ?></div><?php endif; ?>
                <?php if ($enrollError): ?><div class="error-message"><?= htmlspecialchars($enrollError) ?></div><?php endif; ?>
                <?php if ($reviewSuccess): ?><div class="success-message"><?= htmlspecialchars($reviewSuccess) ?></div><?php endif; ?>
                <?php if ($reviewError): ?><div class="error-message"><?= htmlspecialchars($reviewError) ?></div><?php endif; ?>

                <div class="booking-grid">

                    <article class="booking-module booking-module-full">

                        <h4>Aulas de Grupo</h4>
                        <p>Explore horários em tempo real e garanta o seu lugar nas modalidades mais procuradas.</p>

                        <!-- Filter form: type, trainer, day, time -->
                        <form method="get" action="reservations.php" class="filter-bar" id="filterForm">
                            <div class="filter-group">
                                <label for="type">Tipo</label>
                                <select name="type" id="type">
                                    <option value="">Todos</option>
                                    <?php foreach ($types as $t): ?>
                                        <option value="<?= htmlspecialchars($t) ?>" <?= $selectedType === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="trainer_id">Treinador</label>
                                <select name="trainer_id" id="trainer_id">
                                    <option value="">Todos</option>
                                    <?php foreach ($trainers as $tr): ?>
                                        <option value="<?= htmlspecialchars($tr['id'], ENT_QUOTES) ?>" <?= $selectedTrainer == $tr['id'] ? 'selected' : '' ?>><?= htmlspecialchars($tr['first_name'] . ' ' . $tr['last_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="day">Dia</label>
                                <input type="date" name="day" id="day" value="<?= htmlspecialchars($selectedDay) ?>">
                            </div>
                            <div class="filter-group">
                                <label for="time">A partir de</label>
                                <input type="time" name="time" id="time" value="<?= htmlspecialchars($selectedTime) ?>">
                            </div>
                            <div class="filter-actions">
                                <button type="submit">Filtrar</button>
                                <a href="reservations.php" style="text-decoration:none;"><button type="button" class="secondary-action">Limpar</button></a>
                            </div>
                        </form>

                        <p id="no-sessions-msg" style="color:#888;font-style:italic;text-align:center;padding:1rem;<?= empty($sessions) ? '' : 'display:none;' ?>">Nenhuma aula encontrada com os filtros selecionados.</p>
                            <ul class="session-list" id="session-list">
                                <?php foreach ($sessions as $session):
                                    $spotsLeft = $session['max_capacity'] - $session['enrolled_count'];
                                    $isEnrolled = in_array($session['id'], $enrolledIds ?? []);
                                    $isWaitlisted = in_array($session['id'], $waitlistedIds ?? []);
                                    $isFavourite = in_array((int)$session['class_catalog_id'], $favouriteCatalogIds, true);
                                    $isFull = $spotsLeft <= 0;
                                    $start = new DateTime($session['start_datetime']);

                                    $end = new DateTime($session['end_datetime']);
                                ?>
                                <li>
                                    <article class="session-card">
                                        <div class="session-details">
                                            <div class="session-title-row">
                                                <h5><?= htmlspecialchars($session['title']) ?></h5>
                                                <?php if ($isMember): ?>
                                                    <button
                                                        type="button"
                                                        class="favourite-toggle <?= $isFavourite ? 'is-active' : '' ?>"
                                                        data-class-catalog-id="<?= htmlspecialchars($session['class_catalog_id'], ENT_QUOTES) ?>"
                                                        data-title="<?= htmlspecialchars($session['title'], ENT_QUOTES) ?>"
                                                        data-type="<?= htmlspecialchars($session['type'], ENT_QUOTES) ?>"
                                                        data-description="<?= htmlspecialchars($session['description'], ENT_QUOTES) ?>"
                                                        data-next-start="<?= htmlspecialchars($start->format('d/m/Y H\hi'), ENT_QUOTES) ?>"
                                                        aria-pressed="<?= $isFavourite ? 'true' : 'false' ?>"
                                                        aria-label="<?= $isFavourite ? 'Remover dos favoritos' : 'Adicionar aos favoritos' ?>"
                                                        title="<?= $isFavourite ? 'Remover dos favoritos' : 'Adicionar aos favoritos' ?>"
                                                    ><?= $isFavourite ? '♥' : '♡' ?></button>
                                                <?php endif; ?>
                                            </div>
                                            <p><?= htmlspecialchars($session['description']) ?></p>
                                            <div class="session-meta">
                                                <span><span class="label">Tipo:</span> <?= htmlspecialchars($session['type']) ?></span>
                                                <span><span class="label">Treinador:</span> <a href="trainers.php?id=<?= htmlspecialchars($session['trainer_id'], ENT_QUOTES) ?>"><?= htmlspecialchars($session['first_name'] . ' ' . $session['last_name']) ?></a></span>
                                                <span><span class="label">Data:</span> <?= $start->format('d/m/Y') ?></span>
                                                <span><span class="label">Hora:</span> <?= $start->format('H\hi') ?> - <?= $end->format('H\hi') ?></span>
                                                <span><span class="label">Vagas:</span> <?= $spotsLeft > 0 ? htmlspecialchars($spotsLeft, ENT_QUOTES) . ' disponíveis' : 'Lotado' ?></span>
                                            </div>
                                            <div class="session-actions" data-session-id="<?= htmlspecialchars($session['id'], ENT_QUOTES) ?>">
                                                <!-- Already enrolled: show badge + cancel button -->
                                                <?php if ($isEnrolled): ?>
                                                    <span class="status-badge status-confirmed">Inscrito</span>
                                                    <button type="button" class="btn-small btn-cancel enroll-action-btn" data-action="cancel">Cancelar</button>
                                                <!-- Waitlisted -->
                                                <?php elseif ($isWaitlisted): ?>
                                                    <span class="status-badge status-confirmed" style="background:#f39c12;">Em Espera</span>
                                                <!-- Member, has spots: show enroll button -->
                                                <?php elseif ($isMember && !$isFull): ?>
                                                    <button type="button" class="btn-small btn-enroll enroll-action-btn" data-action="enroll">Inscrever-me</button>
                                                <!-- Member, full: show join waitlist button -->
                                                <?php elseif ($isMember && $isFull): ?>
                                                    <button type="button" class="btn-small btn-enroll enroll-action-btn" style="background:#f39c12;" data-action="enroll">Juntar à Espera</button>
                                                <!-- Not logged in: prompt to login -->
                                                <?php else: ?>
                                                    <a href="../all_users/login.php" class="btn-small btn-review">Login para inscrever</a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </article>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                            <div id="sessions-loading" style="display:none;text-align:center;padding:1rem;color:#888;">A carregar mais aulas...</div>
                            <div style="text-align:center;padding:1rem;">
                                <button type="button" id="load-more-btn" class="btn-small btn-enroll" style="display:none;">Carregar mais</button>
                            </div>

                    </article>

                </div>

            </div>
        </section>

        <?php if ($isMember): ?>
        <section class="section-block section-background-light favourites-section">
            <div class="content-wrapper">
                <h3>Os Meus Favoritos</h3>
                <p class="section-intro">Guarde as aulas que quer acompanhar mais de perto e encontre rapidamente a próxima sessão disponível.</p>

                <div id="favourites-feedback" class="favourites-feedback" role="status" aria-live="polite"></div>

                <?php if (empty($favouriteClasses)): ?>
                    <p id="favourites-empty" class="empty-favourites">Ainda não tem aulas favoritas. Use o coração nas aulas de grupo para guardar as suas preferidas.</p>
                    <ul id="favourites-list" class="favourites-list" hidden></ul>
                <?php else: ?>
                    <p id="favourites-empty" class="empty-favourites" hidden>Ainda não tem aulas favoritas. Use o coração nas aulas de grupo para guardar as suas preferidas.</p>
                    <ul id="favourites-list" class="favourites-list">
                        <?php foreach ($favouriteClasses as $fav):
                            $nextStart = $fav['next_start'] ? new DateTime($fav['next_start']) : null;
                        ?>
                        <li class="favourite-card" data-class-catalog-id="<?= htmlspecialchars($fav['id'], ENT_QUOTES) ?>">
                            <div>
                                <strong><?= htmlspecialchars($fav['title']) ?></strong>
                                <span><?= htmlspecialchars($fav['type']) ?></span>
                            </div>
                            <p><?= htmlspecialchars($fav['description'] ?? '') ?></p>
                            <small><?= $nextStart ? 'Próxima sessão: ' . $nextStart->format('d/m/Y H\hi') : 'Sem sessões futuras marcadas' ?></small>
                        </li>
                                <?php endforeach; ?>
                            </ul>
                <?php endif; ?>
            </div>
        </section>

        <section class="section-block section-background-light booking-section">
            <div class="content-wrapper">
                <h3>As Minhas Aulas</h3>
                <div class="booking-grid">

                    <article class="booking-module">
                        <h4>Próximas Aulas</h4>
                        <p>As suas inscrições em aulas futuras.</p>
                        <?php
                        // Query upcoming sessions this member is enrolled in
                        $myUpcoming = $pdo->prepare("SELECT cs.id, cs.start_datetime, cs.end_datetime, cc.title, cc.type, u.first_name, u.last_name FROM ClassEnrollment ce JOIN ClassSession cs ON ce.class_session_id = cs.id JOIN ClassCatalog cc ON cs.class_catalog_id = cc.id JOIN User u ON cs.trainer_id = u.id WHERE ce.member_id = ? AND ce.status = 'confirmed' AND cs.start_datetime > datetime('now') ORDER BY cs.start_datetime ASC");
                        $myUpcoming->execute([$userId]);
                        $myUpcoming = $myUpcoming->fetchAll();
                        ?>
                        <?php if (empty($myUpcoming)): ?>
                            <p style="color:#888;font-style:italic;">Nenhuma aula futura inscrita.</p>
                        <?php else: ?>
                            <ul class="session-list compact" style="list-style:none;padding:0;">
                                <?php foreach ($myUpcoming as $mu): $muStart = new DateTime($mu['start_datetime']); $muEnd = new DateTime($mu['end_datetime']); ?>
                                <li style="padding:0.6rem 0;border-bottom:1px solid #eef1f5;">
                                    <strong><?= htmlspecialchars($mu['title']) ?></strong><br>
                                    <span style="font-size:0.85rem;color:#555;"><?= htmlspecialchars($mu['type']) ?> - <?= htmlspecialchars($mu['first_name'] . ' ' . $mu['last_name']) ?> - <?= $muStart->format('d/m/Y H\hi') ?> - <?= $muEnd->format('H\hi') ?></span>
                                    <span class="status-badge status-confirmed" style="margin-left:0.5rem;">Confirmada</span>
                                    <button type="button" class="btn-small btn-cancel enroll-action-btn" data-action="cancel" data-session-id="<?= htmlspecialchars($mu['id'], ENT_QUOTES) ?>">Cancelar</button>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </article>

                    <article class="booking-module">
                        <h4>Aulas Concluídas</h4>
                        <p>Revise e avalie as aulas a que assistiu.</p>
                        <?php if (empty($pastSessions)): ?>
                            <p style="color:#888;font-style:italic;">Nenhuma aula concluída.</p>
                        <?php else: ?>
                            <ul class="session-list compact" style="list-style:none;padding:0;">
                                <?php foreach ($pastSessions as $ps):
                                    $psStart = new DateTime($ps['start_datetime']);
                                    $psEnd = new DateTime($ps['end_datetime']);
                                    $hasReview = isset($pastReviews[$ps['id']]);
                                    $review = $hasReview ? $pastReviews[$ps['id']] : null;
                                ?>
                                <li style="padding:0.6rem 0;border-bottom:1px solid #eef1f5;">
                                    <strong><?= htmlspecialchars($ps['title']) ?></strong><br>
                                    <span style="font-size:0.85rem;color:#555;"><?= htmlspecialchars($ps['type']) ?> - <?= htmlspecialchars($ps['first_name'] . ' ' . $ps['last_name']) ?> - <?= $psStart->format('d/m/Y H\hi') ?> - <?= $psEnd->format('H\hi') ?></span>
                                    <span class="status-badge status-completed" style="margin-left:0.5rem;">Concluída</span>
                                    <?php if ($hasReview): ?>
                                        <span style="font-size:0.82rem;color:#888;margin-left:0.5rem;">★ <?= htmlspecialchars($review['rating'], ENT_QUOTES) ?>/5</span>
                                    <?php endif; ?>
                                    <!-- Toggle review form visibility -->
                                    <button type="button" class="btn-small btn-review" onclick="document.getElementById('rev-<?= htmlspecialchars($ps['id'], ENT_QUOTES) ?>').style.display='block'"><?= $hasReview ? 'Editar' : 'Avaliar' ?></button>

                                    <!-- Inline review form (hidden by default) -->
                                    <div id="rev-<?= htmlspecialchars($ps['id'], ENT_QUOTES) ?>" style="display:none;margin-top:0.5rem;padding:0.75rem;background:#fbfcfd;border:1px solid #d7dde3;border-radius:8px;">
                                        <form method="post" action="submit_review.php">
                                            <?= csrfTokenField() ?>
                                            <input type="hidden" name="session_id" value="<?= htmlspecialchars($ps['id'], ENT_QUOTES) ?>">
                                            <div class="filter-group" style="min-width:0;margin-bottom:0.4rem;">
                                                <label for="rating-<?= htmlspecialchars($ps['id'], ENT_QUOTES) ?>">Avaliação</label>
                                                <select name="rating" id="rating-<?= htmlspecialchars($ps['id'], ENT_QUOTES) ?>" style="width:auto;">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <option value="<?= $i ?>" <?= ($hasReview && $review['rating'] == $i) ? 'selected' : '' ?>><?= $i ?> ★</option>
                                                    <?php endfor; ?>
                                                </select>
                                            </div>
                                            <div class="filter-group" style="min-width:0;margin-bottom:0.4rem;">
                                                <label for="comment-<?= htmlspecialchars($ps['id'], ENT_QUOTES) ?>">Comentário</label>
                                                <textarea name="comment" id="comment-<?= htmlspecialchars($ps['id'], ENT_QUOTES) ?>" rows="2" style="resize:vertical;width:100%;"><?= $hasReview ? htmlspecialchars($review['comment']) : '' ?></textarea>
                                            </div>
                                            <button type="submit" class="btn-small btn-enroll">Submeter</button>
                                            <button type="button" class="btn-small btn-cancel" onclick="document.getElementById('rev-<?= htmlspecialchars($ps['id'], ENT_QUOTES) ?>').style.display='none'">Fechar</button>
                                        </form>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </article>

                </div>
            </div>
        </section>
        <?php endif; ?>

        <section class="section-block section-background-light plans-section">

            <div class="content-wrapper">

                <h3>Planos de Subscrição</h3>
                <p class="section-intro">Escolha a modalidade ideal para o seu ritmo de treino e evolução. Todos os planos incluem acesso ao ecossistema digital de reservas e acompanhamento.</p>

                <div class="plan-grid">
                    <article class="plan-option<?= $currentPlanId === 1 ? ' featured-plan' : '' ?>">
                        <h4>Plano Essencial</h4>
                        <?php if ($currentPlanId === 1): ?>
                            <span class="status-badge status-confirmed" style="display:inline-block;margin-bottom:0.5rem;">O seu plano atual</span>
                        <?php endif; ?>
                        <p class="plan-price">29,90€ / mês</p>
                        <ul>
                            <li>Acesso ao ginásio em horário livre</li>
                            <li>2 aulas de grupo por semana</li>
                            <li>Gestão completa de reservas na app</li>
                        </ul>
                        <?php if ($isMember): ?>
                            <button type="button" class="btn-small btn-enroll plan-change-btn" data-plan-tier-id="1">Aderir ao Essencial</button>
                        <?php elseif (empty($_SESSION['user_id'])): ?>
                            <a href="../all_users/login.php"><button type="button" class="btn-small btn-review">Login para aderir</button></a>
                        <?php endif; ?>
                    </article>
                    <article class="plan-option<?= $currentPlanId === 2 ? ' featured-plan' : '' ?>">
                        <h4>Plano Performance</h4>
                        <?php if ($currentPlanId === 2): ?>
                            <span class="status-badge status-confirmed" style="display:inline-block;margin-bottom:0.5rem;">O seu plano atual</span>
                        <?php endif; ?>
                        <p class="plan-price">44,90€ / mês</p>
                        <ul>
                            <li>Acesso total a aulas de grupo</li>
                            <li>Reserva prioritária de equipamentos</li>
                            <li>Acesso livre ao parque de estacionamento</li>
                        </ul>
                        <?php if ($isMember): ?>
                            <button type="button" class="btn-small btn-enroll plan-change-btn" data-plan-tier-id="2">Aderir ao Performance</button>
                        <?php elseif (empty($_SESSION['user_id'])): ?>
                            <a href="../all_users/login.php"><button type="button" class="btn-small btn-review">Login para aderir</button></a>
                        <?php endif; ?>
                    </article>
                    <article class="plan-option<?= $currentPlanId === 3 ? ' featured-plan' : '' ?>">
                        <h4>Plano Elite</h4>
                        <?php if ($currentPlanId === 3): ?>
                            <span class="status-badge status-confirmed" style="display:inline-block;margin-bottom:0.5rem;">O seu plano atual</span>
                        <?php endif; ?>
                        <p class="plan-price">69,90€ / mês</p>
                        <ul>
                            <li>Todos os benefícios Performance</li>
                            <li>2 sessões mensais com Personal Trainer</li>
                            <li>Acesso VIP aos eventos mensais do ginásio</li>
                        </ul>
                        <?php if ($isMember): ?>
                            <button type="button" class="btn-small btn-enroll plan-change-btn" data-plan-tier-id="3">Aderir ao Elite</button>
                        <?php elseif (empty($_SESSION['user_id'])): ?>
                            <a href="../all_users/login.php"><button type="button" class="btn-small btn-review">Login para aderir</button></a>
                        <?php endif; ?>
                    </article>
                </div>

                <article class="comparison-panel">
                    <h4>Comparação Rápida</h4>
                    <table class="plan-comparison">
                        <thead>
                            <tr>
                                <th>Plano</th>
                                <th>Aulas de Grupo</th>
                                <th>Reserva Prioritária</th>
                                <th>PT Incluído</th>
                                <th>Preço</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td data-label="Plano">Essencial</td>
                                <td data-label="Aulas de Grupo">Até 2/semana</td>
                                <td data-label="Reserva Prioritária">Não</td>
                                <td data-label="PT Incluído">Não</td>
                                <td data-label="Preço">29,90€</td>
                            </tr>
                            <tr>
                                <td data-label="Plano">Performance</td>
                                <td data-label="Aulas de Grupo">Ilimitadas</td>
                                <td data-label="Reserva Prioritária">Sim</td>
                                <td data-label="PT Incluído">Não</td>
                                <td data-label="Preço">44,90€</td>
                            </tr>
                            <tr>
                                <td data-label="Plano">Elite</td>
                                <td data-label="Aulas de Grupo">Ilimitadas</td>
                                <td data-label="Reserva Prioritária">Sim</td>
                                <td data-label="PT Incluído">2 sessões/mês</td>
                                <td data-label="Preço">69,90€</td>
                            </tr>
                        </tbody>
                    </table>
                </article>

            </div>

        </section>

    </main>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

    <script src="../../../js/app.js"></script>
    <script>
    const favouriteCsrf = <?= json_encode($_SESSION['csrf']) ?>;
    const favouritesFeedback = document.getElementById('favourites-feedback');
    const favouritesList = document.getElementById('favourites-list');
    const favouritesEmpty = document.getElementById('favourites-empty');

    function showFeedback(message, isError = false) {
        const feedback = document.createElement('div');
        feedback.className = isError ? 'error-message' : 'success-message';
        feedback.textContent = message;
        const bookingSection = document.querySelector('.booking-section');
        if (bookingSection) {
            bookingSection.prepend(feedback);
            setTimeout(() => feedback.remove(), 3000);
        }
    }

    function handleEnrollClick(button) {
        const action = button.dataset.action;
        const actionsContainer = button.closest('.session-actions') || button;
        const sessionId = actionsContainer.dataset.sessionId || button.dataset.sessionId;

        if (action === 'cancel' && !confirm('Cancelar inscrição?')) return;

        button.disabled = true;
        button.textContent = action === 'cancel' ? 'A cancelar...' : 'A inscrever...';

        (async () => {
            try {
                const response = await fetch('../../ajax/enroll_session.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        session_id: sessionId,
                        action: action,
                        csrf: favouriteCsrf
                    })
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.error || 'Erro ao processar pedido.');
                }

                showFeedback(data.message, false);

                if (action === 'cancel') {
                    const badge = actionsContainer.querySelector('.status-confirmed');
                    if (badge) badge.remove();
                    const newBtn = document.createElement('button');
                    newBtn.type = 'button';
                    newBtn.className = 'btn-small btn-enroll enroll-action-btn';
                    newBtn.dataset.action = 'enroll';
                    newBtn.textContent = 'Inscrever-me';
                    newBtn.addEventListener('click', () => handleEnrollClick(newBtn));
                    button.replaceWith(newBtn);
                } else if (data.waitlisted) {
                    const badge = actionsContainer.querySelector('.status-confirmed');
                    if (badge) {
                        badge.textContent = 'Em Espera';
                        badge.style.background = '#f39c12';
                    }
                    button.remove();
                } else if (data.enrolled) {
                    const badge = actionsContainer.querySelector('.status-confirmed');
                    if (badge) {
                        badge.textContent = 'Inscrito';
                        badge.style.background = '';
                    } else {
                        const newBadge = document.createElement('span');
                        newBadge.className = 'status-badge status-confirmed';
                        newBadge.textContent = 'Inscrito';
                        actionsContainer.prepend(newBadge);
                    }
                    button.textContent = 'Cancelar';
                    button.dataset.action = 'cancel';
                    button.classList.remove('btn-enroll');
                    button.classList.add('btn-cancel');
                    button.style.background = '';
                    button.disabled = false;
                }
            } catch (error) {
                showFeedback(error.message, true);
                button.disabled = false;
                button.textContent = action === 'cancel' ? 'Cancelar' : (actionsContainer.querySelector('.btn-enroll[style]') ? 'Juntar à Espera' : 'Inscrever-me');
            }
        })();
    }

    document.querySelectorAll('.enroll-action-btn').forEach((button) => {
        button.addEventListener('click', () => handleEnrollClick(button));
    });

    function setFavouritesFeedback(message, isError = false) {
        if (!favouritesFeedback) return;
        favouritesFeedback.textContent = message;
        favouritesFeedback.classList.toggle('is-error', isError);
        if (message) {
            setTimeout(() => {
                favouritesFeedback.textContent = '';
                favouritesFeedback.classList.remove('is-error');
            }, 2800);
        }
    }

    function refreshEmptyFavouritesState() {
        if (!favouritesList || !favouritesEmpty) return;
        const hasItems = favouritesList.querySelector('.favourite-card') !== null;
        favouritesList.hidden = !hasItems;
        favouritesEmpty.hidden = hasItems;
    }

    function addFavouriteCard(button) {
        if (!favouritesList) return;
        const catalogId = button.dataset.classCatalogId;
        if (favouritesList.querySelector(`[data-class-catalog-id="${catalogId}"]`)) return;

        const card = document.createElement('li');
        card.className = 'favourite-card';
        card.dataset.classCatalogId = catalogId;
        card.innerHTML = `
            <div>
                <strong></strong>
                <span></span>
            </div>
            <p></p>
            <small></small>
        `;
        card.querySelector('strong').textContent = button.dataset.title || 'Aula favorita';
        card.querySelector('span').textContent = button.dataset.type || '';
        card.querySelector('p').textContent = button.dataset.description || '';
        card.querySelector('small').textContent = button.dataset.nextStart ? `Próxima sessão: ${button.dataset.nextStart}` : 'Sem sessões futuras marcadas';
        favouritesList.appendChild(card);
    }

    function removeFavouriteCard(catalogId) {
        if (!favouritesList) return;
        favouritesList.querySelectorAll(`[data-class-catalog-id="${catalogId}"]`).forEach((card) => card.remove());
    }

    document.querySelectorAll('.favourite-toggle').forEach((button) => {
        button.addEventListener('click', async () => {
            const catalogId = button.dataset.classCatalogId;
            button.disabled = true;

            try {
                const response = await fetch('../../ajax/toggle_favourite.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        class_catalog_id: catalogId,
                        csrf: favouriteCsrf
                    })
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.error || 'Não foi possível atualizar favoritos.');
                }

                document.querySelectorAll(`.favourite-toggle[data-class-catalog-id="${catalogId}"]`).forEach((toggle) => {
                    toggle.classList.toggle('is-active', data.favourited);
                    toggle.textContent = data.favourited ? '♥' : '♡';
                    toggle.setAttribute('aria-pressed', data.favourited ? 'true' : 'false');
                    toggle.setAttribute('aria-label', data.favourited ? 'Remover dos favoritos' : 'Adicionar aos favoritos');
                    toggle.setAttribute('title', data.favourited ? 'Remover dos favoritos' : 'Adicionar aos favoritos');
                });

                if (data.favourited) {
                    addFavouriteCard(button);
                    setFavouritesFeedback('Aula adicionada aos favoritos.');
                } else {
                    removeFavouriteCard(catalogId);
                    setFavouritesFeedback('Aula removida dos favoritos.');
                }
                refreshEmptyFavouritesState();
            } catch (error) {
                setFavouritesFeedback(error.message, true);
            } finally {
                button.disabled = false;
            }
        });
    });

    document.querySelectorAll('.plan-change-btn').forEach((button) => {
        const card = button.closest('.plan-option');
        if (card && card.querySelector('.status-badge')) {
            button.style.display = 'none';
        }
    });

    document.querySelectorAll('.plan-change-btn').forEach((button) => {
        button.addEventListener('click', async () => {
            const planTierId = button.dataset.planTierId;
            button.disabled = true;
            button.textContent = 'A alterar...';

            try {
                const response = await fetch('../../ajax/change_plan.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        plan_tier_id: planTierId,
                        csrf: favouriteCsrf
                    })
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.error || 'Erro ao alterar plano.');
                }

                document.querySelectorAll('.plan-option').forEach((card) => {
                    card.classList.remove('featured-plan');
                    const badge = card.querySelector('.status-badge');
                    if (badge) badge.remove();
                    const btn = card.querySelector('.plan-change-btn');
                    if (btn) btn.style.display = '';
                });

                const chosenCard = button.closest('.plan-option');
                chosenCard.classList.add('featured-plan');

                const badge = document.createElement('span');
                badge.className = 'status-badge status-confirmed';
                badge.style.cssText = 'display:inline-block;margin-bottom:0.5rem;';
                badge.textContent = 'O seu plano atual';
                button.parentNode.insertBefore(badge, button);

                button.style.display = 'none';

                showFeedback(data.message, false);
            } catch (error) {
                showFeedback(error.message, true);
                button.disabled = false;
                button.textContent = 'Aderir ao ' + (planTierId === '1' ? 'Essencial' : planTierId === '2' ? 'Performance' : 'Elite');
            }
        });
    });

    const filterForm = document.getElementById('filterForm');
    const sessionList = document.getElementById('session-list');
    const noSessionsMsg = document.getElementById('no-sessions-msg');
    const loadMoreBtn = document.getElementById('load-more-btn');
    const sessionsLoading = document.getElementById('sessions-loading');
    let currentPage = 1;
    let isLoading = false;

    function buildFilterUrl(page) {
        const fd = new FormData(filterForm);
        const params = new URLSearchParams();
        if (fd.get('type')) params.set('type', fd.get('type'));
        if (fd.get('trainer_id')) params.set('trainer_id', fd.get('trainer_id'));
        if (fd.get('day')) params.set('day', fd.get('day'));
        if (fd.get('time')) params.set('time', fd.get('time'));
        params.set('page', page);
        return '../../ajax/get_sessions.php?' + params.toString();
    }

    function attachSessionListeners(container) {
        container.querySelectorAll('.favourite-toggle').forEach(function(button) {
            button.addEventListener('click', async function() {
                const catalogId = button.dataset.classCatalogId;
                button.disabled = true;
                try {
                    const response = await fetch('../../ajax/toggle_favourite.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({ class_catalog_id: catalogId, csrf: favouriteCsrf })
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success) throw new Error(data.error || 'Não foi possível atualizar favoritos.');
                    document.querySelectorAll('.favourite-toggle[data-class-catalog-id="' + catalogId + '"]').forEach(function(toggle) {
                        toggle.classList.toggle('is-active', data.favourited);
                        toggle.textContent = data.favourited ? '♥' : '♡';
                        toggle.setAttribute('aria-pressed', data.favourited ? 'true' : 'false');
                        toggle.setAttribute('aria-label', data.favourited ? 'Remover dos favoritos' : 'Adicionar aos favoritos');
                        toggle.setAttribute('title', data.favourited ? 'Remover dos favoritos' : 'Adicionar aos favoritos');
                    });
                    if (data.favourited) {
                        addFavouriteCard(button);
                        setFavouritesFeedback('Aula adicionada aos favoritos.');
                    } else {
                        removeFavouriteCard(catalogId);
                        setFavouritesFeedback('Aula removida dos favoritos.');
                    }
                    refreshEmptyFavouritesState();
                } catch (error) {
                    setFavouritesFeedback(error.message, true);
                } finally {
                    button.disabled = false;
                }
            });
        });
        container.querySelectorAll('.enroll-action-btn').forEach(function(button) {
            button.addEventListener('click', function() { handleEnrollClick(button); });
        });
    }

    function fetchSessions(page, append) {
        if (isLoading) return;
        isLoading = true;
        sessionsLoading.style.display = 'block';
        loadMoreBtn.style.display = 'none';

        fetch(buildFilterUrl(page))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                isLoading = false;
                sessionsLoading.style.display = 'none';
                if (!data.success) return;

                if (append) {
                    const temp = document.createElement('ul');
                    temp.innerHTML = data.html;
                    while (temp.firstChild) sessionList.appendChild(temp.firstChild);
                } else {
                    sessionList.innerHTML = data.html;
                }

                const hasItems = sessionList.querySelector('.session-card') !== null;
                noSessionsMsg.style.display = hasItems ? 'none' : 'block';
                sessionList.style.display = hasItems ? '' : 'none';
                loadMoreBtn.style.display = data.hasMore ? '' : 'none';
                currentPage = data.page;

                attachSessionListeners(sessionList);
            })
            .catch(function() {
                isLoading = false;
                sessionsLoading.style.display = 'none';
            });
    }

    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        fetchSessions(1, false);
    });

    loadMoreBtn.addEventListener('click', function() {
        fetchSessions(currentPage + 1, true);
    });
    </script>

</body>
</html>
