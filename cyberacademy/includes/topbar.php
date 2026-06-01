<?php
// 1. Inicialização segura da sessão
if (session_status() === PHP_SESSION_NONE) { 
    if (function_exists('session_start_secure')) {
        session_start_secure(); 
    } else {
        session_start();
    }
}

// 2. Captura segura do utilizador ligado (evita crash se current_user() falhar)
$u = null;
if (function_exists('current_user')) {
    $u = current_user();
}
if (!$u && isset($_SESSION['user'])) {
    $u = $_SESSION['user'];
}

// Valores padrão caso a sessão esteja vazia ou falhe
$u_id     = $u['id'] ?? 0;
$u_nome   = $u['nome'] ?? 'Utilizador';
$u_perfil = $u['perfil'] ?? 'Formando';

// 3. Contagem de notificações segura
$alertas = 0;
if ($u_id > 0 && function_exists('notif_count')) {
    $alertas = notif_count($u_id);
}

// 4. Definição segura das constantes globais
$app_name_clean = defined('APP_NAME') ? APP_NAME : 'SMAS CyberAcademy';
$app_url_clean  = defined('APP_URL') ? APP_URL : '..'; 
?>

<div class="topbar" style="display: flex; justify-content: space-between; align-items: center; background: #0b1e33; color: white; padding: 12px 24px; height: 60px; width: 100%; box-sizing: border-box;">
    
    <div class="topbar-brand" style="font-weight: 700; font-size: 18px; display: flex; align-items: center; gap: 8px;">
        <img src="/cyberacademy/uploads/logo.png" alt="" style="height:50px;width:auto;object-fit:contain;">
    </div>
    
    <div style="display: flex; align-items: center; gap: 20px;">
        <a href="<?= htmlspecialchars($app_url_clean, ENT_QUOTES, 'UTF-8') ?>/notificacoes.php" style="text-decoration: none; position: relative; font-size: 18px; color: white;">
            🔔
            <?php if ($alertas > 0): ?>
                <span style="position: absolute; top: -8px; right: -8px; background: #dc3545; color: white; font-size: 10px; padding: 2px 6px; border-radius: 10px; font-weight: bold;">
                    <?= (int)$alertas ?>
                </span>
            <?php endif; ?>
        </a>
        
        <div style="text-align: right; line-height: 1.2;">
            <div style="font-size: 14px; font-weight: 600; color: white;">
                <?= htmlspecialchars($u_nome, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div style="font-size: 10px; color: #a0aec0; text-transform: uppercase; font-weight: bold; letter-spacing: 0.5px;">
                <?= htmlspecialchars($u_perfil, ENT_QUOTES, 'UTF-8') ?>
            </div>
        </div>
        
        <a href="<?= htmlspecialchars($app_url_clean, ENT_QUOTES, 'UTF-8') ?>/logout.php" style="background: #dc3545; color: white; border: none; text-decoration: none; font-size: 12px; font-weight: 600; padding: 6px 14px; border-radius: 4px; transition: background 0.2s;">
            Sair
        </a>
    </div>
</div>