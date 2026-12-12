# Ruta STEM

Plataforma web de orientación vocacional para explorar intereses RIASEC y posibles trayectorias STEM. Laravel gestiona cuentas, evaluaciones y resultados privados.

## Documentación del proyecto

- [Documentación técnica](DOCUMENTACION_TECNICA.md): estructura, modelos, controladores, servicios, rutas, funciones y flujo de datos.
- [Acceso a la base de datos](ACCESO_BASE_DATOS.md): ubicación, configuración, tablas y formas de consultar la información guardada.- [Análisis monográfico](ANALISIS_MONOGRAFICO.md): planteamiento, metodología en cuatro fases, resultados simulados de fase 4 y conclusiones.
## Requisitos

- PHP 8.3 o superior
- Composer
- SQLite habilitado en PHP

## Puesta en marcha

Desde PowerShell, en la carpeta `laravel-vocacional`:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item database/vocational.sqlite -ItemType File
php artisan migrate
php artisan admin:create-user "Administradora" admin@example.com cedula_ciudadania 1020304050
php artisan icfes:analyze
pip install -r requirements-ml.txt
python ml/train_saber11_models.py
python ml/train_riasec_classifier.py
```

Después de entrenar los modelos, inicia el microservicio Python en una terminal:

```powershell
$env:VOCATIONAL_ML_TOKEN = (Select-String -Path .env -Pattern '^VOCATIONAL_ML_TOKEN=(.+)$').Matches.Groups[1].Value.Trim('"')
python -m uvicorn ml.serve_saber11_model:app --host 127.0.0.1 --port 8001
```

En otra terminal, inicia Laravel:

```powershell
php artisan serve
```

Laravel consume `http://127.0.0.1:8001/predict` por defecto. Cambia `VOCATIONAL_ML_URL` en `.env` si el microservicio está en otra dirección. Ambos archivos de modelo deben existir en `storage/app/private/ml/` antes de iniciar la integración.

El endpoint de predicción requiere el mismo secreto en `VOCATIONAL_ML_TOKEN` para Laravel y Python. Para desarrollo, configura ese valor en `.env` y en la terminal que ejecuta Uvicorn, como en el ejemplo anterior.

### Preparación de producción con Docker

Los dos modelos ya entrenados deben copiarse al servidor en `storage/app/private/ml/`: `random_forest.joblib` y `riasec_stem_classifier.joblib`. Los artefactos y los datasets no se incluyen en la imagen ni se deben subir al repositorio.

Usa `.env.production.example` como plantilla del archivo privado `.env.production`. Define `APP_DOMAIN` con un dominio que controles y `APP_URL` con su URL HTTPS; apunta el DNS al servidor y permite tráfico entrante por los puertos 80 y 443 para que Caddy obtenga y renueve el certificado TLS. Genera una clave con `php artisan key:generate --show` y un token aleatorio con `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`; usa el mismo `VOCATIONAL_ML_TOKEN` para Laravel y el microservicio. No regeneres `APP_KEY` después de almacenar datos: Laravel la necesita para descifrar sesiones y otros datos cifrados. Este workspace ya tiene un `.env.production` local ignorado por Git con claves nuevas; `APP_DOMAIN` y `APP_URL` se mantienen vacíos hasta tener el dominio real. Nunca guardes la contraseña de la cuenta en el archivo `.env`.

La configuración `compose.production.yaml` ejecuta Laravel, Nginx y los modelos en una red privada; solo Caddy publica los puertos web y termina HTTPS. Copia los dos artefactos (`random_forest.joblib` y `riasec_stem_classifier.joblib`) al servidor en `storage/app/private/ml/`. La base persistente vive en el directorio indicado por `DB_DATA_DIR` (por defecto `./data`); crea ese directorio con permisos de escritura para el usuario `www-data` del contenedor y coloca allí `vocational.sqlite` antes del primer arranque para conservar los datos existentes. Conserva una copia de respaldo verificada fuera del servidor antes de copiar o migrar.

En el workspace hay además un `database/database.sqlite` antiguo, separado de `database/vocational.sqlite`, que es el archivo seleccionado por `.env`. En la revisión del 4 de diciembre de 2026, `vocational.sqlite` tenía dos cuentas y dos evaluaciones; `database.sqlite` tenía una cuenta y ninguna evaluación. Las copias verificadas para el despliegue están en `data/vocational.sqlite` (base activa) y `data/database-legacy.sqlite` (archivo de respaldo legado; Laravel no lo consulta). No apuntes producción al archivo antiguo ni lo sobrescribas: la migración de clave de usuario requiere identificadores de documento y detiene el proceso si encuentra usuarios que no puede transformar de forma segura. Mantén una copia intacta de ambas bases; conserva `database.sqlite` aparte hasta resolver cómo asignar un documento a su cuenta antes de cualquier fusión.

Tras configurar el dominio, las claves y los modelos, desde la carpeta `laravel-vocacional` inicia el stack:

```powershell
docker compose --env-file .env.production -f compose.production.yaml up -d --build
docker compose --env-file .env.production -f compose.production.yaml exec app php artisan migrate --force
```

Comprueba `https://<APP_DOMAIN>/up` y crea la cuenta administradora con `php artisan admin:create-user` dentro del contenedor `app`. El puerto del microservicio no se publica al host. Configura respaldos cifrados y restauraciones de prueba del directorio `DB_DATA_DIR`; esta configuración no reemplaza la supervisión del servidor ni la recuperación ante desastres.

El comando de administración solicita nombre, tipo y número de documento (cédula, tarjeta de identidad o cédula de extranjería) y contraseña dos veces en forma oculta. Requiere esos datos de identidad; no pases la contraseña como argumento ni la guardes en `.env`.

### Ejecutar el stack local con Docker Desktop

El `compose.local.yaml` construye Laravel y Nginx para una prueba local integrada; `compose.ml.yaml` queda reservado para el microservicio de modelos. El stack local no publica el sitio en Internet ni configura un dominio o HTTPS. Desde esta carpeta, copia `.env.docker.example` a `.env.docker`, genera una clave con `php artisan key:generate --show` y un token aleatorio con `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`, y guárdalos en las variables `APP_KEY` y `VOCATIONAL_ML_TOKEN` del archivo local. No compartas ni subas `.env.docker`.

Inicia el stack y aplica las migraciones a su volumen Docker nuevo:

```powershell
docker compose --env-file .env.docker -f compose.local.yaml up -d --build
docker compose --env-file .env.docker -f compose.local.yaml exec app php artisan migrate --force
```

Abre `http://localhost:8081`. Si necesitas usar otro puerto, cambia `APP_PORT` y `APP_URL` en `.env.docker`. Los datos quedan en el volumen `ruta-stem-data`; no se reutiliza ni modifica ninguna base SQLite del proyecto. Para crear la cuenta administradora, ejecuta el comando documentado `php artisan admin:create-user` dentro del contenedor `app` y proporciona allí los datos autorizados. Para detener el stack usa `docker compose --env-file .env.docker -f compose.local.yaml down`; no agregues `-v` si deseas conservar los datos.

El clasificador RIASEC requiere el archivo oficial `RIASEC_data12Dec2018/data.csv` en la carpeta padre de este proyecto. Por defecto, toma una muestra estratificada reproducible de hasta 12.000 filas etiquetables para mantener acotado el costo de GridSearchCV; usa `--max-samples` para cambiar el límite. El entrenamiento genera `riasec_stem_classifier.joblib` y `riasec_classifier_metrics.json` en `storage/app/private/ml/`. El clasificador usa las 48 respuestas individuales y etiquetas proxy de `major`; Random Forest y KNN se comparan por Accuracy de validación cruzada de cinco pliegues, con SMOTE dentro de cada pliegue. La API recibe las 48 respuestas y el contexto Saber 11, y devuelve dos resultados separados. El score STEM derivado de `predict_proba` no está calibrado.

La migración convierte automáticamente una base anterior solo si no contiene usuarios ni evaluaciones. Si ya hay datos, se detiene sin borrarlos: primero se deben recopilar los documentos y planificar el traslado de las relaciones, o autorizar explícitamente el reinicio de esa base con `php artisan migrate:fresh`. Este último comando elimina todos los datos de la base seleccionada.

El comando `admin:create-user` recibe el tipo y número de documento (`cedula_ciudadania`, `tarjeta_identidad` o `cedula_extranjeria`) y solicita la contraseña dos veces sin mostrarla en pantalla. El número de documento es la clave primaria de la cuenta y debe ser único. Usa el correo de la cuenta administradora al iniciar sesión; solo esa cuenta podrá abrir **Administrar estudiantes** y consultar identidades, respuestas y resultados detallados.

El comando de análisis busca por defecto `DatasetTit.csv` en la carpeta padre del proyecto. Para otra ubicación, define `ICFES_DATASET_PATH` en `.env` o pasa la ruta directamente:

```powershell
php artisan icfes:analyze "D:\datos\DatasetTit.csv"
```

Ejecuta la suite con `php artisan test`.
Las pruebas del motor y del microservicio se ejecutan con `python -m pytest tests-python`.

## Alcance de los datos

El CSV disponible contiene puntajes Saber 11 y variables de contexto escolar/territorial, pero no incluye carreras elegidas ni respuestas Holland. `icfes:analyze` procesa el archivo en streaming y guarda solo promedios y conteos agregados de matemáticas y ciencias; no conserva filas individuales ni identificadores.

`ml/train_saber11_models.py` compara Random Forest y KNN para estimar los seis puntajes Saber 11, con búsqueda de hiperparámetros GridSearchCV, partición 80/20 y validación cruzada estratificada de cinco pliegues. El género se usa solo para estratificar y auditar errores, no como predictor. `ml/train_riasec_classifier.py` entrena por separado clasificadores Random Forest y KNN con las 48 respuestas individuales de OpenPsychometrics. Para hacer medible una afinidad STEM, asigna etiquetas proxy a los `major` autodeclarados mediante reglas conservadoras; excluye los casos ausentes, ambiguos y mixtos, y aplica SMOTE dentro de cada pliegue de entrenamiento. Selecciona por Accuracy promedio de cinco pliegues e informa también F1 macro en CV y matriz de confusión, Accuracy, Precision, Recall y F1 sobre un conjunto reservado 80/20. Estas etiquetas y métricas son exploratorias: proceden de una muestra internacional de autodeclaraciones, no de carreras verificadas ni de estudiantes Saber 11, y no validan predicciones para Colombia. `ml/serve_saber11_model.py` expone ambos modelos en una API local, pero mantiene separados los resultados: no se simula que los datasets comparten personas.

El cuestionario muestra 48 ítems públicos de OpenPsychometrics traducidos al español y calificados con ocho respuestas por dimensión. La traducción no ha sido validada psicométricamente para Colombia. El modelo Random Forest estima seis puntajes Saber 11 a partir de microdatos históricos ICFES; el clasificador RIASEC, entrenado por separado con OpenPsychometrics y etiquetas STEM proxy derivadas de `major`, estima una clase STEM/no-STEM. Las dos fuentes no comparten estudiantes, por lo que no se entrenan como un modelo conjunto. Las recomendaciones de carreras son un ranking de reglas transparentes calculado por Laravel, no la predicción de un modelo unificado: con puntajes académicos usa RIASEC (36 %), preferencias STEM (44 %) y componente académico (20 %); sin ellos usa RIASEC (45 %) y preferencias STEM (55 %). La clasificación proxy STEM se presenta aparte y no restringe ni altera las opciones recomendadas. Si la persona informa puntajes oficiales de Matemáticas o Ciencias, estos sustituyen las estimaciones del modelo para esas materias. Ninguna métrica proxy garantiza un rendimiento superior al 75 % en la orientación vocacional real.
