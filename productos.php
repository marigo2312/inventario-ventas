<?php
require_once __DIR__ . '/includes/auth.php';
requerir_login();

$pdo = db();

// Desactivar producto (borrado lógico para conservar el historial de ventas)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requerir_admin();
    csrf_verificar();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['accion'] ?? '') === 'desactivar' && $id > 0) {
        $pdo->prepare('UPDATE productos SET activo = 0 WHERE id = ?')->execute([$id]);
        flash('exito', 'Producto desactivado. Su historial de ventas se conserva.');
    }
    redirigir('productos.php');
}

$q   = trim($_GET['q'] ?? '');
$cat = (int)($_GET['categoria'] ?? 0);

$sql = 'SELECT p.*, c.nombre AS categoria
        FROM productos p LEFT JOIN categorias c ON c.id = p.categoria_id
        WHERE p.activo = 1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (p.nombre LIKE ? OR p.codigo LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($cat > 0) {
    $sql .= ' AND p.categoria_id = ?';
    $params[] = $cat;
}
$sql .= ' ORDER BY p.nombre';

$st = $pdo->prepare($sql);
$st->execute($params);
$productos = $st->fetchAll();
$categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();

$titulo = 'Productos';
require __DIR__ . '/includes/header.php';
?>
<div class="encabezado-pagina">
  <h1>Productos</h1>
  <?php if (es_admin()): ?>
    <a class="btn" href="producto_form.php">+ Nuevo producto</a>
  <?php endif; ?>
</div>

<form method="get" class="filtros">
  <input type="search" name="q" placeholder="Buscar por nombre o código…" value="<?= e($q) ?>">
  <select name="categoria">
    <option value="0">Todas las categorías</option>
    <?php foreach ($categorias as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn--sec" type="submit">Filtrar</button>
  <?php if ($q !== '' || $cat > 0): ?><a class="btn btn--ghost" href="productos.php">Limpiar</a><?php endif; ?>
</form>

<?php if (!$productos): ?>
  <p class="vacio">No se encontraron productos.</p>
<?php else: ?>
<div class="tabla-wrap">
<table class="tabla">
  <thead>
    <tr><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Precio</th><th class="num">Stock</th><?php if (es_admin()): ?><th></th><?php endif; ?></tr>
  </thead>
  <tbody>
  <?php foreach ($productos as $p): $bajo = $p['stock'] <= $p['stock_minimo']; ?>
    <tr>
      <td><?= e($p['codigo']) ?></td>
      <td><?= e($p['nombre']) ?></td>
      <td><?= e($p['categoria'] ?? 'Sin categoría') ?></td>
      <td class="num"><?= dinero($p['precio']) ?></td>
      <td class="num"><span class="etiqueta <?= $bajo ? 'etiqueta--peligro' : 'etiqueta--ok' ?>"><?= (int)$p['stock'] ?></span></td>
      <?php if (es_admin()): ?>
      <td class="acciones">
        <a href="producto_form.php?id=<?= (int)$p['id'] ?>">Editar</a>
        <form method="post" onsubmit="return confirm('¿Desactivar este producto?');">
          <?= csrf_campo() ?>
          <input type="hidden" name="accion" value="desactivar">
          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="enlace peligro" type="submit">Desactivar</button>
        </form>
      </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
