<!-- cabecera comun con los estilos y el menu -->
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Taller de celulares</title>
<style>
  * { box-sizing: border-box; }
  body { margin:0; font-family: system-ui, sans-serif; background:#f1f4f8; color:#1f2937; }
  header { background:#16324f; color:#fff; padding:12px 20px; display:flex; gap:18px; align-items:center; flex-wrap:wrap; }
  header a { color:#cfe3f7; text-decoration:none; }
  header form { margin-left:auto; display:flex; gap:10px; align-items:center; }
  main { max-width:980px; margin:20px auto; padding:0 14px; }
  .caja { background:#fff; border:1px solid #dde3ea; border-radius:10px; padding:16px; margin-bottom:16px; }
  .caja h2 { margin:0 0 12px; font-size:1.05rem; }
  .tabla { overflow-x:auto; }
  table { width:100%; border-collapse:collapse; background:#fff; }
  th, td { text-align:left; padding:9px; border-bottom:1px solid #e5e9ef; }
  th { font-size:.82rem; color:#526070; }
  label { display:block; font-size:.88rem; margin:10px 0 4px; }
  input, select { width:100%; padding:8px; border:1px solid #c5cdd8; border-radius:6px; background:#fff; }
  button, .boton { display:inline-block; margin-top:12px; padding:8px 16px; border:0; border-radius:6px; background:#1d5fa7; color:#fff; cursor:pointer; text-decoration:none; font-size:.92rem; }
  header button { margin-top:0; background:#2c4f74; }
  .verde { background:#1b7f4b; } .gris { background:#5b6777; }
  .estado { padding:3px 9px; border-radius:99px; font-size:.8rem; white-space:nowrap; }
  .e-Cotizada { background:#fff1c2; } .e-Autorizada { background:#dbeafe; }
  .e-Lista { background:#d8f3e3; } .e-Entregada { background:#e5e7eb; }
  .aviso { padding:11px; border-radius:8px; margin-bottom:14px; }
  .ok { background:#d8f3e3; color:#14532d; } .error { background:#fde4e4; color:#8a1c1c; }
  .angosta { max-width:380px; margin:50px auto; }
  small { color:#64748b; }
</style>
</head>
<body>
<header>
  <strong>Taller de celulares · Caso 07</strong>
  <?php if ($usuario): ?>
    <a href="?ruta=ordenes">Órdenes</a>
    <a href="?ruta=resumen">Resumen</a>
    <form method="post">
      <span><?= $e($usuario) ?></span>
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <button name="accion" value="salir">Salir</button>
    </form>
  <?php endif ?>
</header>
<main>
<?php if ($aviso): ?><div class="aviso <?= $e($aviso[0]) ?>"><?= $e($aviso[1]) ?></div><?php endif ?>
