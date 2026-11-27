<?php
require_once __DIR__ . '/includes/auth.php';
requerir_login();

$pdo = db();

$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';
$esFecha = static fn($f) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && strtotime($f) !== false;

$sql = 'SELECT v.id, v.total, v.fecha, u.nombre AS vendedor,
               (SELECT COALESCE(SUM(cantidad), 0) FROM detalle_venta WHERE venta_id = v.id) AS articulos
        FROM ventas v JOIN usuarios u ON u.id = v.usuario_id WHERE 1=1';
$params = [];
if ($esFecha($desde)) { $sql .= ' AND DATE(v.fecha) >= ?'; $params[] = $desde; } else { $desde = ''; }
if ($esFecha($hasta)) { $sql .= ' AND DATE(v.fecha) <= ?'; $params[] = $hasta; } else { $hasta = ''; }
$sql .= ' ORDER BY v.fecha DESC, v.id DESC LIMIT 200';

$st = $pdo->prepare($sql);
$st->execute($params);
$ventas = $st->fetchAll();
$suma = array_sum(array_column($ventas, 'total'));

$titulo = 'Historial de ventas';
require __DIR__ . '/includes/header.php';
?>
<h1>Historial de ventas</h1>

<form method="get" class="filtros">
  <label>Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
  <label>Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
  <button class="btn btn--sec" type="submit">Filtrar</button>
  <?php if ($desde || $hasta): ?><a class="btn btn--ghost" href="ventas.php">Limpiar</a><?php endif; ?>
</form>

<?php if (!$ventas): ?>
  <p class="vacio">No hay ventas en este rango.</p>
<?php else: ?>
<div class="tabla-wrap">
<table class="tabla">
  <thead><tr><th>#</th><th>Fecha</th><th>Vendedor</th><th class="num">Artículos</th><th class="num">Total</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($ventas as $v): ?>
    <tr>
      <td><?= (int)$v['id'] ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
      <td><?= e($v['vendedor']) ?></td>
      <td class="num"><?= (int)$v['articulos'] ?></td>
      <td class="num"><?= dinero($v['total']) ?></td>
      <td class="acciones"><a href="venta_detalle.php?id=<?= (int)$v['id'] ?>">Ver ticket</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="4" class="num">Suma del listado</th><th class="num"><?= dinero($suma) ?></th><th></th></tr></tfoot>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
