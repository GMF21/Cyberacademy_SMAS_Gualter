
<?php
$sub = basename($_SERVER['SCRIPT_NAME']);
$on_admin = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false);
?>

<div class="sidebar">

    <?php if (!$on_admin): ?>

        <a class="sidebar-link <?= $sub==='dashboard.php'?'active':'' ?>"
           href="<?= APP_URL ?>/dashboard.php">
            <span class="sidebar-icon"><img src="/cyberacademy/uploads/dashboard_logo.png" alt="dash_logo" width="100px"></span>
            <span></span>
        </a>

        <a class="sidebar-link <?= $sub==='formacoes.php'?'active':'' ?>"
           href="<?= APP_URL ?>/formacoes.php">
            <span class="sidebar-icon"><img src="/cyberacademy/uploads/cursos_logo.png" alt="" width="35px"></span>
            <span>Formações</span>
        </a>

        <a class="sidebar-link <?= $sub==='certificados.php'?'active':'' ?>"
           href="<?= APP_URL ?>/certificados.php">
            <span class="sidebar-icon"><img src="/cyberacademy/uploads/certeficados.png" alt="" width="35px"></span>
            <span>Certificados</span>
        </a>

        <a class="sidebar-link <?= $sub==='notificacoes.php'?'active':'' ?>"
           href="<?= APP_URL ?>/notificacoes.php">
            <span class="sidebar-icon"><img src="/cyberacademy/uploads/notificacoes_logo.png" alt="" width="35px"></span>
            <span>Notificações</span>
        </a>

        <?php if (is_admin()): ?>

            <div class="sidebar-section">
                Gestão
            </div>

            <a class="sidebar-link"
               href="<?= APP_URL ?>/admin/dashboard.php">
                <span class="sidebar-icon"><img src="/cyberacademy/uploads/definicoes_logo.png" alt="" width="35px"></span>
                <span>Painel Admin</span>
            </a>

        <?php endif; ?>

    <?php else: ?>

        <a class="sidebar-link <?= $sub==='dashboard.php'?'active':'' ?>"
           href="<?= APP_URL ?>/admin/dashboard.php">
            <span class="sidebar-icon"><img src="/cyberacademy/uploads/dashboard_logo.png" alt="" width="35px"></span>
            <span>Painel Admin</span>
        </a>

        <a class="sidebar-link <?= $sub==='formacoes.php' || $sub==='modulos.php' || $sub==='quizzes.php'?'active':'' ?>"
           href="<?= APP_URL ?>/admin/formacoes.php">
            <span class="sidebar-icon"><img src="/cyberacademy/uploads/cursos_logo.png" alt="" width="35px"></span>
            <span>Gerir Cursos</span>
        </a>

        <a class="sidebar-link <?= $sub==='utilizadores.php'?'active':'' ?>"
           href="<?= APP_URL ?>/admin/utilizadores.php">
            <span class="sidebar-icon"><img src="/cyberacademy/uploads/utilizadores_logo.png" alt="" width="35px"></span>
            <span>Utilizadores</span>
        </a>

        <a class="sidebar-link <?= $sub==='relatorios.php'?'active':'' ?>"
           href="<?= APP_URL ?>/admin/relatorios.php">
            <span class="sidebar-icon"><img src="/cyberacademy/uploads/relatorios_logo.png" alt="" width="35px"></span>
            <span>Relatórios</span>
        </a>

        <div class="sidebar-section">
            Navegação
        </div>

        <a class="sidebar-link"
           href="<?= APP_URL ?>/dashboard.php">
            <span class="sidebar-icon"><img src="/cyberacademy/uploads/voltar_logo.png" alt="" width="35px"></span>
            <span>Voltar ao Portal</span>
        </a>

    <?php endif; ?>

</div>

