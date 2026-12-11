-- =============================================================================
-- Usuarios MySQL/MariaDB de mínimos privilegios para producción.
-- Ejecutar como administrador (root):  mysql -u root -p < database/sql/usuario_minimos_privilegios.sql
-- IMPORTANTE: reemplazar las contraseñas placeholder antes de ejecutar.
-- =============================================================================

-- ---------------------------------------------------------------------------
-- 1) Usuario de la aplicación (uso diario, DB_USERNAME en el .env de producción)
--    Solo manipula datos; NO puede crear/alterar/borrar tablas.
-- ---------------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'pruebas_app'@'localhost' IDENTIFIED BY 'CAMBIAR_POR_CONTRASENA_SEGURA';

GRANT SELECT, INSERT, UPDATE, DELETE ON `pruebas_psicologicas`.* TO 'pruebas_app'@'localhost';

-- Permisos adicionales por spatie/laravel-backup (backup:run ejecuta mysqldump
-- con el usuario de la app):
--  * LOCK TABLES: mysqldump bloquea tablas para obtener un volcado consistente
--    (a menos que se use --single-transaction).
--  * SHOW VIEW:   necesario si existen vistas en la base de datos.
--  * TRIGGER:     mysqldump vuelca triggers y exige este privilegio.
-- La app no usa tablas temporales (CREATE TEMPORARY TABLES) ni LOCK TABLES propio;
-- sesiones, cola y caché usan solo DML sobre tablas existentes.
GRANT LOCK TABLES, SHOW VIEW, TRIGGER ON `pruebas_psicologicas`.* TO 'pruebas_app'@'localhost';

-- PROCESS (global): mysqldump >= 8.0.21 lo pide para volcar tablespaces.
-- Alternativa que evita concederlo: añadir 'extra_options' => ['--no-tablespaces']
-- en la clave 'dump' de la conexión mysql en config/database.php.
-- Descomentar solo si no se usa --no-tablespaces:
-- GRANT PROCESS ON *.* TO 'pruebas_app'@'localhost';

-- ---------------------------------------------------------------------------
-- 2) Usuario de migraciones (SOLO durante el despliegue)
--    Uso:  DB_USERNAME=pruebas_migrate DB_PASSWORD=... php artisan migrate --force
--    (o con un .env temporal que se elimina después). No dejarlo en el .env permanente.
-- ---------------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'pruebas_migrate'@'localhost' IDENTIFIED BY 'CAMBIAR_POR_CONTRASENA_SEGURA_MIGRACIONES';

GRANT CREATE, ALTER, DROP, INDEX, REFERENCES, SELECT, INSERT, UPDATE, DELETE
    ON `pruebas_psicologicas`.* TO 'pruebas_migrate'@'localhost';

FLUSH PRIVILEGES;
