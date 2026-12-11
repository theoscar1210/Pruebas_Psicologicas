# Despliegue a producción: checklist

## Requisitos
- PHP 8.4 o superior (composer.json exige `^8.4`).
- Extensiones PHP: ver sección "Extensiones" al final (resultado de `composer check-platform-reqs --no-dev`).
- MySQL/MariaDB, Node.js (solo para compilar assets), `mysqldump` en el servidor (backups).
- HTTPS obligatorio (las cookies de sesión son `Secure`).
- Proxy inverso: `bootstrap/app.php` NO configura `trustProxies`. Si hay proxy/balanceador que termina TLS, agregar en `withMiddleware`: `$middleware->trustProxies(at: ['IP_DEL_PROXY']);` (no usar `*` salvo red controlada). Sin esto Laravel genera URLs `http://` y detecta mal HTTPS.

## Preparación
- [ ] Copiar `.env.production.example` a `.env` y completar valores (APP_KEY con `php artisan key:generate`, APP_URL https).
- [ ] Crear usuarios de BD con `database/sql/usuario_minimos_privilegios.sql` (cambiar contraseñas).
- [ ] Generar `BACKUP_ARCHIVE_PASSWORD` (`php -r "echo bin2hex(random_bytes(24));"`) y guardarla en un gestor de contraseñas.
- [ ] `GROQ_API_KEY` propia de producción.

## Pasos de despliegue
```
composer install --no-dev --optimize-autoloader
npm ci && npm run build
rm -f public/hot
DB_USERNAME=pruebas_migrate DB_PASSWORD=<clave_migracion> php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
- La migración usa el usuario `pruebas_migrate` solo en ese comando; el `.env` permanente usa `pruebas_app`.
- Ejecutar `config:cache` después de migrar y con el `.env` definitivo.
- Cron del servidor: `* * * * * cd /ruta/app && php artisan schedule:run >> /dev/null 2>&1`
- Worker de colas (`QUEUE_CONNECTION=database`): `php artisan queue:work` bajo supervisor/systemd.

## Backups cifrados
- Ya programados en `routes/console.php`: `backup:run` 02:00, `backup:clean` 02:30, `backup:monitor` 03:00 (requiere el cron de `schedule:run`).
- Manual: `php artisan backup:run`. El ZIP se cifra con AES-256 usando `BACKUP_ARCHIVE_PASSWORD` (obligatoria).
- Probar una restauración periódicamente y copiar los backups fuera del servidor (S3: `BACKUP_S3_DISK`).

## Rotación de GROQ_API_KEY
1. En console.groq.com crear una clave nueva.
2. Actualizar `GROQ_API_KEY` en el `.env` de producción.
3. `php artisan config:cache`
4. Revocar la clave anterior en console.groq.com.
- Nota: se verificó el historial de git y la clave real nunca se subió al repositorio.

## Mantenimiento
- Ejecutar periódicamente `composer audit` y `npm audit`; actualizar dependencias con vulnerabilidades.
- Revisar `storage/logs` (rotación diaria, 14 días).

## Extensiones
Reportadas por `composer check-platform-reqs --no-dev` (más `pdo_mysql` para MySQL):
ctype, dom, fileinfo, filter, gd, hash, iconv, json, libxml, mbstring, openssl, pcre, session, simplexml, tokenizer, xml, xmlreader, xmlwriter, zip, zlib, pdo_mysql.
