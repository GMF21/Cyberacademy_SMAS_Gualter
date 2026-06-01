<?php
require_once 'includes/auth.php';
auth_check();
$u = current_user();

$qid = (int)($_GET['qid'] ?? $_POST['qid'] ?? 0);

// Verificar se o quiz existe e obter os detalhes do módulo/formação associados
$quiz = DB::fetchOne('
    SELECT q.*, m.formacao_id, m.titulo as modulo_titulo 
    FROM quizzes q
    JOIN modulos m ON m.id = q.modulo_id
    WHERE q.id = ?', [$qid]);

if (!$quiz) {
    redirect(APP_URL . '/formacoes.php');
}

// Obter as perguntas deste quiz
$perguntas = DB::fetchAll('SELECT * FROM perguntas WHERE quiz_id = ? ORDER BY ordem ASC', [$qid]);

// Obter todas as opções para as perguntas deste quiz de uma só vez
$opcoes_por_pergunta = [];
if (!empty($perguntas)) {
    $p_ids = array_column($perguntas, 'id');
    $in_clause = implode(',', array_fill(0, count($p_ids), '?'));
    $opcoes_raw = DB::fetchAll("SELECT * FROM opcoes WHERE pergunta_id IN ($in_clause)", $p_ids);
    
    foreach ($opcoes_raw as $o) {
        $opcoes_por_pergunta[$o['pergunta_id']][] = $o;
    }
}

$feedback = null;

// ============================================================
// PROCESSAR SUBMISSÃO DO QUIZ (MÉTODO POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submeter') {
    csrf_verify();
    
    $respostas_user = $_POST['respostas'] ?? [];
    $total_perguntas = count($perguntas);
    $certas = 0;
    
    $detalhes_correcao = [];

    foreach ($perguntas as $p) {
        $opcoes = $opcoes_por_pergunta[$p['id']] ?? [];
        $opcao_correta_id = 0;
        foreach ($opcoes as $o) {
            if ($o['correta']) {
                $opcao_correta_id = $o['id'];
                break;
            }
        }
        
        $respondido_id = (int)($respostas_user[$p['id']] ?? 0);
        $is_correta = ($respondido_id === $opcao_correta_id);
        
        if ($is_correta) {
            $certas++;
        }
        
        $detalhes_correcao[$p['id']] = [
            'respondido_id' => $respondido_id,
            'correta_id'    => $opcao_correta_id,
            'correto'       => $is_correta
        ];
    }
    
    // Calcular a pontuação em percentagem
    $pontuacao = $total_perguntas > 0 ? round(($certas / $total_perguntas) * 100) : 0;
    $aprovado = ($pontuacao >= 75) ? 1 : 0; // Nota mínima de aprovação: 75%
    
    // Guardar o resultado na tabela real 'resultados_quiz'
    DB::query('
        INSERT INTO resultados_quiz (utilizador_id, quiz_id, pontuacao, aprovado, data_tentativa) 
        VALUES (?, ?, ?, ?, NOW())', 
        [$u['id'], $qid, $pontuacao, $aprovado]
    );
    
    $feedback = [
        'pontuacao' => $pontuacao,
        'aprovado'  => $aprovado,
        'certas'    => $certas,
        'total'     => $total_perguntas,
        'detalhes'  => $detalhes_correcao
    ];
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($quiz['titulo']) ?> — CyberAcademy</title>
<link rel="stylesheet" href="css/style.css">
<style>
    .quiz-container { max-width: 760px; margin: 0 auto; padding-bottom: 60px; }
    .pergunta-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 20px; margin-bottom: 20px; }
    .opcao-item { display: flex; align-items: flex-start; gap: 10px; padding: 12px; border: 1px solid var(--border); border-radius: var(--radius); margin-bottom: 8px; cursor: pointer; transition: background 0.2s; }
    .opcao-item:hover { background: var(--gray-100); }
    .opcao-item input { margin-top: 3px; }
    .explicacao-box { margin-top: 15px; padding: 12px 16px; background: var(--amber-50); border-left: 4px solid var(--amber-800); border-radius: var(--radius); font-size: 13px; color: var(--text); }
    .opcao-correta { background: var(--green-50) !important; border-color: var(--green-600) !important; color: var(--green-700); }
    .opcao-errada { background: var(--red-50) !important; border-color: var(--red-700) !important; color: var(--red-700); }
</style>
</head>
<body>
<?php include 'includes/topbar.php'; ?>
<div class="layout">
<?php include 'includes/sidebar.php'; ?>
<div class="main">

    <div class="quiz-container">
        <div style="margin-bottom: 24px;">
            <a href="formacoes.php?id=<?= $quiz['formacao_id'] ?>" style="font-size: 13px; color: var(--text-2); text-decoration: none;">← Voltar ao Curso</a>
            <h2 style="font-size: 22px; font-weight: 700; margin-top: 6px; color: var(--blue-900);"><?= h($quiz['titulo']) ?></h2>
            <div class="text-sm text-muted">Módulo: <?= h($quiz['modulo_titulo']) ?> · Exige um mínimo de <strong>75%</strong> para aprovação.</div>
        </div>

        <?php if ($feedback): ?>
            <div class="card" style="border: 2px solid <?= $feedback['aprovado'] ? 'var(--green-600)' : 'var(--red-700)' ?>; background: <?= $feedback['aprovado'] ? 'var(--green-50)' : 'var(--red-50)' ?>; margin-bottom:30px; padding: 24px; text-align: center;">
                <div style="font-size: 40px; margin-bottom: 8px;"><?= $feedback['aprovado'] ? '🎉' : '❌' ?></div>
                <h3 style="font-size: 20px; font-weight: 700; color: <?= $feedback['aprovado'] ? 'var(--green-700)' : 'var(--red-700)' ?>;">
                    <?= $feedback['aprovado'] ? 'Aprovado com Sucesso!' : 'Nota Insuficiente' ?>
                </h3>
                <div style="font-size: 28px; font-weight: 800; margin: 10px 0; color: var(--text);">
                    <?= $feedback['pontuacao'] ?>%
                </div>
                <p class="text-sm text-muted" style="margin: 0;">
                    Acertaste em <?= $feedback['certas'] ?> de <?= $feedback['total'] ?> perguntas.
                </p>
                <div style="margin-top: 16px;">
                    <a class="btn btn-sm" style="background: var(--surface); border: 1px solid var(--border); color: var(--text);" href="formacoes.php?id=<?= $quiz['formacao_id'] ?>">Voltar à formação</a>
                    <?php if (!$feedback['aprovado']): ?>
                        <a class="btn btn-sm btn-primary" href="quiz.php?qid=<?= $qid ?>" style="margin-left: 8px;">Tentar Novamente ↺</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <form action="quiz.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="qid" value="<?= $qid ?>">
            <input type="hidden" name="action" value="submeter">

            <?php if (empty($perguntas)): ?>
                <div class="card text-muted" style="text-align:center; padding:30px;">Este teste ainda não contém perguntas configuradas pela administração.</div>
            <?php else: ?>
                <?php foreach ($perguntas as $idx => $p): 
                    $opcoes = $opcoes_por_pergunta[$p['id']] ?? [];
                    $detalhe = $feedback['detalhes'][$p['id']] ?? null;
                ?>
                    <div class="pergunta-card">
                        <div style="font-size: 14px; font-weight: 700; margin-bottom: 14px; color: var(--text);">
                            <?= $idx + 1 ?>. <?= nl2br(h($p['enunciado'])) ?>
                        </div>

                        <div>
                            <?php foreach ($opcoes as $o): 
                                $class_correcao = '';
                                $checked = '';
                                
                                if ($feedback) {
                                    // Marcar a opção selecionada pelo utilizador
                                    if ($o['id'] === $detalhe['respondido_id']) {
                                        $checked = 'checked';
                                        $class_correcao = $detalhe['correto'] ? 'opcao-correta' : 'opcao-errada';
                                    }
                                    // Forçar destaque verde na resposta certa, mesmo que o utilizador tenha falhado
                                    if ($o['correta']) {
                                        $class_correcao = 'opcao-correta';
                                    }
                                }
                            ?>
                                <label class="opcao-item <?= $class_correcao ?>">
                                    <input type="radio" name="respostas[<?= $p['id'] ?>]" value="<?= $o['id'] ?>" required <?= $checked ?> <?= $feedback ? 'disabled' : '' ?>>
                                    <span style="font-size: 13px; color: var(--text);"><?= h($o['texto']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($feedback && !empty($p['explicacao'])): ?>
                            <div class="explicacao-box">
                                <strong>💡 Explicação da Resposta:</strong> <?= h($p['explicacao']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <?php if (!$feedback): ?>
                    <div style="text-align: right;">
                        <button type="submit" class="btn btn-primary" style="padding: 12px 24px; font-weight:600;">Submeter e Avaliar Teste</button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </form>

    </div>

</div>
</div>
</body>
</html>