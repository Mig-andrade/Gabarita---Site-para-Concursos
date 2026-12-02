<?php
session_start();
require_once 'conexao.php';
function obterXpPorDificuldade($dificuldade)
{
    switch (mb_strtolower(trim($dificuldade), 'UTF-8')) {
        case 'fácil':
        case 'facil':
            return 100;
        case 'difícil':
        case 'dificil':
            return 250;
        case 'média':
        case 'media':
        default:
            return 150;
    }
}

function calcularNivel($xp_total)
{
    $xp_por_nivel = 500;
    $nivel = floor($xp_total / $xp_por_nivel) + 1;
    $xp_atual_no_nivel = $xp_total % $xp_por_nivel;

    return [
        'nivel' => $nivel,
        'xp_atual' => $xp_atual_no_nivel,
        'xp_proximo' => $xp_por_nivel
    ];
}

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$resposta_id = null;
$alt_selecionada = null;
$resultado = null;
$gabarito = null; // Adicione esta linha

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resposta_id = $_POST['questao_id'] ?? null;
    $alt_selecionada = $_POST['alternativa'] ?? null;
}

$xp_ganho_agora = 0;

if ($resposta_id !== null && in_array($alt_selecionada, ['A', 'B', 'C', 'D'])) {
    $stmt = $pdo->prepare(
        "SELECT alt_correta, dificuldade FROM tb_questoes WHERE id = :id"
    );
    $stmt->execute([':id' => $resposta_id]);
    $questao_resp = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($questao_resp) {
        $gabarito = strtoupper(trim($questao_resp['alt_correta']));
        $resultado = ($alt_selecionada === $gabarito);

        if ($resultado) {
            $stmt_check = $pdo->prepare("SELECT acertou FROM tb_respostas_usuarios WHERE usuario_id = :uid AND questao_id = :qid");
            $stmt_check->execute([':uid' => $_SESSION['usuario_id'], ':qid' => $resposta_id]);
            $historico = $stmt_check->fetch(PDO::FETCH_ASSOC);

            if (!$historico || $historico['acertou'] == 0) {
                $xp_recompensa = obterXpPorDificuldade($questao_resp['dificuldade']);

                $stmt_save = $pdo->prepare("
                    INSERT INTO tb_respostas_usuarios (usuario_id, questao_id, acertou)
                    VALUES (:uid, :qid, 1)
                    ON DUPLICATE KEY UPDATE acertou = 1, data_resposta = NOW()
                ");
                $stmt_save->execute([':uid' => $_SESSION['usuario_id'], ':qid' => $resposta_id]);

                $stmt_xp = $pdo->prepare("UPDATE tb_usuarios SET xp = xp + :xp WHERE id = :uid");
                $stmt_xp->execute([':xp' => $xp_recompensa, ':uid' => $_SESSION['usuario_id']]);

                $xp_ganho_agora = $xp_recompensa;
            }
        } else {
            $stmt_err = $pdo->prepare("
                INSERT IGNORE INTO tb_respostas_usuarios (usuario_id, questao_id, acertou)
                VALUES (:uid, :qid, 0)
            ");
            $stmt_err->execute([':uid' => $_SESSION['usuario_id'], ':qid' => $resposta_id]);
        }
    }
}

// Busca o XP atualizado na tb_usuarios
$stmt_user = $pdo->prepare("SELECT xp FROM tb_usuarios WHERE id = :uid");
$stmt_user->execute([':uid' => $_SESSION['usuario_id']]);
$xp_usuario = (int) $stmt_user->fetchColumn();
$dados_nivel = calcularNivel($xp_usuario);


// Recebe os filtros
$busca = trim($_GET['busca'] ?? '');
$materia = $_GET['materia'] ?? 'Todos(as)';
$banca = $_GET['banca'] ?? 'Todos(as)';
$ano = $_GET['ano'] ?? 'Todos(as)';
$dificuldade = $_GET['dificuldade'] ?? 'Todos(as)';
$status_filtro = $_GET['status'] ?? 'Todos(as)';



// Verifica se alguma pesquisa foi realizada
$pesquisa_realizada = isset($_GET['Filtrar']) || !empty($busca);

$questoes = [];
$total_questoes = 0;
$total_paginas = 1;
$por_pagina = 10;
$pagina_atual = max(1, (int) ($_GET['pagina'] ?? 1));

if ($pesquisa_realizada) {

    $where = " WHERE 1=1";
    $params = [];

    if ($materia !== 'Todos(as)') {
        $where .= " AND materia = :materia";
        $params[':materia'] = $materia;
    }

    if ($banca !== 'Todos(as)') {
        $where .= " AND banca = :banca";
        $params[':banca'] = $banca;
    }

    if ($ano !== 'Todos(as)') {
        $where .= " AND ano = :ano";
        $params[':ano'] = $ano;
    }

    if ($dificuldade !== 'Todos(as)') {
        $where .= " AND dificuldade = :dificuldade";
        $params[':dificuldade'] = $dificuldade;
    }

    if (!empty($busca)) {
        $where .= " AND (enunciado LIKE :busca
                  OR alt_a LIKE :busca
                  OR alt_b LIKE :busca
                  OR alt_c LIKE :busca
                  OR alt_d LIKE :busca)";
        $params[':busca'] = "%" . $busca . "%";
    }

    if ($status_filtro === 'nao_respondidas') {
        if ($resposta_id !== null) {
            $where .= " AND (r.acertou IS NULL OR q.id = :resposta_id)";
            $params[':resposta_id'] = (int) $resposta_id;
        } else {
            $where .= " AND r.acertou IS NULL";
        }
    } elseif ($status_filtro === 'acertadas') {
        $where .= " AND r.acertou = 1";
    } elseif ($status_filtro === 'erradas') {
        if ($resposta_id !== null) {
            $where .= " AND (r.acertou = 0 OR q.id = :resposta_id)";
            $params[':resposta_id'] = (int) $resposta_id;
        } else {
            $where .= " AND r.acertou = 0";
        }
    }


    // 1. Conta o total de questões respeitando o JOIN com o histórico do usuário
    $sql_count = "SELECT COUNT(*) 
                  FROM tb_questoes q
                  LEFT JOIN tb_respostas_usuarios r 
                         ON r.questao_id = q.id AND r.usuario_id = :uid"
        . $where;

    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->bindValue(':uid', $_SESSION['usuario_id'], PDO::PARAM_INT);
    foreach ($params as $chave => $valor) {
        $stmt_count->bindValue($chave, $valor);
    }
    $stmt_count->execute();
    $total_questoes = (int) $stmt_count->fetchColumn();
    $total_paginas = max(1, (int) ceil($total_questoes / $por_pagina));

    if ($pagina_atual > $total_paginas) {
        $pagina_atual = $total_paginas;
    }

    $offset = ($pagina_atual - 1) * $por_pagina;

    // 2. Busca as 10 questões da página atual
    $sql = "SELECT q.*, r.acertou AS status_usuario 
            FROM tb_questoes q
            LEFT JOIN tb_respostas_usuarios r 
                   ON r.questao_id = q.id AND r.usuario_id = :uid"
        . $where .
        " ORDER BY q.ano DESC, q.id DESC LIMIT :limite OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':uid', $_SESSION['usuario_id'], PDO::PARAM_INT);
    foreach ($params as $chave => $valor) {
        $stmt->bindValue($chave, $valor);
    }
    $stmt->bindValue(':limite', $por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $questoes = $stmt->fetchAll(PDO::FETCH_ASSOC);


}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="icon" href="img/logo.png">
    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
        rel="stylesheet">

    <title>Gabarita</title>
</head>

<body>

    <div class="g-body-wrapper">

        <!-- NAVBAR -->
        <header class="g-navbar">

            <div class="g-logo-area">
                <img class="g-logo-image" src="img/logo-text.png">
            </div>

            <!-- BARRA DE PESQUISA -->
            <form method="GET" action="questoes.php">
                <input type="hidden" name="status" value="<?= htmlspecialchars($status_filtro, ENT_QUOTES, 'UTF-8') ?>">


                <div class="g-search-bar">

                    <input type="text" id="searchInput" name="busca"
                        placeholder="Pesquisar questões por palavra-chave... (pressione Enter)"
                        value="<?= htmlspecialchars($busca, ENT_QUOTES, 'UTF-8') ?>">

                </div>

                <!-- Preserva os filtros selecionados -->
                <input type="hidden" name="materia" value="<?= htmlspecialchars($materia, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="banca" value="<?= htmlspecialchars($banca, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="ano" value="<?= htmlspecialchars($ano, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="dificuldade"
                    value="<?= htmlspecialchars($dificuldade, ENT_QUOTES, 'UTF-8') ?>">

            </form>

            <div class="g-user-profile">

                <div class="g-level-badge">🔵 Nível
                    <?= $dados_nivel['nivel'] ?>
                </div>

                <div class="g-xp-container">
                    <span class="g-xp-text">
                        <?= number_format($dados_nivel['xp_atual'], 0, ',', '.') ?> /
                        <?= number_format($dados_nivel['xp_proximo'], 0, ',', '.') ?> XP
                    </span>
                </div>

                <div class="g-user-info">

                    <img src="img/account-icon.png" id="g-account-icon">

                    <span class="g-user-email">
                        <?= htmlspecialchars($_SESSION['usuario_email'], ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <a href="logout.php">
                        <span class="g-logout-icon">Sair</span>
                    </a>

                </div>

            </div>

        </header>


        <!-- LAYOUT PRINCIPAL -->
        <main class="g-main-layout">

            <!-- SIDEBAR / FILTROS -->
            <aside class="g-sidebar">

                <form method="GET" action="questoes.php">

                    <!-- Preserva a busca textual -->
                    <input type="hidden" name="busca" value="<?= htmlspecialchars($busca, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="g-sidebar-header">

                        <h3>Filtros de Questões</h3>

                        <a href="questoes.php" class="g-clear-filters">
                            Limpar tudo
                        </a>

                    </div>


                    <!-- MATÉRIA -->
                    <div class="g-filter-group">

                        <label>Matéria</label>

                        <select name="materia">

                            <option value="Todos(as)" <?= $materia === 'Todos(as)' ? 'selected' : '' ?>>
                                Todos(as)
                            </option>

                            <option value="Direito Constitucional" <?= $materia === 'Direito Constitucional' ? 'selected' : '' ?>>
                                Direito Constitucional
                            </option>

                            <option value="Raciocínio Lógico" <?= $materia === 'Raciocínio Lógico' ? 'selected' : '' ?>>
                                Raciocínio Lógico
                            </option>

                            <option value="Direito Penal" <?= $materia === 'Direito Penal' ? 'selected' : '' ?>>
                                Direito Penal
                            </option>

                            <option value="Informática" <?= $materia === 'Informática' ? 'selected' : '' ?>>
                                Informática
                            </option>

                            <option value="Direito Administrativo" <?= $materia === 'Direito Administrativo' ? 'selected' : '' ?>>
                                Direito Administrativo
                            </option>

                            <option value="Direito Processual Penal" <?= $materia === 'Direito Processual Penal' ? 'selected' : '' ?>>
                                Direito Processual Penal
                            </option>

                            <option value="Língua Portuguesa" <?= $materia === 'Língua Portuguesa' ? 'selected' : '' ?>>
                                Língua Portuguesa
                            </option>

                            <option value="Administração Pública" <?= $materia === 'Administração Pública' ? 'selected' : '' ?>>
                                Administração Pública
                            </option>

                            <option value="Matemática" <?= $materia === 'Matemática' ? 'selected' : '' ?>>
                                Matemática
                            </option>
                            <option value="Matemática Financeira" <?= $materia === 'Matemática Financeira' ? 'selected' : '' ?>>
                                Matemática Financeira
                            </option>
                        </select>

                    </div>


                    <!-- BANCA -->
                    <div class="g-filter-group">

                        <label>Banca</label>

                        <select name="banca">

                            <option value="Todos(as)" <?= $banca === 'Todos(as)' ? 'selected' : '' ?>>
                                Todos(as)
                            </option>

                            <option value="FGV" <?= $banca === 'FGV' ? 'selected' : '' ?>>
                                FGV
                            </option>

                            <option value="VUNESP" <?= $banca === 'VUNESP' ? 'selected' : '' ?>>
                                VUNESP
                            </option>

                            <option value="Cesgranrio" <?= $banca === 'Cesgranrio' ? 'selected' : '' ?>>
                                Cesgranrio
                            </option>

                            <option value="Cebraspe" <?= $banca === 'Cebraspe' ? 'selected' : '' ?>>
                                Cebraspe
                            </option>

                            <option value="IBFC" <?= $banca === 'IBFC' ? 'selected' : '' ?>>
                                IBFC
                            </option>

                            <option value="FCC" <?= $banca === 'FCC' ? 'selected' : '' ?>>
                                FCC
                            </option>

                        </select>

                    </div>


                    <!-- ANO -->
                    <div class="g-filter-group">

                        <label>Ano</label>

                        <select name="ano">

                            <option value="Todos(as)" <?= $ano === 'Todos(as)' ? 'selected' : '' ?>>
                                Todos(as)
                            </option>

                            <option value="2025" <?= $ano == '2025' ? 'selected' : '' ?>>
                                2025
                            </option>
                            <option value="2024" <?= $ano == '2024' ? 'selected' : '' ?>>
                                2024
                            </option>
                            <option value="2023" <?= $ano == '2023' ? 'selected' : '' ?>>
                                2023
                            </option>
                            <option value="2022" <?= $ano == '2022' ? 'selected' : '' ?>>
                                2022
                            </option>
                            <option value="2021" <?= $ano == '2021' ? 'selected' : '' ?>>
                                2021
                            </option>
                            <option value="2020" <?= $ano == '2020' ? 'selected' : '' ?>>
                                2020
                            </option>

                        </select>

                    </div>


                    <!-- DIFICULDADE -->
                    <div class="g-filter-group">

                        <label>Dificuldade</label>

                        <select name="dificuldade">

                            <option value="Todos(as)" <?= $dificuldade === 'Todos(as)' ? 'selected' : '' ?>>
                                Todos(as)
                            </option>

                            <option value="Fácil" <?= $dificuldade === 'Fácil' ? 'selected' : '' ?>>
                                Fácil
                            </option>

                            <option value="Média" <?= $dificuldade === 'Média' ? 'selected' : '' ?>>
                                Média
                            </option>

                            <option value="Difícil" <?= $dificuldade === 'Difícil' ? 'selected' : '' ?>>
                                Difícil
                            </option>

                        </select>

                    </div>
                    <!-- STATUS DE RESOLUÇÃO -->
                    <div class="g-filter-group">

                        <label>Status</label>

                        <select name="status">

                            <option value="Todos(as)" <?= $status_filtro === 'Todos(as)' ? 'selected' : '' ?>>
                                Todas
                            </option>

                            <option value="nao_respondidas" <?= $status_filtro === 'nao_respondidas' ? 'selected' : '' ?>>
                                Não respondidas
                            </option>

                            <option value="acertadas" <?= $status_filtro === 'acertadas' ? 'selected' : '' ?>>
                                Já acertadas
                            </option>

                        </select>

                    </div>


                    <button type="submit" name="Filtrar" value="1" class="g-btn-filter" id="btnFiltrar">

                        Filtrar Questões

                    </button>

                </form>

            </aside>


            <!-- ÁREA DE CONTEÚDO -->
            <section class="g-content-area">


                <?php if (!$pesquisa_realizada): ?>

                    <!-- NENHUMA PESQUISA REALIZADA -->

                    <div class="g-empty-state" id="emptyState">

                        <div class="g-empty-state-icon">🔍</div>

                        <h2>Nenhuma pesquisa realizada</h2>

                        <p>
                            Use a barra de pesquisa superior ou clique em
                            "Filtrar Questões" para exibir os resultados.
                        </p>

                    </div>


                <?php elseif (empty($questoes)): ?>

                    <!-- NENHUMA QUESTÃO ENCONTRADA -->

                    <div class="g-empty-state">

                        <div class="g-empty-state-icon">🔍</div>

                        <h2>Nenhuma questão encontrada</h2>

                        <p>
                            Tente alterar os filtros ou pesquisar por outro termo.
                        </p>

                    </div>


                <?php else: ?>

                    <!-- RESULTADOS ENCONTRADOS -->

                    <div id="questionsContainer">

                        <div class="g-results-header">

                            <h2>
                                Exibindo <?= count($questoes) ?> de <?= $total_questoes ?>
                                <?= $total_questoes === 1 ? 'questão' : 'questões' ?>
                                (Página <?= $pagina_atual ?> de <?= $total_paginas ?>)
                            </h2>


                            <div class="g-sort-dropdown">
                                Ordenar por: <strong>Mais Recentes</strong>
                            </div>
                        </div>
                        <?php foreach ($questoes as $questao): ?>

                            <article class="g-question-card" id="questao-<?= (int) $questao['id'] ?>">
                                <div class="g-tags-container">
                                    <span class="g-tag g-tag-blue">Matéria:
                                        <?= htmlspecialchars($questao['materia'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="g-tag g-tag-lightblue">Banca:
                                        <?= htmlspecialchars($questao['banca'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="g-tag g-tag-purple">Ano:
                                        <?= htmlspecialchars($questao['ano'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="g-tag g-tag-orange">Dificuldade:
                                        <?= htmlspecialchars($questao['dificuldade'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($questao['status_usuario'] !== null): ?>
                                        <?php if ((int) $questao['status_usuario'] === 1): ?>
                                            <span class="g-tag g-tag-done">✅ Já acertada</span>
                                        <?php else: ?>
                                            <span class="g-tag g-tag-tried">⚠️ Já tentada (Errou)</span>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                </div>
                                <p class="g-question-text">
                                    <?= nl2br(htmlspecialchars($questao['enunciado'], ENT_QUOTES, 'UTF-8')) ?>
                                </p>

                                <?php
                                $foi_respondida = ((int) $resposta_id === (int) $questao['id'] && $resultado !== null);
                                ?>

                                <form method="POST" class="form-responder">
                                    <input type="hidden" name="questao_id" value="<?= (int) $questao['id'] ?>">
                                    <div class="g-alternatives-list">
                                        <?php
                                        $alternativas = [
                                            'A' => 'alt_a',
                                            'B' => 'alt_b',
                                            'C' => 'alt_c',
                                            'D' => 'alt_d',
                                            'E' => 'alt_e'
                                        ];
                                        ?>

                                        <?php foreach ($alternativas as $letra => $coluna): ?>
                                            <?php if (!empty($questao[$coluna])): ?>
                                                <?php
                                                $estilo_extra = '';
                                                $checked = '';

                                                if ($foi_respondida) {
                                                    if ($letra === $alt_selecionada) {
                                                        $checked = 'checked';
                                                    }
                                                    if ($letra === $gabarito) {
                                                        $estilo_extra = 'border: 2px solid #22c55e; background-color: #f0fdf4;';
                                                    } elseif ($letra === $alt_selecionada && !$resultado) {
                                                        $estilo_extra = 'border: 2px solid #ef4444; background-color: #fef2f2;';
                                                    }
                                                }
                                                ?>

                                                <label class="g-alternative-item" style="<?= $estilo_extra ?>">
                                                    <input type="radio" name="alternativa" value="<?= $letra ?>" <?= $checked ?>
                                                        required>
                                                    <div class="g-alternative-letter"><?= $letra ?></div>
                                                    <div><?= nl2br(htmlspecialchars($questao[$coluna], ENT_QUOTES, 'UTF-8')) ?></div>
                                                </label>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if ($foi_respondida): ?>
                                        <?php if ($resultado): ?>
                                            <div
                                                style="margin-top: 15px; padding: 12px; border-radius: 8px; background-color: #dcfce7; color: #166534; font-weight: 600;">
                                                Parabéns! Você acertou! A resposta correta é a alternativa <?= $gabarito ?>.
                                            </div>
                                        <?php else: ?>
                                            <div
                                                style="margin-top: 15px; padding: 12px; border-radius: 8px; background-color: #fee2e2; color: #991b1b; font-weight: 600;">
                                                Resposta incorreta. Você marcou a alternativa <?= htmlspecialchars($alt_selecionada) ?>,
                                                mas a correta é a alternativa <?= $gabarito ?>.
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <div class="g-card-footer">
                                        <div class="g-footer-left">
                                            <button class="g-btn-secondary btn-toggle-comentario" type="button"
                                                data-target="comentario-<?= (int) $questao['id'] ?>">
                                                Ver Comentário do Professor
                                            </button>

                                            <button class="g-btn-action-primary" type="submit">
                                                Responder Questão
                                            </button>
                                        </div>
                                        <?php if ((int) ($questao['status_usuario'] ?? 0) === 1): ?>
                                            <button class="g-btn-xp g-btn-xp-collected" type="button"
                                                title="Você já conquistou o XP desta questão">
                                                ✔️ XP Conquistado
                                            </button>
                                        <?php else: ?>
                                            <button class="g-btn-xp" type="button">
                                                ⭐ +<?= obterXpPorDificuldade($questao['dificuldade']) ?> XP
                                            </button>
                                        <?php endif; ?>
                                    </div>

                                    <div class="g-professor-box" id="comentario-<?= (int) $questao['id'] ?>"
                                        style="display: none;">
                                        <div class="g-professor-header">
                                            <strong>👨‍🏫 Resolução e Gabarito Comentado (Alternativa
                                                <?= htmlspecialchars($questao['alt_correta'], ENT_QUOTES, 'UTF-8') ?>)
                                            </strong>
                                        </div>
                                        <p class="g-professor-text">
                                            <?php if (!empty($questao['comentario_professor'])): ?>
                                                <?= nl2br(htmlspecialchars($questao['comentario_professor'], ENT_QUOTES, 'UTF-8')) ?>
                                            <?php else: ?>
                                                Comentário do professor ainda não cadastrado para esta questão.
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </form>

                            </article>


                        <?php endforeach; ?>
                        <?php if ($total_paginas > 1): ?>
                            <?php
                            $query_base = $_GET;
                            $query_base['Filtrar'] = '1';

                            // Define quantos números de página aparecem no máximo antes do "Próxima »"
                            $max_botoes = 5;
                            $inicio = max(1, $pagina_atual - (int) floor($max_botoes / 2));
                            $fim = min($total_paginas, $inicio + $max_botoes - 1);


                            if (($fim - $inicio + 1) < $max_botoes) {
                                $inicio = max(1, $fim - $max_botoes + 1);
                            }
                            ?>
                            <nav class="g-pagination" aria-label="Navegação de páginas">
                                <?php if ($pagina_atual > 1): ?>
                                    <?php $query_base['pagina'] = $pagina_atual - 1; ?>
                                    <a href="?<?= htmlspecialchars(http_build_query($query_base), ENT_QUOTES, 'UTF-8') ?>"
                                        class="g-page-link">
                                        &laquo; Anterior
                                    </a>
                                <?php endif; ?>

                                <?php for ($i = $inicio; $i <= $fim; $i++): ?>
                                    <?php $query_base['pagina'] = $i; ?>
                                    <a href="?<?= htmlspecialchars(http_build_query($query_base), ENT_QUOTES, 'UTF-8') ?>"
                                        class="g-page-link <?= $i === $pagina_atual ? 'active' : '' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>

                                <?php if ($pagina_atual < $total_paginas): ?>
                                    <?php $query_base['pagina'] = $pagina_atual + 1; ?>
                                    <a href="?<?= htmlspecialchars(http_build_query($query_base), ENT_QUOTES, 'UTF-8') ?>"
                                        class="g-page-link">
                                        Próxima &raquo;
                                    </a>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>


                    </div>

                <?php endif; ?>


            </section>

        </main>

    </div>


    <script src="script.js"></script>

</body>

</html>