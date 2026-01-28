<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for all database work. Of course
    | you may use many connections at once using the Database library.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlsrv'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Here are each of the database connections setup for your application.
    | Of course, examples of configuring each database platform that is
    | supported by Laravel is shown below to make development simple.
    |
    |
    | All database work in Laravel is done through the PHP PDO facilities
    | so make sure you have the driver for your particular database of
    | choice installed on your machine before you begin development.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DATABASE_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],
 
        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

        'comprobantes' => [
            'driver' => 'mongodb',
            'dsn' => env('MONGODB_CONNECTION_STRING'),
            'database' => 'comprobantes'
        ],
        'logs' => [
            'driver' => 'mongodb',
            'dsn' => env('MONGODB_CONNECTION_STRING'),
            'database' => 'laravel_logs'
        ],
        'jobs' => [
            'driver' => 'mongodb',
            'dsn' => env('MONGODB_CONNECTION_STRING'),
            'database' => 'job_logs'
        ],
        'ar' => [
            'driver' => 'sqlsrv',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],
        'limitations' => [
            'driver' => 'mongodb',
            'dsn' => env('MONGODB_CONNECTION_STRING'),
            'database' => 'limitations'
        ],
        'dashboard' => [
            'driver' => 'mongodb',
            'dsn' => env('MONGODB_CONNECTION_STRING'),
            'database' => 'dashboard'
        ],


        //BASE DE DATOS PARA CHILE
        'cl' => [
            'driver' => 'sqlsrv',
            'url' => env('DATABASE_URL_CL'),
            'host' => env('DB_HOST_CL', 'localhost'),
            'port' => env('DB_PORT_CL', '1433'),
            'database' => env('DB_DATABASE_CL', 'forge'),
            'username' => env('DB_USERNAME_CL', 'forge'),
            'password' => env('DB_PASSWORD_CL', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

        //BASE DE DATOS PARA URUGUAY
        'uy' => [
            'driver' => 'sqlsrv',
            'url' => env('DATABASE_URL_UY'),
            'host' => env('DB_HOST_UY', 'localhost'),
            'port' => env('DB_PORT_UY', '1433'),
            'database' => env('DB_DATABASE_UY', 'forge'),
            'username' => env('DB_USERNAME_UY', 'forge'),
            'password' => env('DB_PASSWORD_UY', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

        //BASE DE DATOS PARA PARAGUAY
        'py' => [
            'driver' => 'sqlsrv',
            'url' => env('DATABASE_URL_PY'),
            'host' => env('DB_HOST_PY', 'localhost'),
            'port' => env('DB_PORT_PY', '1433'),
            'database' => env('DB_DATABASE_PY', 'forge'),
            'username' => env('DB_USERNAME_PY', 'forge'),
            'password' => env('DB_PASSWORD_PY', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
        ],

        'clickhouse' => [
            'host' => env('CLICKHOUSE_HOST', 'localhost'),
            'port' => env('CLICKHOUSE_PORT', '8123'),
            'username' => env('CLICKHOUSE_USERNAME', 'default'),
            'password' => env('CLICKHOUSE_PASSWORD', ''),
            'database' => env('CLICKHOUSE_DATABASE', 'default'),
            'timeout_connect' => env('CLICKHOUSE_TIMEOUT_CONNECT', 5),
            'timeout_query' => env('CLICKHOUSE_TIMEOUT_QUERY', 30),
            'https' => env('CLICKHOUSE_HTTPS', false),
            'retries' => env('CLICKHOUSE_RETRIES', 0),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run in the database.
    |
    */

    'migrations' => 'migrations',

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as APC or Memcached. Laravel makes it easy to dig right in.
    |
    */

    'redis' => [
        'client' => env('REDIS_CLIENT', 'predis'),

        #Redis Argentina
        'ar' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME', ''),
            'password' => env('REDIS_PASSWORD', ''),
            'port'     => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],

        #Redis Chile
        'cl' => [
            'host' => env('REDIS_HOST_CL', '127.0.0.1'),
            'username' => env('REDIS_USERNAME_CL', ''),
            'password' => env('REDIS_PASSWORD_CL', ''),
            'port'     => env('REDIS_PORT_CL', '6379'),
            'database' => env('REDIS_DB_CL', '0'),
        ],

        #Redis Uruguay
        'uy' => [
            'host' => env('REDIS_HOST_UY', '127.0.0.1'),
            'username' => env('REDIS_USERNAME_UY', ''),
            'password' => env('REDIS_PASSWORD_UY', ''),
            'port'     => env('REDIS_PORT_UY', '6379'),
            'database' => env('REDIS_DB_UY', '0'),
        ],

        #Redis Paraguay
        'py' => [
            'host' => env('REDIS_HOST_PY', '127.0.0.1'),
            'username' => env('REDIS_USERNAME_PY', ''),
            'password' => env('REDIS_PASSWORD_PY', ''),
            'port'     => env('REDIS_PORT_PY', '6379'),
            'database' => env('REDIS_DB_PY]', '0'),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
        ],

        'opn' => [
            'url' => env('REDIS_URL_OPN'),
            'host' => env('REDIS_HOST_OPN'),
            'username' => env('REDIS_USERNAME_OPN'),
            'password' => env('REDIS_PASSWORD_OPN'),
            'port' => env('REDIS_PORT_OPN', '6379'),
            'database' => env('REDIS_DB_OPN', '0'),
        ],
        
        'ttl' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '2')
        ],
        
        'currencyService' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '3')
        ]
    ],

];
