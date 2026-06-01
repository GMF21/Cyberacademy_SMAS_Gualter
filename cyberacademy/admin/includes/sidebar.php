<?php
$sub = basename($_SERVER['SCRIPT_NAME']);
$on_admin = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false);
?>
<div class="sidebar">
    <?php if (!$on_admin): ?>
        <a class="sidebar-link <?= $sub==='dashboard.php'?'active':'' ?>" href="<?= APP_URL ?>/dashboard.php">📊 Dashboard</a>
        <a class="sidebar-link <?= $sub==='formacoes.php'?'active':'' ?>" href="<?= APP_URL ?>/formacoes.php">📚 Formações</a>
        <a class="sidebar-link <?= $sub==='certificados.php'?'active':'' ?>" href="<?= APP_URL ?>/certificados.php">📜 Certificados</a>
        <a class="sidebar-link <?= $sub==='notificacoes.php'?'active':'' ?>" href="<?= APP_URL ?>/notificacoes.php">🔔 Notificações</a>
        <?php if (is_admin()): ?>
            <div style="margin:20px 14px 10px; font-size:11px; color:var(--text-3); font-weight:bold; text-uppercase">Gestão</div>
            <a class="sidebar-link" style="color:var(--blue-600)" href="<?= APP_URL ?>/admin/dashboard.php">⚙️ Painel Admin</a>
        <?php endif; ?>
    <?php else: ?>
        <a class="sidebar-link <?= $sub==='dashboard.php'?'active':'' ?>" href="<?= APP_URL ?>/admin/dashboard.php">📊 Painel Admin</a>
        <a class="sidebar-link <?= $sub==='formacoes.php' || $sub==='modulos.php' || $sub==='quizzes.php'?'active':'' ?>" href="<?= APP_URL ?>/admin/formacoes.php">📚 Gerir Cursos</a>
        <a class="sidebar-link <?= $sub==='utilizadores.php'?'active':'' ?>" href="<?= APP_URL ?>/admin/utilizadores.php">👥 Utilizadores</a>
        <a class="sidebar-link <?= $sub==='relatorios.php'?'active':'' ?>" href="<?= APP_URL ?>/admin/relatorios.php">📈 Relatórios</a>
        <a class="sidebar-link <?= $sub==='definicoes.php'?'active':'' ?>" href="<?= APP_URL ?>/admin/definicoes.php">⚙️ Definições</a>
        <div style="margin:20px 14px 10px; font-size:11px; color:var(--text-3); font-weight:bold; text-uppercase">Navegação</div>
        <a class="sidebar-link" style="color:var(--green-600)" href="<?= APP_URL ?>/dashboard.php">⬅️ Voltar ao Portal</a>
    <?php endif; ?>
</div>
