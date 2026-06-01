<?php
require_once 'includes/auth.php';
auth_check();
$u = current_user();

// Marcar todas como lidas
if (isset($_GET['marcar_todas'])) {
    DB::query('UPDATE notificacoes SET lida=1 WHERE utilizador_id=?', [$u['id']]);
    redirect(APP_URL . '/notificacoes.php');
}

$notifs = DB::fetchAll(
    'SELECT * FROM notificacoes WHERE utilizador_id=? ORDER BY criada_em DESC',
    [$u['id']]
);
// Marcar todas como lidas ao ver
DB::query('UPDATE notificacoes SET lida=1 WHERE utilizador_id=?', [$u['id']]);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Notificações — SMAS CyberAcademy</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/topbar.php'; ?>
<div class="layout">
<?php include 'includes/sidebar.php'; ?>
<div class="main">
  <div class="page-header" style="display:flex;align-items:center;justify-content:space-between">
    <div>
      <div class="page-title">🔔 Notificações</div>
      <div class="page-sub">Todas as suas notificações e avisos.</div>
    </div>
  </div>
  <div class="card" style="max-width:680px">
    <?php if (empty($notifs)): ?>
      <p class="text-muted">Nenhuma notificação.</p>
    <?php else: ?>
      <?php foreach ($notifs as $n):
        $icons = ['🏆','📚','⚠️','📬','✅'];
        $icon = $icons[array_search(substr($n['titulo'],0,2), ['🏆','📚','⚠️','📬','✅']) ?: 0] ?? '📬';
      ?>
      <div class="notif-item">
        <div class="notif-icon" style="background:var(--blue-50);font-size:20px"><?= mb_substr($n['titulo'],0,2) ?></div>
        <div style="flex:1">
          <div style="font-size:13px;font-weight:600;color:var(--text)"><?= h($n['titulo']) ?></div>
          <div style="font-size:12px;color:var(--text-2);margin-top:2px"><?= h($n['mensagem']) ?></div>
          <div style="font-size:11px;color:var(--text-3);margin-top:4px"><?= date('d M Y · H:i', strtotime($n['criada_em'])) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
</div>
<script src="js/app.js"></script>
</body>
</html>
