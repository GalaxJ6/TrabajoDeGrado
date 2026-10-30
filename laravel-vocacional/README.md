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
php artisan serve
```

La migración convierte automáticamente una base anterior solo si no contiene usuarios ni evaluaciones. Si ya hay datos, se detiene sin borrarlos: primero se deben recopilar los documentos y planificar el traslado de las relaciones, o autorizar explícitamente el reinicio de esa base con `php artisan migrate:fresh`. Este último comando elimina todos los datos de la base seleccionada.

El comando `admin:create-user` recibe el tipo y número de documento (`cedula_ciudadania`, `tarjeta_identidad` o `cedula_extranjeria`) y solicita la contraseña dos veces sin mostrarla en pantalla. El número de documento es la clave primaria de la cuenta y debe ser único. Usa el correo de la cuenta administradora al iniciar sesión; solo esa cuenta podrá abrir **Administrar estudiantes** y consultar identidades, respuestas y resultados detallados.

El comando de análisis busca por defecto `DatasetTit.csv` en la carpeta padre del proyecto. Para otra ubicación, define `ICFES_DATASET_PATH` en `.env` o pasa la ruta directamente:

```powershell
php artisan icfes:analyze "D:\datos\DatasetTit.csv"
```

Ejecuta la suite con `php artisan test`.
Las pruebas del motor de modelos se ejecutan con `python -m pytest tests-python`.

## Alcance de los datos

El CSV disponible contiene puntajes Saber 11, género y zona escolar, pero no incluye carreras elegidas ni respuestas Holland. `icfes:analyze` procesa el archivo en streaming y guarda solo promedios y conteos agregados de matemáticas y ciencias; no conserva filas individuales ni identificadores.

`ml/train_saber11_models.py` entrena y valida Random Forest y KNN para estimar los seis puntajes Saber 11 a partir de variables escolares y geográficas. El género se usa solo para equilibrar/estratificar la muestra y auditar errores, no como predictor. Guarda modelos y métricas bajo `storage/app/private/ml/`. No predice carreras: el dataset no contiene carreras elegidas ni respuestas Holland. Las afinidades de esta versión son una regla transparente basada en perfiles RIASEC de referencia. Para entrenar y validar recomendadores de carrera se requiere un dataset etiquetado que vincule perfiles psicométricos y académicos con trayectorias. El test actual es exploratorio y no reemplaza una evaluación psicométrica validada.
