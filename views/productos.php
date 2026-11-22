<div class="cabecera">
    <h1>Productos</h1>
    <?php if (es_admin()): ?><a class="btn primario" href="index.php?r=producto_form">+ Nuevo producto</a><?php endif; ?>
</div>

<form class="filtros" method="get">
    <input type="hidden" name="r" value="productos">
    <input name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre, código o característica…">
    <select name="categoria">
        <option value="0">Todas las categorías</option>
        <?php foreach ($categorias as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="disp">
        <?php foreach (['' => 'Cualquier disponibilidad', 'Disponible' => 'Disponible', 'Pocas unidades' => 'Pocas unidades', 'Agotado' => 'Agotado'] as $v => $t): ?>
            <option value="<?= e($v) ?>" <?= $disp === $v ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn">Buscar</button>
</form>

<p class="contador"><?= count($productos) ?> producto(s) encontrados</p>
<div class="rejilla">
    <?php foreach ($productos as $p): ?>
        <a class="producto <?= (int) $p['activo'] ? '' : 'inactivo' ?>" href="index.php?r=producto&id=<?= $p['id'] ?>">
            <div class="foto">
                <?php if ($p['foto']): ?><img src="uploads/<?= e($p['foto']) ?>" alt="<?= e($p['nombre']) ?>">
                <?php else: ?><span><?= e(inicial($p['nombre'])) ?></span><?php endif; ?>
            </div>
            <div class="info">
                <small><?= e($p['codigo']) ?> · <?= e($p['categoria']) ?></small>
                <strong><?= e($p['nombre']) ?></strong>
                <div class="fila">
                    <span class="precio"><?= pesos((int) $p['precio']) ?></span>
                    <span class="<?= clase_disponibilidad($p['disponibilidad']) ?>"><?= e($p['disponibilidad']) ?></span>
                </div>
                <?php if (!(int) $p['activo']): ?><small class="gris">Inactivo</small><?php endif; ?>
            </div>
        </a>
    <?php endforeach; ?>
</div>
