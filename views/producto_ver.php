<p><a href="index.php?r=productos">← Volver a productos</a></p>
<div class="dos-columnas">
    <section class="tarjeta detalle-producto">
        <div class="foto grande">
            <?php if ($p['foto']): ?><img src="uploads/<?= e($p['foto']) ?>" alt="<?= e($p['nombre']) ?>">
            <?php else: ?><span><?= e(inicial($p['nombre'])) ?></span><?php endif; ?>
        </div>
        <small><?= e($p['codigo']) ?> · <?= e($p['categoria']) ?></small>
        <h1><?= e($p['nombre']) ?></h1>
        <p><?= nl2br(e($p['descripcion'])) ?></p>
        <p class="precio grande"><?= pesos((int) $p['precio']) ?></p>
        <p><span class="<?= clase_disponibilidad($p['disponibilidad']) ?>"><?= e($p['disponibilidad']) ?></span>
            <?= (int) $p['stock'] ?> unidades</p>
        <p class="gris">Última actualización: <?= e($p['actualizado_en']) ?></p>
        <?php if (es_admin()): ?>
            <div class="acciones">
                <a class="btn primario" href="index.php?r=producto_form&id=<?= $p['id'] ?>">Editar</a>
                <form method="post" action="index.php?r=producto_activo">
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button class="btn"><?= (int) $p['activo'] ? 'Desactivar' : 'Activar' ?></button>
                </form>
            </div>
        <?php endif; ?>
    </section>
    <section class="tarjeta">
        <h2>Historial de precios</h2>
        <?php if (!$historial): ?>
            <p class="vacio">El precio no ha cambiado desde que se registró el producto.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Fecha</th><th class="der">Anterior</th><th class="der">Nuevo</th><th>Usuario</th></tr></thead>
                <tbody>
                <?php foreach ($historial as $h): ?>
                    <tr><td><?= e($h['fecha']) ?></td><td class="der"><?= pesos((int) $h['precio_anterior']) ?></td>
                        <td class="der"><?= pesos((int) $h['precio_nuevo']) ?></td><td><?= e($h['usuario']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
