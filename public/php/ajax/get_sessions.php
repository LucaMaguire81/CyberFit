<?php
/**
 * Ficheiro AJAX para obter sessões de aula com filtros e paginação.
 *
 * Este endpoint devolve um JSON contendo o HTML das sessões de aula
 * e metadados de paginação para exibição dinâmica no frontend.
 * Suporta filtros por tipo, treinador, dia e hora.
 */

// Inclui as configurações da base de dados e iniciar a sessão
require_once __DIR__ . '/../../../database/config.php';

// Define o tipo de resposta como JSON
header('Content-Type: application/json');

try {
    // Obtém o ID do utilizador a partir da sessão (null se não estiver autenticado)
    $userId = $_SESSION['user_id'] ?? null;

    // Verifica se o utilizador é membro (necessário para inscrições e favoritos)
    $memberStmt = $pdo->prepare('SELECT user_id FROM Member WHERE user_id = ?');
    $isMember = $userId ? (bool)$memberStmt->execute([$userId]) && $memberStmt->fetch() : false;

    // Paginação: valida o número da página e calcula o offset
    $page = isset($_GET['page']) && ctype_digit($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = 20;
    $offset = ($page - 1) * $perPage;

    // Parâmetros de filtro: sanitiza e valida cada critério de pesquisa
    $selectedType = preg_replace("/[^a-zA-ZÀ-ÿ\s]/", '', trim($_GET['type'] ?? ''));
    $selectedTrainer = isset($_GET['trainer_id']) && ctype_digit($_GET['trainer_id']) ? (int)$_GET['trainer_id'] : '';
    $selectedDay = preg_replace("/[^0-9\-]/", '', trim($_GET['day'] ?? ''));
    $selectedTime = preg_replace("/[^0-9:]/", '', trim($_GET['time'] ?? ''));

    // Constrói a cláusula WHERE dinamicamente com base nos filtros fornecidos
    $conditions = ["cs.start_datetime > datetime('now')"];
    $params = [];
    if (!empty($selectedType)) { $conditions[] = "cc.type = ?"; $params[] = $selectedType; }
    if (!empty($selectedTrainer)) { $conditions[] = "cs.trainer_id = ?"; $params[] = $selectedTrainer; }
    if (!empty($selectedDay)) { $conditions[] = "date(cs.start_datetime) = ?"; $params[] = $selectedDay; }
    if (!empty($selectedTime)) { $conditions[] = "time(cs.start_datetime) >= ?"; $params[] = $selectedTime; }

    // Junta todas as condições com AND
    $whereClause = implode(' AND ', $conditions);

    // Conta o total de sessões que correspondem aos filtros (para paginação)
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM ClassSession cs JOIN ClassCatalog cc ON cs.class_catalog_id = cc.id JOIN User u ON cs.trainer_id = u.id WHERE $whereClause");
    $countStmt->execute($params);
    $totalCount = (int)$countStmt->fetchColumn();

    // Obtém as sessões de aula com os detalhes do catálogo, treinador e contagem de inscritos
    $stmt = $pdo->prepare("SELECT cs.id, cs.class_catalog_id, cs.start_datetime, cs.end_datetime, cs.max_capacity, cc.title, cc.type, cc.description, u.id as trainer_id, u.first_name, u.last_name, (SELECT COUNT(*) FROM ClassEnrollment ce2 WHERE ce2.class_session_id = cs.id AND ce2.status = 'confirmed') as enrolled_count FROM ClassSession cs JOIN ClassCatalog cc ON cs.class_catalog_id = cc.id JOIN User u ON cs.trainer_id = u.id WHERE $whereClause ORDER BY cs.start_datetime ASC LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    $sessions = $stmt->fetchAll();

    // Arrays para controlar o estado do utilizador em relação às sessões
    $enrolledIds = [];     // Sessões em que o utilizador está inscrito
    $waitlistedIds = [];   // Sessões em que o utilizador está em lista de espera
    $favouriteCatalogIds = []; // Catálogos favoritos do utilizador

    // Só consulta o estado do utilizador se for membro autenticado
    if ($isMember && $userId) {
        // Obtém os IDs das sessões com inscrição confirmada
        $eStmt = $pdo->prepare("SELECT class_session_id FROM ClassEnrollment WHERE member_id = ? AND status = 'confirmed'");
        $eStmt->execute([$userId]);
        $enrolledIds = $eStmt->fetchAll(PDO::FETCH_COLUMN);

        // Obtém os IDs das sessões em lista de espera
        $wStmt = $pdo->prepare("SELECT class_session_id FROM ClassWaitlist WHERE member_id = ?");
        $wStmt->execute([$userId]);
        $waitlistedIds = $wStmt->fetchAll(PDO::FETCH_COLUMN);

        // Obtém os IDs dos catálogos marcados como favoritos
        $fStmt = $pdo->prepare("SELECT class_catalog_id FROM MemberFavourite WHERE member_id = ?");
        $fStmt->execute([$userId]);
        $favouriteCatalogIds = array_map('intval', $fStmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // Gera o HTML para cada sessão de aula
    $html = '';
    foreach ($sessions as $session) {
        // Calcula vagas disponíveis e estado do utilizador para esta sessão
        $spotsLeft = $session['max_capacity'] - $session['enrolled_count'];
        $isEnrolled = in_array($session['id'], $enrolledIds);
        $isWaitlisted = in_array($session['id'], $waitlistedIds);
        $isFavourite = in_array((int)$session['class_catalog_id'], $favouriteCatalogIds, true);
        $isFull = $spotsLeft <= 0;
        $start = new DateTime($session['start_datetime']);
        $end = new DateTime($session['end_datetime']);

        // Botão de favorito: só visível para membros autenticados
        $favouriteBtn = '';
        if ($isMember) {
            $favouriteBtn = '<button type="button" class="favourite-toggle ' . ($isFavourite ? 'is-active' : '') . '" data-class-catalog-id="' . htmlspecialchars($session['class_catalog_id'], ENT_QUOTES) . '" data-title="' . htmlspecialchars($session['title'], ENT_QUOTES) . '" data-type="' . htmlspecialchars($session['type'], ENT_QUOTES) . '" data-description="' . htmlspecialchars($session['description'], ENT_QUOTES) . '" data-next-start="' . htmlspecialchars($start->format('d/m/Y H\hi'), ENT_QUOTES) . '" aria-pressed="' . ($isFavourite ? 'true' : 'false') . '" aria-label="' . ($isFavourite ? 'Remover dos favoritos' : 'Adicionar aos favoritos') . '" title="' . ($isFavourite ? 'Remover dos favoritos' : 'Adicionar aos favoritos') . '">' . ($isFavourite ? '♥' : '♡') . '</button>';
        }

        // Botões de ação: inscrever, cancelar, lista de espera ou login
        $actionsHtml = '';
        if ($isEnrolled) {
            // Utilizador já inscrito: mostra estado e botão de cancelar
            $actionsHtml = '<span class="status-badge status-confirmed">Inscrito</span><button type="button" class="btn-small btn-cancel enroll-action-btn" data-action="cancel">Cancelar</button>';
        } elseif ($isWaitlisted) {
            // Utilizador em lista de espera
            $actionsHtml = '<span class="status-badge status-confirmed" style="background:#f39c12;">Em Espera</span>';
        } elseif ($isMember && !$isFull) {
            // Membro com vagas disponíveis: botão de inscrição
            $actionsHtml = '<button type="button" class="btn-small btn-enroll enroll-action-btn" data-action="enroll">Inscrever-me</button>';
        } elseif ($isMember && $isFull) {
            // Membro mas sessão lotada: opção de juntar à lista de espera
            $actionsHtml = '<button type="button" class="btn-small btn-enroll enroll-action-btn" style="background:#f39c12;" data-action="enroll">Juntar à Espera</button>';
        } else {
            // Utilizador não autenticado: redireciona para login
            $actionsHtml = '<a href="../all_users/login.php" class="btn-small btn-review">Login para inscrever</a>';
        }

        // Constrói o cartão HTML da sessão de aula
        $html .= '<li>';
        $html .= '<article class="session-card">';
        $html .= '<div class="session-details">';
        $html .= '<div class="session-title-row">';
        $html .= '<h5>' . htmlspecialchars($session['title']) . '</h5>';
        $html .= $favouriteBtn;
        $html .= '</div>';
        $html .= '<p>' . htmlspecialchars($session['description']) . '</p>';
        $html .= '<div class="session-meta">';
        $html .= '<span><span class="label">Tipo:</span> ' . htmlspecialchars($session['type']) . '</span>';
        $html .= '<span><span class="label">Treinador:</span> <a href="trainers.php?id=' . htmlspecialchars($session['trainer_id'], ENT_QUOTES) . '">' . htmlspecialchars($session['first_name'] . ' ' . $session['last_name']) . '</a></span>';
        $html .= '<span><span class="label">Data:</span> ' . $start->format('d/m/Y') . '</span>';
        $html .= '<span><span class="label">Hora:</span> ' . $start->format('H\hi') . ' - ' . $end->format('H\hi') . '</span>';
        $html .= '<span><span class="label">Vagas:</span> ' . ($spotsLeft > 0 ? htmlspecialchars($spotsLeft, ENT_QUOTES) . ' disponíveis' : 'Lotado') . '</span>';
        $html .= '</div>';
        $html .= '<div class="session-actions" data-session-id="' . htmlspecialchars($session['id'], ENT_QUOTES) . '">';
        $html .= $actionsHtml;
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</article>';
        $html .= '</li>';
    }

    // Verifica se existem mais páginas disponíveis
    $hasMore = ($offset + count($sessions)) < $totalCount;

    // Devolve a resposta JSON com o HTML gerado e metadados de paginação
    echo json_encode([
        'success' => true,
        'html' => $html,
        'hasMore' => $hasMore,
        'page' => $page,
        'totalCount' => $totalCount
    ]);
} catch (Exception $e) {
    // Em caso de erro, devolve código 500 e mensagem de erro
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
