<?php
require_once '../includes/auth.php';
admin_check();

$total_users = DB::fetchOne('SELECT COUNT(*) c FROM utilizadores WHERE perfil="formando" AND ativo=1')['c'] ?? 0;
$total_cursos = DB::fetchOne('SELECT COUNT(*) c FROM formacoes')['c'] ?? 0;
$total_certificados = DB::fetchOne('SELECT COUNT(*) c FROM certificados')['c'] ?? 0;
$media_global = DB::fetchOne('SELECT ROUND(AVG(percentagem),0) avg FROM progresso')['avg'] ?? 0;

$recent_cursos = DB::fetchAll('SELECT * FROM formacoes ORDER BY criado_em DESC LIMIT 4');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo — CyberAcademy</title>

    <link rel="stylesheet" href="../css/style.css?v=<?= time() ?>">
</head>
<body>

<?php include '../includes/topbar.php'; ?>

<div class="layout">

    <?php include '../includes/sidebar.php'; ?>

    <div class="main">

        <div class="page-header">
            <div class="page-title">⚙️ Painel de Controlo Global</div>
            <div class="page-sub">
                Administração, gestão de matrizes de conformidade e conteúdos do portal.
            </div>
        </div>

        <div class="grid4 metrics">

            <div class="metric">
                <div class="metric-val"><?= $total_users ?></div>
                <div class="metric-label">Colaboradores Ativos</div>
            </div>

            <div class="metric">
                <div class="metric-val"><?= $total_cursos ?></div>
                <div class="metric-label">Cursos Estruturados</div>
            </div>

            <div class="metric">
                <div class="metric-val"><?= $total_certificados ?></div>
                <div class="metric-label">Diplomas Emitidos</div>
            </div>

            <div class="metric">
                <div class="metric-val"><?= $media_global ?>%</div>
                <div class="metric-label">Progresso Médio Geral</div>
            </div>

        </div>

        <div class="grid2">

            <div class="card">

                <div class="card-title">
                    🚀 Atalhos de Gestão
                </div>

                <p class="text-muted">
                    Usa as ligações abaixo para criar novos cursos ou gerir equipas.
                </p>

                <div style="display:flex;flex-direction:column;gap:12px;margin-top:20px;">

                    <a class="btn btn-primary"
                       href="formacoes.php">
                        📦 Criar / Editar Cursos
                    </a>

                    <a class="btn btn-secondary"
                       href="utilizadores.php">
                        👥 Gerir Contas de Utilizadores
                    </a>

                    <a class="btn btn-secondary"
                       href="relatorios.php">
                        📊 Relatórios e Auditoria
                    </a>

                </div>

            </div>

            <div class="card">

                <div class="card-title">
                    📦 Últimos Cursos Configurados
                </div>

                <?php if (empty($recent_cursos)): ?>

                    <p class="text-muted">
                        Nenhum curso adicionado até ao momento.
                    </p>

                <?php else: ?>

                    <table class="table">

                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Estado</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($recent_cursos as $rc): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($rc['titulo']) ?>
                                </td>

                                <td>

                                    <span class="badge <?= ($rc['estado'] === 'publicado') ? 'badge-green' : 'badge-gray' ?>">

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