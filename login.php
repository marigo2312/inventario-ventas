<?php
require_once __DIR__ . '/includes/auth.php';

if (usuario_actual()) {
    redirigir('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = db()->prepare('SELECT id, nombre, usuario, password_hash, rol FROM usuarios WHERE usuario = ?');
    $st->execute([$usuario]);
    $fila = $st->fetch();

    if ($fila && password_verify($password, $fila['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'     => (int)$fila['id'],
            'nombre' => $fila['nombre'],
            'rol'    => $fila['rol'],
        ];
        redirigir('index.php');
    }
    $error = 'Usuario o contraseña incorrectos.';
}

$titulo = 'Iniciar sesión';
require __DIR__ . '/includes/header.php';
?>
<section class="login">
  <h1>Iniciar sesión</h1>
  <?php if ($error): ?><div class="alerta alerta--error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="formulario">
    <?= csrf_campo() ?>
    <label>Usuario
      <input type="text" name="usuario" required autofocus autocomplete="username" value="<?= e($_POST['usuario'] ?? '') ?>">
    </label>
    <label>Contraseña
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button class="btn" type="submit">Entrar</button>
  </form>
  <p class="nota">Demo: <code>admin / admin123</code> o <code>vendedor / vendedor123</code></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
