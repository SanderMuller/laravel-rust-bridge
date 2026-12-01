<?php declare(strict_types=1);

use Illuminate\Contracts\Queue\Factory;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Queue\SqsQueue;
use SanderMuller\LaravelRustBridge\Exceptions\MisconfiguredBridge;
use SanderMuller\LaravelRustBridge\Transports\SqsTransport;

it('sends the payload as the raw message body', function (): void {
    $sqs = Mockery::mock(SqsQueue::class);
    $sqs->expects('pushRaw')->with('{"version":1}', 'rust-exports');

    $queue = Mockery::mock(Factory::class);
    $queue->expects('connection')->with('sqs')->andReturn($sqs);

    new SqsTransport($queue, 'sqs')->push('rust-exports', 'id', '{"version":1}');
});

it("refuses a queue connection that isn't SQS", function (): void {
    $queue = Mockery::mock(Factory::class);
    $queue->expects('connection')->with('database')->andReturn(Mockery::mock(DatabaseQueue::class));

    new SqsTransport($queue, 'database')->push('rust-exports', 'id', '{}');
})->throws(MisconfiguredBridge::class, "[database] isn't an SQS connection");
