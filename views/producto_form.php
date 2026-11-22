<p><a href="index.php?r=productos">← Volver a productos</a></p>
<form class="tarjeta formulario" method="post" action="index.php?r=producto_guardar" enctype="multipart/form-data">
    <h1><?= e($titulo) ?></h1>
    <?php if ($errores): ?>
        <div class="aviso error"><?php foreach ($errores as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <?= csrf_campo() ?>
    <input type="hidden" name="id" value="<?= e($id) ?>">
    <div class="campos">
        <label>Código <input name="codigo" value="<?= e($p['codigo']) ?>" required maxlength="20"></label>
        <label>Nombre <input name="nombre" value="<?= e($p['nombre']) ?>" required maxlength="120"></label>
        <label>Categoría
            <select name="categoria_id" required>
                <option value="">Seleccione…</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (int) $p['categoria_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Precio (COP) <input type="number" name="precio" min="0" step="100" value="<?= e($p['precio']) ?>" required></label>
        <label>Unidades disponibles <input type="number" name="stock" min="0" value="<?= e($p['stock']) ?>" required></label>
        <label>Foto (JPG, PNG o WEBP, máx. 2 MB) <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
    </div>
    <label>Características <textarea name="descripcion" rows="3"><?= e($p['descripcion']) ?></textarea></label>
    <?php if ($id): ?><p class="ayuda">Si cambia el precio, el valor anterior quedará en el historial.</p><?php endif; ?>
    <button class="btn primario">Guardar</button>
</form>
