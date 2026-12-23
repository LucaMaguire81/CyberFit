<?php
require_once __DIR__ . '/../../../../database/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../all_users/login.php');
    exit();
}

$success = $_SESSION['equipment_success'] ?? '';
$error = $_SESSION['equipment_error'] ?? '';
unset($_SESSION['equipment_success'], $_SESSION['equipment_error']);

$statusLabels = ['available' => 'Disponível', 'in_use' => 'Em Uso', 'maintenance' => 'Manutenção', 'out_of_order' => 'Avariado'];

$statusFilter = preg_replace("/[^a-zA-Z_]/", '', trim($_GET['status'] ?? ''));
$where = '';
$params = [];
if (!empty($statusFilter)) { $where = 'WHERE current_status = ?'; $params[] = $statusFilter; }

$equipment = $pdo->prepare("SELECT e.*,
           (SELECT COUNT(*) FROM EquipmentUsageLog WHERE equipment_id = e.id) as usage_count
    FROM Equipment e
    $where
    ORDER BY CASE e.current_status WHEN 'available' THEN 1 WHEN 'in_use' THEN 2 WHEN 'maintenance' THEN 3 WHEN 'out_of_order' THEN 4 END, e.name
");
$equipment->execute($params);
$equipment = $equipment->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <title>CyberFit - Gerir Equipamentos</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
                <h2>Gerir Equipamentos</h2>
                <p>Adicione, edite e remova equipamentos do ginásio.</p>
            </div>
        </section>

        <section class="section-block section-background-muted booking-section">
            <div class="content-wrapper">

                <?php if ($success): ?><div class="success-message"><?= htmlspecialchars($success) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="error-message"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <div id="ajaxFeedback" class="feedback"></div>

                <div class="admin-toolbar">
                    <a href="admin_dashboard.php" class="back-link">← Voltar ao Dashboard</a>
                    <button type="button" class="action-btn-add" onclick="openAddModal()">+ Novo Equipamento</button>
                </div>

                <form method="get" action="admin_equipment.php" class="filter-bar">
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
                        <a href="admin_equipment.php" style="text-decoration:none;"><button type="button" class="secondary-action">Limpar</button></a>
                    </div>
                </form>

                <?php if (empty($equipment)): ?>
                    <div class="comparison-panel" style="text-align:center;padding:2rem;"><p>Nenhum equipamento encontrado.</p></div>
                <?php else: ?>
                    <div class="equipment-grid">
                    <?php foreach ($equipment as $eq): ?>
                        <article class="equipment-item">
                            <h5><?= htmlspecialchars($eq['name']) ?></h5>
                            <p><?= htmlspecialchars($eq['description'] ?? '') ?></p>
                            <div>
                                <span class="status-badge status-<?= htmlspecialchars($eq['current_status'], ENT_QUOTES) ?>"><?= $statusLabels[$eq['current_status']] ?></span>
                                <span class="usage-count">| <?= $eq['usage_count'] ?> utilizações</span>
                            </div>
                            <div class="equipment-actions">
                                <button type="button" class="action-btn action-btn-edit"
                                    onclick="openEditModal(<?= $eq['id'] ?>, '<?= htmlspecialchars(addslashes($eq['name']), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($eq['description'] ?? ''), ENT_QUOTES) ?>', '<?= $eq['current_status'] ?>')">Editar</button>
                                <button type="button" class="action-btn action-btn-delete" onclick="handleDelete(<?= $eq['id'] ?>)">Remover</button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <div id="addModal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            <h4>Novo Equipamento</h4>
            <form id="addForm">
                <div class="form-group">
                    <label for="addName">Nome</label>
                    <input type="text" name="name" id="addName" required>
                </div>
                <div class="form-group">
                    <label for="addDesc">Descrição</label>
                    <textarea name="description" id="addDesc" rows="2" style="resize:vertical;"></textarea>
                </div>
                <div class="form-group">
                    <label for="addStatus">Estado</label>
                    <select name="status" id="addStatus">
                        <?php foreach ($statusLabels as $k => $v): ?>
                            <option value="<?= $k ?>" <?= $k === 'available' ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-enroll">Adicionar</button>
                    <button type="button" class="btn-cancel" onclick="closeModal('addModal')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="editModal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <button type="button" class="modal-close" onclick="closeModal('editModal')">&times;</button>
            <h4>Editar Equipamento</h4>
            <form id="editForm">
                <div class="form-group">
                    <label for="editName">Nome</label>
                    <input type="text" name="name" id="editName" required>
                </div>
                <div class="form-group">
                    <label for="editDesc">Descrição</label>
                    <textarea name="description" id="editDesc" rows="2" style="resize:vertical;"></textarea>
                </div>
                <div class="form-group">
                    <label for="editStatus">Estado</label>
                    <select name="status" id="editStatus">
                        <?php foreach ($statusLabels as $k => $v): ?>
                            <option value="<?= $k ?>"><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-enroll">Guardar Alterações</button>
                    <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

    <script src="../../../js/app.js"></script>
    <script>
        const csrfToken = <?= json_encode($_SESSION['csrf']) ?>;
        const ajaxFeedback = document.getElementById('ajaxFeedback');

        function showFeedback(message, isError) {
            ajaxFeedback.textContent = message;
            ajaxFeedback.className = 'feedback ' + (isError ? 'error' : 'success');
            ajaxFeedback.style.display = 'block';
            setTimeout(() => { ajaxFeedback.style.display = 'none'; }, 4000);
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function openAddModal() {
            document.getElementById('addForm').reset();
            document.getElementById('addModal').style.display = 'flex';
        }

        function openEditModal(id, name, description, status) {
            document.getElementById('editForm').dataset.id = id;
            document.getElementById('editName').value = name;
            document.getElementById('editDesc').value = description;
            document.getElementById('editStatus').value = status;
            document.getElementById('editModal').style.display = 'flex';
        }

        async function submitEquipment(form, action) {
            const fd = new FormData(form);
            fd.append('action', action);
            fd.append('csrf', csrfToken);
            if (action === 'edit') fd.append('id', form.dataset.id);

            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;

            try {
                const res = await fetch('../../ajax/admin_equipment.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (!res.ok || data.error) {
                    showFeedback(data.error || 'Erro inesperado.', true);
                } else {
                    showFeedback(data.message, false);
                    location.reload();
                }
            } catch (e) {
                showFeedback('Erro de comunicação com o servidor.', true);
            } finally {
                submitBtn.disabled = false;
            }
        }

        document.getElementById('addForm').addEventListener('submit', function(e) {
            e.preventDefault();
            submitEquipment(this, 'create');
        });

        document.getElementById('editForm').addEventListener('submit', function(e) {
            e.preventDefault();
            submitEquipment(this, 'edit');
        });

        async function handleDelete(id) {
            if (!confirm('Tem a certeza que pretende remover este equipamento?')) return;
            try {
                const res = await fetch('../../ajax/admin_equipment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ csrf: csrfToken, action: 'delete', id: id })
                });
                const data = await res.json();
                if (!res.ok || data.error) {
                    showFeedback(data.error || 'Erro inesperado.', true);
                } else {
                    showFeedback(data.message, false);
                    location.reload();
                }
            } catch (e) {
                showFeedback('Erro de comunicação com o servidor.', true);
            }
        }
    </script>

</body>
</html>
