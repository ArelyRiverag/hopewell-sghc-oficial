# Hopewell SGHC en Laravel

El acceso y los módulos del SGHC están disponibles en Laravel bajo `/acceso` y `/sghc`. Cada integrante del equipo puede usar su propia base local PostgreSQL 17.

## Empezar en otra computadora

1. Clona el repositorio con tu cuenta de GitHub y entra a `backend`.

   ```powershell
   git clone https://github.com/ArelyRiverag/hopewell-sghc-oficial.git
   Set-Location hopewell-sghc-oficial/backend
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

2. En PostgreSQL, crea una base local vacía `sghc_integral` con pgAdmin o psql. Usa una cuenta local con permisos para crear tablas y esquemas en esa base. En tu `.env` configura `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`. El puerto de la plantilla es el de la instalación original. Si tu servidor PostgreSQL usa el puerto estándar, cambia `DB_PORT` a `5432`. Mantén `DB_CONNECTION=pgsql` y la extensión PHP `pdo_pgsql` habilitada.

3. Aplica y verifica las migraciones del SGHC.

   ```powershell
   php artisan migrate --path=database/migrations/sghc
   php artisan migrate:status --path=database/migrations/sghc
   ```

   La línea base crea las 37 tablas del SGHC y las seis tablas de sesiones, caché y colas. Carga los catálogos iniciales de módulos y estados de cita. Cada integrante conserva sus propias credenciales y datos locales.

4. Inicia Laravel y crea la cuenta inicial desde otra terminal, en `backend`.

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8010
   php artisan sghc:crear-administrador
   ```

   Abre `http://127.0.0.1:8010/acceso`. La cuenta se crea pendiente de verificación. Con `MAIL_MAILER=log`, el correo local queda en el registro de Laravel. Configura un transporte de correo antes de usarlo fuera del entorno local. Los estados de tratamiento y los medicamentos se cargan con los valores aprobados por el proyecto.

## Adoptar una base SGHC ya instalada

Haz un respaldo de la base y ejecuta el mismo comando de migración con una cuenta propietaria o con permisos de administración suficientes. La línea base compara las 43 tablas con los scripts originales y valida los catálogos requeridos. Si coinciden, registra la migración conservando los datos. Si detecta una instalación parcial o diferencias de estructura, se detiene y muestra las tablas afectadas. Si Laravel ya creó la tabla técnica `migrations`, el fallo puede dejarla vacía.

Mantén separados, en entornos compartidos, el rol que aplica migraciones y el rol con el que se ejecuta Laravel. El rol de ejecución requiere permisos sobre tablas y secuencias, con lectura e inserción en `auditoria`.

Usa siempre la ruta `database/migrations/sghc` para este proyecto PostgreSQL. Las otras migraciones corresponden a la plantilla de Laravel. Evita `migrate:fresh` en cualquier base con datos que quieras conservar.

## Colaborar con Git

Cada integrante trabaja desde su cuenta de GitHub y propone sus cambios en una rama propia. El usuario de GitHub y el usuario local de PostgreSQL son cuentas independientes. Para agregar un cambio de esquema, crea una migración nueva en la misma carpeta.

```powershell
git switch -c tu-nombre/cambio-sghc
php artisan make:migration describir_el_cambio --path=database/migrations/sghc
php artisan migrate --path=database/migrations/sghc
```

Incluye la migración y el código relacionado en el pull request. Conserva los SQL originales de `database/schema` como referencia de la línea base. El archivo `.env`, los respaldos y los datos locales deben quedar fuera del repositorio.
