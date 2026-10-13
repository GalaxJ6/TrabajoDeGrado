<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Nombre de la aplicación
    |--------------------------------------------------------------------------
    |
    | Este valor es el nombre de la aplicación. El framework lo utilizará
    | en notificaciones y otros elementos de la interfaz que deban mostrarlo.
    |
    */

    'name' => env('APP_NAME', 'Ruta STEM'),

    /*
    |--------------------------------------------------------------------------
    | Entorno de la aplicación
    |--------------------------------------------------------------------------
    |
    | Este valor determina el entorno en el que se está ejecutando la
    | aplicación y puede influir en la configuración de sus servicios.
    | Defínelo en el archivo ".env".
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Modo de depuración de la aplicación
    |--------------------------------------------------------------------------
    |
    | Cuando la aplicación está en modo de depuración, los errores muestran
    | mensajes detallados y trazas de ejecución. Si se desactiva, se muestra
    | una página de error genérica.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | URL de la aplicación
    |--------------------------------------------------------------------------
    |
    | La consola utiliza esta URL para generar direcciones correctamente
    | al ejecutar comandos de Artisan. Debe apuntar a la raíz de la
    | aplicación para estar disponible en esos comandos.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Zona horaria de la aplicación
    |--------------------------------------------------------------------------
    |
    | Aquí puedes especificar la zona horaria predeterminada de la aplicación,
    | utilizada por las funciones de fecha y hora de PHP. El valor
    | predeterminado es "UTC", adecuado para la mayoría de los casos.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'America/Bogota'),

    /*
    |--------------------------------------------------------------------------
    | Configuración del idioma de la aplicación
    |--------------------------------------------------------------------------
    |
    | El idioma de la aplicación determina el valor predeterminado utilizado
    | por las funciones de traducción y localización de Laravel. Puedes
    | establecer cualquier idioma para el que tengas textos traducidos.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Clave de cifrado
    |--------------------------------------------------------------------------
    |
    | Laravel utiliza esta clave para cifrar datos. Debe ser una cadena
    | aleatoria de 32 caracteres para proteger los valores cifrados.
    | Genérala antes de desplegar la aplicación.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Controlador del modo de mantenimiento
    |--------------------------------------------------------------------------
    |
    | Estas opciones determinan el controlador utilizado para consultar y
    | administrar el modo de mantenimiento de Laravel. El controlador "cache"
    | permite administrar este modo desde varias máquinas.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
