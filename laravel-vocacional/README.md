# Ruta STEM

Plataforma web de orientación vocacional para explorar intereses RIASEC y posibles trayectorias STEM. Laravel gestiona cuentas, evaluaciones y resultados privados.

## Documentación del proyecto

- [Documentación técnica](DOCUMENTACION_TECNICA.md): estructura, modelos, controladores, servicios, rutas, funciones y flujo de datos.
- [Acceso a la base de datos](ACCESO_BASE_DATOS.md): ubicación, configuración, tablas y formas de consultar la información guardada.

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

Usa `.env.production.example` como plantilla del `.env` real del servidor. Define el dominio HTTPS, genera una clave con `php artisan key:generate --show` y un token aleatorio con `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`; el mismo `VOCATIONAL_ML_TOKEN` debe estar disponible para Laravel y Docker. La plantilla usa SQLite persistente en `/var/lib/ruta-stem/vocational.sqlite`; crea ese directorio con permisos de escritura para el usuario de PHP y organiza copias de seguridad regulares. Esta configuración es para una instancia de aplicación en un solo servidor.

Con el archivo `.env` real y ambos modelos en su ruta, inicia el microservicio desde `laravel-vocacional`:

```sh
docker compose --env-file .env -f compose.ml.yaml up -d --build
```

El contenedor fija las versiones de Python compatibles con los modelos, monta los artefactos en modo de solo lectura y publica el puerto únicamente en `127.0.0.1:8001`; no añadas ese puerto a un proxy público ni al firewall. Laravel en el mismo servidor debe usar `VOCATIONAL_ML_URL=http://127.0.0.1:8001`. Si Laravel también se ejecuta en un contenedor, ambos servicios deben compartir una red Docker privada y Laravel debe llamar al nombre del servicio, no al loopback. La imagen no despliega Laravel ni sustituye la configuración HTTPS del servidor web.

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
