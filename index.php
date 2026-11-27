<?php
require_once __DIR__ . '/includes/auth.php';
requerir_login();

$pdo = db();

$hoy = $pdo->query("SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS total FROM ventas WHERE DATE(fecha) = CURDATE()")->fetch();
$mes = $pdo->query("SELECT COALESCE(SUM(total), 0) AS total FROM ventas WHERE YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE())")->fetch();
$totalProductos = (int)$pdo->query('SELECT COUNT(*) FROM productos WHERE activo = 1')->fetchColumn();

$stockBajo = $pdo->query(
    'SELECT codigo, nombre, stock, stock_minimo FROM productos
     WHERE activo = 1 AND stock <= stock_minimo ORDER BY stock ASC LIMIT 10'
)->fetchAll();

$top = $pdo->query(
    'SELECT p.nombre, SUM(d.cantidad) AS vendidos
     FROM detalle_venta d JOIN productos p ON p.id = d.producto_id
     GROUP BY p.id, p.nombre ORDER BY vendidos DESC LIMIT 5'
)->fetchAll();
$maxVendidos = $top ? max(array_column($top, 'vendidos')) : 1;

$ultimas = $pdo->query(
    'SELECT v.id, v.total, v.fecha, u.nombre AS vendedor
     FROM ventas v JOIN usuarios u ON u.id = v.usuario_id
     ORDER BY v.fecha DESC, v.id DESC LIMIT 5'
)->fetchAll();

$titulo = 'Panel';
require __DIR__ . '/includes/header.php';
?>
<h1>Panel</h1>

<section class="tarjetas">
  <article class="tarjeta">
    <span class="tarjeta__etiqueta">Ventas de hoy</span>
    <strong class="tarjeta__valor"><?= (int)$hoy['n'] ?></strong>
  </article>
  <article class="tarjeta">
    <span class="tarjeta__etiqueta">Ingresos de hoy</span>
    <strong class="tarjeta__valor"><?= dinero($hoy['total']) ?></strong>
  </article>
  <article class="tarjeta">
    <span class="tarjeta__etiqueta">Ingresos del mes</span>
    <strong class="tarjeta__valor"><?= dinero($mes['total']) ?></strong>
  </article>
  <article class="tarjeta">
    <span class="tarjeta__etiqueta">Productos activos</span>
    <strong class="tarjeta__valor"><?= $totalProductos ?></strong>
  </article>
</section>

<div class="dos-columnas">
  <section class="panel">
    <h2>⚠️ Stock bajo</h2>
    <?php if (!$stockBajo): ?>
      <p class="vacio">Todo el inventario está por encima del mínimo.</p>
    <?php else: ?>
    <table class="tabla">
      <thead><tr><th>Código</th><th>Producto</th><th class="num">Stock</th><th class="num">Mínimo</th></tr></thead>
      <tbody>
      <?php foreach ($stockBajo as $p): ?>
        <tr>
          <td><?= e($p['codigo']) ?></td>
          <td><?= e($p['nombre']) ?></td>
          <td class="num"><span class="etiqueta etiqueta--peligro"><?= (int)$p['stock'] ?></span></td>
          <td class="num"><?= (int)$p['stock_minimo'] ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <h2>🏆 Más vendidos</h2>
    <?php if (!$top): ?>
      <p class="vacio">Aún no hay ventas registradas.</p>
    <?php else: ?>
      <ul class="barras">
      <?php foreach ($top as $t): ?>
        <li>
          <span class="barras__nombre"><?= e($t['nombre']) ?></span>
          <span class="barras__pista"><span class="barras__relleno" style="width: <?= round($t['vendidos'] / $maxVendidos * 100) ?>%"></span></span>
          <span class="barras__valor"><?= (int)$t['vendidos'] ?></span>
        </li>
      <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<section class="panel">
  <h2>Últimas ventas</h2>
  <?php if (!$ultimas): ?>
    <p class="vacio">Todavía no hay ventas. <a href="venta_nueva.php">Registra la primera</a>.</p>
  <?php else: ?>
  <table class="tabla">
    <thead><tr><th>#</th><th>Fecha</th><th>Vendedor</th><th class="num">Total</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($ultimas as $v): ?>
      <tr>
        <td><?= (int)$v['id'] ?></td>
        <td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
        <td><?= e($v['vendedor']) ?></td>
        <td class="num"><?= dinero($v['total']) ?></td>
        <td class="acciones"><a href="venta_detalle.php?id=<?= (int)$v['id'] ?>">Ver ticket</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
