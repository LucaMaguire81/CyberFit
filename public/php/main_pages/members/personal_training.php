<?php

require_once __DIR__ . '/../../../../database/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../all_users/login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$isMember = $pdo->prepare("SELECT user_id FROM Member WHERE user_id = ?");
$isMember->execute([$userId]);
$isMember = (bool)$isMember->fetch();

$planTierId = null;
if ($isMember) {
    $planStmt = $pdo->prepare("SELECT pt.id FROM Member m JOIN PlanTier pt ON m.plan_tier_id = pt.id WHERE m.user_id = ?");
    $planStmt->execute([$userId]);
    $planRow = $planStmt->fetch(PDO::FETCH_ASSOC);
    $planTierId = $planRow ? (int)$planRow['id'] : null;
}

$trainers = $pdo->query("
    SELECT u.id, u.first_name, u.last_name, t.bio
    FROM User u JOIN Trainer t ON u.id = t.user_id
    ORDER BY u.first_name
")->fetchAll();

$trainerSpecMap = [];
foreach ($trainers as $tr) {
    $s = $pdo->prepare("SELECT s.name FROM Specialization s JOIN TrainerSpecialization ts ON s.id = ts.specialization_id WHERE ts.trainer_id = ? ORDER BY s.name");
    $s->execute([$tr['id']]);
    $trainerSpecMap[$tr['id']] = $s->fetchAll(PDO::FETCH_COLUMN);
}

$mySessions = [];
if ($isMember) {
    $mySessStmt = $pdo->prepare("
        SELECT is2.id, is2.start_datetime, is2.end_datetime, is2.status,
               u.first_name, u.last_name
        FROM IndividualSession is2
        JOIN User u ON is2.trainer_id = u.id
        WHERE is2.member_id = ? AND is2.status IN ('scheduled','confirmed')
        ORDER BY is2.start_datetime ASC
    ");
    $mySessStmt->execute([$userId]);
    $mySessions = $mySessStmt->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberFit - Personal Training</title>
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
                <h2>Personal Training</h2>
                <p>Marque sessões individuais com os nossos treinadores para um acompanhamento personalizado.</p>
            </div>
        </section>

        <section class="section-block section-background-muted booking-section">
            <div class="content-wrapper">
                <?php if ($isMember && !empty($mySessions)): ?>
                <div style="margin-bottom:2rem;background:#fff;border:1px solid #d7dde3;border-radius:12px;padding:1.25rem;">
                    <h4 style="margin-bottom:0.75rem;">As Minhas Sessões</h4>
                    <ul style="list-style:none;padding:0;">
                    <?php foreach ($mySessions as $ms):
                        $msStart = new DateTime($ms['start_datetime']);
                        $msEnd = new DateTime($ms['end_datetime']);
                    ?>
                        <li style="padding:0.6rem 0;border-bottom:1px solid #eef1f5;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
                            <span>
                                <strong><?= htmlspecialchars($ms['first_name'] . ' ' . $ms['last_name']) ?></strong>
                                &mdash; <?= $msStart->format('d/m/Y H\hi') ?> - <?= $msEnd->format('H\hi') ?>
                            </span>
                            <span style="display:flex;align-items:center;gap:0.5rem;">
                                <span class="status-badge status-confirmed">Marcada</span>
                                <button type="button" class="btn-small btn-cancel btn-cancel-pt" data-session-id="<?= $ms['id'] ?>" style="font-size:0.8rem;padding:0.3rem 0.7rem;">Cancelar</button>
                            </span>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="trainer-grid">
                <?php foreach ($trainers as $tr):
                    $specs = $trainerSpecMap[$tr['id']] ?? [];
                ?>
                    <article class="trainer-card">
                        <div class="trainer-card-header">
                            <h4><?= htmlspecialchars($tr['first_name'] . ' ' . $tr['last_name']) ?></h4>
                            <div><?php foreach ($specs as $spec): ?><span class="spec-tag"><?= htmlspecialchars($spec) ?></span><?php endforeach; ?></div>
                        </div>
                        <div class="trainer-card-body">
                            <p><?= htmlspecialchars(mb_substr($tr['bio'], 0, 150)) ?>...</p>
                            <?php if ($isMember && $planTierId === 3): ?>
                                <button type="button" class="btn-small btn-enroll book-pt-btn" data-trainer-id="<?= $tr['id'] ?>" data-trainer-name="<?= htmlspecialchars($tr['first_name'] . ' ' . $tr['last_name']) ?>">Marcar Sessão</button>
                            <?php elseif ($isMember): ?>
                                <span style="font-size:0.82rem;color:#888;font-style:italic;">O seu plano não inclui personal training.</span>
                            <?php else: ?>
                                <span style="font-size:0.82rem;color:#888;font-style:italic;">Faça login como membro para marcar.</span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>

    <div id="ptModal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <button type="button" class="modal-close" id="ptModalClose">&times;</button>
            <h4 id="ptModalTitle">Marcar Sessão com <span id="ptTrainerName"></span></h4>
            <form id="ptForm">
                <input type="hidden" name="trainer_id" id="ptTrainerId">

                <div class="form-group">
                    <label for="ptDate">Data</label>
                    <input type="date" name="date" id="ptDate" required min="<?= date('Y-m-d') ?>">
                </div>

                <div class="form-group">
                    <label>Duração</label>
                    <select id="ptDuration">
                        <option value="60">60 minutos</option>
                        <option value="30">30 minutos</option>
                    </select>
                </div>

                <div class="form-group" id="ptSlotsGroup" style="display:none;">
                    <label for="ptSlot">Horário Disponível</label>
                    <select name="start_time" id="ptSlot" required>
                        <option value="">Selecione primeiro uma data</option>
                    </select>
                </div>

                <input type="hidden" name="end_time" id="ptEndTime">

                <div id="ptLoading" class="loading-spinner" style="display:none;">A verificar disponibilidade...</div>
                <div id="ptError" class="error-message" style="display:none;"></div>
                <div id="ptSuccess" class="success-message" style="display:none;"></div>

                <div class="form-actions">
                    <button type="submit" class="btn-enroll" id="ptSubmitBtn" disabled>Confirmar Marcação</button>
                    <button type="button" class="btn-cancel" id="ptCancelBtn">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

    <script src="../../../js/app.js"></script>
    <script>
        const ptModal = document.getElementById('ptModal');
        const ptModalClose = document.getElementById('ptModalClose');
        const ptCancelBtn = document.getElementById('ptCancelBtn');
        const ptTrainerName = document.getElementById('ptTrainerName');
        const ptTrainerId = document.getElementById('ptTrainerId');
        const ptDate = document.getElementById('ptDate');
        const ptDuration = document.getElementById('ptDuration');
        const ptSlot = document.getElementById('ptSlot');
        const ptEndTime = document.getElementById('ptEndTime');
        const ptSlotsGroup = document.getElementById('ptSlotsGroup');
        const ptLoading = document.getElementById('ptLoading');
        const ptError = document.getElementById('ptError');
        const ptSuccess = document.getElementById('ptSuccess');
        const ptSubmitBtn = document.getElementById('ptSubmitBtn');

        document.querySelectorAll('.book-pt-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                ptTrainerId.value = this.dataset.trainerId;
                ptTrainerName.textContent = this.dataset.trainerName;
                ptSlot.innerHTML = '<option value="">Selecione primeiro uma data</option>';
                ptSlotsGroup.style.display = 'none';
                ptSubmitBtn.disabled = true;
                ptError.style.display = 'none';
                ptSuccess.style.display = 'none';
                ptDate.value = '';
                ptModal.style.display = 'flex';
            });
        });

        function closePtModal() {
            ptModal.style.display = 'none';
        }

        ptModalClose.addEventListener('click', closePtModal);
        ptCancelBtn.addEventListener('click', closePtModal);

        let ptSlotsCache = [];

        ptDuration.addEventListener('change', populatePtSlots);

        ptDate.addEventListener('change', function() {
            const date = this.value;
            const trainerId = ptTrainerId.value;
            if (!date || !trainerId) return;

            ptLoading.style.display = 'block';
            ptError.style.display = 'none';
            ptSuccess.style.display = 'none';
            ptSubmitBtn.disabled = true;
            ptSlotsGroup.style.display = 'none';

            fetchAvailability(trainerId, date, function(data) {
                ptLoading.style.display = 'none';
                if (data.error) {
                    ptError.textContent = data.error;
                    ptError.style.display = 'block';
                    return;
                }
                ptSlotsCache = data.slots || [];
                if (ptSlotsCache.length === 0) {
                    ptSlot.innerHTML = '<option value="">Sem horários disponíveis</option>';
                    ptSlotsGroup.style.display = 'block';
                    return;
                }
                populatePtSlots();
                ptSlotsGroup.style.display = 'block';
            });
        });

        function populatePtSlots() {
            const duration = parseInt(ptDuration.value);
            ptSlot.innerHTML = '<option value="">Selecione um horário</option>';
            ptSlotsCache.forEach(function(slot) {
                const startMin = parseInt(slot.start.split(':')[0]) * 60 + parseInt(slot.start.split(':')[1]);
                const endMin = parseInt(slot.end.split(':')[0]) * 60 + parseInt(slot.end.split(':')[1]);
                if (endMin - startMin >= duration) {
                    const opt = document.createElement('option');
                    opt.value = slot.start;
                    opt.textContent = slot.start + ' - ' + slot.end;
                    ptSlot.appendChild(opt);
                }
            });
        }

        ptSlot.addEventListener('change', function() {
            if (this.value) {
                const duration = parseInt(ptDuration.value);
                const startParts = this.value.split(':');
                const startMin = parseInt(startParts[0]) * 60 + parseInt(startParts[1]);
                const endMin = startMin + duration;
                const endH = String(Math.floor(endMin / 60)).padStart(2, '0');
                const endM = String(endMin % 60).padStart(2, '0');
                ptEndTime.value = endH + ':' + endM;
                ptSubmitBtn.disabled = false;
            } else {
                ptSubmitBtn.disabled = true;
            }
        });

        document.getElementById('ptForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('trainer_id', ptTrainerId.value);
            formData.append('date', ptDate.value);
            formData.append('start_time', ptSlot.value);
            formData.append('end_time', ptEndTime.value);

            ptSubmitBtn.disabled = true;
            ptLoading.style.display = 'block';
            ptError.style.display = 'none';
            ptSuccess.style.display = 'none';

            fetch('../../ajax/book_personal_training.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                ptLoading.style.display = 'none';
                ptSubmitBtn.disabled = false;
                if (data.error) {
                    ptError.textContent = data.error;
                    ptError.style.display = 'block';
                } else {
                    ptSuccess.textContent = data.message;
                    ptSuccess.style.display = 'block';
                    setTimeout(function() {
                        closePtModal();
                        location.reload();
                    }, 1500);
                }
            })
            .catch(function() {
                ptLoading.style.display = 'none';
                ptSubmitBtn.disabled = false;
                ptError.textContent = 'Erro de comunicação com o servidor.';
                ptError.style.display = 'block';
            });
        });

        function fetchAvailability(trainerId, date, callback) {
            fetch('../../ajax/get_trainer_slots.php?trainer_id=' + encodeURIComponent(trainerId) + '&date=' + encodeURIComponent(date))
                .then(r => r.json())
                .then(callback)
                .catch(function() {
                    ptError.textContent = 'Erro ao verificar disponibilidade.';
                    ptError.style.display = 'block';
                    ptLoading.style.display = 'none';
                });
        }

        document.querySelectorAll('.btn-cancel-pt').forEach(function(btn) {
            btn.addEventListener('click', function() {
                if (!confirm('Tem a certeza que deseja cancelar esta sessão?')) return;

                var sessionId = this.dataset.sessionId;
                var formData = new FormData();
                formData.append('session_id', sessionId);

                this.disabled = true;
                this.textContent = 'A cancelar...';

                fetch('../../ajax/cancel_personal_training.php', {
                    method: 'POST',
                    body: formData
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.error) {
                        alert(data.error);
                        btn.disabled = false;
                        btn.textContent = 'Cancelar';
                    } else {
                        location.reload();
                    }
                })
                .catch(function() {
                    alert('Erro de comunicação com o servidor.');
                    btn.disabled = false;
                    btn.textContent = 'Cancelar';
                });
            });
        });
    </script>
</body>
</html>
