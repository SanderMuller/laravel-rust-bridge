<?php declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Transport
    |--------------------------------------------------------------------------
    |
    | How jobs reach the Laravel Rust worker: "redis" or "sqs". The Rust
    | worker must read the same Redis database or the same SQS queues.
    |
    */

    'transport' => env('RUST_BRIDGE_TRANSPORT', 'redis'),

    /*
    |--------------------------------------------------------------------------
    | Default queue
    |--------------------------------------------------------------------------
    |
    | The queue jobs go to when dispatch() names none. With SQS, a queue name
    | resolves against the SQS connection's prefix and suffix, like PHP jobs,
    | and must not be that connection's own default queue: PHP workers read it.
    |
    */

    'queue' => env('RUST_BRIDGE_QUEUE', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Redis
    |--------------------------------------------------------------------------
    |
    | The Redis connection (config/database.php) the worker reads its queue
    | from. Laravel Rust doesn't prefix its queue keys, so this connection
    | must set `'options' => ['prefix' => '']` and have no `prefix` key.
    |
    */

    'redis' => [
        'connection' => env('RUST_BRIDGE_REDIS_CONNECTION', 'rust'),
    ],

    /*
    |--------------------------------------------------------------------------
    | SQS
    |--------------------------------------------------------------------------
    |
    | The queue connection (config/queue.php) whose SQS client sends the jobs.
    |
    */

    'sqs' => [
        'connection' => env('RUST_BRIDGE_SQS_CONNECTION', 'sqs'),
    ],
];
