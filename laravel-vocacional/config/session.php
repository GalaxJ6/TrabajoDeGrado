<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Controlador de sesión predeterminado
    |--------------------------------------------------------------------------
    |
    | Esta opción determina el controlador de sesión predeterminado para las
    | solicitudes entrantes. Laravel admite varios métodos de almacenamiento
    | persistente; la base de datos es una opción predeterminada adecuada.
    |
    | Supported: "file", "cookie", "database", "memcached",
    |            "redis", "dynamodb", "array"
    |
    */

    'driver' => env('SESSION_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Duración de la sesión
    |--------------------------------------------------------------------------
    |
    | Aquí puedes indicar cuántos minutos puede permanecer inactiva una
    | sesión antes de expirar. Para que expire al cerrar el navegador,
    | activa la opción de configuración expire_on_close.
    |
    */

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /*
    |--------------------------------------------------------------------------
    | Cifrado de sesiones
    |--------------------------------------------------------------------------
    |
    | Esta opción permite cifrar los datos de sesión antes de almacenarlos.
    | Laravel realiza el cifrado automáticamente y puedes seguir utilizando
    | las sesiones de la forma habitual.
    |
    */

    'encrypt' => env('SESSION_ENCRYPT', false),

    /*
    |--------------------------------------------------------------------------
    | Ubicación de los archivos de sesión
    |--------------------------------------------------------------------------
    |
    | Al utilizar el controlador de sesión "file", los archivos se guardan
    | en el disco. Aquí se define la ubicación predeterminada, que puedes
    | cambiar según sea necesario.
    |
    */

    'files' => storage_path('framework/sessions'),

    /*
    |--------------------------------------------------------------------------
    | Conexión de base de datos para sesiones
    |--------------------------------------------------------------------------
    |
    | Al utilizar los controladores de sesión "database" o "redis", puedes
    | especificar la conexión para administrarlas. Debe corresponder a una
    | conexión definida en la configuración de base de datos.
    |
    */

    'connection' => env('SESSION_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Tabla de base de datos para sesiones
    |--------------------------------------------------------------------------
    |
    | Al utilizar el controlador "database", puedes especificar la tabla
    | donde se guardan las sesiones. Se define una tabla predeterminada,
    | pero puedes cambiarla por otra.
    |
    */

    'table' => env('SESSION_TABLE', 'sessions'),

    /*
    |--------------------------------------------------------------------------
    | Almacén de caché para sesiones
    |--------------------------------------------------------------------------
    |
    | Si utilizas un sistema de sesiones basado en caché, puedes definir el
    | almacén que conservará los datos entre solicitudes. Debe coincidir
    | con uno de los almacenes de caché configurados.
    |
    | Affects: "dynamodb", "memcached", "redis"
    |
    */

    'store' => env('SESSION_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Probabilidad de limpieza de sesiones
    |--------------------------------------------------------------------------
    |
    | Algunos controladores deben limpiar manualmente el almacenamiento para
    | eliminar sesiones antiguas. Estos valores indican la probabilidad de
    | que ocurra la limpieza en una solicitud; de forma predeterminada es
    | de 2 entre 100.
    |
    */

    'lottery' => [2, 100],

    /*
    |--------------------------------------------------------------------------
    | Nombre de la cookie de sesión
    |--------------------------------------------------------------------------
    |
    | Aquí puedes cambiar el nombre de la cookie de sesión creada por el
    | framework. Normalmente no es necesario cambiarlo, ya que esto no
    | representa una mejora significativa de seguridad.
    |
    */

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug((string) env('APP_NAME', 'laravel')).'-session'
    ),

    /*
    |--------------------------------------------------------------------------
    | Ruta de la cookie de sesión
    |--------------------------------------------------------------------------
    |
    | La ruta de la cookie determina en qué rutas estará disponible.
    | Normalmente corresponde a la raíz de la aplicación, pero puedes
    | cambiarla si es necesario.
    |
    */

    'path' => env('SESSION_PATH', '/'),

    /*
    |--------------------------------------------------------------------------
    | Dominio de la cookie de sesión
    |--------------------------------------------------------------------------
    |
    | Este valor determina en qué dominio y subdominios estará disponible
    | la cookie de sesión. De forma predeterminada, se utiliza el dominio
    | raíz sin subdominios. Normalmente no es necesario cambiarlo.
    |
    */

    'domain' => env('SESSION_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Cookies exclusivas para HTTPS
    |--------------------------------------------------------------------------
    |
    | Si esta opción está activada, las cookies de sesión solo se enviarán
    | al servidor cuando el navegador utilice HTTPS. Así se evita enviarlas
    | mediante una conexión que no sea segura.
    |
    */

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
    |--------------------------------------------------------------------------
    | Acceso solo mediante HTTP
    |--------------------------------------------------------------------------
    |
    | Si esta opción está activada, JavaScript no podrá acceder al valor de
    | la cookie; solo será accesible mediante el protocolo HTTP. No se
    | recomienda desactivar esta opción.
    |
    */

    'http_only' => env('SESSION_HTTP_ONLY', true),

    /*
    |--------------------------------------------------------------------------
    | Cookies del mismo sitio
    |--------------------------------------------------------------------------
    |
    | Esta opción determina cómo se comportan las cookies ante solicitudes
    | entre sitios y puede ayudar a mitigar ataques CSRF. De forma
    | predeterminada se establece "lax" para permitir solicitudes seguras
    | entre sitios.
    |
    | See: https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#samesitesamesite-value
    |
    | Supported: "lax", "strict", "none", null
    |
    */

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    /*
    |--------------------------------------------------------------------------
    | Cookies particionadas
    |--------------------------------------------------------------------------
    |
    | Si esta opción está activada, la cookie queda vinculada al sitio de
    | nivel superior en contextos entre sitios. El navegador acepta cookies
    | particionadas cuando tienen la marca "secure" y el atributo Same-Site
    | está configurado como "none".
    |
    */

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

    /*
    |--------------------------------------------------------------------------
    | Serialización de sesiones
    |--------------------------------------------------------------------------
    |
    | Este valor controla cómo se serializan los datos de sesión; de forma
    | predeterminada se utiliza JSON. Si se establece "php", se pueden
    | guardar objetos PHP en la sesión, pero la aplicación podría quedar
    | expuesta a ataques de serialización si se filtra APP_KEY.
    |
    | Supported: "json", "php"
    |
    */

    'serialization' => 'json',

];
