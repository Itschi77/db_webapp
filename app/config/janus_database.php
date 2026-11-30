<?php

return [
    /*
    |--------------------------------------------------------------------------
    | JANUS database backend routing
    |--------------------------------------------------------------------------
    |
    | Existing application code keeps the historic connection names
    | sqlsrv_accountings/sqlsrv_domains/sqlsrv_topsnetdb_safe.  These names are
    | treated as logical slots.  Per database we can route the slot either to
    | the MSSQL connection or to the PostgreSQL connection.  MSSQL remains the
    | default until the controlled cutover.
    |
    */
    'backend' => [
        'accountings' => env('JANUS_DB_BACKEND_ACCOUNTINGS', 'sqlserver'),
        'domains' => env('JANUS_DB_BACKEND_DOMAINS', 'sqlserver'),
        'topsnetdb_safe' => env('JANUS_DB_BACKEND_TOPSNETDB_SAFE', 'sqlserver'),
    ],
];
