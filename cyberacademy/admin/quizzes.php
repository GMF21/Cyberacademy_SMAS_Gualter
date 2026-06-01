<?php
require_once '../includes/auth.php';
admin_check();

$mid = (int)($_GET['mid'] ?? $_POST['mid'] ?? 0);
$fid = (int)($_GET['fid'] ?? $_POST['fid'] ?? 0);

// Validar se o módulo e o curso associado existem
$modulo = DB::fetchOne('SELECT m.*, f.titulo as form_titulo FROM modulos m JOIN formacoes f ON f.id = m.formacao_id WHERE m.id = ?', [$mid]);
if (!$modulo) {
    header('Location: formacoes.php');
    exit;
}

$msg = $err = '';

// ── 1. GARANTIR QUE O QUIZ EXISTE (AUTO-CRIAÇÃO SE VAZIO) ──
$quiz = DB::fetchOne('SELECT * FROM quizzes WHERE modulo_id = ?', [$mid]);
if (!$quiz) {
    DB::query('INSERT INTO quizzes (modulo_id, titulo) VALUES (?, ?)', [$mid, 'Quiz — ' . $modulo['titulo']]);
    $quiz = DB::fetchOne('SELECT * FROM quizzes WHERE modulo_id = ?', [$mid]);
}

// ── 2. ACÇÃO: ELIMINAR PERGUNTA ──
if (isset($_GET['del_p'])) {
    $pid = (int)$_GET['del_p'];
    DB::query('DELETE FROM perguntas WHERE id = ? AND quiz_id = ?', [$pid, $quiz['id']]);
    $_SESSION['flash'] = 'Pergunta removida com sucesso.';
    header("Location: quizzes.php?mid=$mid&fid=$fid");
    exit;
}

// ── 3. ACÇÃO: ALTERAR TÍTULO DO QUIZ ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_quiz') {
    csrf_verify();
    $novo_titulo = trim($_POST['quiz_titulo']);
    if (!empty($novo_titulo)) {
        DB::query('UPDATE quizzes SET titulo = ? WHERE id = ?', [$novo_titulo, $quiz['id']]);
        $quiz['titulo'] = $novo_titulo;
        $msg = 'Título do quiz atualizado.';
    }
}

// ── 4. ACÇÃO: ADICIONAR NOVA PERGUNTA E AS SUAS 4 OPÇÕES ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_pergunta') {
    csrf_verify();
    $enunciado  = trim($_POST['enunciado']);
    $explicacao = trim($_POST['explicacao']);
    $opcoes_txt = $_POST['opcoes'] ?? [];
    $correta_idx = (int)($_POST['correta'] ?? 0);

    if (empty($enunciado)) {
        $err = 'O enunciado da pergunta é obrigatório.';
    } else {
        // Obter próxima ordem
        $prox_ordem = (DB::fetchOne('SELECT MAX(ordem) m FROM perguntas WHERE quiz_id = ?', [$quiz['id']])['m'] ?? 0) + 1;
        
        // Inserir pergunta real
        DB::query('INSERT INTO perguntas (quiz_id, enunciado, explicacao, ordem) VALUES (?, ?, ?, ?)', [
            $quiz['id'], $enunciado, $explicacao, $prox_ordem
        ]);
        
        // Capturar o ID da pergunta acabada de criar utilizando o método seguro da tua classe DB
        $pergunta_id = DB::get()->lastInsertId();

        // Inserir as 4 opções vinculadas à pergunta
        foreach ($opcoes_txt as $idx => $texto) {
            $texto_limpo = trim($texto);
            if ($texto_limpo !== '') {
                $is_correta = ($idx === $correta_idx) ? 1 : 0;
                DB::query('INSERT INTO opcoes (pergunta_id, texto, correta) VALUES (?, ?, ?)', [
                    $pergunta_id, $texto_limpo, $is_correta
                ]);
            }
        }
        $msg = 'Pergunta e matriz de respostas configuradas!';
    }
}

// Carregar as perguntas e opções existentes para exibição em árvore
$perguntas = DB::fetchAll('SELECT * FROM perguntas WHERE quiz_id = ? ORDER BY ordem ASC', [$quiz['id']]);
$opcoes_pergunta = [];
if (!empty($perguntas)) {
    $p_ids = array_column($perguntas, 'id');
    $in_clause = implode(',', array_fill(0, count($p_ids), '?'));
    $raw_o = DB::fetchAll("SELECT * FROM opcoes WHERE pergunta_id IN ($in_clause)", $p_ids);
    foreach ($raw_o as $o) {
        $opcoes_pergunta[$o['pergunta_id']][] = $o;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Configurar Avaliação — CyberAcademy</title>
<link rel="stylesheet" href="../css/style.css">
<style>
    .pergunta-box { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 18px; margin-bottom: 16px; }
    .opcao-row { padding: 6px 10px; font-size: 13px; border-radius: var(--radius); margin-top: 4px; }
    .opcao-row.green { background: var(--green-50); color: var(--green-700); font-weight: 600; }
    .opcao-row.gray { background: var(--surface-2); color: var(--text); }
</style>
</head>
<body>
<?php include '../includes/topbar.php'; ?>
<div class="layout">
<?php include '../includes/sidebar.php'; ?>
<div class="main">

    <div class="page-header">
        <div>
            <a href="modulos.php?fid=<?= $fid ?>" style="font-size:13px; color:var(--text-2); text-decoration:none;">← Voltar aos capítulos do curso</a>
            <div class="page-title" style="margin-top:5px;">🎯 Gestor de Avaliação Técnica</div>
            <div class="page-sub">Curso: <?= h($modulo['form_titulo']) ?> · Capítulo: <?= h($modulo['titulo']) ?></div>
        </div>
    </div>

    <?php if ($msg): ?><div class="card" style="background:var(--green-50); border:1px solid var(--green-600); color:var(--green-700); padding:12px; margin-bottom:15px; font-weight:600;"><?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="card" style="background:var(--red-50); border:1px solid var(--red-700); color:var(--red-700); padding:12px; margin-bottom:15px; font-weight:600;"><?= $err ?></div><?php endif; ?>

    <div class="dashboard-split">
        
        <div class="card" style="flex:1; max-width:440px; height:fit-content;">
            <div class="card-title">✨ Adicionar Nova Pergunta</div>
            <form action="quizzes.php?mid=<?= $mid ?>&fid=<?= $fid ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action" value="add_pergunta">

                <div class="form-group">
                    <label class="form-label">Enunciado da Pergunta *</label>
                    <textarea class="form-textarea" name="enunciado" rows="3" required placeholder="Ex: Qual destas opções descreve um ataque de Spear Phishing?"></textarea>
                </div>

                <div style="font-size:12px; font-weight:700; color:var(--text-2); margin-bottom:8px;">
                    Respostas (Selecione a bola ● na correta):
                </div>

                <?php for($i = 0; $i < 4; $i++): ?>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                        <input type="radio" name="correta" value="<?= $i ?>" <?= $i === 0 ? 'checked' : '' ?>>
                        <input type="text" class="form-input" name="opcoes[]" required placeholder="Opção de resposta <?= $i + 1 ?>" style="margin:0;">
                    </div>
                <?php endfor; ?>

                <div class="form-group" style="margin-top:12px;">
                    <label class="form-label">Explicação Pedagógica (Feedback após resposta)</label>
                    <textarea class="form-textarea" name="explicacao" rows="2" placeholder="Ex: O Spear Phishing visa alvos específicos usando dados recolhidos previamente..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100">Injetar Pergunta no Teste</button>
            </form>
        </div>

        <div style="flex:2;">
            <div class="card" style="margin-bottom:15px; padding:15px;">
                <form action="quizzes.php?mid=<?= $mid ?>&fid=<?= $fid ?>" method="POST" style="display:flex; gap:10px; align-items:end;">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                    <input type="hidden" name="action" value="edit_quiz">
                    <div class="form-group" style="flex:1; margin:0;">
                        <label class="form-label" style="font-size:11px;">Identificador do Questionário</label>
                        <input type="text" class="form-input" name="quiz_titulo" value="<?= h($quiz['titulo']) ?>" style="height:36px;" required>
                    </div>
                    <button type="submit" class="btn btn-sm" style="height:36px;">Alterar Nome</button>
                </form>
            </div>

            <?php if (empty($perguntas)): ?>
                <div class="card text-muted" style="text-align:center; padding:30px;">Este questionário não possui perguntas. Utilize o painel esquerdo para povoar a avaliação.</div>
            <?php else: ?>
                <?php foreach ($perguntas as $idx => $p): 
                    $opcoes = $opcoes_pergunta[$p['id']] ?? [];
                ?>
                    <div class="pergunta-box">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px;">
                            <div style="font-size:14px; font-weight:700; color:var(--text); max-width:85%;">
                                <?= $idx + 1 ?>. <?= nl2br(h($p['enunciado'])) ?>
                            </div>
                            <a class="btn btn-xs btn-danger" href="quizzes.php?mid=<?= $mid ?>&fid=<?= $fid ?>&del_p=<?= $p['id'] ?>" onclick="return confirm('Eliminar esta pergunta definitiva?');">Apagar</a>
                        </div>

                        <div>
                            <?php foreach ($opcoes as $o): ?>
                                <div class="opcao-row <?= $o['correta'] ? 'green' : 'gray' ?>">
                                    <?= $o['correta'] ? '● [CORRETA]' : '○' ?> <?= h($o['texto']) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($p['explicacao']): ?>
                            <div style="margin-top:10px; font-size:12px; color:var(--text-2); background:var(--amber-50); padding:6px 10px; border-radius:var(--radius); border-left:3px solid var(--amber-800);">
                                <strong>Explicação técnica:</strong> <?= h($p['explicacao']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

</div>
</div>
</body>
</html>