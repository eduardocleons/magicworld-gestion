<div class="cabecera">
    <h1>Pedidos</h1>
    <a class="btn primario" href="index.php?r=pedido_nuevo">+ Nuevo pedido</a>
</div>
<div class="pestanas">
    <?php foreach (array_merge(['Pendientes'], ESTADOS_PEDIDO, ['Todos']) as $op): ?>
        <a class="<?= $estado === $op ? 'activo' : '' ?>" href="index.php?r=pedidos&estado=<?= urlencode($op) ?>"><?= e($op) ?></a>
    <?php endforeach; ?>
</div>
<form class="filtros" method="get">
    <input type="hidden" name="r" value="pedidos">
    <input type="hidden" name="estado" value="<?= e($estado) ?>">
    <input name="q" value="<?= e($q) ?>" placeholder="Buscar por cliente, teléfono o número de pedido…">
    <button class="btn">Buscar</button>
</form>
<?php if (!$pedidos): ?>
    <p class="vacio tarjeta">No se encontraron pedidos.</p>
<?php else: ?>
    <table class="tarjeta">
        <thead><tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Canal</th><th class="der">Und.</th><th>Estado</th><th class="der">Total</th></tr></thead>
        <tbody>
        <?php foreach ($pedidos as $p): ?>
            <tr class="clic" onclick="location='index.php?r=pedido&id=<?= $p['id'] ?>'">
                <td><?= $p['id'] ?></td><td><?= e(substr($p['creado_en'], 0, 16)) ?></td>
                <td><?= e($p['cliente_nombre']) ?></td><td><?= e($p['canal']) ?></td>
                <td class="der"><?= (int) $p['unidades'] ?></td>
                <td><span class="<?= clase_estado($p['estado']) ?>"><?= e($p['estado']) ?></span></td>
                <td class="der"><?= pesos((int) $p['total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
