# Secure File Manager · feature/database
Aplicar en el Laravel 12 nuevo del directorio archivo. La rama incorpora cinco migraciones y conserva las tres de Laravel. No sustituye User.php, DatabaseSeeder ni .env. El script SFM_referencia.sql reproduce el DDL de las ocho migraciones usando la gramática mysql de Laravel. Sirve para revisión, no se debe importar junto con las migraciones. La tabla migrations la crea Artisan.

## Instalación
En SSH desde la raíz de archivo verifica git branch --show-current, git status y php artisan db:show. Requiere feature/database, base u160243339_sfm sin datos de otra aplicación y permiso TRIGGER. En phpMyAdmin revisa SHOW GRANTS FOR CURRENT_USER; sin publicar el resultado. Si faltan privilegios, consúltalo al proveedor antes de migrar. No utilices la base de embarques.

    php artisan config:clear
    php artisan migrate --pretend
    php artisan migrate
    php artisan migrate:status

La simulación puede inicializar migrations. Se esperan 8 filas Ran y 14 tablas contando migrations, jobs, job_batches y failed_jobs. Si falla la creación de triggers no abras el sistema. Revisa la causa y el estado de migraciones antes de reintentar. El DDL en MariaDB puede persistir parcialmente. No uses migrate:fresh, reset ni rollback sobre datos que quieras conservar.

## Sembrar solo en staging aislado
Ejecuta en Bash con APP_ENV=staging, sin depuración y con users y areas vacías. La contraseña compartida de prueba se solicita sin eco. Usa una clave aleatoria exclusiva de 14 a 72 bytes, sin espacios externos. No uses credenciales personales.

    ( read -rs -p "Clave temporal de la demo: " SFM_DEMO_PASSWORD && echo && export SFM_DEMO_PASSWORD && php artisan db:seed --class=SfmDemoSeeder )

El subshell deja de existir al terminar. Por seguridad, el seeder se detiene si ya hay cuentas o áreas. Las cuentas son ana, leo, julia, mario y admin en example.test. Ana y Julia pertenecen a Operaciones, Leo a Finanzas y Mario gestiona Operaciones. El administrador no tiene área. Verifica mediante database/sql/SFM_verificar.sql en phpMyAdmin. Se esperan dos triggers y cantidades 2,1,1,1 por rol. La pantalla de acceso se construye en otra rama.

## Criterios para el equipo
- Los ID de roles 1, 2, 3 y 4 corresponden a usuario, jefe, gerente y admin. El nivel jerárquico no otorga permisos por sí solo.
- area_manager.role_id vale 3. La clave foránea compuesta impide asignar un usuario que no sea gerente. Retirar las asignaciones antes de cambiar su rol en la misma transacción. La regla de al menos un área por gerente se debe validar en el servicio de administración. La consulta de control detecta inconsistencias.
- Las altas siguientes deben indicar role_id. Adaptar las factories y el seeder por defecto antes de utilizarlos. No ejecutar db:seed sin especificar clase.
- documents.id y stored_name deben recibir UUID v4 independientes generados por el servidor. Conservar area_id y owner_role_id originales. Solo admin guarda sin área. Actualizar deleted_by y deleted_at juntos. Eloquent delete() por sí solo no sirve para esta restricción.
- audit_logs solo acepta altas desde la aplicación. Guardar la hora UTC, IP, request_id y textos históricos. No revelar nombres ajenos en denegaciones. En operación separar cuenta de migración y retirar DDL a la cuenta web. Los disparadores no protegen contra un DBA o TRUNCATE.
- Prueba con dependencias dev y SQLite en memoria, sin configuración cacheada: php vendor/bin/phpunit --filter SfmDatabaseTest. Usa una copia de desarrollo fuera del sitio. Se verifican roles, traslados, límite de tamaño, baja y bitácora. El despliegue web y sus controles se prueban en las ramas siguientes.

## Commits sugeridos
    git add database/migrations/2026_12_28_*.php database/sql/SFM_referencia.sql
    git commit -m "feat(database): definir áreas, roles, documentos y auditoría protegida"
    git add database/seeders/SfmDemoSeeder.php tests/Feature/SfmDatabaseTest.php database/sql/SFM_verificar.sql docs/SFM_database.md
    git commit -m "test(database): incorporar datos ficticios y verificar restricciones"
    git push -u origin feature/database

Abrir un PR de feature/database hacia main. Adjuntar resultados sin credenciales. No fusionar con pruebas fallidas.
