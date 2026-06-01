<?php
require_once '../includes/auth.php';
// Tranca de segurança absoluta: só administradores entram nesta pasta!
admin_check();

// Estatísticas globais da CyberAcademy
$total_users = DB::fetchOne('SELECT COUNT(*) c FROM utilizadores WHERE perfil="formando" AND ativo=1')['c'] ?? 0;
$total_cursos = DB::fetchOne('SELECT COUNT(*) c FROM formacoes')['c'] ?? 0;
$total_certificados = DB::fetchOne('SELECT COUNT(*) c FROM certificados')['c'] ?? 0;

// Taxa média de progresso global de todos os formandos
$media_global = DB::fetchOne('SELECT ROUND(AVG(percentagem),0) avg FROM progresso')['avg'] ?? 0;

// Obter os últimos 4 cursos criados para exibição rápida
$recent_cursos = DB::fetchAll('SELECT * FROM formacoes ORDER BY criado_em DESC LIMIT 4');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Painel Administrativo — CyberAcademy</title>
<link rel="stylesheet" href="<?php echo APP_URL; ?>/css/style.css">
</head>
<body>
<?php include '../includes/topbar.php'; ?>
<div class="layout">
<?php include '../includes/sidebar.php'; ?>
<div class="main">

    <div class="page-header">
        <div>
            <div class="page-title">⚙️ Painel de Controlo Global</div>
            <div class="page-sub">Administração, gestão de matrizes de conformidade e conteúdos do portal.</div>
        </div>
    </div>

    <div class="grid-4">
        <div class="card stat-card">
            <div class="stat-num text-blue"><?= $total_users ?></div>
            <div class="stat-label">Colaboradores Ativos</div>
        </div>
        <div class="card stat-card">
            <div class="stat-num text-amber"><?= $total_cursos ?></div>
            <div class="stat-label">Cursos Estruturados</div>
        </div>
        <div class="card stat-card">
            <div class="stat-num text-green"><?= $total_certificados ?></div>
            <div class="stat-label">Diplomas Emitidos</div>
        </div>
        <div class="card stat-card">
            <div class="stat-num text-blue"><?= $media_global ?>%</div>
            <div class="stat-label">Progresso Médio Geral</div>
        </div>
    </div>

    <div style="margin-top:30px;" class="grid-2">
        <div class="card">
            <div class="card-title">🚀 Atalhos de Gestão</div>
            <p class="text-sm text-muted" style="margin-bottom:16px;">Usa as ligações abaixo para criar novos cursos, validar utilizadores ou descarregar relatórios.</p>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <a class="btn" style="text-align:center; background:var(--blue-800); color:white;" href="formacoes.php">📦 Criar / Editar Cursos</a>
                <a class="btn" style="text-align:center; background:var(--surface); border:1px solid var(--border); color:var(--text);" href="utilizadores.php">👥 Gerir Contas de Utilizadores</a>
                <a class="btn btn-secondary" style="text-align:center;" href="relatorios.php">📊 Exportar Auditoria em CSV</a>
            </div>
        </div>

        <div class="card">
            <div class="card-title">📦 Últimos Cursos Configurados</div>
            <?php if (empty($recent_cursos)): ?>
                <p class="text-muted text-sm">Nenhum curso adicionado até ao momento.</p>
            <?php else: ?>
                <table class="table" style="font-size:13px;">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_cursos as $rc): ?>
                            <tr>
                                <td style="font-weight:600;"><?= h($rc['titulo']) ?></td>
                                <td>
                                    <span class="badge <?= $rc['estado'] === 'publicado' ? 'badge-green' : 'badge-gray' ?>">
                                        <?= ucfirst($rc['estado']) ?>
                                    </span>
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