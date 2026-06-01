<?php
require_once 'includes/auth.php';
auth_check();
$u = current_user();

// Marcar todas as notificações do utilizador como lidas ao aceder à página
DB::query('UPDATE notificacoes SET lida = 1 WHERE utilizador_id = ?', [$u['id']]);

// Procurar o histórico de notificações
$notifs = DB::fetchAll('SELECT * FROM notificacoes WHERE utilizador_id = ? ORDER BY criada_em DESC', [$u['id']]);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Notificações — CyberAcademy</title>
<link rel="stylesheet" href="css/style.css">
<style>
    .notif-container { max-width: 680px; margin: 0 auto; }
    .notif-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 16px; margin-bottom: 12px; display: flex; gap: 16px; align-items: flex-start; }
    .notif-icon { width: 42px; height: 42px; border-radius: var(--radius); background: var(--blue-50); display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
</style>
</head>
<body>
<?php include 'includes/topbar.php'; ?>
<div class="layout">
<?php include 'includes/sidebar.php'; ?>
<div class="main">

    <div class="notif-container">
        <div class="page-header">
            <div>
                <div class="page-title">🔔 Central de Notificações</div>
                <div class="page-sub">Mantém-te a par das atualizações de segurança e mensagens da administração.</div>
            </div>
        </div>

        <?php if (empty($notifs)): ?>
            <div class="card text-muted" style="text-align:center; padding:30px;">
                Não tens nenhuma notificação de momento.
            </div>
        <?php else: ?>
            <?php foreach ($notifs as $n): ?>
                <div class="notif-card">
                    <div class="notif-icon">
                        <?php 
                            // Detetar ícone com base no título ou mensagem
                            if (strpos($n['titulo'], '🏆') !== false) echo '🏆';
                            elseif (strpos($n['titulo'], '📚') !== false) echo '📚';
                            elseif (strpos($n['titulo'], '⚠️') !== false) echo '⚠️';
                            else echo '📬';
                        ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-size:14px; font-weight:600; color:var(--text); margin-bottom:4px;"><?= h($n['titulo']) ?></div>
                        <div style="font-size:13px; color:var(--text-2); line-height:1.4;"><?= nl2br(h($n['mensagem'])) ?></div>
                        <div class="text-xs text-muted" style="margin-top:8px;"><?= date('d/m/Y \à\s H:i', strtotime($n['criada_em'])) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>
</div>
</body>
</html>