# ChellSocial 2.8 · operación y versiones

## Producción en Hostinger

El ZIP de proyecto es una copia de código para desarrollo. En producción 2.7 usa solo ChellSocial-2.8.zip en actualizaciones junto a artisan, fuera de public_html. Respalda base, .env, código y storage. Comprueba que CHELL_SUPERADMIN_ID sea el ID correcto, revisa las cuentas con varias empresas y no inicies otra instalación en paralelo. Confirma desde Administración. Conserva el cron actual cada minuto. El paquete no ejecuta migraciones. Si usas caché de rutas o configuración, tras instalar ejecuta php artisan route:clear y php artisan config:clear. Comprueba /soporte y el historial.

Si necesitas revertir el código, conserva storage/app/chellsuite28-respaldo-v1. Extrae el paquete de actualización en privado junto a artisan sin mezclarlo con otra carpeta ChellSiguiente. Ejecuta php ChellSiguiente/instalar.php revertir y php artisan route:clear. La reversión conserva los datos, incluidas las cuentas creadas. Para restaurar datos utiliza tu respaldo.

## Accesos

- El superadministrador configurado pasa a Soporte. Puede abrir /soporte con resumen, selector de consulta, empresas, CRM de ventas de la plataforma y administración. El selector muestra datos agregados y no suplanta a los clientes. El CRM usa el correo de administración como identificador de una oportunidad. Crear la empresa requiere un correo nuevo y marca la venta como ganada. Para empresas ya creadas usa Gestionar. Cierra el registro público en Administración si todas las altas deben pasar por Soporte.
- Para separar la cuenta operativa crea una nueva en la terminal privada con php artisan chell:soporte correo@dominio.com y sigue el aviso. Reemplaza CHELL_SUPERADMIN_ID en .env con el ID devuelto y ejecuta php artisan config:clear. Hay una sola cuenta global. La anterior conserva sus membresías locales. No cambies el ID durante instalaciones pendientes.
- El administrador tiene una empresa fija. Si existen varias membresías, se prioriza el rol Admin y después el ID de empresa menor. Revisa esas asignaciones con Soporte. No se eliminan relaciones. Usa cuentas separadas para empresas distintas.
- En Equipo, asigna Editor o Lectura y abre Visibilidad del usuario. Se ocultan grupos de módulos. Las restricciones de edición son adicionales. Si hay módulos ocultos se entra por Mi perfil, sin resumen ni campana. La visibilidad controla rutas y menús. Otros módulos autorizados pueden compartir indicadores o nombres de redes. Para usuarios nuevos configura el acceso antes de entregar las credenciales.
- El administrador que recibe una cuenta nueva debe cambiar su contraseña en Mi perfil. No se fuerza automáticamente. No incluyas claves en Git.

## Proyecto local

En una carpeta limpia con PHP 8.4, Composer, extensiones ZIP y PDO, ejecuta composer install. Copia .env.example a .env solo en instalaciones nuevas, configura una base local vacía y ejecuta php artisan key:generate, php artisan migrate y php artisan chell:soporte tu-correo. Ajusta el ID y ejecuta php artisan serve. Para MySQL Docker publicado en el host utiliza 127.0.0.1. En proyectos existentes conserva .env y APP_KEY. No conectes el cron local a producción. No se incluyen dependencias, sesiones, claves ni datos de producción.

## Generar el siguiente paquete desde Git

Primero compara la copia completa con develop en una rama aparte. Integra y prueba la versión 2.8 antes de etiquetarla. No uses la 2.3 como origen para un servidor 2.8. Guarda la carpeta tools en el repositorio desde la versión base.

Una sola vez, en el equipo de desarrollo con OpenSSL, genera una clave RSA privada protegida y exporta la pública. Ejemplo para Ubuntu o Git Bash.

    openssl genpkey -algorithm RSA -aes-256-cbc -pkeyopt rsa_keygen_bits:3072 -out ~/chell-private.pem
    chmod 600 ~/chell-private.pem
    openssl pkey -in ~/chell-private.pem -pubout -out ~/releases-public.pem

Guarda la privada fuera del repositorio y del servidor. Copia solo releases-public.pem a storage/app/private/releases-public.pem en Hostinger. El servidor requiere PHP OpenSSL, ZIP y soporte de enlaces físicos en actualizaciones. La carga manual de confianza por Hostinger sigue disponible y no exige firma.

Cuando el commit de develop coincida con el código instalado crea una etiqueta local.

    git tag v2.8

Para la próxima versión cambia VERSION en app/Services/ReleaseLibrary.php y las etiquetas visibles y pruebas de versión. Haz commit de los cambios, ejecuta las pruebas en una base aislada y comprueba git status. Con el árbol limpio ejecuta desde la raíz, cambiando la nota por las novedades reales.

    python3 tools/release.py v2.8 ~/chell-private.pem "Descripción de la mejora"

En Windows puedes usar py -3 y la ruta de la clave. Requiere Python 3.9+, Git y OpenSSL en PATH. El programa compara la etiqueta con HEAD y firma el archivo localmente. No sube cambios a Git ni al servidor. Solo admite altas o modificaciones PHP en app, routes, resources/views y tests. Si hay eliminaciones, migraciones u otros archivos se detiene para que planifiques un despliegue completo. No uses el ZIP de código fuente de GitHub como paquete.

Sube ZIP y .zip.sig juntos desde Soporte → Administración. Verifica las notas y confirma la instalación por separado. Etiqueta el commit instalado solo tras comprobar el resultado. Los dos archivos de entrega quedan fuera del seguimiento de Git.
