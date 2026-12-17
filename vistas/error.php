<!-- pantalla para 403, 404, 409, 422 y 500 -->
<div class="caja">
  <h2>Error <?= $e($codigo) ?></h2>
  <div class="aviso error"><?= $e($mensaje) ?></div>
  <a class="boton gris" href="?ruta=ordenes">Volver</a>
</div>
