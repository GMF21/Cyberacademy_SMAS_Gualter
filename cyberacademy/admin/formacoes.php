<?php
require_once '../includes/auth.php';
admin_check();

$msg = $err = '';

// ── 1. ACÇÃO: ELIMINAR CURSO ──
if (isset($_GET['del'])) {
    $del_id = (int)$_GET['del'];
    DB::query('DELETE FROM formacoes WHERE id = ?', [$del_id]);
    $_SESSION['flash'] = 'Curso eliminado com sucesso.';
    header('Location: formacoes.php');
    exit;
}

// ── 2. ACÇÃO: CRIAR / EDITAR CURSO ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrf_verify();
    
    $titulo        = trim($_POST['titulo']);
    $categoria     = trim($_POST['categoria'] ?: 'Geral');
    $publico_alvo  = trim($_POST['publico_alvo']);
    $descricao     = trim($_POST['descricao']);
    $prazo         = $_POST['prazo_conclusao'] ?: null;
    $estado        = $_POST['estado'] === 'publicado' ? 'publicado' : 'rascunho';
    $duracao_horas = isset($_POST['duracao_horas']) && $_POST['duracao_horas'] !== '' ? (int)$_POST['duracao_horas'] : null;
    
    if (empty($titulo)) {
        $err = 'O título do curso é obrigatório.';
    } else {
        if ($_POST['action'] === 'criar') {
            DB::query(
                'INSERT INTO formacoes (titulo, categoria, publico_alvo, descricao, prazo_conclusao, estado, duracao_horas) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$titulo, $categoria, $publico_alvo, $descricao, $prazo, $estado, $duracao_horas]
            );
            $msg = 'Nova formação criada com sucesso!';
        } elseif ($_POST['action'] === 'editar') {
            $id = (int)$_POST['id'];
            DB::query(
                'UPDATE formacoes SET titulo=?, categoria=?, publico_alvo=?, descricao=?, prazo_conclusao=?, estado=?, duracao_horas=? WHERE id=?',
                [$titulo, $categoria, $publico_alvo, $descricao, $prazo, $estado, $duracao_horas, $id]
            );
            $msg = 'Formação atualizada com sucesso!';
        }
    }
}

// Carregar dados para edição
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_item = DB::fetchOne('SELECT * FROM formacoes WHERE id = ?', [(int)$_GET['edit']]);
}

// Listar todas as formações com contagem de módulos
$formacoes = DB::fetchAll('
    SELECT f.*, COUNT(m.id) as total_modulos 
    FROM formacoes f 
    LEFT JOIN modulos m ON m.formacao_id = f.id 
    GROUP BY f.id 
    ORDER BY f.criado_em DESC
');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gerir Formações — CyberAcademy</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/topbar.php'; ?>
<div class="layout">
<?php include '../includes/sidebar.php'; ?>
<div class="main">

    <div class="page-header">
        <div>
            <div class="page-title">📚 Gestão de Catálogo e Cursos</div>
            <div class="page-sub">Desenha as matrizes de formação e publica os conteúdos obrigatórios.</div>
        </div>
    </div>

    <?php if ($msg): ?><div class="card" style="background:var(--green-50); border:1px solid var(--green-600); color:var(--green-700); padding:12px; margin-bottom:15px; font-weight:600;"><?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="card" style="background:var(--red-50); border:1px solid var(--red-700); color:var(--red-700); padding:12px; margin-bottom:15px; font-weight:600;"><?= $err ?></div><?php endif; ?>

    <div class="dashboard-split">
        <div class="card" style="flex: 1; max-width: 400px; height: fit-content;">
            <div class="card-title"><?= $edit_item ? '📝 Editar Formação' : '✨ Criar Nova Formação' ?></div>
            <form action="formacoes.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action" value="<?= $edit_item ? 'editar' : 'criar' ?>">
                <?php if ($edit_item): ?><input type="hidden" name="id" value="<?= $edit_item['id'] ?>"><?php endif; ?>

                <div class="form-group">
                    <label class="form-label">Título da Formação *</label>
                    <input type="text" class="form-input" name="titulo" value="<?= h($edit_item['titulo'] ?? '') ?>" required placeholder="Ex: Engenharia Social e Phishing">
                </div>

                <div class="form-group">
                    <label class="form-label">Categoria</label>
                    <input type="text" class="form-input" name="categoria" value="<?= h($edit_item['categoria'] ?? '') ?>" placeholder="Ex: Segurança, RGPD, Sistemas">
                </div>

                <div class="form-group">
                    <label class="form-label">Público-Alvo</label>
                    <input type="text" class="form-input" name="publico_alvo" value="<?= h($edit_item['publico_alvo'] ?? '') ?>" placeholder="Ex: Todos os colaboradores, TI, Direção">
                </div>

                <div class="form-group">
                    <label class="form-label">Prazo de Conclusão</label>
                    <input type="date" class="form-input" name="prazo_conclusao" value="<?= $edit_item['prazo_conclusao'] ?? '' ?>">
                </div>

                <!-- ── NOVO: Duração em horas ── -->
                <div class="form-group">
                    <label class="form-label">⏱️ Duração Estimada (horas)</label>
                    <input type="number" class="form-input" name="duracao_horas"
                           value="<?= h($edit_item['duracao_horas'] ?? '') ?>"
                           min="1" max="999" placeholder="Ex: 4"
                           style="max-width: 140px;">
                    <div style="font-size:11px; color:#94a3b8; margin-top:4px;">Aparece no diploma como duração do curso.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Estado de Publicação</label>
                    <select class="form-input" name="estado">
                        <option value="rascunho" <?= ($edit_item['estado'] ?? '') === 'rascunho' ? 'selected' : '' ?>>⚠️ Rascunho (Oculto)</option>
                        <option value="publicado" <?= ($edit_item['estado'] ?? '') === 'publicado' ? 'selected' : '' ?>>✅ Publicado (Visível aos alunos)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Descrição Geral</label>
                    <textarea class="form-textarea" name="descricao" rows="4" placeholder="Breve resumo sobre os objetivos deste curso..."><?= h($edit_item['descricao'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100"><?= $edit_item ? 'Atualizar Alterações' : 'Gravar e Criar Curso' ?></button>
                <?php if ($edit_item): ?>
                    <a href="formacoes.php" class="btn btn-secondary w-100 text-center" style="margin-top: 8px; display:block;">Cancelar Edição</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card" style="flex: 2;">
            <div class="card-title">📦 Cursos na Academia</div>
            <?php if (empty($formacoes)): ?>
                <p class="text-muted text-sm">Não existem cursos registados.</p>
            <?php else: ?>
                <table class="table" style="font-size: 13px;">
                    <thead>
                        <tr>
                            <th>Título / Categoria</th>
                            <th style="text-align: center;">Módulos</th>
                            <th style="text-align: center;">Duração</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($formacoes as $f): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 700; color: var(--blue-900);"><?= h($f['titulo']) ?></div>
                                    <div class="text-xs text-muted">Pasta: <?= h($f['categoria']) ?></div>
                                </td>
                                <td style="text-align: center; font-weight: bold;"><?= $f['total_modulos'] ?></td>
                                <td style="text-align: center; color: #64748b; font-size: 12px;">
                                    <?= $f['duracao_horas'] ? $f['duracao_horas'] . 'h' : '<span style="color:#cbd5e1">—</span>' ?>
                                </td>
                                <td>
                                    <span class="badge <?= $f['estado'] === 'publicado' ? 'badge-green' : 'badge-gray' ?>">
                                        <?= ucfirst($f['estado']) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end;">
                                        <a class="btn btn-xs btn-primary" href="modulos.php?fid=<?= $f['id'] ?>" title="Construir Módulos e Conteúdos">⚙️ Estruturar</a>
                                        <a class="btn btn-xs" href="formacoes.php?edit=<?= $f['id'] ?>" title="Editar detalhes">✏️</a>
                                        <a class="btn btn-xs btn-danger" href="formacoes.php?del=<?= $f['id'] ?>" onclick="return confirm('Tens a certeza que queres eliminar este curso de forma permanente?');" title="Apagar">🗑️</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

</div>
</div>
</body>
</html>
