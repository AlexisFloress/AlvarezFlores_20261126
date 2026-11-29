# AlvarezFlores_20261126

Práctica de documentación de API del 26 de noviembre de 2026, Universidad Francisco Gavidia.

- Estudiante: **Miguel Alexis Alvarez Flores**.
- Carnet: **AF100121**.
- Laravel 12, Laravel Sanctum y L5-Swagger / OpenAPI 3.

## Validar el código sin MySQL

Se necesita PHP 8.2 o superior, Composer y las extensiones habituales de Laravel, además de `pdo_sqlite` para las pruebas. La revisión se ejecutó con PHP 8.4.16.

```sh
composer install
php artisan l5-swagger:generate
php artisan test
```

Las pruebas configuran una clave exclusiva de testing y SQLite en memoria; no necesitan un archivo `.env` ni la base MySQL. Las migraciones de Laravel y un esquema mínimo de la tabla `zona` se crean exclusivamente en esa base de pruebas. No se incluye ni se sustituye el respaldo de `catalogos`.

En esta máquina también se puede usar el PHP portátil preparado en `.tools`, desde PowerShell:

```powershell
.\.tools\php\php.exe artisan l5-swagger:generate
.\.tools\php\php.exe artisan test
```

La carpeta `.tools` y las dependencias de `vendor` están excluidas de Git.

## Ejecutar con la base de la práctica

1. Obtener de la UVirtual el respaldo original de `catalogos` y restaurarlo en MySQL.
2. Copiar `.env.example` a `.env` y configurar las credenciales de esa base.
3. Ejecutar los comandos siguientes para generar la clave, crear las tablas de Laravel y abrir la aplicación:

```sh
php artisan key:generate
php artisan migrate
php artisan l5-swagger:generate
php artisan serve
```

Swagger está en <http://localhost:8000/api/documentation>. La documentación y sus recursos no requieren compilar los archivos de Vite.

Las migraciones incluidas crean las tablas de Laravel y Sanctum; la tabla `zona` debe provenir del respaldo de la práctica. La configuración de ejemplo apunta a MySQL y a `catalogos`. El modelo `Zona` usa la conexión seleccionada en `DB_CONNECTION`.

## Endpoints documentados

| Método | Ruta | Autenticación |
| --- | --- | --- |
| GET | `/api/zonas` | Pública |
| GET | `/api/zona/{idzona}` | Pública |
| GET | `/api/zonaspais/{idpais}` | Pública |
| POST | `/api/nuevazona` | Pública |
| POST | `/api/register` | Pública |
| POST | `/api/login` | Pública |
| GET | `/api/profile` | Bearer de Sanctum |
| GET | `/api/user` | Bearer de Sanctum |
| POST | `/api/logout` | Bearer de Sanctum |

Para crear una zona se envía JSON con `idpais` (entero positivo) y `nombrezona` (texto de hasta 50 caracteres). Las consultas sin resultados devuelven HTTP 404; los identificadores inválidos, HTTP 400; los cuerpos inválidos, HTTP 422. El registro, login y creación de zona conservan HTTP 200 al completarse correctamente.

## Alcance de la revisión

Resultado: **43 pruebas aprobadas y 179 comprobaciones**, sin advertencias. También se validaron la generación de Swagger, la sintaxis de 36 archivos PHP, `composer.json` / `composer.lock` y el formato de los archivos PHP modificados.

Se corrigieron la clave primaria `id_zona`, las consultas vacías que se reportaban como exitosas, la devolución del registro recién creado, las validaciones de entrada y las respuestas JSON de autenticación sin cabecera `Accept`. Swagger incluye los nueve endpoints, sus esquemas y la autenticación Bearer. Se reemplazaron los datos del estudiante anterior por los indicados arriba; los correos de ejemplo son ficticios.

La validación cubre consultas, creación de zonas, errores de entrada, registro, login, perfiles, revocación de tokens, acceso a Swagger y cobertura de las rutas en OpenAPI. **No se verificaron los datos, relaciones ni restricciones de la base MySQL original**, porque no se dispone del respaldo.

El PDF solicita un repositorio público llamado `AlvarezFlores_documentacion_api_20261126`; el remoto configurado actualmente tiene el nombre `AlvarezFlores_20261126`. La revisión local no modifica el remoto ni realiza commits o publicaciones.
