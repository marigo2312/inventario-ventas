<?php
require_once __DIR__ . '/includes/auth.php';
requerir_login();

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare(
    'SELECT v.id, v.total, v.fecha, u.nombre AS vendedor
     FROM ventas v JOIN usuarios u ON u.id = v.usuario_id WHERE v.id = ?'
);
$st->execute([$id]);
$venta = $st->fetch();

if (!$venta) {
    flash('error', 'La venta no existe.');
    redirigir('ventas.php');
}

$st = $pdo->prepare(
    'SELECT p.codigo, p.nombre, d.cantidad, d.precio_unitario, d.subtotal
     FROM detalle_venta d JOIN productos p ON p.id = d.producto_id
     WHERE d.venta_id = ? ORDER BY d.id'
);
$st->execute([$id]);
$detalle = $st->fetchAll();

$titulo = 'Venta #' . $venta['id'];
require __DIR__ . '/includes/header.php';
?>
<div class="encabezado-pagina no-imprimir">
  <h1>Venta #<?= (int)$venta['id'] ?></h1>
  <div class="botones">
    <button class="btn btn--sec" onclick="window.print()">🖨️ Imprimir</button>
    <a class="btn" href="venta_nueva.php">Nueva venta</a>
  </div>
</div>

<section class="ticket">
  <h2><?= e(config()['app_name']) ?></h2>
  <p class="ticket__meta">
    Ticket #<?= (int)$venta['id'] ?><br>
    <?= e(date('d/m/Y H:i', strtotime($venta['fecha']))) ?><br>
    Atendió: <?= e($venta['vendedor']) ?>
  </p>
  <table class="tabla">
    <thead><tr><th>Producto</th><th class="num">Cant.</th><th class="num">P. unit.</th><th class="num">Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($detalle as $d): ?>
      <tr>
        <td><?= e($d['nombre']) ?></td>
        <td class="num"><?= (int)$d['cantidad'] ?></td>
        <td class="num"><?= dinero($d['precio_unitario']) ?></td>
        <td class="num"><?= dinero($d['subtotal']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><th colspan="3" class="num">Total</th><th class="num"><?= dinero($venta['total']) ?></th></tr>
    </tfoot>
  </table>
  <p class="ticket__gracias">¡Gracias por su compra!</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
