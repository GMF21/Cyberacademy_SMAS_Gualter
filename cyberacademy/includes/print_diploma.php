<?php
/**
 * includes/print_diploma.php
 * Variável disponível: $certificado (array da BD com formando_nome, curso_nome, etc.)
 */
require_once __DIR__ . '/config_helper.php';

// ── Dados do certificado ──
$nome_aluno    = $certificado['formando_nome']      ?? 'N/D';
$num_mec       = $certificado['num_mecanografico']  ?? '';
$nome_curso    = $certificado['curso_nome']          ?? 'N/D';
$codigo_val    = $certificado['codigo_validacao']    ?? '';
$emitido_raw   = $certificado['emitido_em']          ?? date('Y-m-d H:i:s');
$duracao_horas = $certificado['duracao_horas']       ?? null;
$total_modulos = $certificado['total_modulos']       ?? null;

// ── Configs da BD ──
$org_nome        = cfg('org_nome',       'Serviços Municipalizados de Água e Saneamento');
$org_sigla       = cfg('org_sigla',      'SMAS');
$org_email       = cfg('org_email',      'informat@smas.pt');
$app_name        = cfg('app_name',       'SMAS CyberAcademy');
$diploma_rodape  = cfg('diploma_rodape', 'SMAS CyberAcademy — Auditoria Interna');
$validade_meses  = (int) cfg('diploma_validade_meses', '12');
$cor_principal   = cfg('cor_principal',  '#1d4ed8');
$logo_url        = cfg_logo_url();

// Assinaturas (só mostra se o ficheiro existir)
$ass_ti_nome    = cfg('assinatura_ti_nome',      'Responsável pelo TI');
$ass_dir_nome   = cfg('assinatura_diretor_nome', 'Diretor Delegado');

$ass_ti_path    = cfg('assinatura_ti_path', '');
$ass_dir_path   = cfg('assinatura_diretor_path', '');

function sig_url(string $path): string {
    if (!$path) return '';
    $abs = __DIR__ . '/../' . $path;
    if (!file_exists($abs)) return '';
    return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
}
$ass_ti_url  = sig_url($ass_ti_path);
$ass_dir_url = sig_url($ass_dir_path);
$tem_assinaturas = $ass_ti_url || $ass_dir_url;

// ── Datas ──
$data_emissao  = date('d M Y', strtotime($emitido_raw));
$data_validade = date('d M Y', strtotime("+{$validade_meses} months", strtotime($emitido_raw)));

// ── Escape ──
$nome_aluno_h  = htmlspecialchars($nome_aluno,   ENT_QUOTES, 'UTF-8');
$num_mec_h     = htmlspecialchars($num_mec,      ENT_QUOTES, 'UTF-8');
$nome_curso_h  = htmlspecialchars($nome_curso,   ENT_QUOTES, 'UTF-8');
$codigo_h      = htmlspecialchars($codigo_val,   ENT_QUOTES, 'UTF-8');
$org_nome_h    = htmlspecialchars($org_nome,     ENT_QUOTES, 'UTF-8');
$org_sigla_h   = htmlspecialchars($org_sigla,    ENT_QUOTES, 'UTF-8');
$org_email_h   = htmlspecialchars($org_email,    ENT_QUOTES, 'UTF-8');
$cor_h         = htmlspecialchars($cor_principal,ENT_QUOTES, 'UTF-8');
$primeiro_nome = htmlspecialchars(strtok($nome_aluno, ' '), ENT_QUOTES, 'UTF-8');

// Duração
if ($duracao_horas)  $duracao_str = $duracao_horas . ' horas';
elseif ($total_modulos) $duracao_str = $total_modulos . ' módulos';
else $duracao_str = '—';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Diploma — <?= $nome_aluno_h ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Source+Sans+3:wght@300;400;600&display=swap');
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root { --cor: <?= $cor_h ?>; }

body { font-family: 'Source Sans 3', Arial, sans-serif; background: #f8fafc; color: #0f172a; min-height: 100vh; display: flex; flex-direction: column; align-items: center; padding: 30px 20px 40px; }

.screen-header { text-align: center; margin-bottom: 28px; width: 100%; max-width: 760px; }
.screen-header .emoji-big { font-size: 52px; display: block; margin-bottom: 12px; }
.screen-header h1 { font-family: 'Playfair Display', Georgia, serif; font-size: 26px; color: #1a3a6b; margin-bottom: 8px; }
.screen-header p { color: #64748b; font-size: 15px; line-height: 1.5; }

.diploma-outer { width: 100%; max-width: 760px; }
.diploma-card { background: #fffdf5; border: 2px solid #c9a84c; border-radius: 14px; padding: 40px 48px; position: relative; box-shadow: 0 0 0 6px rgba(201,168,76,0.10), 0 8px 40px rgba(0,0,0,0.10); }

.diploma-card .c { position: absolute; width: 36px; height: 36px; border: 2px solid #c9a84c; }
.diploma-card .c-tl { top: 8px; left: 8px; border-right: none; border-bottom: none; border-radius: 4px 0 0 0; }
.diploma-card .c-tr { top: 8px; right: 8px; border-left: none; border-bottom: none; border-radius: 0 4px 0 0; }
.diploma-card .c-bl { bottom: 8px; left: 8px; border-right: none; border-top: none; border-radius: 0 0 0 4px; }
.diploma-card .c-br { bottom: 8px; right: 8px; border-left: none; border-top: none; border-radius: 0 0 4px 0; }

.diploma-icon { width: 76px; height: 76px; background: linear-gradient(135deg, #1a3a6b, var(--cor)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 34px; margin: 0 auto 18px; box-shadow: 0 4px 16px rgba(0,0,0,0.20); overflow: hidden; }
.diploma-icon img { width: 100%; height: 100%; object-fit: contain; padding: 8px; }

.cert-label { text-align: center; font-size: 10px; font-weight: 600; letter-spacing: 3px; text-transform: uppercase; color: #c9a84c; margin-bottom: 12px; }
.student-name { font-family: 'Playfair Display', Georgia, serif; font-size: 32px; font-weight: 700; text-align: center; color: #0f172a; margin-bottom: 4px; line-height: 1.2; }
.student-meta { text-align: center; font-size: 12px; color: #94a3b8; margin-bottom: 10px; font-family: monospace; letter-spacing: 0.5px; }
.cert-desc { text-align: center; color: #64748b; font-size: 14px; margin-bottom: 8px; }
.course-name { font-family: 'Playfair Display', Georgia, serif; font-size: 19px; font-weight: 600; text-align: center; color: var(--cor); margin-bottom: 8px; line-height: 1.35; }
.program-info { text-align: center; color: #64748b; font-size: 13px; line-height: 1.6; }
.program-info strong { color: #1e3a8a; font-weight: 700; }

.divider { height: 1px; background: linear-gradient(90deg, transparent, #c9a84c 30%, #c9a84c 70%, transparent); margin: 20px 0; }

.stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; margin-bottom: 18px; }
.stat-cell { padding: 12px 8px; text-align: center; border-right: 1px solid #e2e8f0; }
.stat-cell:last-child { border-right: none; }
.stat-lbl { font-size: 8px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: #94a3b8; margin-bottom: 5px; }
.stat-val { font-family: 'Playfair Display', Georgia, serif; font-size: 14px; font-weight: 700; color: #0f172a; }

/* Assinaturas */
.signatures-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 18px; margin-bottom: 18px; }
.sig-cell { text-align: center; }
.sig-img-wrap { height: 60px; display: flex; align-items: flex-end; justify-content: center; margin-bottom: 6px; }
.sig-img-wrap img { max-height: 60px; max-width: 180px; object-fit: contain; }
.sig-line { border-top: 1px solid #cbd5e1; padding-top: 6px; }
.sig-name { font-size: 11px; font-weight: 700; color: #1e3a8a; }
.sig-cargo { font-size: 10px; color: #94a3b8; }

.verify-bar { background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 16px; font-family: 'Courier New', Courier, monospace; font-size: 11px; color: #64748b; text-align: center; word-break: break-all; }
.verify-bar strong { color: #0f172a; font-weight: 700; }

.action-row { display: flex; gap: 12px; justify-content: center; margin-top: 28px; }
.btn { display: inline-flex; align-items: center; gap: 8px; padding: 11px 22px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; border: none; text-decoration: none; font-family: inherit; transition: background-color 0.15s ease, color 0.15s ease; }

.btn-main-action { background-color: #60a5fa; color: #0f172a; }
.btn-main-action:hover { background-color: #1e40af; color: #ffffff; }
.btn-secondary { background: #fff; color: #64748b; border: 1px solid #e2e8f0; }
.btn-secondary:hover { background: #f8fafc; color: #475569; border-color: #cbd5e1; }

/* ── CONFIGURAÇÃO DE IMPRESSÃO ULTRA-CENTRADA (PORTRAIT) ── */
@media print {
    @page { 
        size: A4 portrait; 
        margin: 0; 
    }
    html, body { 
        background: #ffffff !important; 
        width: 100% !important;
        height: 100% !important;
        overflow: hidden !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    body {
        display: flex !important;
        align-items: center !important;     /* Centra verticalmente na folha física */
        justify-content: center !important;   /* Centra horizontalmente na folha física */
    }
    .screen-header, .action-row { 
        display: none !important; 
    }
    .diploma-outer { 
        max-width: 100% !important; 
        width: 185mm !important;   /* Medidas milimétricas fixas ideais para A4 Portrait */
        height: 265mm !important;  /* Deixa margens simétricas exatas em toda a volta */
        padding: 0 !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }
    .diploma-card { 
        background: #fffdf5 !important;
        border: 2pt solid #c9a84c !important; 
        border-radius: 12pt !important; 
        box-shadow: none !important; 
        padding: 30pt 32pt !important; 
        height: 100% !important;   
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important; 
        box-sizing: border-box !important;
    }
    
    .course-name {
        color: #1e3a8a !important; 
        font-size: 21px !important;
    }
    
    .divider {
        margin: 12px 0 !important;
    }
    .signatures-row {
        margin-top: 12px !important;
        margin-bottom: 12px !important;
    }
}
</style>
</head>
<body>

<div class="screen-header">
    <span class="emoji-big">🎉</span>
    <h1>Parabéns, <?= $primeiro_nome ?>!</h1>
    <p>Concluíste a formação com sucesso. O teu certificado foi emitido e está disponível para download.</p>
</div>

<div class="diploma-outer">
    <div class="diploma-card">
        <div class="c c-tl"></div><div class="c c-tr"></div>
        <div class="c c-bl"></div><div class="c c-br"></div>

        <div class="diploma-icon">
            <?php if ($logo_url): ?>
                <img src="<?= htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8') ?>" alt="Logo">
            <?php else: ?>🛡️<?php endif; ?>
        </div>

        <div>
            <div class="cert-label">Certificado de Conclusão</div>
            <div class="student-name"><?= $nome_aluno_h ?></div>
            <?php if ($num_mec_h): ?>
                <div class="student-meta">Nº Mecanográfico: <?= $num_mec_h ?></div>
            <?php endif; ?>
        </div>

        <div>
            <p class="cert-desc">concluiu com aproveitamento a formação em cibersegurança</p>
            <div class="course-name"><?= $nome_curso_h ?></div>
            <p class="program-info">
                no âmbito do programa de formação NIS 2 dos<br>
                <strong><?= $org_nome_h ?> (<?= $org_sigla_h ?>)</strong>
            </p>
        </div>

        <div class="divider"></div>

        <div class="stats-grid">
            <div class="stat-cell">
                <div class="stat-lbl">Data de Conclusão</div>
                <div class="stat-val"><?= $data_emissao ?></div>
            </div>
            <div class="stat-cell">
                <div class="stat-lbl">Duração</div>
                <div class="stat-val"><?= htmlspecialchars($duracao_str, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <div class="stat-cell">
                <div class="stat-lbl">Válido Até</div>
                <div class="stat-val"><?= $data_validade ?></div>
            </div>
        </div>

        <?php if ($tem_assinaturas): ?>
        <div class="signatures-row">
            <div class="sig-cell">
                <div class="sig-img-wrap">
                    <?php if ($ass_ti_url): ?>
                        <img src="<?= htmlspecialchars($ass_ti_url, ENT_QUOTES, 'UTF-8') ?>" alt="Assinatura TI">
                    <?php endif; ?>
                </div>
                <div class="sig-line">
                    <div class="sig-name"><?= htmlspecialchars($ass_ti_nome, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="sig-cargo"><?= $org_sigla_h ?> — Segurança da Informação</div>
                </div>
            </div>
            <div class="sig-cell">
                <div class="sig-img-wrap">
                    <?php if ($ass_dir_url): ?>
                        <img src="<?= htmlspecialchars($ass_dir_url, ENT_QUOTES, 'UTF-8') ?>" alt="Assinatura Diretor">
                    <?php endif; ?>
                </div>
                <div class="sig-line">
                    <div class="sig-name"><?= htmlspecialchars($ass_dir_nome, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="sig-cargo"><?= $org_sigla_h ?> — Direção</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="verify-bar">
            Código de verificação: <strong><?= $codigo_h ?></strong>
            &nbsp;·&nbsp; Verificar em <?= $org_email_h ?>
        </div>
    </div>
</div>

<div class="action-row">
    <button class="btn btn-main-action" onclick="window.print()">
        ⬇ Descarregar PDF
    </button>

    <button class="btn btn-secondary" onclick="if(window.opener){window.close();}else{window.location.href='certificados.php';}">
        ← Voltar ao dashboard
    </button>
</div>

</body>
</html>