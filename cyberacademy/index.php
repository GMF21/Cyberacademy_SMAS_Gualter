<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

session_start_secure();

// Se já estiver logado, redireciona
if (!empty($_SESSION['user_id'])) {
    redirect(is_admin() ? APP_URL . '/admin/dashboard.php' : APP_URL . '/dashboard.php');
}

$erro = '';

// Processar o formulário de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_verify();
        
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $erro = 'Por favor, preencha todos os campos.';
        } else {
            $res = login_user($email, $password);
            if ($res['ok']) {
                redirect($res['perfil'] === 'admin' ? APP_URL . '/admin/dashboard.php' : APP_URL . '/dashboard.php');
            } else {
                $erro = $res['erro'];
            }
        }
    } catch (Exception $e) {
        $erro = 'Erro no sistema: ' . $e->getMessage();
    }
}

// Capturar erros via GET (Ex: timeout ou sessão inválida)
$erro_get = $_GET['erro'] ?? '';
if ($erro_get === 'sessao') $erro = 'Por favor, inicie sessão para aceder.';
if ($erro_get === 'timeout') $erro = 'A sua sessão expirou por inatividade.';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo h(APP_NAME); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center vh-100">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="text-center mb-4">
                <h2 class="fw-bold text-info">🛡️ <?php echo h(APP_NAME); ?></h2>
                <p class="text-muted-custom">Plataforma de Formação Interna</p>
            </div>

            <div class="login-card p-4">
                <h4 class="mb-3 fw-semibold text-center">Autenticação</h4>
                
                <?php if (!empty($erro)): ?>
                    <div class="alert alert-danger py-2 small" role="alert">
                        ⚠️ <?php echo h($erro); ?>
                    </div>
                <?php endif; ?>

                <form action="index.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

                    <div class="mb-3">
                        <label for="email" class="form-label small text-muted-custom">E-mail Corporativo</label>
                        <input type="email" name="email" id="email" class="form-control bg-dark text-white border-secondary" required autofocus autocomplete="email">
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label small text-muted-custom">Palavra-passe</label>
                        <input type="password" name="password" id="password" class="form-control bg-dark text-white border-secondary" required autocomplete="current-password">
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">Entrar no Portal</button>
                </form>
            </div>
            
            <div class="text-center mt-4 small text-muted-custom">
                &copy; <?php echo date('Y'); ?> SMAS. Todos os direitos reservados.
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>