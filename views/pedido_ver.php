<p><a href="index.php?r=pedidos">← Volver a pedidos</a></p>
<div class="cabecera">
    <h1>Pedido #<?= $p['id'] ?> <span class="<?= clase_estado($p['estado']) ?>"><?= e($p['estado']) ?></span></h1>
</div>

<div class="dos-columnas">
    <section class="tarjeta">
        <h2>Datos del pedido</h2>
        <dl class="datos">
            <dt>Cliente</dt><dd><?= e($p['cliente_nombre']) ?></dd>
            <dt>Teléfono</dt><dd><?= e($p['cliente_telefono'] ?: '—') ?></dd>
            <dt>Canal</dt><dd><?= e($p['canal']) ?></dd>
            <dt>Registrado</dt><dd><?= e($p['creado_en']) ?> por <?= e($p['registrado_por']) ?></dd>
            <?php if ($p['observaciones']): ?><dt>Observaciones</dt><dd><?= nl2br(e($p['observaciones'])) ?></dd><?php endif; ?>
        </dl>
        <table>
            <thead><tr><th>Producto</th><th class="der">Cant.</th><th class="der">Precio</th><th class="der">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($p['items'] as $it): ?>
                <tr><td><?= e($it['nombre']) ?> <small class="gris"><?= e($it['codigo']) ?></small></td>
                    <td class="der"><?= (int) $it['cantidad'] ?></td>
                    <td class="der"><?= pesos((int) $it['precio_unitario']) ?></td>
                    <td class="der"><?= pesos((int) $it['precio_unitario'] * (int) $it['cantidad']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="3" class="der">Total</th><th class="der"><?= pesos((int) $p['total']) ?></th></tr></tfoot>
        </table>
    </section>

    <section>
        <div class="tarjeta">
            <h2>Actualizar estado</h2>
            <?php if (!$p['siguientes']): ?>
                <p class="vacio">El pedido está cerrado (<?= e($p['estado']) ?>).</p>
            <?php else: ?>
                <form method="post" action="index.php?r=pedido_estado" class="estado-form">
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <input name="nota" placeholder="Nota (opcional)" maxlength="150">
                    <div class="acciones">
                        <?php foreach ($p['siguientes'] as $s): ?>
                            <button name="estado" value="<?= e($s) ?>" class="btn <?= $s === 'Cancelado' ? 'peligro' : 'primario' ?>"><?= e($s) ?></button>
                        <?php endforeach; ?>
                    </div>
                </form>
                <?php if ($p['estado'] === 'Recibido'): ?>
                    <p class="ayuda">Al confirmar, se verifican y descuentan las unidades del inventario.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="tarjeta">
            <h2>Mensaje para el cliente</h2>
            <textarea readonly rows="7" id="msg"><?= e($msg) ?></textarea>
            <div class="acciones">
                <button type="button" class="btn" onclick="navigator.clipboard.writeText(document.getElementById('msg').value); this.textContent='Copiado ✓'">Copiar</button>
                <?php if ($wa): ?><a class="btn whatsapp" href="<?= e($wa) ?>" target="_blank" rel="noopener">Abrir en WhatsApp</a><?php endif; ?>
            </div>
        </div>

        <div class="tarjeta">
            <h2>Seguimiento</h2>
            <ol class="linea-tiempo">
                <?php foreach ($p['historial'] as $h): ?>
                    <li><span class="<?= clase_estado($h['estado_nuevo']) ?>"><?= e($h['estado_nuevo']) ?></span>
                        <small><?= e($h['fecha']) ?> · <?= e($h['usuario']) ?></small>
                        <?php if ($h['nota']): ?><div><?= e($h['nota']) ?></div><?php endif; ?></li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>
</div>
