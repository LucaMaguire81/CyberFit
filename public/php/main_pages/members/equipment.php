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

$statusFilter = preg_replace("/[^a-zA-Z_]/", '', trim($_GET['status'] ?? ''));
$where = '';
$params = [];
if (!empty($statusFilter)) { $where = 'WHERE current_status = ?'; $params[] = $statusFilter; }

$equipment = $pdo->prepare("SELECT id, name, description, current_status FROM Equipment $where ORDER BY CASE current_status WHEN 'available' THEN 1 WHEN 'in_use' THEN 2 WHEN 'maintenance' THEN 3 WHEN 'out_of_order' THEN 4 END, name");
$equipment->execute($params);
$equipment = $equipment->fetchAll();

$statusLabels = ['available' => 'Disponível', 'in_use' => 'Em Uso', 'maintenance' => 'Manutenção', 'out_of_order' => 'Avariado'];

$myReservations = [];
if ($isMember) {
    $resStmt = $pdo->prepare("
        SELECT eul.id, eul.start_time, eul.end_time, eq.name as equipment_name
        FROM EquipmentUsageLog eul
        JOIN Equipment eq ON eul.equipment_id = eq.id
        WHERE eul.member_id = ? AND eul.end_time > datetime('now')
        ORDER BY eul.start_time ASC
    ");
    $resStmt->execute([$userId]);
    $myReservations = $resStmt->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberFit - Equipamentos</title>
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
                <h2>Equipamentos</h2>
                <p>Consulte a disponibilidade e reserve equipamentos para o seu treino.</p>
            </div>
        </section>

        <section class="section-block section-background-muted booking-section">
            <div class="content-wrapper">

                <?php if ($isMember && !empty($myReservations)): ?>
                <div style="margin-bottom:2rem;background:#fff;border:1px solid #d7dde3;border-radius:12px;padding:1.25rem;">
                    <h4 style="margin-bottom:0.75rem;">As Minhas Reservas</h4>
                    <ul style="list-style:none;padding:0;">
                    <?php foreach ($myReservations as $res):
                        $resStart = new DateTime($res['start_time']);
                        $resEnd = new DateTime($res['end_time']);
                    ?>
                        <li style="padding:0.6rem 0;border-bottom:1px solid #eef1f5;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
                            <span>
                                <strong><?= htmlspecialchars($res['equipment_name']) ?></strong>
                                &mdash; <?= $resStart->format('d/m/Y H\hi') ?> - <?= $resEnd->format('H\hi') ?>
                            </span>
                            <span class="status-badge status-confirmed">Reservado</span>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <form method="get" action="equipment.php" class="filter-bar">
                    <div class="filter-group">
                        <label for="status">Estado</label>
                        <select name="status" id="status">
                            <option value="">Todos</option>
                            <?php foreach ($statusLabels as $k => $v): ?>
                                <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit">Filtrar</button>
                        <a href="equipment.php" style="text-decoration:none;"><button type="button" class="secondary-action">Limpar</button></a>
                    </div>
                </form>

                <?php if (empty($equipment)): ?>
                    <div class="comparison-panel" style="text-align:center;padding:2rem;"><p>Nenhum equipamento encontrado.</p></div>
                <?php else: ?>
                    <div class="equipment-grid">
                    <?php foreach ($equipment as $eq): ?>
                        <article class="equipment-item">
                            <h5><?= htmlspecialchars($eq['name']) ?></h5>
                            <p><?= htmlspecialchars($eq['description']) ?></p>
                            <span class="status-badge status-<?= htmlspecialchars($eq['current_status'], ENT_QUOTES) ?>"><?= $statusLabels[$eq['current_status']] ?></span>
                            <?php if ($isMember && $planTierId !== 1 && $eq['current_status'] === 'available'): ?>
                                <div style="margin-top:0.6rem;">
                                    <button type="button" class="btn-small btn-enroll reserve-eq-btn" data-equipment-id="<?= $eq['id'] ?>" data-equipment-name="<?= htmlspecialchars($eq['name']) ?>">Reservar</button>
                                </div>
                            <?php elseif ($isMember && $planTierId === 1 && $eq['current_status'] === 'available'): ?>
                                <div style="margin-top:0.6rem;">
                                    <span style="font-size:0.82rem;color:#888;font-style:italic;">O seu plano não permite reservar equipamentos.</span>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <div id="eqModal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <button type="button" class="modal-close" id="eqModalClose">&times;</button>
            <h4>Reservar <span id="eqName"></span></h4>
            <form id="eqForm">
                <input type="hidden" name="equipment_id" id="eqId">

                <div class="form-group">
                    <label for="eqDate">Data</label>
                    <input type="date" name="date" id="eqDate" required min="<?= date('Y-m-d') ?>">
                </div>

                <div class="form-group">
                    <label>Duração</label>
                    <select id="eqDuration">
                        <option value="60">60 minutos</option>
                        <option value="30">30 minutos</option>
                    </select>
                </div>

                <div class="form-group" id="eqSlotsGroup" style="display:none;">
                    <label for="eqSlot">Horário Disponível</label>
                    <select name="start_time" id="eqSlot" required>
                        <option value="">Selecione primeiro uma data</option>
                    </select>
                </div>

                <input type="hidden" name="end_time" id="eqEndTime">

                <div id="eqLoading" class="loading-spinner" style="display:none;">A verificar disponibilidade...</div>
                <div id="eqError" class="error-message" style="display:none;"></div>
                <div id="eqSuccess" class="success-message" style="display:none;"></div>

                <div class="form-actions">
                    <button type="submit" class="btn-enroll" id="eqSubmitBtn" disabled>Confirmar Reserva</button>
                    <button type="button" class="btn-cancel" id="eqCancelBtn">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

    <script src="../../../js/app.js"></script>
    <script>
        const eqModal = document.getElementById('eqModal');
        const eqModalClose = document.getElementById('eqModalClose');
        const eqCancelBtn = document.getElementById('eqCancelBtn');
        const eqName = document.getElementById('eqName');
        const eqId = document.getElementById('eqId');
        const eqDate = document.getElementById('eqDate');
        const eqDuration = document.getElementById('eqDuration');
        const eqSlot = document.getElementById('eqSlot');
        const eqEndTime = document.getElementById('eqEndTime');
        const eqSlotsGroup = document.getElementById('eqSlotsGroup');
        const eqLoading = document.getElementById('eqLoading');
        const eqError = document.getElementById('eqError');
        const eqSuccess = document.getElementById('eqSuccess');
        const eqSubmitBtn = document.getElementById('eqSubmitBtn');

        document.querySelectorAll('.reserve-eq-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                eqId.value = this.dataset.equipmentId;
                eqName.textContent = this.dataset.equipmentName;
                eqSlot.innerHTML = '<option value="">Selecione primeiro uma data</option>';
                eqSlotsGroup.style.display = 'none';
                eqSubmitBtn.disabled = true;
                eqError.style.display = 'none';
                eqSuccess.style.display = 'none';
                eqDate.value = '';
                eqModal.style.display = 'flex';
            });
        });

        function closeEqModal() {
            eqModal.style.display = 'none';
        }

        eqModalClose.addEventListener('click', closeEqModal);
        eqCancelBtn.addEventListener('click', closeEqModal);

        let eqSlotsCache = [];

        eqDuration.addEventListener('change', populateEqSlots);

        eqDate.addEventListener('change', function() {
            const date = this.value;
            const equipId = eqId.value;
            if (!date || !equipId) return;

            eqLoading.style.display = 'block';
            eqError.style.display = 'none';
            eqSuccess.style.display = 'none';
            eqSubmitBtn.disabled = true;
            eqSlotsGroup.style.display = 'none';

            fetch('../../ajax/get_equipment_slots.php?equipment_id=' + encodeURIComponent(equipId) + '&date=' + encodeURIComponent(date))
                .then(r => r.json())
                .then(data => {
                    eqLoading.style.display = 'none';
                    if (data.error) {
                        eqError.textContent = data.error;
                        eqError.style.display = 'block';
                        return;
                    }
                    eqSlotsCache = data.slots || [];
                    if (eqSlotsCache.length === 0) {
                        eqSlot.innerHTML = '<option value="">Sem horários disponíveis</option>';
                        eqSlotsGroup.style.display = 'block';
                        return;
                    }
                    populateEqSlots();
                    eqSlotsGroup.style.display = 'block';
                })
                .catch(function() {
                    eqLoading.style.display = 'none';
                    eqError.textContent = 'Erro ao verificar disponibilidade.';
                    eqError.style.display = 'block';
                });
        });

        function populateEqSlots() {
            const duration = parseInt(eqDuration.value);
            eqSlot.innerHTML = '<option value="">Selecione um horário</option>';
            eqSlotsCache.forEach(function(slot) {
                const startMin = parseInt(slot.start.split(':')[0]) * 60 + parseInt(slot.start.split(':')[1]);
                const endMin = parseInt(slot.end.split(':')[0]) * 60 + parseInt(slot.end.split(':')[1]);
                if (endMin - startMin >= duration) {
                    const opt = document.createElement('option');
                    opt.value = slot.start;
                    opt.textContent = slot.start + ' - ' + slot.end;
                    eqSlot.appendChild(opt);
                }
            });
        }

        eqSlot.addEventListener('change', function() {
            if (this.value) {
                const duration = parseInt(eqDuration.value);
                const startParts = this.value.split(':');
                const startMin = parseInt(startParts[0]) * 60 + parseInt(startParts[1]);
                const endMin = startMin + duration;
                const endH = String(Math.floor(endMin / 60)).padStart(2, '0');
                const endM = String(endMin % 60).padStart(2, '0');
                eqEndTime.value = endH + ':' + endM;
                eqSubmitBtn.disabled = false;
            } else {
                eqSubmitBtn.disabled = true;
            }
        });

        document.getElementById('eqForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('equipment_id', eqId.value);
            formData.append('date', eqDate.value);
            formData.append('start_time', eqSlot.value);
            formData.append('end_time', eqEndTime.value);

            eqSubmitBtn.disabled = true;
            eqLoading.style.display = 'block';
            eqError.style.display = 'none';
            eqSuccess.style.display = 'none';

            fetch('../../ajax/reserve_equipment.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                eqLoading.style.display = 'none';
                eqSubmitBtn.disabled = false;
                if (data.error) {
                    eqError.textContent = data.error;
                    eqError.style.display = 'block';
                } else {
                    eqSuccess.textContent = data.message;
                    eqSuccess.style.display = 'block';
                    setTimeout(function() {
                        closeEqModal();
                        location.reload();
                    }, 1500);
                }
            })
            .catch(function() {
                eqLoading.style.display = 'none';
                eqSubmitBtn.disabled = false;
                eqError.textContent = 'Erro de comunicação com o servidor.';
                eqError.style.display = 'block';
            });
        });
    </script>
</body>
</html>
