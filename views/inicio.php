<h1>Resumen del día</h1>
<div class="indicadores">
    <a class="indicador" href="index.php?r=pedidos&estado=Pendientes">
        <span class="valor"><?= $r['pendientes'] ?></span><span>Pedidos pendientes</span>
    </a>
    <a class="indicador" href="index.php?r=pedidos&estado=Recibido">
        <span class="valor"><?= $r['por_estado']['Recibido'] ?></span><span>Por confirmar</span>
    </a>
    <a class="indicador" href="index.php?r=pedidos&estado=Entregado">
        <span class="valor"><?= $r['por_estado']['Entregado'] ?></span><span>Entregados</span>
    </a>
    <a class="indicador" href="index.php?r=productos">
        <span class="valor"><?= $r['productos'] ?></span><span>Productos activos</span>
    </a>
</div>

<div class="dos-columnas">
    <section class="tarjeta">
        <div class="cabecera">
            <h2>Pedidos pendientes</h2>
            <a class="btn primario" href="index.php?r=pedido_nuevo">+ Nuevo pedido</a>
        </div>
        <?php if (!$r['ultimos']): ?>
            <p class="vacio">No hay pedidos pendientes.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>#</th><th>Cliente</th><th>Canal</th><th>Estado</th><th class="der">Total</th></tr></thead>
                <tbody>
                <?php foreach ($r['ultimos'] as $p): ?>
                    <tr onclick="location='index.php?r=pedido&id=<?= $p['id'] ?>'" class="clic">
                        <td><?= $p['id'] ?></td><td><?= e($p['cliente_nombre']) ?></td><td><?= e($p['canal']) ?></td>
                        <td><span class="<?= clase_estado($p['estado']) ?>"><?= e($p['estado']) ?></span></td>
                        <td class="der"><?= pesos((int) $p['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="tarjeta">
        <h2>Productos agotados o con pocas unidades</h2>
        <?php if (!$r['bajo_stock']): ?>
            <p class="vacio">Todos los productos tienen unidades suficientes.</p>
        <?php else: ?>
            <ul class="lista">
                <?php foreach ($r['bajo_stock'] as $b): ?>
                    <li>
                        <a href="index.php?r=producto&id=<?= $b['id'] ?>"><?= e($b['nombre']) ?></a>
                        <span class="<?= clase_disponibilidad($b['disponibilidad']) ?>"><?= $b['stock'] ?> und.</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
