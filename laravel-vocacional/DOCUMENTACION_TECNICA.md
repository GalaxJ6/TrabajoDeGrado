# Documentación técnica de Ruta STEM

## 1. Propósito

Ruta STEM es una aplicación web de orientación vocacional. Permite crear una cuenta, responder una evaluación basada en intereses RIASEC, consultar un perfil y explorar carreras sugeridas. También presenta estadísticas agregadas y referencias académicas de Saber 11.

La evaluación es exploratoria: los ítems RIASEC públicos de OpenPsychometrics se traducen al español y se califican por reglas; esa traducción no está validada psicométricamente para Colombia. Random Forest estima puntajes Saber 11, mientras un clasificador RIASEC independiente estima una etiqueta STEM proxy; ninguno predice carreras. Laravel combina RIASEC, preferencias STEM y puntajes académicos disponibles mediante reglas para ordenar carreras. Como los datasets no contienen estudiantes en común, los modelos no se entrenan como un sistema conjunto.

## 2. Arquitectura general

La aplicación sigue el patrón MVC de Laravel:

1. **Rutas** (`routes/web.php`) reciben las solicitudes HTTP.
2. **Controladores** (`app/Http/Controllers/`) validan las solicitudes y coordinan el trabajo.
3. **Servicios** (`app/Services/`) calculan perfiles, recomendaciones y referencias académicas.
4. **Modelos Eloquent** (`app/Models/`) representan las cuentas y sus evaluaciones en la base de datos.
5. **Vistas Blade** (`resources/views/`) presentan formularios, paneles y resultados.

Flujo principal de una evaluación:

`routes/web.php` → `VocationalAssessmentController` → microservicio FastAPI (`ml/serve_saber11_model.py`) → `AcademicScorePredictionService` → `VocationalRecommendationService` → modelo `VocationalAssessment` → SQLite → vistas de resultados.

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
- `create(...)`: muestra 48 ítems RIASEC, 33 preguntas de preferencias STEM, contexto para el modelo ICFES y carreras disponibles. Los departamentos y municipios se eligen de listas de Colombia; los municipios dependen del departamento del colegio y la nacionalidad queda fijada en Colombia.
- `store(Request $request, ...)`: valida las 81 respuestas, el contexto requerido para Saber 11, que el municipio pertenezca al departamento del colegio, que los departamentos sean de Colombia, la nacionalidad colombiana, los puntajes oficiales opcionales y la carrera elegida; envía el contexto y las 48 respuestas RIASEC individuales al microservicio con autenticación Bearer, y guarda ambos resultados separados.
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

- `careerChoices()`: devuelve las 20 carreras que se pueden seleccionar.
- `questionGroups()`: organiza 48 ítems públicos de OpenPsychometrics en seis dimensiones RIASEC, ocho por dimensión.
- `score($answers)`: calcula el promedio normalizado de las ocho respuestas de cada dimensión, en escala 0–100.
- `profile($scores)`: ordena las seis dimensiones por puntaje y forma un código con las tres primeras; los empates conservan el orden RIASEC definido.
- `recommendations($scores, $answers, $academicScores)`: ordena las carreras con reglas transparentes; con puntajes académicos pondera ajuste RIASEC (36 %), preferencias de actividad STEM (44 %) y afinidad académica (20 %); sin puntajes usa RIASEC (45 %) y STEM (55 %). Devuelve las cuatro carreras mejor puntuadas; no es una predicción de un modelo de aprendizaje automático.
- `questionLabelsForVersion($version)`: conserva las etiquetas de las respuestas de evaluaciones guardadas con el cuestionario anterior.

La puntuación de las seis dimensiones RIASEC se calcula a partir de la clave del test. Por separado, el clasificador OpenPsych usa las 48 respuestas individuales para estimar una etiqueta proxy STEM derivada de `major`; no sustituye los puntajes RIASEC, no estima puntajes Saber 11 y no modifica las reglas del ranking de carreras. Sus métricas no prueban desempeño para estudiantes colombianos.
Fuente de ítems: [OpenPsychometrics, RIASEC data (2018)](https://openpsychometrics.org/_rawdata/RIASEC_data12Dec2018.zip), cuya base declara usar ítems públicos de Interest Item Pool.

### `AcademicScorePredictionService` — `app/Services/AcademicScorePredictionService.php`

- Envía al endpoint configurado en `VOCATIONAL_ML_URL` el periodo y contexto escolar/territorial más las 48 respuestas RIASEC; autentica la solicitud con `VOCATIONAL_ML_TOKEN`.
- Comprueba el modelo académico, los seis puntajes dentro de sus escalas y la respuesta de afinidad STEM proxy; los errores HTTP o respuestas inválidas no se sustituyen silenciosamente.
- Los puntajes oficiales que la persona registra para Matemáticas o Ciencias sustituyen las estimaciones correspondientes al calcular afinidad.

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

El script `ml/train_saber11_models.py` compara regresores para estimar **puntajes Saber 11**, no para recomendar carreras:

- `read_stratified_sample(...)`: lee el CSV por bloques, conserva registros válidos con los seis puntajes completos y toma una muestra reproducible equilibrada por género.
- `build_preprocessor()`: imputa datos faltantes, escala la variable numérica y codifica las categóricas.
- `build_model_pipelines()`: crea los flujos de preprocesamiento y predicción para Random Forest y KNN.
- `_rounded(value)`: redondea una métrica a tres decimales.
- `_normalized_mean_absolute_error(...)`: calcula el error absoluto medio normalizado según el rango de cada puntaje.
- `_negative_normalized_mae(...)`: adapta esa métrica para la validación cruzada de scikit-learn.
- `build_model_parameter_grids()`: define las combinaciones exploradas por GridSearchCV.
- `train_and_evaluate(...)`: separa entrenamiento y prueba 80/20, ejecuta búsqueda de hiperparámetros con validación cruzada estratificada, calcula métricas y guarda los modelos seleccionados.
- `main()`: procesa argumentos, entrena los modelos, guarda las métricas y muestra un resumen.

El género se usa para estratificar la muestra y revisar errores por grupo; no forma parte de las variables predictoras. Los archivos resultantes se guardan en `storage/app/private/ml/`.

`ml/train_riasec_classifier.py` entrena por separado Random Forest y KNN usando las 48 respuestas individuales de OpenPsychometrics. Por defecto toma una muestra estratificada reproducible de hasta 12.000 registros etiquetables para acotar el costo de la búsqueda; `--max-samples` cambia el límite. Convierte el campo libre `major` en una etiqueta proxy STEM/no-STEM con reglas conservadoras; excluye respuestas fuera de escala y carreras ausentes, ambiguas o mixtas. SMOTE está dentro del pipeline de imblearn, de modo que solo se ajusta en cada subconjunto de entrenamiento. Selecciona el modelo por Accuracy en CV estratificada y reporta Accuracy y F1 macro en CV, además de matriz de confusión, Accuracy, Precision, Recall y F1 en un test reservado 80/20. Las etiquetas autodeclaradas internacionales son proxies experimentales, no carreras verificadas ni validación para Colombia.

`ml/serve_saber11_model.py` ofrece `GET /health` y `POST /predict`; el endpoint de predicción requiere el token Bearer definido en `VOCATIONAL_ML_TOKEN`, y devuelve por separado (1) las estimaciones de seis puntajes de Saber 11 producidas por un regresor Random Forest entrenado con microdatos ICFES y (2) la clase STEM/no-STEM proxy y score `predict_proba` de un clasificador entrenado con las 48 respuestas de OpenPsychometrics. Si el token no está configurado, la predicción falla cerrada. El score proxy no se calibra y no debe leerse como probabilidad individual confiable. Laravel presenta esos resultados aparte y calcula el ranking de carreras con reglas documentadas; el endpoint no produce un diagnóstico conjunto ni un modelo entrenado con estudiantes enlazados. Se requieren `random_forest.joblib` y `riasec_stem_classifier.joblib`; `SABER11_MODEL_PATH` y `RIASEC_MODEL_PATH` permiten configurar las rutas. La imagen `ml/Dockerfile` usa dependencias fijadas para esos modelos y `compose.ml.yaml` monta los artefactos como solo lectura, aplica restricciones al contenedor y enlaza el puerto a loopback. No expongas el puerto del microservicio en un proxy público.

El CSV ICFES y el dataset OpenPsychometrics no comparten estudiantes y no se entrenan como un dataset unido. Accuracy superior al 75 % en la clasificación proxy solo describe el test de etiquetas derivadas de `major`; no demuestra precisión de orientación vocacional para estudiantes colombianos. El R²/NMAE de la regresión ICFES tampoco es un porcentaje de acierto.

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
| `2026_11_04_233902_add_academic_prediction_data_to_vocational_assessments_table` | Guarda el contexto académico usado, sus seis estimaciones y la versión del cuestionario. |
| `2026_11_08_000000_add_riasec_prediction_to_vocational_assessments_table` | Guarda la clasificación STEM proxy de OpenPsychometrics por evaluación. |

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

`tests/Feature/NebulaFlowTest.php` verifica el flujo de registro e inicio de sesión, acceso autenticado, envío de respuestas, consumo del microservicio simulado, privacidad de evaluaciones, validaciones y agregación de datos. La prueba confirma que la base de datos de tests es SQLite en memoria. `tests-python/test_train_saber11_models.py` cubre el procesamiento de los modelos Saber 11; `test_train_riasec_classifier.py` cubre las etiquetas proxy y entrenamiento; `test_serve_saber11_model.py` verifica los contratos de ambos resultados.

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
| `ml/` | Entrenamiento y servicio de modelos Saber 11 |
| `storage/app/` | Agregados, métricas y artefactos locales |
| `tests/` y `tests-python/` | Pruebas de Laravel y Python |
