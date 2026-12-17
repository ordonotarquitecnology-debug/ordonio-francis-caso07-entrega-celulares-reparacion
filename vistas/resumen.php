<!-- resumen para auditoria. el boton de csv usa los mismos filtros -->
<div class="caja">
  <h2>Resumen de reparaciones finalizadas</h2>
  <form method="get">
    <label>Sucursal</label>
    <select name="sucursal">
      <option value="">Todas las de mi ámbito</option>
      <?php foreach ($sucursales as $s): ?>
        <option value="<?= $e($s['id']) ?>" <?= $sucursal === (int) $s['id'] ? 'selected' : '' ?>><?= $e($s['nombre']) ?></option>
      <?php endforeach ?>
    </select>
    <label>Técnico</label>
    <select name="tecnico">
      <option value="">Todos</option>
      <?php foreach ($tecnicos as $t): ?>
        <option value="<?= $e($t['id']) ?>" <?= $tecnico === (int) $t['id'] ? 'selected' : '' ?>><?= $e($t['nombre']) ?></option>
      <?php endforeach ?>
    </select>
    <button name="ruta" value="resumen">Filtrar</button>
    <button class="gris" name="ruta" value="csv">Exportar CSV</button>
  </form>
</div>
<?= $tabla ?>
