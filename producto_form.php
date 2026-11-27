<?php
require_once __DIR__ . '/includes/auth.php';
requerir_admin();

$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errores = [];

$producto = ['codigo' => '', 'nombre' => '', 'categoria_id' => '', 'precio' => '', 'stock' => 0, 'stock_minimo' => 5];

if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM productos WHERE id = ? AND activo = 1');
    $st->execute([$id]);
    $existente = $st->fetch();
    if (!$existente) {
        flash('error', 'El producto no existe.');
        redirigir('productos.php');
    }
    $producto = $existente;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $producto['codigo']       = strtoupper(trim($_POST['codigo'] ?? ''));
    $producto['nombre']       = trim($_POST['nombre'] ?? '');
    $producto['categoria_id'] = (int)($_POST['categoria_id'] ?? 0);
    $producto['precio']       = $_POST['precio'] ?? '';
    $producto['stock']        = $_POST['stock'] ?? '';
    $producto['stock_minimo'] = $_POST['stock_minimo'] ?? '';

    if ($producto['codigo'] === '' || strlen($producto['codigo']) > 30) $errores[] = 'El código es obligatorio (máx. 30 caracteres).';
    if ($producto['nombre'] === '' || strlen($producto['nombre']) > 120) $errores[] = 'El nombre es obligatorio (máx. 120 caracteres).';
    if (!is_numeric($producto['precio']) || $producto['precio'] < 0) $errores[] = 'El precio debe ser un número mayor o igual a 0.';
    if (filter_var($producto['stock'], FILTER_VALIDATE_INT) === false || $producto['stock'] < 0) $errores[] = 'El stock debe ser un entero mayor o igual a 0.';
    if (filter_var($producto['stock_minimo'], FILTER_VALIDATE_INT) === false || $producto['stock_minimo'] < 0) $errores[] = 'El stock mínimo debe ser un entero mayor o igual a 0.';

    if (!$errores) {
        $dup = $pdo->prepare('SELECT id FROM productos WHERE codigo = ? AND id <> ?');
        $dup->execute([$producto['codigo'], $id]);
        if ($dup->fetch()) $errores[] = 'Ya existe un producto con ese código.';
    }

    if (!$errores) {
        $cat = $producto['categoria_id'] > 0 ? $producto['categoria_id'] : null;
        if ($id > 0) {
            $pdo->prepare('UPDATE productos SET codigo=?, nombre=?, categoria_id=?, precio=?, stock=?, stock_minimo=? WHERE id=?')
                ->execute([$producto['codigo'], $producto['nombre'], $cat, $producto['precio'], $producto['stock'], $producto['stock_minimo'], $id]);
            flash('exito', 'Producto actualizado.');
        } else {
            $pdo->prepare('INSERT INTO productos (codigo, nombre, categoria_id, precio, stock, stock_minimo) VALUES (?,?,?,?,?,?)')
                ->execute([$producto['codigo'], $producto['nombre'], $cat, $producto['precio'], $producto['stock'], $producto['stock_minimo']]);
            flash('exito', 'Producto creado.');
        }
        redirigir('productos.php');
    }
}

$categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();

$titulo = $id > 0 ? 'Editar producto' : 'Nuevo producto';
require __DIR__ . '/includes/header.php';
?>
<h1><?= e($titulo) ?></h1>

<?php foreach ($errores as $err): ?>
  <div class="alerta alerta--error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" class="formulario formulario--ancho">
  <?= csrf_campo() ?>
  <input type="hidden" name="id" value="<?= (int)$id ?>">

  <div class="fila">
    <label>Código
      <input type="text" name="codigo" maxlength="30" required value="<?= e($producto['codigo']) ?>">
    </label>
    <label>Nombre
      <input type="text" name="nombre" maxlength="120" required value="<?= e($producto['nombre']) ?>">
    </label>
  </div>

  <div class="fila">
    <label>Categoría
      <select name="categoria_id">
        <option value="0">Sin categoría</option>
        <?php foreach ($categorias as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= (int)$producto['categoria_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Precio (MXN)
      <input type="number" name="precio" step="0.01" min="0" required value="<?= e($producto['precio']) ?>">
    </label>
  </div>

  <div class="fila">
    <label>Stock actual
      <input type="number" name="stock" min="0" step="1" required value="<?= e($producto['stock']) ?>">
    </label>
    <label>Stock mínimo (alerta)
      <input type="number" name="stock_minimo" min="0" step="1" required value="<?= e($producto['stock_minimo']) ?>">
    </label>
  </div>

  <div class="botones">
    <button class="btn" type="submit">Guardar</button>
    <a class="btn btn--ghost" href="productos.php">Cancelar</a>
  </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
