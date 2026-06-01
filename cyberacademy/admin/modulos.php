<?php
require_once '../includes/auth.php';
admin_check();

$fid = (int)($_GET['fid'] ?? $_POST['fid'] ?? 0);
$formacao = DB::fetchOne('SELECT * FROM formacoes WHERE id = ?', [$fid]);
if (!$formacao) {
    header('Location: formacoes.php');
    exit;
}

$msg = $err = '';

// ── 1. ACÇÃO: ELIMINAR CONTEÚDO / FICHEIRO ──
if (isset($_GET['del_cont'])) {
    $cid = (int)$_GET['del_cont'];
    $conteudo = DB::fetchOne('SELECT * FROM conteudos WHERE id = ?', [$cid]);
    if ($conteudo) {
        // Apagar fisicamente do disco se houver ficheiro associado
        if ($conteudo['ficheiro_path']) {
            $subpasta = ($conteudo['tipo'] === 'video') ? 'videos/' : 'pdfs/';
            $alvo = UPLOAD_PATH . $subpasta . $conteudo['ficheiro_path'];
            if (file_exists($alvo)) {
                @unlink($alvo);
            }
        }
        DB::query('DELETE FROM conteudos WHERE id = ?', [$cid]);
        $_SESSION['flash'] = 'Conteúdo removido.';
    }
    header("Location: modulos.php?fid=$fid");
    exit;
}

// ── 2. ACÇÃO: ELIMINAR MÓDULO COMPLETO ──
if (isset($_GET['del_mod'])) {
    $mid = (int)$_GET['del_mod'];
    DB::query('DELETE FROM modulos WHERE id = ? AND formacao_id = ?', [$mid, $fid]);
    $_SESSION['flash'] = 'Módulo removido da estrutura.';
    header("Location: modulos.php?fid=$fid");
    exit;
}

// ── 3. ACÇÃO: CRIAR NOVO MÓDULO ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_modulo') {
    csrf_verify();
    $titulo_mod = trim($_POST['titulo_modulo']);
    if (!empty($titulo_mod)) {
        // Auto-calcular a ordem lógica
        $proxima_ordem = (DB::fetchOne('SELECT MAX(ordem) m FROM modulos WHERE formacao_id=?', [$fid])['m'] ?? 0) + 1;
        DB::query('INSERT INTO modulos (formacao_id, titulo, ordem) VALUES (?, ?, ?)', [$fid, $titulo_mod, $proxima_ordem]);
        $msg = 'Novo módulo inserido com sucesso.';
    }
}

// ── 4. ACÇÃO: ADICIONAR CONTEÚDO (TEXTO, VÍDEO OU PDF) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_conteudo') {
    csrf_verify();
    $mid       = (int)$_POST['modulo_id'];
    $tipo      = $_POST['tipo'];
    $titulo_c  = trim($_POST['titulo_conteudo']);
    $descricao = trim($_POST['descricao']);
    $filename  = null;

    if (!empty($titulo_c)) {
        // Processar Upload de Ficheiros se o tipo for vídeo ou pdf
        if (($tipo === 'video' || $tipo === 'pdf') && !empty($_FILES['file']['name'])) {
            $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            $subpasta = ($tipo === 'video') ? 'videos/' : 'pdfs/';
            
            // Validar Extensões Permitidas
            $exts_ok = ($tipo === 'video') ? ['mp4', 'webm'] : ['pdf'];
            if (!in_array($ext, $exts_ok)) {
                $err = 'Extensão de ficheiro não permitida para o tipo de aula selecionado.';
            } else {
                $filename = bin2hex(random_bytes(8)) . '.' . $ext;
                $destino_final = UPLOAD_PATH . $subpasta . $filename;
                
                if (!move_uploaded_file($_FILES['file']['tmp_term'] ?? $_FILES['file']['tmp_name'], $destino_final)) {
                    $err = 'Falha ao salvar o ficheiro no servidor. Verifique as permissões da pasta uploads/.';
                    $filename = null;
                }
            }
        }

        if (empty($err)) {
            $proxima_ordem = (DB::fetchOne('SELECT MAX(ordem) m FROM conteudos WHERE modulo_id=?', [$mid])['m'] ?? 0) + 1;
            DB::query(
                'INSERT INTO conteudos (modulo_id, tipo, titulo, descricao, ficheiro_path, ordem) VALUES (?, ?, ?, ?, ?, ?)',
                [$mid, $tipo, $titulo_c, $descricao, $filename, $proxima_ordem]
            );
            $msg = 'Conteúdo injetado no módulo.';
        }
    }
}

// Carregar toda a estrutura organizada do curso para renderização
$modulos = DB::fetchAll('SELECT * FROM modulos WHERE formacao_id = ? ORDER BY ordem ASC', [$fid]);
$conteudos_curso = [];
if (!empty($modulos)) {
    $m_ids = array_column($modulos, 'id');
    $in_clause = implode(',', array_fill(0, count($m_ids), '?'));
    $raw_c = DB::fetchAll("SELECT * FROM conteudos WHERE modulo_id IN ($in_clause) ORDER BY ordem ASC", $m_ids);
    foreach ($raw_c as $c) {
        $conteudos_curso[$c['modulo_id']][] = $c;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Estrutura de Módulos — CyberAcademy</title>
<link rel="stylesheet" href="../css/style.css">
<style>
    .modulo-box { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 20px; margin-bottom: 20px; }
    .conteudo-row { background: var(--surface-2); padding: 10px 14px; border-radius: var(--radius); margin-top: 8px; display: flex; justify-content: space-between; align-items: center; border: 1px solid var(--border); }
</style>
</head>
<body>
<?php include '../includes/topbar.php'; ?>
<div class="layout">
<?php include '../includes/sidebar.php'; ?>
<div class="main">

    <div class="page-header">
        <div>
            <a href="formacoes.php" style="font-size:13px; color:var(--text-2); text-decoration:none;">← Voltar à lista de cursos</a>
            <div class="page-title" style="margin-top:5px;">⚙️ Engenharia de Conteúdos: <?= h($formacao['titulo']) ?></div>
            <div class="page-sub">Adiciona divisórias de capítulos, lições interativas e associa os Quizzes.</div>
        </div>
    </div>

    <?php if ($msg): ?><div class="card" style="background:var(--green-50); border:1px solid var(--green-600); color:var(--green-700); padding:12px; margin-bottom:15px; font-weight:600;"><?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="card" style="background:var(--red-50); border:1px solid var(--red-700); color:var(--red-700); padding:12px; margin-bottom:15px; font-weight:600;"><?= $err ?></div><?php endif; ?>

    <div class="card" style="margin-bottom: 24px; background: var(--blue-50); border: 1px solid var(--blue-100);">
        <form action="modulos.php?fid=<?= $fid ?>" method="POST" style="display:flex; gap:12px; align-items:flex-end;">
            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
            <input type="hidden" name="action" value="add_modulo">
            <div class="form-group" style="flex:1; margin:0;">
                <label class="form-label" style="color:var(--blue-900); font-weight:700;">Novo Título de Capítulo / Módulo</label>
                <input type="text" class="form-input" name="titulo_modulo" required placeholder="Ex: Módulo 1: Reconhecimento de Engenharia Social">
            </div>
            <button type="submit" class="btn btn-primary" style="height:42px;">+ Adicionar Capítulo</button>
        </form>
    </div>

    <?php if (empty($modulos)): ?>
        <div class="card text-muted" style="text-align:center; padding:30px;">Esta formação ainda não tem capítulos estruturados. Começa criando um acima!</div>
    <?php else: ?>
        <?php foreach ($modulos as $idx => $m): 
            $conteudos = $conteudos_curso[$m['id']] ?? [];
        ?>
            <div class="modulo-box">
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border); padding-bottom:10px; margin-bottom:15px;">
                    <div style="font-size:16px; font-weight:700; color:var(--text); font-family:sans-serif;">
                        📦 Capítulo <?= $idx + 1 ?>: <?= h($m['titulo']) ?>
                    </div>
                    <div>
                        <a class="btn btn-xs btn-secondary" href="quizzes.php?mid=<?= $m['id'] ?>&fid=<?= $fid ?>">🎯 Configurar Quiz</a>
                        <a class="btn btn-xs btn-danger" href="modulos.php?fid=<?= $fid ?>&del_mod=<?= $m['id'] ?>" onclick="return confirm('ATENÇÃO: Ao apagar o módulo, todas as lições de vídeo/texto e perguntas associadas serão apagadas permanentemente. Continuar?');" style="margin-left:5px;">🗑️ Apagar Capítulo</a>
                    </div>
                </div>

                <?php if (empty($conteudos)): ?>
                    <p class="text-xs text-muted" style="margin-left: 10px;">Nenhum material multimédia anexado a este capítulo.</p>
                <?php else: ?>
                    <?php foreach ($conteudos as $c): ?>
                        <div class="conteudo-row">
                            <div style="font-size:13px; color:var(--text);">
                                <span style="margin-right:8px;">
                                    <?= $c['tipo'] === 'video' ? '▶️ Vídeo' : ($c['tipo'] === 'pdf' ? '📄 PDF' : '📝 Texto') ?>
                                </span>
                                <strong><?= h($c['titulo']) ?></strong>
                            </div>
                            <a class="btn btn-xs btn-danger" href="modulos.php?fid=<?= $fid ?>&del_cont=<?= $c['id'] ?>" onclick="return confirm('Remover esta lição?');">Remover</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div style="background:var(--gray-100); border-radius:var(--radius); padding:14px; margin-top:15px;">
                    <div style="font-size:12px; font-weight:700; color:var(--text-2); margin-bottom:10px;">➕ Upload de Matéria para este Capítulo:</div>
                    <form action="modulos.php?fid=<?= $fid ?>" method="POST" enctype="multipart/form-data" style="display:grid; grid-template-columns:140px 1fr 1fr; gap:10px; align-items:end;">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                        <input type="hidden" name="action" value="add_conteudo">
                        <input type="hidden" name="modulo_id" value="<?= $m['id'] ?>">

                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:11px;">Formato</label>
                            <select class="form-input" name="tipo" style="height:36px; padding:4px 8px;" required>
                                <option value="texto">📝 Texto de Leitura</option>
                                <option value="video">▶️ Ficheiro MP4</option>
                                <option value="pdf">📄 Manual PDF</option>
                            </select>
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:11px;">Título da Lição</label>
                            <input type="text" class="form-input" name="titulo_conteudo" style="height:36px;" required placeholder="Ex: Anatomia de um E-mail Malicioso">
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label class="form-label" style="font-size:11px;">Ficheiro Local (Apenas p/ Vídeo/PDF)</label>
                            <input type="file" class="form-input" name="file" style="height:36px; padding:4px;">
                        </div>

                        <div class="form-group" style="margin:0; grid-column: span 2;">
                            <label class="form-label" style="font-size:11px;">Texto de apoio / Descrição</label>
                            <input type="text" class="form-input" name="descricao" style="height:36px;" placeholder="Conteúdo textual opcional de leitura para os alunos...">
                        </div>

                        <button type="submit" class="btn btn-sm" style="background:var(--blue-700); color:white; border:none; height:36px; font-weight:600;">➕ Injetar Lição</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>
</div>
</body>
</html>