<?php
require_once '../includes/auth.php';
admin_check();

// ── Exportar CSV ──
if (isset($_GET['export'])) {
    $rows = DB::fetchAll(
        'SELECT u.nome, u.email, u.departamento,
                f.titulo formacao, p.estado, p.percentagem, p.concluido_em,
                (SELECT MAX(rq.pontuacao) FROM resultados_quiz rq JOIN quizzes q ON q.id=rq.quiz_id JOIN modulos m ON m.id=q.modulo_id WHERE rq.utilizador_id=u.id AND m.formacao_id=f.id) melhor_quiz
         FROM utilizadores u
         CROSS JOIN formacoes f
         LEFT JOIN progresso p ON p.utilizador_id=u.id AND p.formacao_id=f.id
         WHERE u.perfil="formando" AND u.ativo=1 AND f.estado="publicado"
         ORDER BY u.nome, f.titulo'
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=relatorio_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
    fputcsv($out, ['Nome','Email','Departamento','Formação','Estado','Progresso (%)','Concluído em','Melhor quiz (%)']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['nome'], $r['email'], $r['departamento'] ?? '',
            $r['formacao'], $r['estado'] ?? 'nao_iniciado',
            $r['percentagem'] ?? 0,
            $r['concluido_em'] ? date('d/m/Y', strtotime($r['concluido_em'])) : '',
            $r['melhor_quiz'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

// ── Enviar lembretes (email) ──
if (isset($_POST['enviar_lembretes'])) {
    // Encontrar utilizadores com formações pendentes
    $pendentes = DB::fetchAll(
        'SELECT DISTINCT u.nome, u.email, f.titulo, f.prazo_conclusao
         FROM utilizadores u
         JOIN formacoes f ON f.estado="publicado"
         LEFT JOIN progresso p ON p.utilizador_id=u.id AND p.formacao_id=f.id
         WHERE u.ativo=1 AND u.perfil="formando"
           AND (p.estado IS NULL OR p.estado!="concluido")
           AND f.prazo_conclusao IS NOT NULL AND f.prazo_conclusao >= CURDATE()'
    );
    $count = 0;
    foreach ($pendentes as $p) {
        // Criar notificação interna
        $uid = DB::fetchOne('SELECT id FROM utilizadores WHERE email=?', [$p['email']])['id'] ?? null;
        if ($uid) {
            DB::query('INSERT INTO notificacoes (utilizador_id, titulo, mensagem) VALUES (?,?,?)', [
                $uid,
                '⚠️ Lembrete: ' . $p['titulo'],
                'Tem a formação "' . $p['titulo'] . '" pendente. Prazo: ' . date('d/m/Y', strtotime($p['prazo_conclusao'])) . '.',
            ]);
            $count++;
        }
    }
    $_SESSION['flash'] = "$count lembretes enviados.";
    redirect(APP_URL . '/admin/relatorios.php');
}

$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);

// ── Dados ──
$total_formandos = DB::fetchOne('SELECT COUNT(*) c FROM utilizadores WHERE ativo=1 AND perfil="formando"')['c'];
$taxa_geral      = DB::fetchOne('SELECT ROUND(AVG(percentagem),0) avg FROM progresso')['avg'] ?? 0;
$quiz_avg        = DB::fetchOne('SELECT ROUND(AVG(pontuacao),0) avg FROM resultados_quiz')['avg'] ?? 0;
$total_certs     = DB::fetchOne('SELECT COUNT(*) c FROM certificados')['c'];

// Phishing stats (simulado — adaptar se tiver módulo de phishing)
$phishing_clicks = 8; // % — alimentar da base de dados se implementado

$depts = DB::fetchAll(
    'SELECT u.departamento, COUNT(DISTINCT u.id) total_users,
            ROUND(AVG(IFNULL(p.percentagem,0)),0) media
     FROM utilizadores u
     LEFT JOIN progresso p ON p.utilizador_id=u.id
     WHERE u.ativo=1 AND u.perfil="formando" AND u.departamento IS NOT NULL
     GROUP BY u.departamento ORDER BY media DESC'
);

$users_detail = DB::fetchAll(
    'SELECT u.nome, u.email, u.departamento,
            ROUND(AVG(IFNULL(p.percentagem,0)),0) media_pct,
            SUM(CASE WHEN p.estado="concluido" THEN 1 ELSE 0 END) concluidas,
            MAX(u.ultimo_login) ultimo_login
     FROM utilizadores u
     LEFT JOIN progresso p ON p.utilizador_id=u.id
     WHERE u.ativo=1 AND u.perfil="formando"
     GROUP BY u.id ORDER BY media_pct ASC
     LIMIT 20'
);

$formacoes_kpi = DB::fetchAll(
    'SELECT f.titulo, f.prazo_conclusao,
            COUNT(DISTINCT u.id) total_users,
            SUM(CASE WHEN p.estado="concluido" THEN 1 ELSE 0 END) concluiram,
            ROUND(AVG(IFNULL(p.percentagem,0)),0) media_pct
     FROM formacoes f
     CROSS JOIN utilizadores u ON u.ativo=1 AND u.perfil="formando"
     LEFT JOIN progresso p ON p.utilizador_id=u.id AND p.formacao_id=f.id
     WHERE f.estado="publicado"
     GROUP BY f.id ORDER BY media_pct ASC'
);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Relatórios — Admin CyberAcademy</title>
<link rel="stylesheet" href="../css/style.css">
<style>
@media print {
  .topbar,.sidebar,.no-print{display:none!important}
  body{background:#fff}
}
</style>
</head>
<body>
<?php include '../includes/topbar.php'; ?>
<div class="layout">
<?php include '../includes/sidebar.php'; ?>
<div class="main">
  <?php if ($flash): ?><div class="alert alert-success"><?= h($flash) ?></div><?php endif; ?>

  <div class="page-header no-print" style="display:flex;align-items:center;justify-content:space-between">
    <div>
      <div class="page-title">📈 Relatórios e Conformidade NIS 2</div>
      <div class="page-sub">Gerado em <?= date('d/m/Y H:i') ?></div>
    </div>
    <div style="display:flex;gap:8px">
      <a class="btn btn-sm btn-primary" href="?export=1">⬇ Exportar CSV</a>
      <button class="btn btn-sm" onclick="window.print()">🖨 Imprimir PDF</button>
      <form method="POST" style="display:inline">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <button class="btn btn-sm" name="enviar_lembretes" value="1"
                onclick="return confirm('Enviar lembretes a todos os utilizadores com formações pendentes?')">
          📧 Enviar lembretes
        </button>
      </form>
    </div>
  </div>

  <!-- KPIs principais -->
  <div class="metrics">
    <div class="metric">
      <div class="metric-icon" style="background:<?= $taxa_geral>=95?'var(--green-50)':'var(--amber-50)' ?>">📊</div>
      <div class="metric-val" style="color:<?= $taxa_geral>=95?'var(--green-700)':'#b45309' ?>"><?= $taxa_geral ?>%</div>
      <div class="metric-label">Formação anual concluída</div>
      <div class="metric-sub" style="color:<?= $taxa_geral>=95?'var(--green-600)':'var(--red-700)' ?>">Meta NIS 2: ≥ 95% <?= $taxa_geral>=95?'✓':'⚠' ?></div>
    </div>
    <div class="metric">
      <div class="metric-icon" style="background:<?= $quiz_avg>=70?'var(--green-50)':'var(--amber-50)' ?>">🎯</div>
      <div class="metric-val"><?= $quiz_avg ?>%</div>
      <div class="metric-label">Quiz médio global</div>
      <div class="metric-sub">Meta: ≥ 70%</div>
    </div>
    <div class="metric">
      <div class="metric-icon" style="background:var(--green-50)">🏆</div>
      <div class="metric-val"><?= $total_certs ?></div>
      <div class="metric-label">Certificados emitidos</div>
    </div>
    <div class="metric">
      <div class="metric-icon" style="background:var(--blue-50)">👥</div>
      <div class="metric-val"><?= $total_formandos ?></div>
      <div class="metric-label">Formandos ativos</div>
    </div>
  </div>

  <div class="grid2">
    <!-- Conformidade NIS 2 -->
    <div class="card">
      <div class="card-title">✅ Conformidade NIS 2 — Formação</div>
      <div class="kpi-item <?= $taxa_geral>=95?'kpi-ok':'kpi-warn' ?>">
        <div>
          <div style="font-size:13px;font-weight:600">Formação anual (≥ 95%)</div>
          <div class="text-sm text-muted">Atual: <?= $taxa_geral ?>%</div>
        </div>
        <span class="badge <?= $taxa_geral>=95?'badge-green':'badge-amber' ?>"><?= $taxa_geral>=95?'✓ OK':'⚠ Atenção' ?></span>
      </div>
      <div class="kpi-item kpi-ok">
        <div>
          <div style="font-size:13px;font-weight:600">Registos de formação mantidos</div>
          <div class="text-sm text-muted">Base de dados ativa</div>
        </div>
        <span class="badge badge-green">✓ OK</span>
      </div>
      <div class="kpi-item kpi-ok">
        <div>
          <div style="font-size:13px;font-weight:600">Certificados emitidos</div>
          <div class="text-sm text-muted"><?= $total_certs ?> certificados</div>
        </div>
        <span class="badge badge-green">✓ OK</span>
      </div>
      <div class="kpi-item <?= $quiz_avg>=70?'kpi-ok':'kpi-warn' ?>">
        <div>
          <div style="font-size:13px;font-weight:600">Quiz médio ≥ 70%</div>
          <div class="text-sm text-muted">Atual: <?= $quiz_avg ?>%</div>
        </div>
        <span class="badge <?= $quiz_avg>=70?'badge-green':'badge-amber' ?>"><?= $quiz_avg>=70?'✓ OK':'⚠' ?></span>
      </div>
    </div>

    <!-- Por departamento -->
    <div class="card">
      <div class="card-title">📊 Conclusão por departamento</div>
      <?php foreach ($depts as $d): $pct = (int)($d['media']??0); ?>
      <div class="dept-bar">
        <span class="dept-name"><?= h($d['departamento']) ?> <small class="text-muted">(<?= $d['total_users'] ?>)</small></span>
        <div class="dept-track">
          <div class="dept-fill" style="width:<?= $pct ?>%;background:<?= $pct>=80?'var(--green-600)':($pct>=50?'var(--blue-700)':'#f59e0b') ?>"></div>
        </div>
        <span class="dept-pct"><?= $pct ?>%</span>
      </div>
      <?php endforeach; ?>
      <?php if (empty($depts)): ?><p class="text-muted text-sm">Sem dados de departamentos.</p><?php endif; ?>
    </div>
  </div>

  <!-- Formações KPI -->
  <div class="card" style="margin-top:16px">
    <div class="card-title">📋 Estado por formação</div>
    <table class="table">
      <thead><tr><th>Formação</th><th>Prazo</th><th>Formandos</th><th>Concluíram</th><th>Taxa</th><th>Média</th></tr></thead>
      <tbody>
      <?php foreach ($formacoes_kpi as $f):
        $taxa = $f['total_users'] > 0 ? round($f['concluiram']/$f['total_users']*100) : 0;
      ?>
      <tr>
        <td style="font-weight:600"><?= h($f['titulo']) ?></td>
        <td class="text-sm"><?= $f['prazo_conclusao'] ? date('d/m/Y', strtotime($f['prazo_conclusao'])) : '—' ?></td>
        <td><?= $f['total_users'] ?></td>
        <td><?= $f['concluiram'] ?></td>
        <td>
          <span class="badge <?= $taxa>=80?'badge-green':($taxa>=50?'badge-blue':'badge-amber') ?>"><?= $taxa ?>%</span>
        </td>
        <td><?= $f['media_pct'] ?>%</td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Utilizadores (amostra) -->
  <div class="card" style="margin-top:16px">

    <div class="card-actions">

        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">

            <a href="<?= APP_URL ?>/admin/dashboard.php"
               class="btn btn-secondary">
                ⬅ Voltar ao Dashboard
            </a>

            <div class="card-title" style="margin-bottom:0">
                👥 Progresso por utilizador (últimos 20 com menor progresso)
            </div>

        </div>

        <a class="btn btn-sm btn-primary no-print"
           href="?export=1">
            ⬇ Exportar completo
        </a>

    </div>
    <table class="table">
      <thead><tr><th>Nome</th><th>Departamento</th><th>Progresso médio</th><th>Concluídas</th><th>Último acesso</th></tr></thead>
      <tbody>
      <?php foreach ($users_detail as $u): ?>
      <tr>
        <td style="font-weight:600"><?= h($u['nome']) ?></td>
        <td><?= h($u['departamento'] ?? '—') ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:8px">
            <div class="progress" style="width:80px">
              <div class="progress-fill <?= (int)$u['media_pct']>=80?'green':((int)$u['media_pct']>=50?'':'amber') ?>"
                   style="width:<?= $u['media_pct'] ?>%"></div>
            </div>
            <span class="text-sm"><?= $u['media_pct'] ?>%</span>
          </div>
        </td>
        <td><?= $u['concluidas'] ?></td>
        <td class="text-sm text-muted">
          <?= $u['ultimo_login'] ? date('d/m/Y H:i', strtotime($u['ultimo_login'])) : 'Nunca' ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</div>
<script src="../js/app.js"></script>
</body>
</html>
