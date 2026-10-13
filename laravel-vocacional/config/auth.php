<?php

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Valores predeterminados de autenticación
    |--------------------------------------------------------------------------
    |
    | Esta opción define el "guard" de autenticación y el "broker" de
    | restablecimiento de contraseña predeterminados. Puedes cambiar estos
    | valores según las necesidades de la aplicación.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Guardias de autenticación
    |--------------------------------------------------------------------------
    |
    | Aquí puedes definir cada guardia de autenticación de la aplicación.
    | La configuración predeterminada utiliza sesiones y el proveedor de
    | usuarios de Eloquent.
    |
    | Cada guardia tiene un proveedor de usuarios que define cómo se obtienen
    | las cuentas de la base de datos u otro sistema de almacenamiento.
    | Normalmente se utiliza Eloquent.
    |
    | Supported: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Proveedores de usuarios
    |--------------------------------------------------------------------------
    |
    | Cada guardia tiene un proveedor que define cómo se obtienen las cuentas
    | de la base de datos u otro sistema de almacenamiento. Normalmente se
    | utiliza Eloquent.
    |
    | Si hay varias tablas o modelos de usuarios, puedes configurar varios
    | proveedores para representarlos y asignarlos a las guardias de
    | autenticación adicionales que hayas definido.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Restablecimiento de contraseñas
    |--------------------------------------------------------------------------
    |
    | Estas opciones determinan el funcionamiento del restablecimiento de
    | contraseñas, incluida la tabla donde se guardan los tokens y el
    | proveedor utilizado para buscar las cuentas.
    |
    | El tiempo de expiración indica cuántos minutos es válido cada token.
    | Esta medida limita el tiempo disponible para intentar adivinarlo.
    | Puedes cambiar el valor según sea necesario.
    |
    | El límite establece cuántos segundos debe esperar una persona antes
    | de generar otro token. Así se evita crear muchos tokens en poco tiempo.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tiempo límite para confirmar la contraseña
    |--------------------------------------------------------------------------
    |
    | Aquí puedes definir cuántos segundos permanece vigente la confirmación
    | de contraseña antes de solicitarla nuevamente. El valor predeterminado
    | equivale a tres horas.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
