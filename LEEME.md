Caso 07 - Entrega de celulares despues de una reparacion

Alumno: Francis Antony Ordoño Tarqui
Curso: Taller de Programacion Web
Docente: Ing. Fernando Leandro Flores Coayla
Instituto: IESTP Benjamin Franklin
Actividad: 05 - Caso 07


Descripcion

Aplicacion web en PHP y MySQL para gestionar reparaciones de celulares:
aprobacion del presupuesto, control de versiones, finalizacion con descuento
de stock, entrega con codigo de retiro, historial y reporte en HTML y CSV.


Requisitos

XAMPP con Apache y MySQL activos
PHP 8.1 o superior con pdo_mysql, mysqli y mbstring
MySQL 8
Navegador web


Instalacion en htdocs

1. Tener la carpeta del proyecto en:

   C:\xampp\htdocs\OrdoñoTarqui_FrancisAntony_Actividad05_Caso07

2. Tener el archivo config\config.php copiado de config\ejemplo.php.
   Datos por defecto para XAMPP:

   host     127.0.0.1
   puerto   3306
   base     caso07
   usuario  root
   clave    vacia
   charset  utf8mb4

3. Encender Apache y MySQL desde el panel de XAMPP.

4. Importar la base de datos desde phpMyAdmin en este orden:

   sql/esquema.sql
   sql/datos.sql
   sql/procedimiento.sql

   El primero se importa desde la pantalla principal de phpMyAdmin para crear
   la base caso07. Los otros dos se importan ya estando dentro de caso07.
   Al final debe existir el procedimiento sp_resumen en Rutinas.

5. Verificar el esquema en PowerShell dentro de la carpeta del proyecto:

   php sql/comprobar_esquema.php

   Debe finalizar con: el esquema coincide


Abrir el sistema

Ir en el navegador a:

http://localhost/OrdoñoTarqui_FrancisAntony_Actividad05_Caso07/public/(ejemplo:"index.php)


Cuentas de prueba

Clave para todas: 123456

dina   Tecnico     Centro
jose   Tecnico     Centro
marco  Tecnico     Mercado
rosa   Recepcion   Centro
luis   Recepcion   Mercado
ana    Auditoria   Centro
elena  Auditoria   Mercado


Flujo de prueba

1. Entrar con dina, abrir O-37 y finalizar la reparacion.
2. Entrar con rosa, abrir O-37, probar codigo R-812 y luego R-811.
3. Entrar con ana, abrir Resumen, filtrar Centro y Dina, y exportar CSV.


Comandos utiles en PowerShell

Restaurar la base al estado inicial:
php pruebas/preparar.php

Ejecutar todas las pruebas P01 a P07 y la variacion:
php pruebas/ejecutar.php

Verificar el esquema:
php sql/comprobar_esquema.php