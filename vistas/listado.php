<!-- ordenes de las sucursales de la cuenta -->
<div class="caja">
  <h2>Órdenes de servicio</h2>
  <div class="tabla"><table>
    <thead><tr><th>Orden</th><th>Equipo</th><th>Sucursal</th><th>Técnico</th><th>Versión</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($ordenes as $o): ?>
      <tr>
        <td><?= $e($o['codigo']) ?></td>
        <td><?= $e($o['equipo'] . ' · ' . $o['modelo']) ?></td>
        <td><?= $e($o['sucursal']) ?></td>
        <td><?= $e($o['tecnico']) ?></td>
        <td><?= $e($o['version']) ?></td>
        <td><span class="estado e-<?= $e(explode(' ', $o['estado'])[0]) ?>"><?= $e($o['estado']) ?></span></td>
        <td><a href="?ruta=orden&amp;id=<?= $e($o['id']) ?>">Ver</a></td>
      </tr>
    <?php endforeach ?>
    <?php if (!$ordenes): ?><tr><td colspan="7">no tienes órdenes en tu ámbito</td></tr><?php endif ?>
    </tbody>
  </table></div>
</div>
