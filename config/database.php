<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PDO Fetch Style
    |--------------------------------------------------------------------------
    |
    | By default, database results will be returned as instances of the PHP
    | stdClass object; however, you may desire to retrieve records in an
    | array format for simplicity. Here you can tweak the fetch style.
    |
    */

    'fetch' => PDO::FETCH_CLASS,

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

    'default' => env('DB_CONNECTION', 'db_conf'),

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

        'testing' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ],

        'sqlite' => [
            'driver'   => 'sqlite',
            'database' => env('DB_DATABASE', base_path('database/database.sqlite')),
            'prefix'   => env('DB_PREFIX', ''),
        ],

        'user' => [
            'read' => [
                'host' => [
                    env('DB_HOST_READ', '47.100.44.241:3306'),
                ],
            ],
            'write' => [
                'host' => [
                    env('DB_HOST_WRITE', '47.100.44.241:3306'),
                 ],
            ],
            'sticky'    => true,
            'driver'    => 'mysql',
            'database'  => env('DB_DATABASE', 'ylydatabase'),
            'username'  => env('DB_USERNAME', 'dbtest'),
            'password'  => env('DB_PASSWORD', 'Dbtest123'),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ],

        'db_conf' => [
            'read' => [
                'host' => [
                    env('MARKET_DB_READ', '47.100.44.241:3306'),
                ],
            ],
            'write' => [
                'host' => [
                    env('MARKET_DB_WRITE', '47.100.44.241:3306'),
                 ],
            ],
            'sticky'    => true,
            'driver'    => 'mysql',
            'database'  => env('MARKET_DB_DATABASE', 'market'),
            'username'  => env('MARKET_DB_USERNAME', 'dbtest'),
            'password'  => env('MARKET_DB_PASSWORD', 'Dbtest123'),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ],

        'ylydatabase' => [
            'read' => [
                'host' => [
                    env('YLYDATABASE_DB_READ', '47.100.44.241:3306'),
                ],
            ],
            'write' => [
                'host' => [
                    env('YLYDATABASE_DB_WRITE', '47.100.44.241:3306'),
                ],
            ],
            'sticky'    => true,
            'driver'    => 'mysql',
            'database'  => env('YLYDATABASE_DB_DATABASE', 'ylydatabase'),
            'username'  => env('YLYDATABASE_DB_USERNAME', 'dbtest'),
            'password'  => env('YLYDATABASE_DB_PASSWORD', 'Dbtest123'),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ],

        'nhcpbdb' => [
            'read' => [
                'host' => [
                    env('NHCPB_DB_READ', '47.100.44.241:3306'),
                ],
            ],
            'write' => [
                'host' => [
                    env('NHCPB_DB_WRITE', '47.100.44.241:3306'),
                ],
            ],
            'sticky'    => true,
            'driver'    => 'mysql',
            'database'  => env('NHCPB_DB_DATABASE', 'nhcpbdb'),
            'username'  => env('NHCPB_DB_USERNAME', 'dbtest'),
            'password'  => env('NHCPB_DB_PASSWORD', 'Dbtest123'),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ],

        'usercenter' => [
            'read' => [
                'host' => [
                    env('USERCENTER_DB_READ', '47.100.44.241:3306'),
                ],
            ],
            'write' => [
                'host' => [
                    env('USERCENTER_DB_WRITE', '47.100.44.241:3306'),
                ],
            ],
            'sticky'    => true,
            'driver'    => 'mysql',
            'database'  => env('USERCENTER_DB_DATABASE', 'usercenter'),
            'username'  => env('USERCENTER_DB_USERNAME', 'dbtest'),
            'password'  => env('USERCENTER_DB_PASSWORD', 'Dbtest123'),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ],

        'pgsql' => [
            'driver'   => 'pgsql',
            'host'     => env('DB_HOST', 'localhost'),
            'port'     => env('DB_PORT', 5432),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset'  => env('DB_CHARSET', 'utf8'),
            'prefix'   => env('DB_PREFIX', ''),
            'schema'   => env('DB_SCHEMA', 'public'),
        ],

        'sqlsrv' => [
            'driver'   => 'sqlsrv',
            'host'     => env('DB_HOST', 'localhost'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset'  => env('DB_CHARSET', 'utf8'),
            'prefix'   => env('DB_PREFIX', ''),
        ],

        'cloud-shop-order' => [
            'host' =>   env('CLOUDSHOPORDER_DB_HOST', '101.133.137.162:3306'),
            'sticky'    => true,
            'driver'    => 'mysql',
            'database'  => env('CLOUDSHOPORDER_DB_DATABASE', 'cloud-shop-order'),
            'username'  => env('CLOUDSHOPORDER_DB_USERNAME', 'query'),
            'password'  => env('CLOUDSHOPORDER_DB_PASSWORD', 'U1li6TcXr95DHzgV'),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ]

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
    | provides a richer set of commands than a typical key-value systems
    | such as APC or Memcached. Laravel makes it easy to dig right in.
    |
    */

    'redis' => [

        'cluster' => env('REDIS_CLUSTER', true),

        'default' => [
            'host'     => env('REDIS_HOST', '47.101.34.118'),
            'port'     => env('REDIS_PORT', 6380),
            'database' => env('REDIS_DATABASE', 2),
            'password' => env('REDIS_PASSWORD', 'g2kWt$Y$F8'),
        ],

        'nhcpb' => [
            'host'     => env('REDIS_HOST', '47.101.34.118'),
            'port'     => env('REDIS_PORT', 6380),
            'database' => env('REDIS_DATABASE', 2),
            'password' => env('REDIS_PASSWORD', 'g2kWt$Y$F8'),
        ],

        'yly_redis'          => [
            'hostname' => '120.79.29.193', // 测试
            'port'     => '6380',
            'password' => 'NnsGPH^t%lV1',
        ],

        'ylyadmin' => [
            'host'     => env('REDIS_YLYADMIN_HOST', '120.79.29.193'),
            'port'     => env('REDIS_YLYADMIN_PORT', 6380),
            'password' => env('REDIS_YLYADMIN_PASSWORD', 'NnsGPH^t%lV1'),
        ],
    ],

];
