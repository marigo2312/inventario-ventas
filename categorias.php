<?php
require_once __DIR__ . '/includes/auth.php';
requerir_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        if ($nombre === '' || mb_strlen($nombre) > 80) {
            flash('error', 'El nombre es obligatorio (máx. 80 caracteres).');
        } else {
            try {
                $pdo->prepare('INSERT INTO categorias (nombre) VALUES (?)')->execute([$nombre]);
                flash('exito', 'Categoría creada.');
            } catch (PDOException $e) {
                flash('error', 'Esa categoría ya existe.');
            }
        }
    } elseif ($accion === 'eliminar') {
        $pdo->prepare('DELETE FROM categorias WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('exito', 'Categoría eliminada. Sus productos quedaron "Sin categoría".');
    }
    redirigir('categorias.php');
}

$categorias = $pdo->query(
    'SELECT c.id, c.nombre, COUNT(p.id) AS productos
     FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id AND p.activo = 1
     GROUP BY c.id, c.nombre ORDER BY c.nombre'
)->fetchAll();

$titulo = 'Categorías';
require __DIR__ . '/includes/header.php';
?>
<h1>Categorías</h1>

<form method="post" class="filtros">
  <?= csrf_campo() ?>
  <input type="hidden" name="accion" value="crear">
  <input type="text" name="nombre" placeholder="Nueva categoría…" maxlength="80" required>
  <button class="btn" type="submit">Agregar</button>
</form>

<table class="tabla">
  <thead><tr><th>Nombre</th><th class="num">Productos</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($categorias as $c): ?>
    <tr>
      <td><?= e($c['nombre']) ?></td>
      <td class="num"><?= (int)$c['productos'] ?></td>
      <td class="acciones">
        <form method="post" onsubmit="return confirm('¿Eliminar esta categoría?');">
          <?= csrf_campo() ?>
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="enlace peligro" type="submit">Eliminar</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
