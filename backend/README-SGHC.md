# Hopewell SGHC en Laravel

El acceso y los módulos del SGHC están disponibles en la interfaz web de Laravel, bajo `/acceso` y `/sghc`. Las operaciones clínicas utilizan el esquema del diccionario integral en PostgreSQL.

## Base local

La configuración de ejemplo apunta a `sghc_integral` en `127.0.0.1:55432` con el rol aplicativo `sghc_app`. Sesiones, caché y colas usan PostgreSQL.

Para provisionar una base nueva, aplica `database/schema/sghc_integral.sql` y luego `database/schema/infraestructura_laravel.sql` como propietario, con el rol `sghc_app` ya creado. Otorga a ese rol acceso al esquema y permisos de operación sobre las tablas del SGHC. Reserva las escrituras en `auditoria` a inserciones. Estos SQL son la vía de inicialización de esta base. Las migraciones de plantilla de Laravel corresponden a su esquema genérico.

Con PostgreSQL iniciado, desde `backend` ejecuta `php artisan serve --host=127.0.0.1 --port=8010`. Para el primer acceso, `php artisan sghc:crear-administrador` solicita las credenciales en la consola y deja la cuenta pendiente de verificación. El correo local se registra en el log de Laravel según `MAIL_MAILER=log`. Configura un transporte de correo antes de usarlo fuera del entorno local.

Los estados de tratamiento y el catálogo de medicamentos se cargan con los valores aprobados por el proyecto. Los reportes clínicos se consultan en la interfaz, y la exportación de la bitácora está disponible en CSV.
