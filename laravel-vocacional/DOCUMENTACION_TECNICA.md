# Documentación técnica de Ruta STEM

## 1. Propósito

Ruta STEM es una aplicación web de orientación vocacional. Permite crear una cuenta, responder una evaluación basada en intereses RIASEC, consultar un perfil y explorar carreras sugeridas. También presenta estadísticas agregadas y referencias académicas de Saber 11.

La evaluación es exploratoria: no es una prueba psicométrica validada ni predice carreras mediante aprendizaje automático.

## 2. Arquitectura general

La aplicación sigue el patrón MVC de Laravel:

1. **Rutas** (`routes/web.php`) reciben las solicitudes HTTP.
2. **Controladores** (`app/Http/Controllers/`) validan las solicitudes y coordinan el trabajo.
3. **Servicios** (`app/Services/`) calculan perfiles, recomendaciones y referencias académicas.
4. **Modelos Eloquent** (`app/Models/`) representan las cuentas y sus evaluaciones en la base de datos.
5. **Vistas Blade** (`resources/views/`) presentan formularios, paneles y resultados.

Flujo principal de una evaluación:

`routes/web.php` → `VocationalAssessmentController` → `VocationalRecommendationService` → modelos `User` y `VocationalAssessment` → SQLite → vistas de panel y resultados.

## 3. Modelos

### `App\Models\User` — `app/Models/User.php`

Representa una cuenta autenticable y corresponde a la tabla `users`.

- Permite asignación masiva de `name`, `email`, `password` y `gender`.
- Oculta `password` y `remember_token` al serializar el modelo.
- Hashea la contraseña mediante el cast `hashed`.
- `is_admin`: identifica las cuentas con acceso administrativo; el registro público no permite asignar este atributo.
- `assessments()`: relación uno a muchos con las evaluaciones de la persona.
- `casts()`: convierte `email_verified_at` en fecha y hora, `password` en hash y `is_admin` en booleano.

### `App\Models\VocationalAssessment` — `app/Models/VocationalAssessment.php`

Representa una evaluación y corresponde a `vocational_assessments`.

- Guarda la cuenta propietaria, las respuestas, los puntajes RIASEC y académicos, el código del perfil, el interés vocacional y la fecha de finalización.
- `user()`: relación muchos a uno con `User`.
- `casts()`: convierte las columnas JSON `answers`, `riasec_scores` y `academic_scores` en arreglos; convierte `completed_at` en fecha y hora.

## 4. Controladores y acciones

### `AuthController` — `app/Http/Controllers/AuthController.php`

Gestiona la autenticación:

- `showLogin()`: muestra el formulario de inicio de sesión.
- `showRegister()`: muestra el formulario de registro.
- `register(Request $request)`: valida nombre, correo único, género y contraseña confirmada; crea la cuenta, inicia sesión y regenera la sesión.
- `login(Request $request)`: valida credenciales, aplica el límite de intentos configurado en la ruta y regenera la sesión si el acceso es correcto.
- `logout(Request $request)`: cierra la sesión, invalida sus datos y renueva el token CSRF.

### `VocationalAssessmentController` — `app/Http/Controllers/VocationalAssessmentController.php`

Gestiona la experiencia privada de evaluación:

- `dashboard(...)`: carga la evaluación más reciente de la persona autenticada, las recomendaciones y el referente académico.
- `create(...)`: muestra las 24 preguntas RIASEC y las carreras disponibles.
- `store(Request $request, ...)`: valida las 24 respuestas (valores de 1 a 5), los puntajes académicos opcionales y la carrera elegida; calcula y guarda la evaluación.
- `show(...)`: comprueba que la evaluación pertenezca a la persona autenticada y presenta resultados y recomendaciones.

### `ResearchDashboardController` — `app/Http/Controllers/ResearchDashboardController.php`

- `index(...)`: valida filtros de género y carrera; consulta la última evaluación por cuenta que tenga carrera elegida y prepara conteos, referente académico y métricas de modelos.
- Presenta estadísticas agregadas por carrera, perfil y género incluso con muestras pequeñas. La vista no presenta nombres, correos ni respuestas individuales; el detalle personal permanece restringido a la administración.

### `Admin\StudentController` — `app/Http/Controllers/Admin/StudentController.php`

- Sus rutas requieren autenticación y el permiso `manage-students`, concedido únicamente a cuentas con `is_admin`.
- `index()`: lista cuentas no administrativas y el número de evaluaciones.
- `show()`: muestra los datos de una cuenta, sus puntajes, respuestas individuales y las cuatro carreras recomendadas para cada evaluación; excluye otras cuentas administradoras.

### `CreateAdminUser` — `app/Console/Commands/CreateAdminUser.php`

- Comando `php artisan admin:create-user "Nombre" correo@example.com cedula_ciudadania 1020304050`.
- Solicita y confirma la contraseña de forma oculta, exige al menos 12 caracteres y no crea cuentas si el correo o el documento ya existen.
- El número de documento es la clave primaria de la cuenta; `document_type` conserva si corresponde a cédula de ciudadanía, tarjeta de identidad o cédula de extranjería.
- La migración nueva convierte automáticamente una base anterior vacía. Si encuentra usuarios o evaluaciones, se detiene para evitar perder datos; preservarlos requiere recopilar documentos y trasladar sus claves foráneas.

### `Controller` — `app/Http/Controllers/Controller.php`

Clase base de los controladores de la aplicación. Actualmente no agrega métodos ni comportamiento propio.

## 5. Servicios y lógica de dominio

### `VocationalRecommendationService` — `app/Services/VocationalRecommendationService.php`

- `careerChoices()`: devuelve las nueve carreras que se pueden seleccionar.
- `questionGroups()`: organiza las 24 preguntas en seis dimensiones RIASEC: Realista, Investigador, Artístico, Social, Emprendedor y Convencional.
- `score($answers)`: suma las cuatro respuestas de cada dimensión y escala el resultado a un valor entre 0 y 100.
- `profile($scores)`: ordena las seis dimensiones por puntaje y forma un código con las tres primeras; los empates conservan el orden RIASEC definido.
- `recommendations($scores)`: compara el perfil con códigos de referencia para carreras, calcula un ajuste ponderado (50 %, 30 % y 20 %) y devuelve las cuatro carreras con mayor ajuste.

Las recomendaciones se calculan con reglas transparentes y perfiles de referencia; no se producen con los modelos Random Forest o KNN.

### `AcademicBenchmark` — `app/Services/AcademicBenchmark.php`

- `summary()`: lee `academic-benchmark.json` del disco local y devuelve el resumen si existe y su contenido es JSON válido; si falta o no es válido, devuelve `null`.

## 6. Comando de consola

### `AnalyzeIcfesDataset` — `app/Console/Commands/AnalyzeIcfesDataset.php`

Comando: `php artisan icfes:analyze [ruta-del-CSV]`.

- `handle()`: obtiene la ruta recibida o la definida en `ICFES_DATASET_PATH`, y restaura la configuración temporal de lectura de líneas al terminar.
- `analyzeFile($path)`: procesa el CSV en streaming, valida columnas y puntajes, acumula estadísticas generales y por género/zona, y guarda el resumen anonimizado `academic-benchmark.json`.
- `emptyAggregate($scoreColumns)`: inicializa contadores y sumas para las materias requeridas.
- `addScores(&$aggregate, $scores)`: incorpora un registro válido a un agregado.
- `summarize($aggregate)`: calcula los promedios de las materias y el total de registros.
- `readCsvRow($handle)`: lee una fila CSV con `fgetcsv`.

El archivo de referencia contiene agregados, no guarda filas individuales del CSV ni identificadores de estudiantes.

## 7. Modelos de aprendizaje automático

El script `ml/train_saber11_models.py` entrena modelos para estimar **puntajes Saber 11**, no para recomendar carreras:

- `read_stratified_sample(...)`: lee el CSV por bloques, conserva registros válidos con los seis puntajes completos y toma una muestra reproducible equilibrada por género.
- `build_preprocessor()`: imputa datos faltantes, escala la variable numérica y codifica las categóricas.
- `build_model_pipelines()`: crea los flujos de preprocesamiento y predicción para Random Forest y KNN.
- `_rounded(value)`: redondea una métrica a tres decimales.
- `_normalized_mean_absolute_error(...)`: calcula el error absoluto medio normalizado según el rango de cada puntaje.
- `_negative_normalized_mae(...)`: adapta esa métrica para la validación cruzada de scikit-learn.
- `train_and_evaluate(...)`: separa entrenamiento y prueba, ejecuta validación cruzada estratificada, calcula métricas y guarda los modelos.
- `main()`: procesa argumentos, entrena los modelos, guarda las métricas y muestra un resumen.

El género se usa para estratificar la muestra y revisar errores por grupo; no forma parte de las variables predictoras. Los archivos resultantes se guardan en `storage/app/private/ml/`.

## 8. Rutas principales

Todas las rutas de página están definidas en `routes/web.php`.

| Método | Ruta | Nombre | Acceso | Función |
|---|---|---|---|---|
| GET | `/` | `home` | Público | Página de inicio |
| GET | `/login` | `login` | Invitados | Formulario de acceso |
| POST | `/login` | `login.store` | Invitados | Validación de acceso, con límite de intentos |
| GET | `/registro` | `register` | Invitados | Formulario de registro |
| POST | `/registro` | `register.store` | Invitados | Creación de cuenta |
| POST | `/cerrar-sesion` | `logout` | Autenticados | Cierre de sesión |
| GET | `/panel` | `dashboard` | Autenticados | Panel personal |
| GET | `/datos-recopilados` | `research.index` | Autenticados | Estadísticas agregadas |
| GET | `/administracion/estudiantes` | `admin.students.index` | Administradores | Lista de estudiantes |
| GET | `/administracion/estudiantes/{student}` | `admin.students.show` | Administradores | Datos y resultados individuales |
| GET | `/test-vocacional` | `assessments.create` | Autenticados | Formulario de evaluación |
| POST | `/test-vocacional` | `assessments.store` | Autenticados | Cálculo y almacenamiento de evaluación |
| GET | `/resultados/{assessment}` | `assessments.show` | Autenticados | Resultado propio de una evaluación |

`routes/console.php` registra el comando de ejemplo `inspire`. `bootstrap/app.php` conecta las rutas web y de consola, publica el control de salud en `/up` y configura la representación JSON de errores para solicitudes API o que esperan JSON.

## 9. Vistas

Las plantillas Blade están en `resources/views/`:

- `home.blade.php`: página de inicio.
- `auth/login.blade.php` y `auth/register.blade.php`: formularios de acceso y registro.
- `dashboard.blade.php`: panel personal.
- `assessments/create.blade.php` y `assessments/show.blade.php`: formulario y resultado vocacional.
- `research/index.blade.php`: estadísticas agregadas y métricas de modelos explicadas en lenguaje sencillo. Conserva el error porcentual general, su variación entre grupos de validación, el error por materia y género, y la proporción de variación reflejada; aclara que esta última no es una probabilidad de acierto.
- `admin/students/index.blade.php` y `admin/students/show.blade.php`: gestión administrativa de estudiantes y resultados privados.
- `layouts/app.blade.php`: estructura compartida de las páginas.
- `welcome.blade.php`: vista de bienvenida predeterminada de Laravel; no es el flujo principal de la aplicación.

## 10. Base de datos y migraciones

Las migraciones de `database/migrations/` definen las tablas:

| Migración | Propósito |
|---|---|
| `0001_01_01_000000_create_users_table` | Crea `users`, `password_reset_tokens` y `sessions`. |
| `0001_01_01_000001_create_cache_table` | Crea `cache` y `cache_locks`. |
| `0001_01_01_000002_create_jobs_table` | Crea `jobs`, `job_batches` y `failed_jobs`. |
| `2026_10_01_003430_add_gender_to_users_table` | Añade el género a `users`. |
| `2026_10_01_003431_add_career_interest_to_vocational_assessments_table` | Migración duplicada antigua; omite el cambio si la tabla aún no existe o la columna ya está agregada. |
| `2026_10_01_041310_create_vocational_assessments_table` | Crea la tabla de evaluaciones y su relación con `users`. |
| `2026_10_01_041311_add_career_interest_to_vocational_assessments_table` | Añade `career_interest` a las evaluaciones. |
| `2026_10_12_223443_add_is_admin_to_users_table` | Añade la marca de privilegio administrativo, desactivada por defecto. |

La migración `003431` tiene una fecha anterior a la creación de `vocational_assessments` y duplica el cambio de `041311`. Consulta la advertencia y el estado observado en [la guía de acceso a la base de datos](ACCESO_BASE_DATOS.md#7-advertencia-sobre-migraciones-detectada) antes de ejecutar migraciones.

### Fábricas y seeder

- `UserFactory::definition()`: genera datos sintéticos para cuentas de prueba; `unverified()` crea una cuenta sin correo verificado.
- `VocationalAssessmentFactory::definition()`: crea una evaluación sintética con respuestas y puntajes de ejemplo.
- `DatabaseSeeder::run()`: actualmente está vacío; no carga datos iniciales.

### Conexiones de datos y almacenamiento

- `config/database.php` define los controladores SQLite, MySQL, MariaDB, PostgreSQL y SQL Server. La conexión activa se selecciona con `DB_CONNECTION`; sus parámetros se configuran en `.env`.
- En el entorno revisado, la conexión es SQLite y apunta a `database/vocational.sqlite`.
- `.env.example` configura `SESSION_DRIVER=database`, `CACHE_STORE=database` y `QUEUE_CONNECTION=database`; estos mecanismos de Laravel pueden usar tablas auxiliares.
- `config/vocational.php` obtiene la ruta del CSV desde `ICFES_DATASET_PATH`; si no está definida, utiliza `DatasetTit.csv` en la carpeta padre del proyecto.
- `config/filesystems.php` configura el disco `local` en `storage/app/private`. Allí quedan el referente académico y los artefactos privados de aprendizaje automático.

## 11. Persistencia y configuración

- La información personal y las evaluaciones están en `users` y `vocational_assessments`; el detalle de acceso está en [ACCESO_BASE_DATOS.md](ACCESO_BASE_DATOS.md).
- Los agregados del dataset se almacenan en `storage/app/private/academic-benchmark.json` (raíz del disco local configurado).
- Las métricas y los modelos Saber 11 se guardan en `storage/app/private/ml/`.
- `AppServiceProvider` (`app/Providers/AppServiceProvider.php`) no registra servicios ni ejecuta inicialización personalizada por ahora.

## 12. Pruebas y mapa de carpetas

`tests/Feature/NebulaFlowTest.php` verifica el flujo de registro e inicio de sesión, acceso autenticado, envío y privacidad de evaluaciones, validaciones y agregación de datos. La prueba confirma que la base de datos de tests es SQLite en memoria. `tests-python/test_train_saber11_models.py` cubre el entrenamiento y procesamiento de los modelos de puntajes.

| Carpeta o archivo | Contenido |
|---|---|
| `app/Models/` | Modelos Eloquent |
| `app/Http/Controllers/` | Controladores web |
| `app/Services/` | Lógica RIASEC y referencias académicas |
| `app/Console/Commands/` | Comandos Artisan propios |
| `routes/` | Rutas web y de consola |
| `resources/views/` | Vistas Blade |
| `database/migrations/` | Definición y evolución del esquema |
| `database/factories/` y `database/seeders/` | Datos sintéticos de prueba y carga inicial |
| `ml/` | Entrenamiento de modelos Saber 11 |
| `storage/app/` | Agregados, métricas y artefactos locales |
| `tests/` y `tests-python/` | Pruebas de Laravel y Python |
