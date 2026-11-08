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
python -m uvicorn ml.serve_saber11_model:app --host 127.0.0.1 --port 8001
```

En otra terminal, inicia Laravel:

```powershell
php artisan serve
```

Laravel consume `http://127.0.0.1:8001/predict` por defecto. Cambia `VOCATIONAL_ML_URL` en `.env` si el microservicio está en otra dirección. El modelo Random Forest debe existir en `storage/app/private/ml/random_forest.joblib` antes de iniciar la integración.

El clasificador RIASEC requiere el archivo oficial `RIASEC_data12Dec2018/data.csv` en la carpeta padre de este proyecto. Por defecto, toma una muestra estratificada reproducible de hasta 12.000 filas etiquetables para mantener acotado el costo de GridSearchCV; usa `--max-samples` para cambiar el límite. El entrenamiento genera `riasec_stem_classifier.joblib` y `riasec_classifier_metrics.json` en `storage/app/private/ml/`. El modelo se entrena con las seis dimensiones RIASEC calculadas desde las 48 respuestas y etiquetas proxy de `major`. La API recibe ese vector de seis dimensiones junto al contexto Saber 11, y devuelve dos resultados separados. El score STEM derivado de `predict_proba` no está calibrado.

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

`ml/train_saber11_models.py` compara Random Forest y KNN para estimar los seis puntajes Saber 11, con búsqueda de hiperparámetros GridSearchCV, partición 80/20 y validación cruzada estratificada de cinco pliegues. El género se usa solo para estratificar y auditar errores, no como predictor. `ml/train_riasec_classifier.py` entrena por separado clasificadores Random Forest y KNN con las seis dimensiones RIASEC derivadas de los 48 ítems de OpenPsychometrics. Para hacer medible una afinidad STEM, asigna etiquetas proxy a los `major` autodeclarados mediante reglas conservadoras; excluye los casos ausentes, ambiguos y mixtos, y aplica SMOTE dentro de cada pliegue de entrenamiento. Informa matriz de confusión, Accuracy, Precision, Recall y F1 sobre un conjunto reservado 80/20, más F1 macro en cinco pliegues. Estas etiquetas y métricas son exploratorias: proceden de una muestra internacional de autodeclaraciones, no de carreras verificadas ni de estudiantes Saber 11, y no validan predicciones para Colombia. `ml/serve_saber11_model.py` expone ambos modelos en una API local, pero mantiene separados los resultados: no se simula que los datasets comparten personas.

El cuestionario muestra 48 ítems públicos de OpenPsychometrics traducidos al español y calificados con ocho respuestas por dimensión. La traducción no ha sido validada psicométricamente para Colombia. Las recomendaciones de carreras siguen siendo reglas transparentes: RIASEC (36 %), preferencias STEM (44 %) y puntajes académicos (20 %). La clasificación proxy STEM se presenta aparte y no restringe ni altera las opciones recomendadas. Si la persona informa puntajes oficiales de Matemáticas o Ciencias, estos sustituyen las estimaciones del modelo para esas materias. Ninguna métrica proxy garantiza un rendimiento superior al 75 % en la orientación vocacional real.
