<?php
require_once 'includes/auth.php';
auth_check();
$u = current_user();

$formacoes = DB::fetchAll(
    'SELECT f.*, p.estado as prog_estado, p.percentagem, p.concluido_em,
            (SELECT COUNT(*) FROM modulos WHERE formacao_id=f.id) as total_mods,
            (SELECT COUNT(*) FROM modulos_vistos mv JOIN modulos m ON m.id=mv.modulo_id WHERE mv.utilizador_id=? AND m.formacao_id=f.id) as mods_vistos
     FROM formacoes f
     LEFT JOIN progresso p ON p.formacao_id=f.id AND p.utilizador_id=?
     WHERE f.estado="publicado"
     ORDER BY f.id ASC',
    [$u['id'], $u['id']]
);

$quizzes_hist = DB::fetchAll(
    'SELECT rq.*, q.titulo as quiz_titulo, f.titulo as form_titulo
     FROM resultados_quiz rq
     JOIN quizzes q ON q.id=rq.quiz_id
     JOIN modulos m ON m.id=q.modulo_id
     JOIN formacoes f ON f.id=m.formacao_id
     WHERE rq.utilizador_id=?
     ORDER BY rq.realizado_em DESC
     LIMIT 10',
    [$u['id']]
);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>O meu progresso — SMAS CyberAcademy</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/topbar.php'; ?>
<div class="layout">
<?php include 'includes/sidebar.php'; ?>
<div class="main">
  <div class="page-header">
    <div class="page-title">📈 O meu progresso</div>
    <div class="page-sub">Acompanhe a evolução das suas formações e quizzes.</div>
  </div>

  <div class="grid2" style="margin-bottom:20px">
    <div class="card">
      <div class="card-title">📋 Estado por formação</div>
      <?php foreach ($formacoes as $f):
        $estado = $f['prog_estado'] ?? 'nao_iniciado';
        $pct    = (int)($f['percentagem'] ?? 0);
        $badge  = match($estado) {
          'concluido'    => ['badge-green', '✅ Concluído'],
          'em_curso'     => ['badge-blue',  '▶ '.$pct.'%'],
          default        => ['badge-gray',  'Não iniciado'],
        };
        $fill_cls = match($estado) { 'concluido'=>'green', 'em_curso'=>'', default=>'amber' };
      ?>
      <div style="margin-bottom:16px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
          <div style="font-size:13px;font-weight:600"><?= h($f['titulo']) ?></div>
          <span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span>
        </div>
        <div class="progress" style="margin-bottom:4px">
          <div class="progress-fill <?= $fill_cls ?>" data-width="<?= $pct ?>" style="width:0"></div>
        </div>
        <div class="text-sm text-muted">
          <?= $f['mods_vistos'] ?>/<?= $f['total_mods'] ?> módulos vistos
          <?php if ($f['concluido_em']): ?> · Concluído em <?= date('d M Y', strtotime($f['concluido_em'])) ?><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="card-title">🎯 Histórico de quizzes</div>
      <?php if (empty($quizzes_hist)): ?>
        <p class="text-muted text-sm">Ainda não realizou nenhum quiz.</p>
      <?php else: ?>
      <table class="table">
        <thead>
          <tr><th>Formação</th><th>Quiz</th><th>Nota</th><th>Data</th></tr>
        </thead>
        <tbody>
          <?php foreach ($quizzes_hist as $r): ?>
          <tr>
            <td class="text-sm"><?= h(mb_substr($r['form_titulo'],0,25)) ?>…</td>
            <td class="text-sm"><?= h(mb_substr($r['quiz_titulo'],0,20)) ?>…</td>
            <td>
              <span class="badge <?= $r['aprovado'] ? 'badge-green' : 'badge-red' ?>">
                <?= $r['pontuacao'] ?>%
              </span>
            </td>
            <td class="text-sm text-muted"><?= date('d/m/Y', strtotime($r['realizado_em'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
</div>
<script src="js/app.js"></script>
</body>
</html>
