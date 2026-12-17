<!-- formulario para entrar con una cuenta de prueba -->
<div class="caja angosta">
  <h2>Iniciar sesión</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <label>Usuario</label>
    <input name="usuario" required autofocus>
    <label>Clave</label>
    <input name="clave" type="password" required>
    <button name="accion" value="entrar">Entrar</button>
  </form>
  <p><small>Cuentas de prueba (clave 123456): dina, jose, marco (técnicos) · rosa, luis (recepción) · ana, elena (auditoría)</small></p>
</div>
