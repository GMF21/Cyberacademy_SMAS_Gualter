<?php
require_once '../includes/auth.php';
admin_check();
require_once '../includes/config_helper.php';

$msg = $err = '';

// ── Função auxiliar para upload de imagem de assinatura ──
function upload_assinatura(string $field_name, string $chave_path): ?string {
    if (empty($_FILES[$field_name]['name'])) return null;

    $file    = $_FILES[$field_name];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['png', 'jpg', 'jpeg', 'webp', 'svg'];

    if (!in_array($ext, $allowed)) return 'Formato inválido. Use PNG, JPG ou SVG.';
    if ($file['size'] > 2 * 1024 * 1024) return 'Ficheiro demasiado grande (máx. 2MB).';

    $upload_dir = __DIR__ . '/../uploads/assinaturas/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

    $filename = $chave_path . '_' . time() . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
        return 'Erro ao guardar. Verifica permissões da pasta uploads/assinaturas/.';
    }
    return 'uploads/assinaturas/' . $filename;
}

// ── GRAVAR ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $campos_texto = [
        'app_name', 'org_nome', 'org_sigla', 'org_email',
        'org_telefone', 'org_morada', 'org_site',
        'diploma_rodape', 'diploma_validade_meses', 'cor_principal',
        'assinatura_ti_nome', 'assinatura_diretor_nome',
    ];

    foreach ($campos_texto as $chave) {
        $valor = trim($_POST[$chave] ?? '');
        DB::query(
            'INSERT INTO configuracoes (chave, valor) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)',
            [$chave, $valor]
        );
    }

    // Logo principal
    if (!empty($_FILES['logo']['name'])) {
        $ext     = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $allowed = ['png', 'jpg', 'jpeg', 'gif', 'svg', 'webp'];
        if (!in_array($ext, $allowed)) {
            $err = 'Formato de logo não suportado.';
        } elseif ($_FILES['logo']['size'] > 2 * 1024 * 1024) {
            $err = 'Logo não pode exceder 2 MB.';
        } else {
            $upload_dir = __DIR__ . '/../uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $filename = 'logo_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $filename)) {
                DB::query(
                    'INSERT INTO configuracoes (chave, valor) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE valor = VALUES(valor)',
                    ['logo_path', 'uploads/' . $filename]
                );
            } else {
                $err = 'Erro ao guardar o logo.';
            }
        }
    }

    // Assinatura TI
    $res_ti = upload_assinatura('assinatura_ti', 'assinatura_ti');
    if (is_string($res_ti) && str_starts_with($res_ti, 'uploads/')) {
        DB::query('INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)',
            ['assinatura_ti_path', $res_ti]);
    } elseif ($res_ti !== null) {
        $err = $res_ti;
    }

    // Assinatura Diretor
    $res_dir = upload_assinatura('assinatura_diretor', 'assinatura_diretor');
    if (is_string($res_dir) && str_starts_with($res_dir, 'uploads/')) {
        DB::query('INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)',
            ['assinatura_diretor_path', $res_dir]);
    } elseif ($res_dir !== null) {
        $err = $res_dir;
    }

    if (!$err) $msg = 'Definições guardadas com sucesso!';
}

// ── Carregar valores atuais ──
$cfg = DB::fetchAll('SELECT chave, valor FROM configuracoes');
$c   = array_column($cfg, 'valor', 'chave');

function val(array $c, string $k, string $fb = ''): string {
    return htmlspecialchars($c[$k] ?? $fb, ENT_QUOTES, 'UTF-8');
}
function img_url(array $c, string $k): string {
    $path = $c[$k] ?? '';
    if ($path && file_exists(__DIR__ . '/../' . $path)) {
        return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
    }
    return '';
}

$logo_url     = img_url($c, 'logo_path');
$ass_ti_url   = img_url($c, 'assinatura_ti_path');
$ass_dir_url  = img_url($c, 'assinatura_diretor_path');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Definições — CyberAcademy</title>
<link rel="stylesheet" href="../css/style.css">
<style>
.settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media(max-width:900px){ .settings-grid{ grid-template-columns:1fr; } }
.section-card { background:white; border:1px solid var(--border); border-radius:var(--radius-lg); padding:28px; }
.section-title { font-size:14px; font-weight:700; color:#1e3a8a; margin-bottom:20px; padding-bottom:10px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:8px; }
.form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.img-preview-box {
    width:140px; height:80px;
    border:2px dashed #e2e8f0; border-radius:10px;
    display:flex; align-items:center; justify-content:center;
    background:#f8fafc; overflow:hidden; cursor:pointer;
    transition:border-color .2s; flex-shrink:0;
}
.img-preview-box:hover { border-color:#1d4ed8; }
.img-preview-box img { max-width:100%; max-height:100%; object-fit:contain; }
.img-placeholder { text-align:center; color:#94a3b8; font-size:11px; }
.img-placeholder span { font-size:24px; display:block; }
.color-row { display:flex; align-items:center; gap:10px; }
.color-row input[type=color] { width:44px; height:44px; border:1px solid var(--border); border-radius:8px; padding:2px; cursor:pointer; }
.color-row input[type=text] { flex:1; }
.hint { font-size:11px; color:#94a3b8; margin-top:4px; }
.save-bar { position:sticky; bottom:0; background:white; border-top:1px solid var(--border); padding:16px 0; margin-top:24px; display:flex; justify-content:flex-end; gap:10px; z-index:10; }
</style>
</head>
<body>
<?php include '../includes/topbar.php'; ?>
<div class="layout">
<?php include '../includes/sidebar.php'; ?>
<div class="main">

    <div class="page-header">
        <div>
            <div class="page-title">⚙️ Definições da Plataforma</div>
            <div class="page-sub">Configura o nome, logo, contactos, assinaturas e comportamento geral da academia.</div>
        </div>
    </div>

    <?php if ($msg): ?>
        <div style="background:#dcfce7;border:1px solid #16a34a;color:#15803d;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-weight:600;">✅ <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div style="background:#fee2e2;border:1px solid #dc2626;color:#991b1b;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-weight:600;">❌ <?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <form action="definicoes.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div class="settings-grid">

            <!-- ── IDENTIDADE ── -->
            <div class="section-card">
                <div class="section-title">🏢 Identidade da Organização</div>

                <div class="form-group">
                    <label class="form-label">Nome da Plataforma</label>
                    <input type="text" class="form-input" name="app_name" value="<?= val($c,'app_name','SMAS CyberAcademy') ?>" placeholder="Ex: SMAS CyberAcademy">
                    <div class="hint">Aparece no título das páginas.</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nome da Organização</label>
                        <input type="text" class="form-input" name="org_nome" value="<?= val($c,'org_nome') ?>" placeholder="Nome completo">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sigla</label>
                        <input type="text" class="form-input" name="org_sigla" value="<?= val($c,'org_sigla') ?>" placeholder="Ex: SMAS">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Cor Principal</label>
                    <div class="color-row">
                        <input type="color" id="colorPicker" value="<?= val($c,'cor_principal','#1d4ed8') ?>"
                               oninput="document.getElementById('corHex').value=this.value">
                        <input type="text" class="form-input" name="cor_principal" id="corHex"
                               value="<?= val($c,'cor_principal','#1d4ed8') ?>" placeholder="#1d4ed8"
                               oninput="document.getElementById('colorPicker').value=this.value">
                    </div>
                </div>
            </div>

            <!-- ── LOGO ── -->
            <div class="section-card">
                <div class="section-title">🖼️ Logo da Plataforma</div>
                <div style="display:flex;gap:20px;align-items:flex-start;">
                    <div>
                        <div class="img-preview-box" style="width:120px;height:120px;" onclick="document.getElementById('logoInput').click()">
                            <?php if ($logo_url): ?>
                                <img src="<?= htmlspecialchars($logo_url) ?>" id="logoPreviewImg" alt="Logo">
                            <?php else: ?>
                                <div class="img-placeholder" id="logoPlaceholder"><span>🖼️</span>Sem logo</div>
                                <img src="" id="logoPreviewImg" alt="" style="display:none;max-width:100%;max-height:100%;object-fit:contain;">
                            <?php endif; ?>
                        </div>
                        <div class="hint" style="text-align:center;margin-top:6px;">Clica para alterar</div>
                    </div>
                    <div style="flex:1;">
                        <input type="file" name="logo" id="logoInput" accept="image/*" style="display:none"
                               onchange="previewImg(this,'logoPreviewImg','logoPlaceholder')">
                        <p style="font-size:13px;color:#64748b;line-height:1.7;">
                            PNG, JPG, SVG, WEBP<br>Máx. 2 MB<br>
                            Recomendado: fundo transparente.
                        </p>
                        <?php if ($logo_url): ?><div style="font-size:12px;color:#15803d;font-weight:600;margin-top:8px;">✅ Logo ativo</div><?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ── CONTACTOS ── -->
            <div class="section-card">
                <div class="section-title">📬 Contactos</div>

                <div class="form-group">
                    <label class="form-label">Email Geral / Verificação</label>
                    <input type="email" class="form-input" name="org_email" value="<?= val($c,'org_email') ?>" placeholder="informat@smas.pt">
                    <div class="hint">Aparece nos diplomas como email de verificação.</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Telefone</label>
                    <input type="text" class="form-input" name="org_telefone" value="<?= val($c,'org_telefone') ?>" placeholder="+351 296 000 000">
                </div>
                <div class="form-group">
                    <label class="form-label">Site</label>
                    <input type="url" class="form-input" name="org_site" value="<?= val($c,'org_site') ?>" placeholder="https://www.smas.pt">
                </div>
                <div class="form-group">
                    <label class="form-label">Morada</label>
                    <input type="text" class="form-input" name="org_morada" value="<?= val($c,'org_morada') ?>" placeholder="Rua Exemplo, 1 — Ponta Delgada">
                </div>
            </div>

            <!-- ── DIPLOMA ── -->
            <div class="section-card">
                <div class="section-title">📜 Configurações do Diploma</div>

                <div class="form-group">
                    <label class="form-label">Texto do Rodapé</label>
                    <input type="text" class="form-input" name="diploma_rodape"
                           value="<?= val($c,'diploma_rodape','SMAS CyberAcademy — Auditoria Interna') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Validade do Certificado (meses)</label>
                    <input type="number" class="form-input" name="diploma_validade_meses"
                           value="<?= val($c,'diploma_validade_meses','12') ?>"
                           min="1" max="120" style="max-width:120px;">
                    <div class="hint">Ex: 12 = válido 1 ano a partir da data de emissão.</div>
                </div>

                <div style="background:#f1f5f9;border-radius:8px;padding:14px;margin-top:8px;">
                    <div style="font-size:11px;font-weight:700;color:#94a3b8;letter-spacing:1px;text-transform:uppercase;margin-bottom:8px;">Pré-visualização do rodapé</div>
                    <div style="font-family:monospace;font-size:11px;color:#64748b;text-align:center;">
                        Código: <strong style="color:#0f172a;">XXXX-XXXX</strong>
                        &nbsp;·&nbsp; Verificar em <span id="previewEmail"><?= val($c,'org_email','informat@smas.pt') ?></span>
                    </div>
                </div>
            </div>

        </div>

        <!-- ── ASSINATURAS (linha completa) ── -->
        <div class="section-card" style="margin-top:20px;">
            <div class="section-title">✍️ Assinaturas no Diploma</div>
            <p style="font-size:13px;color:#64748b;margin-bottom:20px;">
                Carrega as imagens das assinaturas (fundo transparente PNG recomendado). Se estiver em branco, a assinatura não aparece no diploma.
            </p>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:30px;">

                <!-- Assinatura TI -->
                <div>
                    <div style="font-weight:600;font-size:13px;margin-bottom:12px;color:#1e3a8a;">👨‍💻 Responsável pelo TI</div>
                    <div style="display:flex;gap:16px;align-items:flex-start;">
                        <div>
                            <div class="img-preview-box" onclick="document.getElementById('assTiInput').click()">
                                <?php if ($ass_ti_url): ?>
                                    <img src="<?= htmlspecialchars($ass_ti_url) ?>" id="assTiImg" alt="Assinatura TI">
                                <?php else: ?>
                                    <div class="img-placeholder" id="assTiPlaceholder"><span>✍️</span>Sem imagem</div>
                                    <img src="" id="assTiImg" alt="" style="display:none;max-width:100%;max-height:100%;object-fit:contain;">
                                <?php endif; ?>
                            </div>
                            <div class="hint" style="text-align:center;margin-top:4px;">Clica para carregar</div>
                        </div>
                        <div style="flex:1;">
                            <input type="file" name="assinatura_ti" id="assTiInput" accept="image/*" style="display:none"
                                   onchange="previewImg(this,'assTiImg','assTiPlaceholder')">
                            <div class="form-group">
                                <label class="form-label" style="font-size:12px;">Nome / Cargo</label>
                                <input type="text" class="form-input" name="assinatura_ti_nome"
                                       value="<?= val($c,'assinatura_ti_nome','Responsável pelo TI') ?>"
                                       placeholder="Ex: João Silva">
                                <div class="hint">Aparece por baixo da assinatura no diploma.</div>
                            </div>
                            <?php if ($ass_ti_url): ?>
                                <div style="font-size:11px;color:#15803d;font-weight:600;margin-top:4px;">✅ Assinatura ativa</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Assinatura Diretor -->
                <div>
                    <div style="font-weight:600;font-size:13px;margin-bottom:12px;color:#1e3a8a;">🏛️ Diretor Delegado</div>
                    <div style="display:flex;gap:16px;align-items:flex-start;">
                        <div>
                            <div class="img-preview-box" onclick="document.getElementById('assDirInput').click()">
                                <?php if ($ass_dir_url): ?>
                                    <img src="<?= htmlspecialchars($ass_dir_url) ?>" id="assDirImg" alt="Assinatura Diretor">
                                <?php else: ?>
                                    <div class="img-placeholder" id="assDirPlaceholder"><span>✍️</span>Sem imagem</div>
                                    <img src="" id="assDirImg" alt="" style="display:none;max-width:100%;max-height:100%;object-fit:contain;">
                                <?php endif; ?>
                            </div>
                            <div class="hint" style="text-align:center;margin-top:4px;">Clica para carregar</div>
                        </div>
                        <div style="flex:1;">
                            <input type="file" name="assinatura_diretor" id="assDirInput" accept="image/*" style="display:none"
                                   onchange="previewImg(this,'assDirImg','assDirPlaceholder')">
                            <div class="form-group">
                                <label class="form-label" style="font-size:12px;">Nome / Cargo</label>
                                <input type="text" class="form-input" name="assinatura_diretor_nome"
                                       value="<?= val($c,'assinatura_diretor_nome','Diretor Delegado') ?>"
                                       placeholder="Ex: Maria Santos">
                                <div class="hint">Aparece por baixo da assinatura no diploma.</div>
                            </div>
                            <?php if ($ass_dir_url): ?>
                                <div style="font-size:11px;color:#15803d;font-weight:600;margin-top:4px;">✅ Assinatura ativa</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- ── Barra de Gravação ── -->
        <div class="save-bar">
            <a href="../index.php" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">💾 Guardar Todas as Definições</button>
        </div>

    </form>
</div>
</div>

<script>
function previewImg(input, imgId, placeholderId) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById(imgId);
        const ph  = document.getElementById(placeholderId);
        img.src = e.target.result;
        img.style.display = 'block';
        if (ph) ph.style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
}

document.querySelector('input[name="org_email"]').addEventListener('input', function() {
    document.getElementById('previewEmail').textContent = this.value || 'informat@smas.pt';
});
</script>
</body>
</html>
