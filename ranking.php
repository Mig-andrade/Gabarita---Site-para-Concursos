<?php
session_start();
require_once 'conexao.php';

function calcularNivel($xp_total)
{
    $xp_por_nivel = 500;
    return [
        'nivel' => floor($xp_total / $xp_por_nivel) + 1,
        'xp_atual' => $xp_total % $xp_por_nivel,
        'xp_proximo' => $xp_por_nivel
    ];
}

// Proteção de rota
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Busca o XP do usuário logado para a navbar
$stmt_user = $pdo->prepare("SELECT xp FROM tb_usuarios WHERE id = :uid");
$stmt_user->execute([':uid' => $_SESSION['usuario_id']]);
$dados_nivel = calcularNivel((int) $stmt_user->fetchColumn());

// Busca o Top 10 usuários ordenados pelo maior XP
$stmt_ranking = $pdo->query("
    SELECT 
        id, 
        COALESCE(NULLIF(TRIM(nome), ''), SUBSTRING_INDEX(email, '@', 1)) AS nome_exibicao, 
        xp 
    FROM tb_usuarios 
    ORDER BY xp DESC, id ASC 
    LIMIT 10
");
$top_usuarios = $stmt_ranking->fetchAll(PDO::FETCH_ASSOC);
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,400..600,1,0"/>
    <title>Ranking de XP - Gabarita</title>
</head>

<body>
    <div class="g-body-wrapper">
        <header class="g-navbar">
            <div class="g-logo-area">
                <a href="questoes.php">
                    <img class="g-logo-image" src="img/logo-text.png" alt="Gabarita">
                </a>
            </div>

            <div class="g-nav-actions-center">
                <a href="questoes.php" class="g-btn-nav-ranking">
                    <span class="material-symbols-rounded g-icon-blue">arrow_back</span>
                    Voltar para Questões
                </a>
            </div>

            <div class="g-user-profile">
                <div class="g-level-badge">
                    <span class="material-symbols-rounded g-icon-blue">military_tech</span>
                    Nível <?= $dados_nivel['nivel'] ?>
                </div>

                <div class="g-xp-container">
                    <span class="g-xp-text">
                        <?= number_format($dados_nivel['xp_atual'], 0, ',', '.') ?> /
                        <?= number_format($dados_nivel['xp_proximo'], 0, ',', '.') ?> XP
                    </span>
                </div>

                <div class="g-user-info">
                    <img src="img/account-icon.png" id="g-account-icon" alt="Perfil">
                    <span class="g-user-email">
                        <?= htmlspecialchars($_SESSION['usuario_email'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <a href="logout.php">
                        <span class="g-logout-icon">Sair</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="g-ranking-container">
            <div class="g-ranking-card">
                <div class="g-ranking-header">
                    <h1>
                        <span class="material-symbols-rounded g-icon-title-blue">leaderboard</span>
                        Ranking de XP — Top 10 Estudantes
                    </h1>
                    <p>Resolva mais questões e suba de nível para alcançar o topo do pódio!</p>
                </div>

                <?php if (empty($top_usuarios)): ?>
                    <div class="g-empty-state g-empty-ranking">
                        <span class="material-symbols-rounded g-empty-icon-blue">group</span>
                        <h2>Nenhum usuário registrado ainda</h2>
                        <p>Assim que os estudantes começarem a se cadastrar e responder questões, o ranking aparecerá aqui.</p>
                    </div>
                <?php else: ?>
                    <div class="g-ranking-list">
                        <?php foreach ($top_usuarios as $index => $user): ?>
                            <?php
                            $posicao = $index + 1;
                            $nivel_user = calcularNivel((int) $user['xp'])['nivel'];
                            $eh_usuario_atual = ((int) $user['id'] === (int) $_SESSION['usuario_id']);

                            $icone_pos = '';
                            $classe_top = '';
                            if ($posicao === 1) {
                                $icone_pos = '<span class="material-symbols-rounded g-icon-top1">emoji_events</span>';
                                $classe_top = 'top-1';
                            } elseif ($posicao === 2) {
                                $icone_pos = '<span class="material-symbols-rounded g-icon-top2">workspace_premium</span>';
                                $classe_top = 'top-2';
                            } elseif ($posicao === 3) {
                                $icone_pos = '<span class="material-symbols-rounded g-icon-top3">military_tech</span>';
                                $classe_top = 'top-3';
                            }
                            ?>
                            <div class="g-ranking-item">
                                <div class="g-rank-left">
                                    <span class="g-rank-pos"><?= $icone_pos ?> <?= $posicao ?>º</span>
                                    <div class="g-rank-user-details">
                                        <span class="g-rank-name">
                                            <?= htmlspecialchars($user['nome_exibicao'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php if ($eh_usuario_atual): ?>
                                                <span class="g-rank-me-badge">Você</span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="g-rank-level">Nível <?= $nivel_user ?></span>
                                    </div>
                                </div>

                                <div class="g-rank-xp">
                                    <span class="material-symbols-rounded g-icon-blue">bolt</span>
                                    <?= number_format((int) $user['xp'], 0, ',', '.') ?> XP
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>

</html>
