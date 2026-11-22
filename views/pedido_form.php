<?php
$filas = max(1, count((array) ($datos['producto_id'] ?? [])));
$opciones = function (int $sel) use ($productos): string {
    $html = '<option value="" data-precio="0">Seleccione un producto…</option>';
    foreach ($productos as $pr) {
        $html .= sprintf('<option value="%d" data-precio="%d" %s %s>%s — %s (%s)</option>',
            $pr['id'], $pr['precio'], $sel === (int) $pr['id'] ? 'selected' : '',
            (int) $pr['stock'] === 0 ? 'class="gris"' : '',
            e($pr['nombre']), pesos((int) $pr['precio']), $pr['stock'] . ' und.');
    }
    return $html;
};
?>
<p><a href="index.php?r=pedidos">← Volver a pedidos</a></p>
<form class="tarjeta formulario" method="post" action="index.php?r=pedido_guardar" id="form-pedido">
    <h1>Nuevo pedido</h1>
    <?php if ($error): ?><div class="aviso error"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_campo() ?>
    <div class="campos">
        <label>Nombre del cliente <input name="cliente" value="<?= e($datos['cliente'] ?? '') ?>" required maxlength="80"></label>
        <label>Teléfono / WhatsApp <input name="telefono" value="<?= e($datos['telefono'] ?? '') ?>" maxlength="15" placeholder="3001234567"></label>
        <label>Canal
            <select name="canal">
                <?php foreach (CANALES as $c): ?>
                    <option <?= ($datos['canal'] ?? 'WhatsApp') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>

    <h2>Productos</h2>
    <div id="lineas">
        <?php for ($i = 0; $i < $filas; $i++): ?>
            <div class="linea">
                <select name="producto_id[]"><?= $opciones((int) ($datos['producto_id'][$i] ?? 0)) ?></select>
                <input type="number" name="cantidad[]" min="1" value="<?= e($datos['cantidad'][$i] ?? 1) ?>" aria-label="Cantidad">
                <span class="subtotal">$0</span>
                <button type="button" class="btn quitar" title="Quitar">✕</button>
            </div>
        <?php endfor; ?>
    </div>
    <button type="button" class="btn" id="agregar">+ Agregar producto</button>
    <p class="total">Total estimado: <strong id="total">$0</strong></p>

    <label>Observaciones <textarea name="observaciones" rows="2" placeholder="Dirección, hora de entrega, color…"><?= e($datos['observaciones'] ?? '') ?></textarea></label>
    <p class="ayuda">Solo se registran los datos necesarios para atender el pedido (Ley 1581 de 2012).</p>
    <button class="btn primario">Registrar pedido</button>
</form>

<script>
const fmt = v => '$' + v.toLocaleString('es-CO');
function recalcular() {
    let total = 0;
    document.querySelectorAll('#lineas .linea').forEach(l => {
        const precio = +l.querySelector('select').selectedOptions[0].dataset.precio;
        const cant = Math.max(0, +l.querySelector('input').value || 0);
        l.querySelector('.subtotal').textContent = fmt(precio * cant);
        total += precio * cant;
    });
    document.getElementById('total').textContent = fmt(total);
}
document.getElementById('agregar').onclick = () => {
    const base = document.querySelector('#lineas .linea');
    const nueva = base.cloneNode(true);
    nueva.querySelector('select').selectedIndex = 0;
    nueva.querySelector('input').value = 1;
    document.getElementById('lineas').appendChild(nueva);
    recalcular();
};
document.getElementById('lineas').addEventListener('click', ev => {
    if (ev.target.classList.contains('quitar') && document.querySelectorAll('#lineas .linea').length > 1) {
        ev.target.closest('.linea').remove();
        recalcular();
    }
});
document.getElementById('lineas').addEventListener('input', recalcular);
document.getElementById('lineas').addEventListener('change', recalcular);
recalcular();
</script>
