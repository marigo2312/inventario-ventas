<?php
require_once __DIR__ . '/includes/auth.php';
requerir_login();

$pdo = db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    // El carrito llega como JSON desde el navegador, pero NUNCA se confía en él:
    // los precios y existencias se vuelven a leer de la base de datos.
    $carrito = json_decode($_POST['carrito'] ?? '[]', true);
    $items = [];

    if (is_array($carrito)) {
        foreach ($carrito as $linea) {
            $pid  = (int)($linea['id'] ?? 0);
            $cant = (int)($linea['cantidad'] ?? 0);
            if ($pid > 0 && $cant > 0) {
                $items[$pid] = ($items[$pid] ?? 0) + $cant;   // une líneas repetidas
            }
        }
    }

    if (!$items) {
        $error = 'Agrega al menos un producto a la venta.';
    } else {
        try {
            $pdo->beginTransaction();

            $total = 0.0;
            $lineas = [];
            $sel = $pdo->prepare('SELECT id, nombre, precio, stock FROM productos WHERE id = ? AND activo = 1 FOR UPDATE');

            foreach ($items as $pid => $cant) {
                $sel->execute([$pid]);
                $p = $sel->fetch();
                if (!$p) {
                    throw new RuntimeException('Uno de los productos ya no está disponible.');
                }
                if ($p['stock'] < $cant) {
                    throw new RuntimeException("Stock insuficiente de «{$p['nombre']}» (disponible: {$p['stock']}).");
                }
                $subtotal = round($p['precio'] * $cant, 2);
                $total += $subtotal;
                $lineas[] = [$pid, $cant, $p['precio'], $subtotal];
            }

            $pdo->prepare('INSERT INTO ventas (usuario_id, total) VALUES (?, ?)')
                ->execute([usuario_actual()['id'], round($total, 2)]);
            $ventaId = (int)$pdo->lastInsertId();

            $insDet = $pdo->prepare('INSERT INTO detalle_venta (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?,?,?,?,?)');
            $updStock = $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ?');
            foreach ($lineas as [$pid, $cant, $precio, $subtotal]) {
                $insDet->execute([$ventaId, $pid, $cant, $precio, $subtotal]);
                $updStock->execute([$cant, $pid]);
            }

            $pdo->commit();
            flash('exito', 'Venta registrada correctamente.');
            redirigir('venta_detalle.php?id=' . $ventaId);
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Ocurrió un error al guardar la venta. Inténtalo de nuevo.';
        }
    }
}

$titulo = 'Nueva venta';
require __DIR__ . '/includes/header.php';
?>
<h1>Nueva venta</h1>

<?php if ($error): ?><div class="alerta alerta--error"><?= e($error) ?></div><?php endif; ?>

<div class="dos-columnas dos-columnas--venta">
  <section class="panel">
    <h2>Buscar producto</h2>
    <input type="search" id="buscador" placeholder="Nombre o código…" autocomplete="off" autofocus>
    <ul id="resultados" class="resultados"></ul>
  </section>

  <section class="panel">
    <h2>Carrito</h2>
    <form method="post" id="form-venta">
      <?= csrf_campo() ?>
      <input type="hidden" name="carrito" id="carrito-json" value="[]">

      <table class="tabla" id="tabla-carrito">
        <thead><tr><th>Producto</th><th class="num">Precio</th><th class="num">Cant.</th><th class="num">Subtotal</th><th></th></tr></thead>
        <tbody></tbody>
      </table>
      <p class="vacio" id="carrito-vacio">El carrito está vacío.</p>

      <div class="total-venta">
        <span>Total</span>
        <strong id="total">$0.00</strong>
      </div>

      <div class="botones">
        <button class="btn" type="submit" id="btn-cobrar" disabled>Cobrar</button>
        <button class="btn btn--ghost" type="button" id="btn-vaciar">Vaciar</button>
      </div>
    </form>
  </section>
</div>

<script src="assets/js/venta.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
