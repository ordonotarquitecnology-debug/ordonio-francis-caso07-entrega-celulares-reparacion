<?php
// detalle de la orden. los formularios cambian segun el estado y quien la mira
$actual = $versiones[0];
$ocultos = fn () => '<input type="hidden" name="csrf" value="' . $e($csrf) . '">'
    . '<input type="hidden" name="id" value="' . $e($orden['id']) . '">'
    . '<input type="hidden" name="version" value="' . $e($orden['version']) . '">';
?>
<div class="caja">
  <h2><?= $e($orden['codigo']) ?> <span class="estado e-<?= $e(explode(' ', $orden['estado'])[0]) ?>"><?= $e($orden['estado']) ?></span></h2>
  <p><b>Equipo:</b> <?= $e($orden['equipo']) ?> · <?= $e($orden['modelo']) ?> (serie <?= $e($orden['serie']) ?>)<br>
     <b>Diagnóstico:</b> <?= $e($orden['diagnostico']) ?><br>
     <b>Sucursal:</b> <?= $e($orden['sucursal']) ?> · <b>Técnico:</b> <?= $e($orden['tecnico']) ?></p>
  <?php if ($parte): ?><p><b>Parte técnico:</b> <?= $e($soles($parte['total_cent'])) ?> · finalizado <?= $e($parte['finalizado_en']) ?></p><?php endif ?>
  <?php if ($entrega): ?><p><b>Constancia:</b> <?= $e($entrega['constancia']) ?> · <?= $e($entrega['entregado_en']) ?> · entregó <?= $e($entrega['cuenta']) ?></p><?php endif ?>
</div>

<div class="caja">
  <h2>Versiones del presupuesto</h2>
  <div class="tabla"><table>
    <thead><tr><th>Versión</th><th>Piezas</th><th>Mano de obra</th><th>Total</th><th>Aprobación</th></tr></thead>
    <tbody>
    <?php foreach ($versiones as $v): ?>
      <tr>
        <td><?= $e($v['version']) ?></td>
        <td>
          <?php foreach ($v['lineas'] as $l): ?><?= $e($l['cantidad'] . ' x ' . $l['nombre'] . ' (' . $soles($l['precio_cent']) . ')') ?><br><?php endforeach ?>
          <?php if (!$v['lineas']): ?>solo mano de obra<?php endif ?>
        </td>
        <td><?= $e($soles($v['mano_obra_cent'])) ?></td>
        <td><?= $e($soles($v['total'])) ?></td>
        <td><?= $v['referencia'] ? $e($v['referencia'] . ' · ' . $v['aprobado_en'] . ' · ' . $soles($v['importe_cent'])) : 'sin aprobar' ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
</div>

<?php if ($esRecepcion && $orden['estado'] === 'Cotizada'): ?>
<div class="caja">
  <h2>Registrar aprobación de la versión <?= $e($orden['version']) ?></h2>
  <form method="post">
    <?= $ocultos() ?>
    <label>Referencia del mensaje</label>
    <input name="referencia" maxlength="120" required placeholder="WhatsApp MSG-1003">
    <label>Importe aceptado (S/) <small>total de esta versión: <?= $e($soles($actual['total'])) ?></small></label>
    <input name="importe" required inputmode="decimal">
    <button class="verde" name="accion" value="aprobar">Registrar aprobación</button>
  </form>
</div>
<?php endif ?>

<?php if ($esRecepcion && in_array($orden['estado'], ['Cotizada', 'Autorizada'], true)): ?>
<div class="caja">
  <h2>Modificar presupuesto (crea la versión <?= $e($orden['version'] + 1) ?>)</h2>
  <form method="post">
    <?= $ocultos() ?>
    <div class="tabla"><table>
      <thead><tr><th>Pieza</th><th>Cantidad</th><th>Precio unitario (S/)</th></tr></thead>
      <?php foreach ($piezas as $p): ?>
      <tr>
        <td><?= $e($p['nombre']) ?></td>
        <td><input type="number" min="0" value="0" name="cantidad[<?= $e($p['id']) ?>]"></td>
        <td><input name="precio[<?= $e($p['id']) ?>]" value="<?= $e(number_format($p['precio_cent'] / 100, 2, '.', '')) ?>"></td>
      </tr>
      <?php endforeach ?>
    </table></div>
    <label>Mano de obra (S/)</label>
    <input name="mano_obra" required inputmode="decimal">
    <button name="accion" value="version">Crear nueva versión</button>
  </form>
</div>
<?php endif ?>

<?php if ($esAsignado && $orden['estado'] === 'Autorizada'): ?>
<div class="caja">
  <h2>Finalizar reparación</h2>
  <form method="post">
    <?= $ocultos() ?>
    <?php foreach ($actual['lineas'] as $l): ?>
      <label>Cantidad usada de <?= $e($l['nombre']) ?></label>
      <input type="number" min="0" name="usado[<?= $e($l['pieza_id']) ?>]" value="<?= $e($l['cantidad']) ?>">
    <?php endforeach ?>
    <?php if (!$actual['lineas']): ?><p>Esta versión no lleva repuestos, se guarda solo la mano de obra.</p><?php endif ?>
    <button class="verde" name="accion" value="finalizar">Finalizar reparación</button>
  </form>
</div>
<?php endif ?>

<?php if ($esRecepcion && $orden['estado'] === 'Lista para entrega'): ?>
<div class="caja">
  <h2>Entregar equipo</h2>
  <form method="post">
    <?= $ocultos() ?>
    <label>Código de retiro del cliente</label>
    <input name="codigo" required autocomplete="off">
    <button class="verde" name="accion" value="entregar">Confirmar entrega</button>
  </form>
</div>
<?php endif ?>

<div class="caja">
  <h2>Historial</h2>
  <div class="tabla"><table>
    <thead><tr><th>Fecha</th><th>Actor</th><th>Acción</th><th>Detalle</th></tr></thead>
    <?php foreach ($historial as $m): ?>
      <tr><td><?= $e($m['registrado_en']) ?></td><td><?= $e($m['actor']) ?></td><td><?= $e($m['accion']) ?></td><td><?= $e($m['detalle']) ?></td></tr>
    <?php endforeach ?>
  </table></div>
</div>
