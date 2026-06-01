<?php
require_once 'includes/auth.php';
auth_check();
$u = current_user();

if (isset($_GET['print'])) {
    while (ob_get_level() > 0) ob_end_clean();

    // Remove espaços em branco que possam vir no URL
    $print_id = trim($_GET['print']);

    $certificado = DB::fetchOne('
        SELECT
            c.*,
            f.titulo        AS curso_nome,
            f.categoria,
            f.duracao_horas,
            u.nome          AS formando_nome,
            u.num_mecanografico,
            COUNT(m.id)     AS total_modulos
        FROM certificados c
        JOIN formacoes    f ON f.id = c.formacao_id
        JOIN utilizadores u ON u.id = c.utilizador_id
        LEFT JOIN modulos m ON m.formacao_id = f.id
        WHERE TRIM(c.codigo_validacao) = ?
          AND c.utilizador_id   = ?
        GROUP BY c.id
    ', [$print_id, $u['id']]);

    if (!$certificado) {
        die('Erro: Certificado inválido ou não pertence a este utilizador.');
    }

    $path = __DIR__ . '/includes/print_diploma.php';
    if (!file_exists($path)) {
        die('Erro: ficheiro includes/print_diploma.php não encontrado.');
    }

    include $path;
    exit;
}

$certificados = DB::fetchAll('
    SELECT c.*, f.titulo AS formacao_titulo, f.categoria
    FROM certificados c
    JOIN formacoes f ON f.id = c.formacao_id
    WHERE c.utilizador_id = ?
    ORDER BY c.emitido_em DESC
', [$u['id']]);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Os Meus Certificados — CyberAcademy</title>
<link rel="stylesheet" href="css/style.css">
<style>
    .cert-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 20px; }
    .cert-card { background: white; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 24px; position: relative; border-top: 4px solid #16a34a; }
    .badge-stamp { position: absolute; top: 20px; right: 20px; font-size: 32px; opacity: 0.8; }
    
    /* Força o botão de impressão a aparecer corretamente ignorando conflitos do style.css */
    .btn-print-fixed {
        background-color: #1d4ed8 !important;
        color: #ffffff !important;
        padding: 8px 14px !important;
        font-weight: 600 !important;
        border-radius: 6px !important;
        text-decoration: none !important;
        display: inline-block !important;
        font-size: 13px !important;
        line-height: 1.2 !important;
        border: none !important;
        opacity: 1 !important;
        visibility: visible !important;
    }
    .btn-print-fixed:hover {
        background-color: #1e40af !important;
        color: #ffffff !important;
    }
</style>
</head>
<body>
<?php include 'includes/topbar.php'; ?>
<div class="layout">
<?php include 'includes/sidebar.php'; ?>
<div class="main">

    <div class="page-header">
        <div>
            <div class="page-title">📜 Os Meus Certificados</div>
            <div class="page-sub">Consulta e valida as tuas certificações oficiais de formação em cibersegurança.</div>
        </div>
    </div>

    <?php if (empty($certificados)): ?>
        <div class="card text-muted" style="text-align:center; padding:40px; background: white;">
            Ainda não possui nenhum curso elegível para certificação. Conclua os módulos e testes a 100% para emitir os diplomas.
        </div>
    <?php else: ?>
        <div class="cert-grid">
            <?php foreach ($certificados as $c): ?>
                <div class="cert-card">
                    <div class="badge-stamp">🎖️</div>
                    <span style="margin-bottom:12px; display:inline-block; background:#dcfce7; color:#15803d; padding:4px 8px; border-radius:4px; font-size:12px; font-weight:600;">
                        <?= htmlspecialchars($c['categoria'] ?? 'Formação', ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <h3 style="font-size:16px; font-weight:700; color:#1e3a8a; margin-bottom:8px; max-width:260px; min-height:44px; line-height:1.4;">
                        <?= htmlspecialchars($c['formacao_titulo'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <p style="margin-bottom:16px; font-size:14px; color:#64748b;">
                        Atribuído a: <strong><?= htmlspecialchars($u['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </p>
                    <div style="background:#f1f5f9; padding:10px; border-radius:6px; font-family:monospace; font-size:11px; color:#475569;">
                        ID de Validação: <span style="color:#0f172a; font-weight:700;"><?= htmlspecialchars(trim($c['codigo_validacao']), ENT_QUOTES, 'UTF-8') ?></span><br>
                        Emitido em: <?= date('d/m/Y H:i', strtotime($c['emitido_em'])) ?>
                    </div>
                    <div style="margin-top:16px; text-align:right;">
                        <a href="certificados.php?print=<?= urlencode(trim($c['codigo_validacao'])) ?>"
                           target="_blank"
                           class="btn-print-fixed">
                            🖨️ Imprimir Diploma
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>
</div>
</body>
</html>