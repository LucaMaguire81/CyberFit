<?php
require_once __DIR__ . '/../../../../database/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../all_users/login.php');
    exit();
}

$success = $_SESSION['catalog_success'] ?? '';
$error = $_SESSION['catalog_error'] ?? '';
unset($_SESSION['catalog_success'], $_SESSION['catalog_error']);

$catalog = $pdo->query("
    SELECT cc.*,
           (SELECT COUNT(*) FROM ClassSession WHERE class_catalog_id = cc.id) as session_count
    FROM ClassCatalog cc
    ORDER BY cc.type, cc.title
")->fetchAll();

$types = $pdo->query("SELECT DISTINCT type FROM ClassCatalog ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <title>CyberFit - Gerir Aulas</title>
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
                <h2>Gerir Catálogo de Aulas</h2>
                <p>Adicione, edite e remova aulas do catálogo.</p>
            </div>
        </section>

        <section class="section-block section-background-muted booking-section">
            <div class="content-wrapper">

                <?php if ($success): ?><div class="success-message"><?= htmlspecialchars($success) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="error-message"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <div id="ajaxFeedback" class="feedback"></div>

                <div class="admin-toolbar">
                    <a href="admin_dashboard.php" class="back-link">← Voltar ao Dashboard</a>
                    <button type="button" class="action-btn-add" onclick="openAddModal()">+ Nova Aula</button>
                </div>

                <?php if (empty($catalog)): ?>
                    <p style="text-align:center;color:#888;padding:2rem;">Nenhuma aula no catálogo.</p>
                <?php else: ?>
                    <table class="catalog-table" id="catalogTable">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Tipo</th>
                                <th>Descrição</th>
                                <th>Sessões</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($catalog as $entry): ?>
                            <tr data-id="<?= $entry['id'] ?>">
                                <td class="cell-title" data-label="Título"><strong><?= htmlspecialchars($entry['title']) ?></strong></td>
                                <td class="cell-type" data-label="Tipo"><span class="status-badge status-available"><?= htmlspecialchars($entry['type']) ?></span></td>
                                <td class="cell-desc" data-label="Descrição"><?= htmlspecialchars($entry['description'] ?? '') ?></td>
                                <td data-label="Sessões"><span class="session-count"><?= $entry['session_count'] ?></span></td>
                                <td data-label="Ações">
                                    <button type="button" class="action-btn action-btn-edit"
                                        onclick="openEditModal(<?= $entry['id'] ?>, '<?= htmlspecialchars(addslashes($entry['title']), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($entry['description'] ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($entry['type']), ENT_QUOTES) ?>')">Editar</button>
                                    <?php if ((int)$entry['session_count'] === 0): ?>
                                    <button type="button" class="action-btn action-btn-delete" onclick="handleDelete(<?= $entry['id'] ?>)">Remover</button>
                                    <?php else: ?>
                                    <button type="button" class="action-btn action-btn-delete" disabled title="Elimine primeiro as sessões associadas" style="opacity:0.5;cursor:not-allowed;">Remover</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

            </div>
        </section>
    </main>

    <div id="addModal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            <h4>Nova Aula</h4>
            <form id="addForm">
                <div class="form-group">
                    <label for="addTitle">Título</label>
                    <input type="text" name="title" id="addTitle" required>
                </div>
                <div class="form-group">
                    <label for="addType">Tipo</label>
                    <select name="type" id="addType" required>
                        <option value="">Selecionar...</option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                        <?php endforeach; ?>
                        <option value="Outro">Outro</option>
                    </select>
                    <input type="text" name="type_custom" id="addTypeCustom" placeholder="Ou insere um tipo novo..." style="margin-top:0.5rem;display:none;">
                </div>
                <div class="form-group">
                    <label for="addDescription">Descrição</label>
                    <textarea name="description" id="addDescription" rows="3" style="resize:vertical;"></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-enroll">Criar Aula</button>
                    <button type="button" class="btn-cancel" onclick="closeModal('addModal')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="editModal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <button type="button" class="modal-close" onclick="closeModal('editModal')">&times;</button>
            <h4>Editar Aula</h4>
            <form id="editForm">
                <div class="form-group">
                    <label for="editTitle">Título</label>
                    <input type="text" name="title" id="editTitle" required>
                </div>
                <div class="form-group">
                    <label for="editType">Tipo</label>
                    <select name="type" id="editType">
                        <?php foreach ($types as $t): ?>
                            <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                        <?php endforeach; ?>
                        <option value="Outro">Outro</option>
                    </select>
                    <input type="text" name="type_custom" id="editTypeCustom" placeholder="Ou insere um tipo novo..." style="margin-top:0.5rem;display:none;">
                </div>
                <div class="form-group">
                    <label for="editDescription">Descrição</label>
                    <textarea name="description" id="editDescription" rows="3" style="resize:vertical;"></textarea>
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
            document.getElementById('addTypeCustom').style.display = 'none';
            document.getElementById('addModal').style.display = 'flex';
        }

        document.getElementById('addType').addEventListener('change', function() {
            document.getElementById('addTypeCustom').style.display = this.value === 'Outro' ? 'block' : 'none';
        });
        document.getElementById('editType').addEventListener('change', function() {
            document.getElementById('editTypeCustom').style.display = this.value === 'Outro' ? 'block' : 'none';
        });

        function openEditModal(id, title, description, type) {
            document.getElementById('editForm').dataset.id = id;
            document.getElementById('editTitle').value = title;
            document.getElementById('editType').value = type;
            document.getElementById('editDescription').value = description;
            document.getElementById('editTypeCustom').style.display = 'none';
            document.getElementById('editModal').style.display = 'flex';
        }

        async function submitCatalog(form, action) {
            const fd = new FormData(form);
            fd.append('action', action);
            fd.append('csrf', csrfToken);
            if (action === 'edit') fd.append('id', form.dataset.id);

            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;

            try {
                const res = await fetch('../../ajax/admin_catalog.php', { method: 'POST', body: fd });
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
            submitCatalog(this, 'create');
        });

        document.getElementById('editForm').addEventListener('submit', function(e) {
            e.preventDefault();
            submitCatalog(this, 'edit');
        });

        async function handleDelete(id) {
            if (!confirm('Tem a certeza que pretende remover esta aula do catálogo?')) return;
            try {
                const res = await fetch('../../ajax/admin_catalog.php', {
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
