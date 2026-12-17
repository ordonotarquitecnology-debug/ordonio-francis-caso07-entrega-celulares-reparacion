# Evidencias · Caso 07

Francis Antony Ordoño Tarqui · Taller de Programación Web

- Entorno: PHP 8.3.6, MySQL 8.0.46, Linux
- Commit del código probado: `0c0c7d1`
- Cómo reproducir todo: `php pruebas/ejecutar.php`
- Antes de cada prueba se restaura el estado inicial y la hora queda fija en `2026-12-16 10:00:00` (se inyecta el reloj en `ServicioCaso`). Las capturas se tomaron desde el navegador, con la hora real.

Estado inicial de O-37: `Autorizada`, versión 2 aprobada, 3 pantallas, 1 batería, 0 partes, 0 entregas, 3 movimientos.

## P01 · Parte completo
- **Requisito:** RF03, R01, R02
- **Cuenta:** dina (técnica asignada, Centro)
- **Datos iniciales:** estado inicial
- **Pasos:** entrar como dina → O-37 → Finalizar reparación
- **Esperado:** 2 pantallas, 0 baterías, parte de S/ 240, orden Lista para entrega
- **Real:** igual a lo esperado. Además cambié los precios del catálogo después y el parte conservó S/ 140 y S/ 55
- **Estado de MySQL:** `Lista para entrega`, pantallas 2, baterías 0, partes 1, lineas_parte 2, movimientos 4
- **Commit:** `0c0c7d1`

![antes](pruebas/capturas/p01_antes.png)
![después](pruebas/capturas/p01_despues.png)

## P02 · Versión nueva
- **Requisito:** RF02, RF03, R01
- **Cuenta:** rosa crea la versión, dina intenta finalizar
- **Datos iniciales:** estado inicial + versión 3 con batería alternativa (mismo precio), sin aprobación
- **Pasos:** crear versión 3 → intentar finalizar con la versión 2 → intentar finalizar con la versión 3
- **Esperado:** se bloquea la finalización y sigue el stock inicial
- **Real:** 409 en los dos intentos (`la orden ya esta en la version 3` y `no se puede hacer con la orden en estado Cotizada`)
- **Estado de MySQL:** `Cotizada`, pantallas 3, baterías 1, partes 0
- **Commit:** `0c0c7d1`

## P03 · Última pieza agotada
- **Requisito:** RF03, R02
- **Cuenta:** dina
- **Datos iniciales:** estado inicial con `UPDATE inventario SET stock = 0 WHERE sucursal_id = 1 AND pieza_id = 2`
- **Pasos:** intentar finalizar O-37
- **Esperado:** se conservan las 3 pantallas y la orden Autorizada
- **Real:** 409 `stock insuficiente de Batería`. La pantalla se descuenta primero y el ROLLBACK la devuelve
- **Estado de MySQL:** `Autorizada`, pantallas 3, baterías 0, partes 0, movimientos 3
- **Commit:** `0c0c7d1`

## P04 · Otro técnico
- **Requisito:** RF03, validación de recurso
- **Cuenta:** jose (técnico de Centro, no asignado)
- **Datos iniciales:** estado inicial
- **Pasos:** entrar como jose (no le aparece el botón) → enviar el POST de finalizar a la fuerza
- **Esperado:** se deniega el cambio aunque trabaje en Centro
- **Real:** 409 `solo el tecnico asignado puede finalizar esta orden` (en el diagrama de secuencia, "técnico distinto" es un conflicto 409)
- **Estado de MySQL:** sin cambios: `Autorizada`, pantallas 3, baterías 1, partes 0, movimientos 3
- **Commit:** `0c0c7d1`

## P05 · Retiro
- **Requisito:** RF04
- **Cuenta:** rosa (recepción, Centro)
- **Datos iniciales:** continúa después de P01
- **Pasos:** O-37 → escribir `R-812` → escribir `R-811` → intentar entregar otra vez
- **Esperado:** solo `R-811` genera constancia y el estado Entregada
- **Real:** `R-812` da 409 sin constancia, `R-811` genera `ENT-O-37-xxxxxx`, el tercer intento da 409
- **Estado de MySQL:** `Entregada`, entregas 1, movimientos 5
- **Commit:** `0c0c7d1`

![código incorrecto](pruebas/capturas/p05_codigo_malo.png)
![entregado](pruebas/capturas/p05_entregado.png)

## P06 · Mismo rol, recurso ajeno
- **Requisito:** CU06
- **Cuenta:** marco (técnico, pero de Mercado)
- **Datos iniciales:** el mismo registro de P01
- **Pasos:** entrar como marco → abrir `?ruta=orden&id=1`; además llamar a `finalizarTrabajo` con su cuenta
- **Esperado:** denegación, sin cambios en estado, detalles ni historial
- **Real:** 403 `acceso denegado`. Comparé antes y después el estado, el stock, las líneas y los movimientos: idénticos
- **Estado de MySQL:** `Autorizada`, pantallas 3, baterías 1, partes 0, movimientos 3
- **Commit:** `0c0c7d1`

![acceso denegado](pruebas/capturas/p06_otro_ambito.png)

## P07 · Fallo después de una escritura
- **Requisito:** transacción de RF03
- **Cuenta:** dina
- **Datos iniciales:** estado inicial en la base `caso07_pruebas`
- **Cómo provoqué el fallo:** con un trigger que rechaza el insert del movimiento, que ocurre después de descontar stock, guardar el parte y cambiar el estado:
  ```sql
  CREATE TRIGGER falla_movimiento BEFORE INSERT ON movimientos
  FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fallo provocado para P07';
  ```
- **Pasos:** crear el trigger → finalizar → comparar MySQL → `DROP TRIGGER falla_movimiento` → finalizar otra vez
- **Esperado:** se revierten todos los cambios y sin el fallo la operación termina
- **Real:** con el trigger salta `PDOException 1644` y todo queda igual; sin el trigger termina correctamente
- **Estado de MySQL:** con fallo: `Autorizada`, 3 pantallas, 1 batería, 0 partes, 0 lineas_parte, 3 movimientos. Sin fallo: `Lista para entrega`, 2 pantallas, 0 baterías, 1 parte, 4 movimientos
- **Commit:** `0c0c7d1`

## Variación individual · Solo mano de obra
- **Requisito:** RF02, RF03
- **Cuenta:** rosa crea y aprueba la versión 3, dina finaliza
- **Datos iniciales:** estado inicial
- **Rama que espero antes de ejecutar:** "trabajo sin repuestos". La versión no tiene líneas, así que no se llama a `descontar()`
- **Pasos:** crear versión 3 sin piezas y mano de obra 45 → aprobar por 45 → finalizar
- **Esperado:** parte de S/ 45 sin movimientos de repuestos
- **Real:** parte de S/ 45, 0 filas en `lineas_parte`
- **Estado de MySQL:** `Lista para entrega`, pantallas 3, baterías 1, partes 1, movimientos 6
- **Commit:** `0c0c7d1`

## Comprobación del reporte
Después de P01, con ana y el filtro Centro + Dina:

| Salida | Sucursal | Técnico | Listas | Entregadas | Importe (S/) |
|---|---|---|---|---|---|
| Vista HTML | Centro | Dina | 1 | 0 | 240.00 |
| CSV | Centro | Dina | 1 | 0 | 240.00 |
| Total en ambos | | | 1 | 0 | 240.00 |

Coinciden porque las dos salidas reciben las filas del mismo método (`ServicioCaso::resumen`, que llama a `sp_resumen`). La captura es posterior a P05, por eso ahí la orden ya cuenta como entregada.

![resumen](pruebas/capturas/rf05_resumen.png)

### ¿Cómo evito que un reenvío duplique el resultado?
1. Después de cada POST correcto respondo `303` hacia un GET, así que recargar no repite el envío.
2. Si el POST llega igual otra vez, la orden se relee con `SELECT ... FOR UPDATE` y ya no está en `Autorizada`: responde 409.
3. Como último respaldo, `partes.orden_id` y `entregas.orden_id` son `UNIQUE`.

## Preguntas del caso

### ¿Qué registro determina el permiso en CU03?
La fila de `cuenta_ambitos` con la cuenta de la sesión, la `sucursal_id` **de la orden** y el rol `tecnico`. Después, `ordenes.tecnico_id` decide si es el técnico asignado. Dina y Marco tienen el mismo rol: Dina tiene la fila para Centro y puede finalizar O-37; Marco la tiene para Mercado y recibe 403.

### Restricción que respalda la regla crítica
`partes.orden_id UNIQUE`: una orden tiene como máximo un parte.
- **Multiplicidad:** `ordenes 1 — 0..1 partes`
- **PHP:** `ServicioCaso::finalizarTrabajo` solo continúa si la orden está en `Autorizada`, releída con bloqueo
- **MySQL:** el índice único rechaza un segundo `INSERT` aunque fallara la validación en PHP

## Reproducción desde el PHP entregado
```
php pruebas/ejecutar.php
```
Extracto de la salida real para P03:
```
P03 ultima pieza agotada
  antes:   estado=Autorizada | pantallas=3 | baterias=0 | partes=0 | lineas_parte=0 | entregas=0 | movimientos=3
  -> 409: stock insuficiente de Batería, no se desconto nada
  [OK] responde 409 por stock
  despues: estado=Autorizada | pantallas=3 | baterias=0 | partes=0 | lineas_parte=0 | entregas=0 | movimientos=3
  [OK] se conservan las 3 pantallas (la pantalla se desconto primero y se revirtio)
  [OK] la orden sigue Autorizada y sin parte
```

**Dónde se decide el permiso:** en `src/ServicioCaso.php`, método `autorizar()` (rol + sucursal de la orden), y dentro de `finalizarTrabajo()` para el técnico asignado. Lo decido en el servidor porque ocultar un botón no impide mandar el POST.

**Dónde se revierten los cambios:** en `src/ServicioCaso.php`, método `enTransaccion()`, en el `catch (\Throwable $e)`, que llama a `RepositorioPDO::revertir()` (`rollBack`). Hay un solo lugar, así un 409 por stock y un error de MySQL se revierten igual.

## Uso de IA
Me apoyé en IA (Claude) para desarrollar el código y para validar que algunas funciones cumplieran con lo que yo quería comprobar.

- **Sugerencia verificada:** descontar con `UPDATE inventario ... WHERE stock >= ?` para no vender piezas que no hay. La duda era si esa condición bastaba por sí sola.
- **Prueba:** P03, ejecutada también con una copia del código donde `revertir()` hacía `commit` en vez de `rollBack`.
- **Resultado:** la contradijo en parte. La condición frenó la batería, pero la pantalla quedó descontada (2 en vez de 3) con la orden sin finalizar.
- **Ajuste:** se mantiene la condición `stock >= ?` y todos los descuentos van dentro de la misma transacción, con `rollBack` si cualquiera falla. Con eso P03 conserva las 3 pantallas.
