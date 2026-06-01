<?php
require_once 'includes/auth.php';
auth_check();
$u = current_user();

$fid = (int)($_GET['id'] ?? 0);

// ============================================================
// MODO 1: VISUALIZADOR DE UM CURSO ESPECÍFICO
// ============================================================
if ($fid > 0) {
    // Validar se o curso existe e está publicado
    $formacao = DB::fetchOne('SELECT * FROM formacoes WHERE id = ? AND estado = "publicado"', [$fid]);
    if (!$formacao) {
        redirect(APP_URL . '/formacoes.php');
    }

    // Obter todos os módulos desta formação
    $modulos = DB::fetchAll('SELECT * FROM modulos WHERE formacao_id = ? ORDER BY ordem ASC', [$fid]);
    
    // Obter todos os conteúdos dos módulos de uma só vez para mapeamento
    $conteudos_raw = [];
    if (!empty($modulos)) {
        $mod_ids = array_column($modulos, 'id');
        $in_clause = implode(',', array_fill(0, count($mod_ids), '?'));
        $conteudos_raw = DB::fetchAll("SELECT * FROM conteudos WHERE modulo_id IN ($in_clause) ORDER BY ordem ASC", $mod_ids);
    }

    // Organizar os conteúdos por módulo_id
    $conteudos_por_modulo = [];
    foreach ($conteudos_raw as $c) {
        $conteudos_por_modulo[$c['modulo_id']][] = $c;
    }

    // Identificar quais os módulos que o formando já marcou como vistos
    $vistos_raw = DB::fetchAll('SELECT modulo_id FROM modulos_vistos WHERE utilizador_id = ?', [$u['id']]);
    $vistos = array_column($vistos_raw, 'modulo_id');

    // Selecionar o módulo atual (por omissão o primeiro ou o passado via GET)
    $mid = (int)($_GET['mod'] ?? 0);
    $modulo_atual = null;
    foreach ($modulos as $m) {
        if ($m['id'] === $mid) {
            $modulo_atual = $m;
            break;
        }
    }
    if (!$modulo_atual && !empty($modulos)) {
        $modulo_atual = $modulos[0];
        $mid = $modulo_atual['id'];
    }

    // Processar marcação de conclusão do módulo
    if (isset($_GET['concluir_modulo']) && $modulo_atual) {
        // Registar na tabela pivot se ainda não existir
        if (!in_array($mid, $vistos)) {
            DB::query('INSERT IGNORE INTO modulos_vistos (utilizador_id, modulo_id) VALUES (?, ?)', [$u['id'], $mid]);
            $vistos[] = $mid;
            
            // Recalcular progresso geral desta formação
            $total_mods = count($modulos);
            $total_vistos = DB::fetchOne('
                SELECT COUNT(*) c FROM modulos_vistos mv 
                JOIN modulos m ON m.id = mv.modulo_id 
                WHERE mv.utilizador_id = ? AND m.formacao_id = ?', [$u['id'], $fid])['c'] ?? 0;
            
            $pct = $total_mods > 0 ? round(($total_vistos / $total_mods) * 100) : 0;
            $estado_prog = ($pct >= 100) ? 'concluido' : 'em_curso';
            $concluido_data = ($pct >= 100) ? date('Y-m-d H:i:s') : null;

            // Atualizar ou inserir na tabela progresso
            DB::query('
                INSERT INTO progresso (utilizador_id, formacao_id, estado, percentagem, concluido_em) 
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE estado = VALUES(estado), percentagem = VALUES(percentagem), concluido_em = VALUES(concluido_em)',
                [$u['id'], $fid, $estado_prog, $pct, $concluido_data]
            );

            // Se concluiu a formação a 100%, gerar automaticamente o certificado de conformidade
            if ($pct >= 100) {
                $existe_cert = DB::fetchOne('SELECT id FROM certificados WHERE utilizador_id = ? AND formacao_id = ?', [$u['id'], $fid]);
                if (!$existe_cert) {
                    $codigo = strtoupper(bin2hex(random_bytes(6)));
                    DB::query('INSERT INTO certificados (utilizador_id, formacao_id, codigo_validacao) VALUES (?, ?, ?)', [$u['id'], $fid, $codigo]);
                    
                    // Injetar uma notificação de sucesso
                    DB::query('INSERT INTO notificacoes (utilizador_id, titulo, mensagem) VALUES (?, ?, ?)', [
                        $u['id'], 
                        '🏆 Certificado Emitido!', 
                        'Parabéns! Concluíste com sucesso o curso: ' . $formacao['titulo']
                    ]);
                }
            }
        }
        redirect(APP_URL . "/formacoes.php?id=$fid&mod=$mid");
    }

    // Verificar se existe um quiz associado a este módulo específico
    $quiz = DB::fetchOne('SELECT * FROM quizzes WHERE modulo_id = ?', [$mid]);
    $resultado_quiz = $quiz ? DB::fetchOne('SELECT * FROM resultados_quiz WHERE utilizador_id = ? AND quiz_id = ? ORDER BY data_tentativa DESC LIMIT 1', [$u['id'], $quiz['id']]) : null;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($modulo_atual['titulo'] ?? $formacao['titulo']) ?> — CyberAcademy</title>
<link rel="stylesheet" href="css/style.css">
<style>
    .viewer-layout { display: flex; height: calc(100vh - 60px); overflow: hidden; }
    .viewer-sidebar { width: 320px; border-right: 1px solid var(--border); background: var(--surface-2); overflow-y: auto; padding: 20px 10px; }
    .viewer-content { flex: 1; overflow-y: auto; padding: 30px; background: #ffffff; color: var(--text); }
    .mod-item { padding: 12px; border-radius: var(--radius); margin-bottom: 6px; cursor: pointer; text-decoration: none; display: block; color: var(--text); border: 1px solid transparent; }
    .mod-item:hover { background: var(--gray-100); }
    .mod-item.active { background: var(--blue-50); border-color: var(--blue-100); color: var(--blue-900); font-weight: 600; }
    .content-block { margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid var(--border); }
</style>
</head>
<body>
<?php include 'includes/topbar.php'; ?>
<div class="viewer-layout">
    
    <div class="viewer-sidebar">
        <div style="padding: 0 10px 15px; border-bottom: 1px solid var(--border); margin-bottom: 15px;">
            <a href="formacoes.php" style="font-size: 13px; color: var(--text-2); text-decoration: none;">← Voltar aos cursos</a>
            <h3 style="font-size: 16px; font-weight: 700; margin-top: 8px; color: var(--text);"><?= h($formacao['titulo']) ?></h3>
        </div>

        <?php if (empty($modulos)): ?>
            <p class="text-muted" style="padding:10px;">Brevemente serão adicionados módulos.</p>
        <?php else: ?>
            <?php foreach ($modulos as $index => $m): 
                $is_visto = in_array($m['id'], $vistos);
                $is_active = ($m['id'] === $mid);
            ?>
                <a class="mod-item <?= $is_active ? 'active' : '' ?>" href="formacoes.php?id=<?= $fid ?>&mod=<?= $m['id'] ?>">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size: 13px;">Módulo <?= $index + 1 ?>: <?= h($m['titulo']) ?></span>
                        <span><?= $is_visto ? '✅' : '⚪' ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="viewer-content">
        <?php if ($modulo_atual): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h2 style="font-size: 22px; font-weight: 700; color: var(--blue-900); m-0"><?= h($modulo_atual['titulo']) ?></h2>
                
                <?php
                // Bloquear encerramento se houver quiz sem aprovação
                $quiz_bloqueante = $quiz && (!$resultado_quiz || !$resultado_quiz['aprovado']);
                ?>
                <?php if (!in_array($mid, $vistos)): ?>
                    <?php if ($quiz_bloqueante): ?>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span class="btn btn-success" style="opacity:0.4; cursor:not-allowed; pointer-events:none;" title="Aprovação no quiz obrigatória">
                                🔒 Concluir Módulo
                            </span>
                            <span style="font-size:12px; color:#dc2626; font-weight:600;">⚠️ Completa o quiz com aproveitamento primeiro</span>
                        </div>
                    <?php else: ?>
                        <a class="btn btn-success" href="formacoes.php?id=<?= $fid ?>&mod=<?= $mid ?>&concluir_modulo=1">✔ Marcar Módulo como Concluído</a>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="badge badge-green" style="padding:8px 12px; font-size:13px;">★ Módulo Concluído</span>
                <?php endif; ?>
            </div>

            <?php 
            $conteudos = $conteudos_por_modulo[$mid] ?? [];
            if (empty($conteudos) && !$quiz): 
            ?>
                <div class="card text-muted">Este módulo ainda não possui conteúdos de leitura ou vídeo associados.</div>
            <?php else: ?>
                <?php foreach ($conteudos as $c): ?>
                    <div class="content-block">
                        <h4 style="font-size:16px; font-weight:600; margin-bottom:10px; color:var(--text);"><?= h($c['titulo']) ?></h4>
                        <?php if ($c['descricao']): ?>
                            <p style="font-size:14px; line-height:1.6; color:var(--text-2);"><?= nl2br(h($c['descricao'])) ?></p>
                        <?php endif; ?>

                        <?php if ($c['tipo'] === 'video' && $c['ficheiro_path']): ?>
                            <div style="background:#000; border-radius:var(--radius-lg); overflow:hidden; margin-top:15px; max-width:800px;">
                                <video width="100%" height="auto" controls controlsList="nodownload">
                                    <source src="uploads/videos/<?= h($c['ficheiro_path']) ?>" type="video/mp4">
                                    O seu navegador não suporta a reprodução de vídeo.
                                </video>
                            </div>
                        <?php elseif ($c['tipo'] === 'pdf' && $c['ficheiro_path']): ?>
                            <div style="margin-top:15px; display:flex; align-items:center; gap:12px;" class="card">
                                <span style="font-size:24px;">📄</span>
                                <div>
                                    <div style="font-size:14px; font-weight:600;">Documento de Apoio / Manual</div>
                                    <a href="uploads/pdfs/<?= h($c['ficheiro_path']) ?>" target="_blank" class="text-sm" style="color:var(--blue-700); font-weight:600;">Abrir ficheiro PDF numa nova janela →</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <?php if ($quiz): ?>
                    <div style="margin-top:40px; padding:24px; border:1px solid var(--blue-100); background:var(--blue-50); border-radius:var(--radius-lg);">
                        <h3 style="font-size:18px; font-weight:700; color:var(--blue-900); margin-bottom:8px;">🎯 Avaliação de Conhecimentos</h3>
                        <p class="text-sm text-muted">Responde às perguntas do módulo para validar a tua compreensão do tema.</p>
                        
                        <div style="margin-top:16px;">
                            <?php if ($resultado_quiz): ?>
                                <div style="display:flex; align-items:center; gap:15px; margin-bottom:15px;">
                                    <div style="font-size:14px;">Último resultado: <strong class="<?= $resultado_quiz['aprovado'] ? 'text-green' : 'text-red' ?>"><?= $resultado_quiz['pontuacao'] ?>%</strong></div>
                                    <span class="badge <?= $resultado_quiz['aprovado'] ? 'badge-green' : 'badge-red' ?>"><?= $resultado_quiz['aprovado'] ? 'Aprovado' : 'Não Aprovado' ?></span>
                                </div>
                            <?php endif; ?>
                            <a class="btn btn-primary" href="quiz.php?qid=<?= $quiz['id'] ?>">Iniciar Quiz do Módulo</a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        <?php else: ?>
            <div class="card text-muted">Selecione um módulo no menu lateral para iniciar a sua formação.</div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>

<?php
// ============================================================
// MODO 2: LISTAGEM GERAL DE CURSOS (PORTAL DO FORMANDO)
// ============================================================
exit;
} // Fecha o bloco if($fid)

// Obter todas as formações ativas com contagens e progressos agregados
$cursos = DB::fetchAll('
    SELECT f.*, 
           (SELECT COUNT(*) FROM modulos WHERE formacao_id = f.id) as total_mods,
           p.estado as prog_estado, 
           p.percentagem
    FROM formacoes f
    LEFT JOIN progresso p ON p.formacao_id = f.id AND p.utilizador_id = ?
    WHERE f.estado = "publicado"
    ORDER BY f.criado_em DESC', [$u['id']]);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>As Minhas Formações — CyberAcademy</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/topbar.php'; ?>
<div class="layout">
<?php include 'includes/sidebar.php'; ?>
<div class="main">
    
    <div class="page-header">
        <div>
            <div class="page-title">📚 Catálogo de Formações</div>
            <div class="page-sub">Garante que concluis os módulos dentro dos prazos definidos pela administração.</div>
        </div>
    </div>

    <?php if (empty($cursos)): ?>
        <div class="card text-muted" style="text-align:center; padding:40px;">
            Não existem formações publicadas ou ativas de momento.
        </div>
    <?php else: ?>
        <div class="grid-3">
            <?php foreach ($cursos as $f): 
                $pct = $f['percentagem'] ?? 0;
                $estado = $f['prog_estado'] ?? 'pendente';
                $badge_meta = match($estado) {
                    'concluido' => ['badge-green', 'Concluído'],
                    'em_curso'  => ['badge-blue', 'Em curso'],
                    default     => ['badge-gray', 'Disponível']
                };
                $btn_txt = match($estado) {
                    'concluido' => 'Rever Matéria',
                    'em_curso'  => 'Continuar Curso →',
                    default     => 'Iniciar Curso →'
                };
            ?>
                <div class="card" style="display:flex; flex-direction:column; justify-content:space-between; min-height:220px;">
                    <div>
                        <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                            <span class="badge badge-gray"><?= h($f['categoria']) ?></span>
                            <span class="badge <?= $badge_meta[0] ?>"><?= $badge_meta[1] ?></span>
                        </div>
                        <div style="font-size:15px; font-weight:700; margin-bottom:6px; color:var(--text);"><?= h($f['titulo']) ?></div>
                        <?php if ($f['descricao']): ?>
                            <div class="text-sm text-muted" style="margin-bottom:12px; line-height:1.4;">
                                <?= h(mb_substr(strip_tags($f['descricao']), 0, 90)) ?>...
                            </div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <div class="text-xs text-muted" style="margin-bottom:8px; font-weight:600;">
                            📋 Módulos estruturados: <?= $f['total_mods'] ?>
                            <?php if ($f['prazo_conclusao']): ?>
                                 · Prazo: <?= date('d/m/Y', strtotime($f['prazo_conclusao'])) ?>
                            <?php endif; ?>
                        </div>
                        
                        <div style="display:flex; align-items:center; gap:10px; margin-bottom:14px;">
                            <div class="progress" style="flex:1;">
                                <div class="progress-fill" style="width: <?= $pct ?>%"></div>
                            </div>
                            <span class="text-sm" style="font-weight:600; color:var(--text-2);"><?= $pct ?>%</span>
                        </div>

                        <a class="btn btn-sm w-100 text-center" href="formacoes.php?id=<?= $f['id'] ?>"><?= $btn_txt ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>
</div>
</body>
</html>