<?php

require_once __DIR__ . '/../../../../database/config.php';

// Redirect to login if user is not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: ../all_users/login.php');
    exit();
}

// Read optional filters from URL: specialization or specific trainer id
$selectedSpec = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_GET['specialization'] ?? ''));
$selectedTrainerId = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : '';

// Fetch all specializations for the filter dropdown
$specs = $pdo->query('SELECT * FROM Specialization ORDER BY name')->fetchAll();

// SINGLE TRAINER VIEW
if (!empty($selectedTrainerId)) {
    $trainerStmt = $pdo->prepare("SELECT u.id, u.first_name, u.last_name, t.bio FROM User u JOIN Trainer t ON u.id = t.user_id WHERE u.id = ?");
    $trainerStmt->execute([$selectedTrainerId]);
    $single = $trainerStmt->fetch();
    if (!$single) { header('Location: trainers.php'); exit(); }

    // Fetch this trainer's specializations
    $specsList = $pdo->prepare("SELECT s.name FROM Specialization s JOIN TrainerSpecialization ts ON s.id = ts.specialization_id WHERE ts.trainer_id = ? ORDER BY s.name");
    $specsList->execute([$selectedTrainerId]);
    $trainerSpecs = $specsList->fetchAll(PDO::FETCH_COLUMN);

    // Fetch classes this trainer teaches
    $classesList = $pdo->prepare("SELECT DISTINCT cc.title, cc.type FROM ClassCatalog cc JOIN ClassSession cs ON cs.class_catalog_id = cc.id WHERE cs.trainer_id = ? ORDER BY cc.type, cc.title");
    $classesList->execute([$selectedTrainerId]);
    $trainerClasses = $classesList->fetchAll();

    // Fetch certifications, newest first
    $certsList = $pdo->prepare("SELECT name, issuing_organization, issue_date FROM Certification WHERE trainer_id = ? ORDER BY issue_date DESC");
    $certsList->execute([$selectedTrainerId]);
    $trainerCerts = $certsList->fetchAll();

// LIST VIEW (all trainers, possibly filtered by specialization)
} else {
    $trainersSql = "SELECT u.id, u.first_name, u.last_name, t.bio FROM User u JOIN Trainer t ON u.id = t.user_id";
    $params = [];
    // Apply specialization filter if selected
    if (!empty($selectedSpec)) {
        $trainersSql .= " JOIN TrainerSpecialization ts ON u.id = ts.trainer_id JOIN Specialization s ON ts.specialization_id = s.id WHERE s.name = ?";
        $params[] = $selectedSpec;
    }
    $trainersSql .= " ORDER BY u.first_name";
    $trainers = $pdo->prepare($trainersSql);
    $trainers->execute($params);
    $trainers = $trainers->fetchAll();

    // For each trainer, fetch their specializations and classes (to avoid extra queries in the template)
    $trainerSpecMap = []; $trainerClassMap = [];
    foreach ($trainers as $tr) {
        $s = $pdo->prepare("SELECT s.name FROM Specialization s JOIN TrainerSpecialization ts ON s.id = ts.specialization_id WHERE ts.trainer_id = ? ORDER BY s.name");
        $s->execute([$tr['id']]); $trainerSpecMap[$tr['id']] = $s->fetchAll(PDO::FETCH_COLUMN);
        $c = $pdo->prepare("SELECT DISTINCT cc.title, cc.type FROM ClassCatalog cc JOIN ClassSession cs ON cs.class_catalog_id = cc.id WHERE cs.trainer_id = ? ORDER BY cc.type, cc.title");
        $c->execute([$tr['id']]); $trainerClassMap[$tr['id']] = $c->fetchAll();
    }
}

?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberFit - Treinadores</title>
    <link rel="icon" type="image/png" href="../../../images/website_photo.png">
    <link rel="stylesheet" href="../../../css/style.css">
    <link rel="stylesheet" href="../../../css/members.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/../../includes/nav.php'; ?>

    <main>
        <section class="section-block section-background-light reservations-hero">
            <div class="content-wrapper text-content">
                <?php if ($single ?? false): ?>
                    <a href="trainers.php" class="back-link">&larr; Todos os treinadores</a>
                    <h2><?= htmlspecialchars($single['first_name'] . ' ' . $single['last_name']) ?></h2>
                <?php else: ?>
                    <h2>Os Nossos Treinadores</h2>
                    <p>Conheça a nossa equipa de profissionais qualificados.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="section-block section-background-muted booking-section">
            <div class="content-wrapper">
                <!-- Filter form: only shown in list view (no specific trainer selected) -->
                <?php if (empty($selectedTrainerId)): ?>
                    <form method="get" action="trainers.php" class="filter-bar">
                        <div class="filter-group">
                            <label for="specialization">Especialização</label>
                            <select name="specialization" id="specialization">
                                <option value="">Todas</option>
                                <?php foreach ($specs as $s): ?>
                                    <option value="<?= htmlspecialchars($s['name']) ?>" <?= $selectedSpec === $s['name'] ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-actions">
                            <button type="submit">Filtrar</button>
                            <a href="trainers.php" style="text-decoration:none;"><button type="button" class="secondary-action">Limpar</button></a>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Single trainer detail view -->
                <?php if ($single ?? false): ?>
                    <div class="trainer-card">
                        <div class="trainer-card-header">
                            <h4><?= htmlspecialchars($single['first_name'] . ' ' . $single['last_name']) ?></h4>
                            <div><?php foreach ($trainerSpecs as $spec): ?><span class="spec-tag"><?= htmlspecialchars($spec) ?></span><?php endforeach; ?></div>
                        </div>
                        <div class="trainer-card-body">
                            <p><?= nl2br(htmlspecialchars($single['bio'])) ?></p>
                            <?php if (!empty($trainerCerts)): ?>
                                <h5 style="margin-top:1rem;margin-bottom:0.5rem;">Certificações</h5>
                                <ul style="list-style:none;padding:0;">
                                <?php foreach ($trainerCerts as $cert): ?>
                                    <li style="padding:0.3rem 0;font-size:0.88rem;border-bottom:1px solid #f0f0f0;">
                                        <strong><?= htmlspecialchars($cert['name']) ?></strong> - <?= htmlspecialchars($cert['issuing_organization']) ?> <span style="color:#888;">(<?= htmlspecialchars($cert['issue_date']) ?>)</span>
                                    </li>
                                <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <h5 style="margin-bottom:0.5rem;">Aulas Lecionadas</h5>
                            <?php if (!empty($trainerClasses)): ?>
                                <ul class="trainer-classes">
                                <?php foreach ($trainerClasses as $tc): ?>
                                    <li><strong><?= htmlspecialchars($tc['title']) ?></strong> <span style="color:#888;">- <?= htmlspecialchars($tc['type']) ?></span></li>
                                <?php endforeach; ?>
                                </ul>
                            <?php else: ?><p style="color:#888;font-style:italic;">Nenhuma aula atribuída.</p><?php endif; ?>
                        </div>
                    </div>

                <!-- Empty state when no trainers match -->
                <?php elseif (empty($trainers)): ?>
                    <div class="comparison-panel" style="text-align:center;padding:2rem;"><p>Nenhum treinador encontrado.</p></div>

                <!-- Trainer grid (list view) -->
                <?php else: ?>
                    <div class="trainer-grid">
                    <?php foreach ($trainers as $tr):
                        $sl = $trainerSpecMap[$tr['id']] ?? []; $cl = $trainerClassMap[$tr['id']] ?? [];
                    ?>
                        <article class="trainer-card">
                            <div class="trainer-card-header">
                                <h4><?= htmlspecialchars($tr['first_name'] . ' ' . $tr['last_name']) ?></h4>
                                <div><?php foreach ($sl as $spec): ?><span class="spec-tag"><?= htmlspecialchars($spec) ?></span><?php endforeach; ?></div>
                            </div>
                            <div class="trainer-card-body">
                                <!-- Bio truncated to 150 chars in list view -->
                                <p><?= htmlspecialchars(mb_substr($tr['bio'], 0, 150)) ?>...</p>
                                <h5 style="margin-bottom:0.4rem;font-size:0.9rem;">Aulas:</h5>
                                <?php if (!empty($cl)): ?>
                                    <ul class="trainer-classes">
                                    <!-- Show at most 3 classes, with "+X mais" if more exist -->
                                    <?php foreach (array_slice($cl, 0, 3) as $tc): ?>
                                        <li><?= htmlspecialchars($tc['title']) ?> <span style="color:#888;">(<?= htmlspecialchars($tc['type']) ?>)</span></li>
                                    <?php endforeach; ?>
                                    <?php if (count($cl) > 3): ?><li style="color:var(--brand-primary);font-size:0.82rem;">+<?= count($cl)-3 ?> mais</li><?php endif; ?>
                                    </ul>
                                <?php else: ?><p style="color:#888;font-style:italic;font-size:0.85rem;">Nenhuma.</p><?php endif; ?>
                                <div style="margin-top:0.6rem;"><a href="trainers.php?id=<?= htmlspecialchars($tr['id'], ENT_QUOTES) ?>" class="btn-small btn-review">Ver perfil</a></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>
    <script src="../../../js/app.js"></script>
</body>
</html>
