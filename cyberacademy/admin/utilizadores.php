<?php
require_once '../includes/auth.php';
admin_check();

$msg = $err = '';

// ── 1. TOGGLE ESTADO ──
if (isset($_GET['toggle'])) {
    $uid = (int)$_GET['toggle'];
    if ($uid !== (int)current_user()['id']) {
        DB::query('UPDATE utilizadores SET ativo = 1 - ativo WHERE id = ? AND perfil != "admin"', [$uid]);
        $_SESSION['flash'] = 'Estado da conta atualizado com sucesso.';
    }
    header('Location: utilizadores.php');
    exit;
}

// ── 2. RESET PASSWORD ──
if (isset($_GET['reset'])) {
    $uid = (int)$_GET['reset'];
    $senha_padrao = 'Smas@' . date('Y');
    $hash = password_hash($senha_padrao, PASSWORD_BCRYPT, ['cost' => 12]);
    DB::query('UPDATE utilizadores SET password_hash = ? WHERE id = ?', [$hash, $uid]);
    $_SESSION['flash'] = "Acesso redefinido! Nova chave temporária: <strong>$senha_padrao</strong>";
    header('Location: utilizadores.php');
    exit;
}

// ── 3. ELIMINAR ──
if (isset($_GET['del'])) {
    $uid = (int)$_GET['del'];
    if ($uid !== (int)current_user()['id']) {
        DB::query('DELETE FROM utilizadores WHERE id = ? AND perfil != "admin"', [$uid]);
        $_SESSION['flash'] = 'Colaborador removido da base corporativa.';
    }
    header('Location: utilizadores.php');
    exit;
}

// ── 4. CRIAR COLABORADOR ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'criar') {
    csrf_verify();

    $nome      = trim($_POST['nome'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $dept      = trim($_POST['departamento'] ?? '');
    $num_mec   = trim($_POST['num_mecanografico'] ?? '');
    $pass      = trim($_POST['password'] ?? '');
    $perf      = ($_POST['perfil'] ?? 'formando') === 'admin' ? 'admin' : 'formando';

    if (empty($nome) || empty($email) || empty($pass)) {
        $err = 'Por favor, preencha todos os campos obrigatórios (*).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'O endereço de e-mail inserido não é válido.';
    } else {
        $existe = DB::fetchOne('SELECT id FROM utilizadores WHERE email = ?', [$email]);
        if ($existe) {
            $err = 'Este endereço de e-mail já se encontra registado na academia.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
            DB::query(
                'INSERT INTO utilizadores (nome, email, password_hash, perfil, departamento, num_mecanografico, ativo) VALUES (?, ?, ?, ?, ?, ?, 1)',
                [$nome, $email, $hash, $perf, $dept, $num_mec]
            );
            $msg = "Conta de utilizador criada para: $nome";
        }
    }
}

// ── 5. EDITAR COLABORADOR ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'editar') {
    csrf_verify();

    $uid     = (int)$_POST['id'];
    $nome    = trim($_POST['nome'] ?? '');
    $dept    = trim($_POST['departamento'] ?? '');
    $num_mec = trim($_POST['num_mecanografico'] ?? '');
    $perf    = ($_POST['perfil'] ?? 'formando') === 'admin' ? 'admin' : 'formando';

    DB::query(
        'UPDATE utilizadores SET nome=?, departamento=?, num_mecanografico=?, perfil=? WHERE id=?',
        [$nome, $dept, $num_mec, $perf, $uid]
    );

    // Se nova password foi fornecida
    if (!empty(trim($_POST['password'] ?? ''))) {
        $hash = password_hash(trim($_POST['password']), PASSWORD_BCRYPT, ['cost' => 12]);
        DB::query('UPDATE utilizadores SET password_hash=? WHERE id=?', [$hash, $uid]);
    }

    $_SESSION['flash'] = 'Dados do colaborador atualizados.';
    header('Location: utilizadores.php');
    exit;
}

// Flash
if (isset($_SESSION['flash'])) {
    $msg = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

// Edição
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_item = DB::fetchOne('SELECT * FROM utilizadores WHERE id = ?', [(int)$_GET['edit']]);
}

// Listagem
$colaboradores = DB::fetchAll('
    SELECT u.*,
           IFNULL(ROUND(AVG(p.percentagem), 0), 0) as progresso_medio
    FROM utilizadores u
    LEFT JOIN progresso p ON p.utilizador_id = u.id
    GROUP BY u.id
    ORDER BY u.nome ASC
');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Colaboradores — CyberAcademy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">

<?php include_once '../includes/topbar.php'; ?>

<div class="d-flex">
    <?php include '../includes/sidebar.php'; ?>

    <div class="flex-grow-1 p-4">
        <div class="container-fluid">

            <div class="mb-4">
                <h2 class="fw-bold text-dark m-0">👥 Gestão de Contas e Recursos Humanos</h2>
                <p class="text-muted">Monitorize acessos, redefina palavras-passe ou adicione novos colaboradores.</p>
            </div>

            <?php if (!empty($err)): ?>
                <div class="alert alert-danger py-2 small fw-semibold"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (!empty($msg)): ?>
                <div class="alert alert-success py-2 small fw-semibold"><?= $msg ?></div>
            <?php endif; ?>

            <div class="row g-4">

                <!-- ── Formulário ── -->
                <div class="col-xl-4 col-lg-5">
                    <div class="card shadow-sm border-0 p-4 bg-white">
                        <h5 class="fw-bold text-dark mb-3">
                            <?= $edit_item ? '📝 Editar Colaborador' : '✨ Registar Colaborador' ?>
                        </h5>
                        <form action="utilizadores.php<?= $edit_item ? '?edit=' . $edit_item['id'] : '' ?>" method="POST" autocomplete="off">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                            <input type="hidden" name="action" value="<?= $edit_item ? 'editar' : 'criar' ?>">
                            <?php if ($edit_item): ?>
                                <input type="hidden" name="id" value="<?= $edit_item['id'] ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Nome Completo *</label>
                                <input type="text" class="form-control form-control-sm shadow-none border" name="nome"
                                       value="<?= htmlspecialchars($edit_item['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                       required placeholder="Ex: João Silva">
                            </div>

                            <?php if (!$edit_item): ?>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">E-mail Institucional *</label>
                                <input type="email" class="form-control form-control-sm shadow-none border" name="email"
                                       required placeholder="Ex: joao.silva@empresa.pt">
                            </div>
                            <?php else: ?>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">E-mail</label>
                                <input type="text" class="form-control form-control-sm shadow-none border bg-light"
                                       value="<?= htmlspecialchars($edit_item['email'], ENT_QUOTES, 'UTF-8') ?>" disabled>
                            </div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Nº Mecanográfico</label>
                                <input type="text" class="form-control form-control-sm shadow-none border" name="num_mecanografico"
                                       value="<?= htmlspecialchars($edit_item['num_mecanografico'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                       placeholder="Ex: 2024001">
                                <div class="form-text" style="font-size:11px;">Aparece no diploma como número de funcionário.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Departamento</label>
                                <input type="text" class="form-control form-control-sm shadow-none border" name="departamento"
                                       value="<?= htmlspecialchars($edit_item['departamento'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                       placeholder="Ex: Financeiro, TI, RGPD">
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">
                                    <?= $edit_item ? 'Nova Palavra-Passe (deixar em branco para não alterar)' : 'Palavra-Passe Inicial *' ?>
                                </label>
                                <input type="password" class="form-control form-control-sm shadow-none border" name="password"
                                       <?= !$edit_item ? 'required' : '' ?>
                                       placeholder="<?= $edit_item ? 'Deixar em branco para manter' : 'Defina uma password forte' ?>">
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-semibold text-secondary">Nível de Perfil de Acesso</label>
                                <select class="form-select form-select-sm shadow-none border" name="perfil">
                                    <option value="formando" <?= ($edit_item['perfil'] ?? 'formando') === 'formando' ? 'selected' : '' ?>>👨‍🎓 Formando / Colaborador Regular</option>
                                    <option value="admin"    <?= ($edit_item['perfil'] ?? '') === 'admin' ? 'selected' : '' ?>>⚙️ Administrador de Segurança (Acesso Total)</option>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold shadow-sm">
                                <?= $edit_item ? '💾 Guardar Alterações' : 'Criar Conta de Acesso' ?>
                            </button>
                            <?php if ($edit_item): ?>
                                <a href="utilizadores.php" class="btn btn-secondary btn-sm w-100 mt-2">Cancelar</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- ── Tabela ── -->
                <div class="col-xl-8 col-lg-7">
                    <div class="card shadow-sm border-0 p-4 bg-white">
                        <h5 class="fw-bold text-dark mb-3">👥 Utilizadores Registados</h5>

                        <?php if (empty($colaboradores)): ?>
                            <p class="text-muted small py-2">Nenhum registo encontrado.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle" style="font-size:13px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Nome / Contacto</th>
                                            <th>Nº Mec.</th>
                                            <th class="text-center">Progresso</th>
                                            <th class="text-center">Perfil</th>
                                            <th class="text-center">Estado</th>
                                            <th class="text-end">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($colaboradores as $colab):
                                            $pct     = (int)$colab['progresso_medio'];
                                            $is_self = ($colab['id'] === (int)current_user()['id']);
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($colab['nome'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="text-muted" style="font-size:11px;">
                                                    <?= htmlspecialchars($colab['email'], ENT_QUOTES, 'UTF-8') ?>
                                                    · <span class="fst-italic"><?= htmlspecialchars($colab['departamento'] ?: 'Geral', ENT_QUOTES, 'UTF-8') ?></span>
                                                </div>
                                            </td>
                                            <td style="font-family:monospace; font-size:12px; color:#475569;">
                                                <?= htmlspecialchars($colab['num_mecanografico'] ?: '—', ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex align-items-center justify-content-center gap-2">
                                                    <div class="progress" style="width:70px; height:6px; margin:0;">
                                                        <div class="progress-bar <?= $pct >= 80 ? 'bg-success' : ($pct >= 40 ? 'bg-primary' : 'bg-secondary') ?>"
                                                             style="width:<?= $pct ?>%;"></div>
                                                    </div>
                                                    <span class="fw-bold" style="font-size:11px;"><?= $pct ?>%</span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge rounded-pill <?= $colab['perfil'] === 'admin' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' ?> px-2 py-1">
                                                    <?= $colab['perfil'] === 'admin' ? 'Admin' : 'Formando' ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge rounded-pill <?= $colab['ativo'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-1">
                                                    <?= $colab['ativo'] ? 'Ativo' : 'Suspenso' ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-flex gap-1 justify-content-end">
                                                    <a class="btn btn-light btn-sm px-2 py-1 border"
                                                       href="utilizadores.php?edit=<?= $colab['id'] ?>" title="Editar">✏️</a>
                                                    <a class="btn btn-light btn-sm px-2 py-1 border"
                                                       href="utilizadores.php?toggle=<?= $colab['id'] ?>"
                                                       title="<?= $colab['ativo'] ? 'Suspender' : 'Ativar' ?>"
                                                       <?= $is_self ? 'style="opacity:0.4; pointer-events:none;"' : '' ?>>
                                                        <?= $colab['ativo'] ? '🔒' : '🔓' ?>
                                                    </a>
                                                    <a class="btn btn-light btn-sm px-2 py-1 border"
                                                       href="utilizadores.php?reset=<?= $colab['id'] ?>"
                                                       onclick="return confirm('Forçar reset de password para este utilizador?');"
                                                       title="Reset Password">🔑</a>
                                                    <?php if (!$is_self && $colab['perfil'] !== 'admin'): ?>
                                                        <a class="btn btn-danger btn-sm px-2 py-1"
                                                           href="utilizadores.php?del=<?= $colab['id'] ?>"
                                                           onclick="return confirm('ATENÇÃO: Remove a conta e todo o historial. Continuar?');"
                                                           title="Eliminar">🗑️</a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
