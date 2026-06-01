<?php
require_once 'includes/auth.php';
auth_check();
$u = current_user();

// Estatísticas do utilizador sincronizadas com as tabelas reais
$total_pub = DB::fetchOne('SELECT COUNT(*) c FROM formacoes WHERE estado="publicado"')['c'] ?? 0;
$concluidas = DB::fetchOne('SELECT COUNT(*) c FROM progresso WHERE utilizador_id=? AND estado="concluido"', [$u['id']])['c'] ?? 0;
$em_curso   = DB::fetchOne('SELECT COUNT(*) c FROM progresso WHERE utilizador_id=? AND estado="em_curso"',  [$u['id']])['c'] ?? 0;
$quiz_avg   = DB::fetchOne('SELECT ROUND(AVG(pontuacao),0) avg FROM resultados_quiz WHERE utilizador_id=? AND aprovado=1', [$u['id']])['avg'] ?? 0;

// Formações com progresso
$formacoes = DB::fetchAll(
  'SELECT f.*, p.estado as prog_estado, p.percentagem
   FROM formacoes f
   LEFT JOIN progresso p ON p.formacao_id=f.id AND p.utilizador_id=?
   WHERE f.estado="publicado"
   ORDER BY f.prazo_conclusao ASC, f.id ASC
   LIMIT 6',
  [$u['id']]
);

// Próximo prazo
$proximo = null;
foreach ($formacoes as $f) {
  if ($f['prazo_conclusao'] && ($f['prog_estado'] ?? '') !== 'concluido') {
    $proximo = $f; break;
  }
}

// Notificações recentes
$notifs = DB::fetchAll('SELECT * FROM notificacoes WHERE utilizador_id=? ORDER BY criada_em DESC LIMIT 3', [$u['id']]);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — SMAS CyberAcademy</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/topbar.php'; ?>
<div class="layout">
<?php include 'includes/sidebar.php'; ?>
<div class="main">
  
  <div class="page-header">
    <div>
      <div class="page-title">Olá, <?= h($u['nome']) ?> 👋</div>
      <div class="page-sub">Garante a tua conformidade e expande o teu conhecimento em segurança.</div>
    </div>
  </div>

  <div class="grid-3">
    <div class="card stat-card">
      <div class="stat-num text-blue"><?= $total_pub ?></div>
      <div class="stat-label">Cursos Disponíveis</div>
    </div>
    <div class="card stat-card">
      <div class="stat-num text-green"><?= $concluidas ?></div>
      <div class="stat-label">Cursos Concluídos</div>
    </div>
    <div class="card stat-card">
      <div class="stat-num text-amber"><?= $quiz_avg ?>%</div>
      <div class="stat-label">Média nos Quizzes</div>
    </div>
  </div>

  <div class="dashboard-split">
    <div style="flex:1; display:flex; flex-direction:column; gap:16px">
      <div style="font-size:16px; font-weight:700">📚 Os teus Cursos Recentes</div>
      
      <?php if (empty($formacoes)): ?>
        <div class="card text-muted">Ainda não tens nenhuma formação iniciada.</div>
      <?php else: ?>
        <div class="grid-2">
          <?php foreach ($formacoes as $f): 
            $pct = $f['percentagem'] ?? 0;
            $estado = $f['prog_estado'] ?? 'pendente';
            $badge = match($estado) { 'concluido'=>['badge-green','Concluído'], 'em_curso'=>['badge-blue','Em curso'], default=>['badge-gray','Não iniciado'] };
          ?>
          <div class="card">
            <div style="display:flex; justify-content:space-between; margin-bottom:8px">
              <span class="badge badge-gray"><?= h($f['categoria']) ?></span>
              <span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span>
            </div>
            <div style="font-size:14px; font-weight:700; margin-bottom:12px"><?= h($f['titulo']) ?></div>
            
            <div style="display:flex; align-items:center; gap:10px">
              <div class="progress" style="flex:1">
                <div class="progress-fill" style="width: <?= $pct ?>%"></div>
              </div>
              <span class="text-sm text-muted" style="font-weight:600"><?= $pct ?>%</span>
            </div>
            <div style="margin-top:14px">
              <a class="btn btn-sm w-100 text-center" href="formacoes.php?id=<?= $f['id'] ?>">Aceder ao Curso</a>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div style="width:320px; display:flex; flex-direction:column; gap:16px">
      <?php if ($proximo): ?>
      <div class="card" style="background:var(--red-50); border:1px solid var(--red-700)">
        <div style="font-weight:700; color:var(--red-700); margin-bottom:4px">⚠️ Atenção ao Prazo</div>
        <div class="text-sm" style="color:var(--text)"><?= h($proximo['titulo']) ?></div>
        <div class="text-xs text-muted" style="margin-top:6px">Termina em: <strong><?= date('d/m/Y', strtotime($proximo['prazo_conclusao'])) ?></strong></div>
      </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-title">🔔 Avisos Recentes</div>
        <?php if (!empty($notifs)): ?>
          <?php foreach ($notifs as $n): ?>
          <div style="padding:10px 0; border-bottom:1px solid var(--border); display:flex; gap:10px">
            <div style="flex:1">
              <div style="font-size:13px; font-weight:<?= $n['lida']?400:600 ?>; color:var(--text);"><?= h($n['titulo']) ?></div>
              <div class="text-xs text-muted"><?= date('d M · H:i', strtotime($n['criada_em'])) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted text-sm">Nenhuma notificação.</p>
        <?php endif; ?>
        <div style="margin-top:12px">
          <a class="btn btn-sm btn-secondary" href="notificacoes.php">Ver todas</a>
        </div>
      </div>

      <div class="card">
        <div class="card-title">🎖 Conquistas</div>
        <div style="display:flex; flex-wrap:wrap; gap:8px">
          <span class="badge <?= $concluidas >= 1 ? 'badge-green' : 'badge-gray' ?>">⭐ Primeiro Curso</span>
          <span class="badge <?= $concluidas >= 3 ? 'badge-green' : 'badge-gray' ?>">🔥 Consistente</span>
          <span class="badge <?= $quiz_avg >= 90 ? 'badge-green' : 'badge-gray' ?>">🎯 Mente Brilhante</span>
        </div>
      </div>
    </div>
  </div>

</div>
</div>
</body>
</html>