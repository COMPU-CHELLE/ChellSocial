# ChellSocial 1.02 · versión técnica 4.2

Proyecto fuente para el PC. Conserva .env, .git, storage y la base local. Usa composer install con composer.lock. No subas esta carpeta al Centro de actualizaciones.

Para Hostinger desde 1.01 usa únicamente el paquete ChellSocial-4.2.zip firmado con tu clave de publicación. Respalda antes el proyecto y los datos. Conserva el cron actual. Sin migraciones nuevas.

En Soporte abre Administración y selecciona una sección. En la empresa usa Mi perfil, Multimedia y Salud del sistema por pestañas. Las campañas crean hasta 40 borradores por red, con intervalos entre 1 y 30 días. Edita cada pieza en la agenda antes de autorizar cualquier envío. Las fechas de cabecera de campaña describen el plan inicial. Las fechas individuales reflejan los cambios. Los filtros de Analítica e Informes operan sobre publicaciones confirmadas del periodo.

Las instrucciones siguientes documentan el lanzamiento anterior y los servicios compartidos. No utilices el ZIP ni el hash de la versión anterior para instalar la 1.02.

# ChellSocial 1.00
Guía de lanzamiento y aceptación · COMPUCHELLE

## Una instalación desde 3.3

El identificador técnico es 4.0 porque el actualizador exige una versión creciente en el nombre, el manifiesto y el código instalado. La pantalla anterior a la instalación mostrará 4.0. La nueva interfaz presenta 1.00 al cliente. Soporte conserva las dos referencias y los archivos llevan el número técnico. No renombres el ZIP. No se requieren migraciones nuevas desde 3.3.

1. Verifica que el pie muestre 3.3 y no haya trabajos de mantenimiento en curso. Guarda fuera de Hostinger una copia del código, base de datos, configuración con APP_KEY y almacenamiento. Conserva el par de claves existente. Prueba primero en una copia aislada con los envíos desactivados.
2. En Git Bash, desde la carpeta de descarga, comprueba el paquete y fírmalo. Los comandos se detienen si falla un paso. Si ya tienes otra clave con el mismo nombre, comprueba que corresponde a la pública de Hostinger.

~~~bash
cd /f/Downloads
printf '%s  %s\n' 1c3041f46d93e3cbe536c35ad9321865baa10a17fa65365c001a3d6e427d5e62 ChellSocial-4.0.zip | sha256sum -c - &&
openssl pkey -in "$HOME/chell-private.pem" -pubout -out verificacion-4.pem &&
openssl dgst -sha256 -sign "$HOME/chell-private.pem" -out ChellSocial-4.0.zip.sig ChellSocial-4.0.zip &&
openssl dgst -sha256 -verify verificacion-4.pem -signature ChellSocial-4.0.zip.sig ChellSocial-4.0.zip
~~~

3. Tras Verified OK, en Soporte → Administración carga el ZIP intacto y su .sig. Verifica el detalle de los 34 archivos. Ante diferencias locales detente y compara con 3.3. Programa la fecha con al menos diez minutos de margen en Bogotá. Verifica el aviso desde ADMIN. Conserva el cron existente de artisan schedule:run cada minuto.
4. Después del ciclo, comprueba la confirmación y el historial. Verifica la integridad desde Soporte. Si se requiere reversión, usa la restauración de código desde el panel y confirma el destino 3.3. Conserva las carpetas protegidas. La restauración conserva datos y pagos. Para recuperar datos necesitas el respaldo externo y reconciliar cualquier cambio posterior.

## Soporte

- En Administración → Empresas y suscripciones abre la empresa y luego Pagos y consumo. Verifica el dinero recibido antes de registrarlo. Usa pesos colombianos enteros, fecha de pago y referencia obligatoria en transferencias. Cada referencia de transferencia es única dentro de la empresa. Para efectivo evita reenviar un pago desde un formulario nuevo. El historial se conserva por empresa. Los recibos son internos. No hay conciliación bancaria, corrección de asientos ni facturación electrónica.
- Dejar vacía la nueva vigencia conserva la actual. Si introduces una fecha reemplaza la vigencia ilimitada o prolonga la existente. Registrar un pago no levanta una suspensión. Comprueba la nueva fecha en la cuenta de la empresa.
- Configura los cupos por plan en Administración. Cero deja sin tope adicional el recurso correspondiente. El contador de IA mide intentos reservados de generación, incluso ante fallos externos. Se reinicia por mes local y no representa tokens ni costos. Puedes restringir las rutas de CRM, bandeja, analítica e informes. Las restricciones no son un interruptor general de sincronización ni eliminan indicadores del resumen.
- En Archivo de actualizaciones elige entre 2 y 50 versiones recientes protegidas. La agrupación automática es opcional, a las 03:15 de Bogotá. La compresión manual procesa hasta cinco respaldos por lote, puede ser parcial y solo sustituye originales si el ZIP verificado ahorra espacio. Guarda una copia externa antes de confirmar.
- Usuarios permite asignar una misma cuenta a varias empresas con roles independientes. Activa el segundo factor y comprueba el acceso en otra ventana antes de cerrar sesión.

## Administrador y equipo

- Ingresa con correo o código. Si ADMIN es ambiguo usa el correo. Con varias empresas elige una tras identificarte. Mi perfil muestra los pagos y comparador al administrador. El resumen avisa al acercarse el vencimiento.
- En Mi perfil consulta los últimos 20 ingresos completados desde esta actualización. Con sesiones de base de datos puedes revisar actividad y cerrar otras sesiones usando tu contraseña. Si usas sesiones de archivo esta opción no está habilitada.
- En CRM abre la ficha para asignar un responsable, fijar el seguimiento y registrar un motivo al perder una oportunidad. Los cambios nuevos generan historial. El porcentaje usa ganados entre casos cerrados. Excel exporta todos los contactos de la empresa si tienes permiso de exportar.
- En Agenda elige hasta 100 piezas sin entrega, marca los días de desplazamiento y confirma. Si hay un conflicto se revierte todo el lote. Las plantillas se comparten por empresa. Repetir un título reemplaza el texto. En Nueva publicación elige la plantilla y revisa antes de autorizar. Excel admite la primera hoja según la plantilla disponible.
- Bandeja reúne mensajes compatibles, asignación, notas, respuestas rápidas y sugerencias según permisos. Activa el sonido en Avisos. En Informes usa los filtros y la impresión del navegador para guardar el PDF con la marca. El resumen mensual por correo es HTML y requiere SMTP y activación por empresa.

## PC y Git

Extrae ChellSocial-1.00-Proyecto.zip en una carpeta aparte. Contiene el código consolidado y herramientas, sin .git, .env, producción, dependencias instaladas ni claves. Conserva tu .env local y Docker. Compara primero con tu copia de develop. No sustituyas .git, .env, storage, actualizaciones ni archivos del cliente. No publiques credenciales, datos reales ni material privado en el repositorio público.

Para una copia nueva usa PHP con ZIP, OpenSSL, PDO, mbstring, XML y extensiones de Composer. Instala con composer install. Solo en instalaciones nuevas crea .env desde .env.example y ejecuta php artisan key:generate. Configura una base local exclusiva antes de php artisan migrate. Para MySQL de Docker desde el host utiliza 127.0.0.1 y el puerto publicado. Para compilar recursos usa npm ci y npm run build. Pruebas en base SQLite en memoria y entorno de pruebas aislado con php artisan test. Evita ejecutar pruebas sobre datos reales. Revisa git status y git diff antes de confirmar la versión y etiquetar v1.00.

Para el próximo lanzamiento parte del commit de v1.00 verificado. Incrementa VERSION técnica en ReleaseLibrary, agrega el mapeo comercial en Launch::label y actualiza textos y pruebas. Desde la raíz Git limpia ejecuta php artisan chell:revisar-paquete v1.00 y después python tools/release.py v1.00 "$HOME/chell-private.pem" "Descripción del cambio". El generador requiere Git, Python y OpenSSL. Solo admite altas y modificaciones PHP dentro de app, resources/views, routes y tests. Cambios de dependencias, migraciones o eliminaciones requieren otro procedimiento.

## Evidencia y límites

Se probó una instalación programada desde una copia de 3.3, rechazo de firma alterada, reversión y reinstalación con claves de prueba. La suite ejecutó 97 pruebas y 945 comprobaciones en SQLite. La carga firmada tuvo una prueba adicional con cinco comprobaciones. Se comprobó el proyecto fuente en una segunda copia con las dependencias disponibles y se compilaron las vistas. No se probaron en producción MySQL, Hostinger, navegadores móviles ni envíos reales. Esta entrega requiere aceptación operativa antes de habilitar empresas externas.

Validar por separado con cuentas autorizadas las métricas, recepción y envío de imágenes por canal, LinkedIn, aprobaciones de Meta, Google y TikTok, proveedores de IA y SMTP. No se solicitó video.list. Los datos históricos se muestran según la información disponible. No hay garantía de aprobación de terceros. No se cambiaron las credenciales de producción ni se hizo push.
