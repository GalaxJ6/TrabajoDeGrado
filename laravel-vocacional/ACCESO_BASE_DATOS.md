# Acceso a la base de datos

## 1. Base configurada

En el entorno revisado, `.env` define:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=database/vocational.sqlite
```

Por tanto, la base de datos activa es:

```text
laravel-vocacional/database/vocational.sqlite
```

La ruta es relativa a la carpeta del proyecto. Existe también `database/database.sqlite`, pero **no es el archivo seleccionado por la configuración actual**. Si se cambia `.env`, hay que volver a comprobar `DB_CONNECTION` y `DB_DATABASE`; no se debe asumir que ambos archivos tienen los mismos datos.

## 2. Forma visual: DB Browser for SQLite

1. Instala y abre DB Browser for SQLite.
2. Selecciona **Abrir base de datos**.
3. Elige `database/vocational.sqlite` dentro de la carpeta `laravel-vocacional`.
4. Abre la pestaña **Examinar datos**.
5. Selecciona `users` para cuentas o `vocational_assessments` para evaluaciones.

Evita guardar cambios desde el navegador de base de datos si solo necesitas consultar información. Antes de cualquier edición, crea una copia de respaldo del archivo.

## 3. Forma por consola: SQLite

Si el comando `sqlite3` está instalado, abre PowerShell en la carpeta del proyecto y ejecuta:

```powershell
sqlite3 .\database\vocational.sqlite
```

Dentro de SQLite:

```sql
.tables
PRAGMA table_info(users);
PRAGMA table_info(vocational_assessments);
```

Consultas de ejemplo:

```sql
SELECT id, name, email, gender, created_at
FROM users;

SELECT id, user_id, result_code, career_interest, completed_at
FROM vocational_assessments;
```

Para salir escribe `.quit`. Si PowerShell indica que `sqlite3` no se reconoce, utiliza DB Browser for SQLite o instala un cliente SQLite de confianza.

## 4. Tablas con información de personas

### `users`

Contiene cuentas registradas. Entre sus columnas están:

- `id`: identificador interno.
- `name`: nombre.
- `email`: correo electrónico, único.
- `gender`: opción de género.
- `password`: contraseña almacenada como hash, no como texto original.
- `email_verified_at`, `remember_token`, `created_at` y `updated_at`: campos de autenticación y fechas.

### `vocational_assessments`

Contiene evaluaciones asociadas a una cuenta por `user_id`:

- `answers`: respuestas del cuestionario en formato JSON.
- `riasec_scores`: puntajes de las seis dimensiones en JSON.
- `academic_scores`: puntajes académicos opcionales en JSON.
- `academic_context`: periodo y contexto escolar/territorial enviado al modelo Saber 11, en JSON.
- `academic_predictions`: seis puntajes estimados por Random Forest, en JSON; no son resultados oficiales.
- `riasec_prediction`: clasificación experimental de afinidad STEM, con probabilidad y modelo, basada en una etiqueta proxy derivada de `major` en OpenPsychometrics.
- `questionnaire_version`: versión del cuestionario usada para interpretar las respuestas históricas.
- `result_code`: código de las tres dimensiones principales.
- `career_interest`: carrera que la persona indicó querer explorar.
- `completed_at`, `created_at` y `updated_at`: fechas de finalización y registro.

La relación entre ambas tablas es `users.id` → `vocational_assessments.user_id`. Al eliminar una cuenta, la clave foránea elimina sus evaluaciones asociadas.

`academic_context`, `academic_predictions`, `riasec_prediction` y `answers` son datos de la evaluación y deben tratarse con la misma autorización y cuidado que el resto de la información personal.

También hay tablas auxiliares de Laravel:

| Tabla | Uso |
|---|---|
| `sessions` | Sesiones de usuario |
| `password_reset_tokens` | Restablecimiento de contraseñas |
| `cache` y `cache_locks` | Caché y bloqueos de caché |
| `jobs`, `job_batches` y `failed_jobs` | Trabajos en cola |
| `migrations` | Historial de migraciones aplicadas |

No son el lugar principal donde se guardan las respuestas vocacionales.

## 5. Consultar evaluaciones junto con sus cuentas

La consulta siguiente une cada evaluación con los datos básicos de su cuenta. Incluye información personal; úsala solo si estás autorizado:

```sql
SELECT
    users.id AS user_id,
    users.name,
    users.email,
    vocational_assessments.id AS assessment_id,
    vocational_assessments.result_code,
    vocational_assessments.career_interest,
    vocational_assessments.completed_at
FROM users
INNER JOIN vocational_assessments
    ON vocational_assessments.user_id = users.id
ORDER BY vocational_assessments.completed_at DESC;
```

No selecciones `password`, `remember_token` ni las respuestas individuales salvo que exista una necesidad legítima y autorización para tratar esos datos.

## 6. Comprobar la conexión que utiliza Laravel

1. Revisa solamente las claves `DB_CONNECTION` y `DB_DATABASE` en el archivo `.env` de la raíz del proyecto.
2. Para conocer el estado de las migraciones sin mostrar filas de personas, ejecuta desde esa carpeta:

```powershell
php artisan migrate:status
```

3. No compartas `.env`: puede contener credenciales y claves privadas.

## 7. Migraciones y conservación de datos

Las migraciones `2026_10_01_003431_add_career_interest_to_vocational_assessments_table` y `2026_10_01_041311_add_career_interest_to_vocational_assessments_table` agregan la misma columna. Ahora verifican si la tabla y la columna ya existen: en una base nueva, la primera omite el cambio porque la tabla aún no existe, y la posterior agrega la columna; en una base donde ya exista, se evita duplicarla. Antes de aplicar migraciones en una base con información, crea y verifica un respaldo.

No uses `migrate:fresh`, `migrate:refresh` ni comandos de borrado para “arreglar” la base: pueden eliminar información de personas.

## 8. Privacidad y respaldos

- Trata el archivo `.sqlite` como información personal: limita su acceso y no lo subas a repositorios públicos ni lo envíes por canales no autorizados.
- La página autenticada `Datos recopilados` expone conteos agregados por carrera, perfil y género incluso para grupos pequeños; no muestra identidades ni respuestas individuales. La vista administrativa separada sí permite al administrador autorizado consultar esos datos detallados.
- Guarda las copias de respaldo en un lugar con acceso restringido.
- No cambies ni elimines filas manualmente en producción sin autorización y un respaldo verificado.
- La página `/datos-recopilados` presenta estadísticas agregadas; no reemplaza el acceso directo autorizado a los datos ni muestra los registros individuales.
