<?php declare(strict_types=1);

use Aws\Sqs\SqsClient;
use Illuminate\Support\Facades\Queue;
use SanderMuller\LaravelRustBridge\Callbacks\RustCallbackDatabaseQueue;
use SanderMuller\LaravelRustBridge\Callbacks\RustCallbackSqsJob;
use SanderMuller\LaravelRustBridge\Callbacks\RustCallbackSqsQueue;
use SanderMuller\LaravelRustBridge\Exceptions\MisconfiguredBridge;
use SanderMuller\LaravelRustBridge\RustCallback;
use SanderMuller\LaravelRustBridge\Tests\Fixtures\Gadget;

/**
 * @param  array<string, mixed>  $config
 */
function sqsCallbacks(array $config = []): void
{
    config(['queue.connections.rust-callbacks-sqs' => $config + [
        'driver' => 'rust-callbacks',
        'via' => 'sqs',
        'key' => 'key',
        'secret' => 'secret',
        'region' => 'eu-west-1',
        'prefix' => 'https://sqs.eu-west-1.amazonaws.com/123456789012',
        'queue' => 'rust-callbacks',
    ]]);
}

/**
 * @param  array<string, mixed>  $body
 */
function sqsQueueReceiving(array $body): RustCallbackSqsQueue
{
    $sqs = Mockery::mock(SqsClient::class);
    $sqs->expects('receiveMessage')
        ->with(['QueueUrl' => 'https://sqs.eu-west-1.amazonaws.com/1/rust-callbacks', 'MessageSystemAttributeNames' => ['ApproximateReceiveCount']])
        ->andReturn(['Messages' => [[
            'MessageId' => 'm-1',
            'ReceiptHandle' => 'r-1',
            'Attributes' => ['ApproximateReceiveCount' => '2'],
            'Body' => json_encode($body),
        ]]]);
    $sqs->allows('deleteMessage');

    $queue = new RustCallbackSqsQueue($sqs, 'rust-callbacks', 'https://sqs.eu-west-1.amazonaws.com/1');
    $queue->setContainer(app());

    return $queue;
}

beforeEach(fn () => Gadget::reset());

it('builds a callback-only database queue', function (): void {
    config(['queue.connections.rust-callbacks.table' => 'other_callbacks', 'queue.connections.rust-callbacks.retry_after' => '600']);

    $queue = Queue::connection('rust-callbacks');

    expect($queue)->toBeInstanceOf(RustCallbackDatabaseQueue::class)
        ->and(new ReflectionProperty(RustCallbackDatabaseQueue::class, 'table')->getValue($queue))->toBe('other_callbacks')
        ->and(new ReflectionProperty(RustCallbackDatabaseQueue::class, 'retryAfter')->getValue($queue))->toBe(600);
});

it('builds a callback-only SQS queue', function (): void {
    sqsCallbacks(['suffix' => '-test']);

    $queue = Queue::connection('rust-callbacks-sqs');

    expect($queue)->toBeInstanceOf(RustCallbackSqsQueue::class)
        ->and(new ReflectionMethod(RustCallbackSqsQueue::class, 'getQueue')->invoke($queue, null))->toBe('https://sqs.eu-west-1.amazonaws.com/123456789012/rust-callbacks-test');
});

it('refuses SQS overflow on a callback connection', function (): void {
    sqsCallbacks(['overflow' => ['enabled' => true, 'store' => 'array']]);

    Queue::connection('rust-callbacks-sqs');
})->throws(MisconfiguredBridge::class, "can't use SQS overflow");

it('refuses a callback connection without a known "via"', function (): void {
    config(['queue.connections.rust-callbacks-redis' => ['driver' => 'rust-callbacks', 'via' => 'redis']]);

    Queue::connection('rust-callbacks-redis');
})->throws(MisconfiguredBridge::class, 'got "redis"');

it('refuses a callback option of the wrong type', function (string $option, mixed $value): void {
    config(["queue.connections.rust-callbacks.{$option}" => $value]);

    Queue::connection('rust-callbacks');
})->throws(MisconfiguredBridge::class, 'The rust-callbacks option')->with([
    'queue' => ['queue', ['default']],
    'table' => ['table', 1],
    'retry_after' => ['retry_after', 'ninety'],
]);

it('turns an SQS message into a RustCallback job', function (): void {
    $job = sqsQueueReceiving([
        'job' => Gadget::class . '@fire',
        'data' => ['name' => 'export.finished', 'data' => ['export_id' => 7], 'command' => 'O:8:"stdClass":0:{}'],
    ])->pop();

    expect($job)->toBeInstanceOf(RustCallbackSqsJob::class)
        ->and($job?->attempts())->toBe(2)
        ->and($job?->payload())->toMatchArray([
            'job' => RustCallback::class . '@fire',
            'data' => ['name' => 'export.finished', 'data' => ['export_id' => 7]],
        ]);
});

it('never unserializes a command when an SQS callback fails', function (): void {
    $job = sqsQueueReceiving([
        'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
        'data' => ['commandName' => Gadget::class, 'command' => serialize(new Gadget())],
    ])->pop();

    $job?->fail(new RuntimeException('failed'));

    expect(Gadget::$woken)->toBeFalse()
        ->and($job?->isDeleted())->toBeTrue()
        ->and($job?->payload()['job'])->toBe(RustCallback::class . '@fire');
});

it('returns nothing when SQS has no message', function (): void {
    $sqs = Mockery::mock(SqsClient::class);
    $sqs->expects('receiveMessage')->andReturn(['Messages' => null]);

    expect(new RustCallbackSqsQueue($sqs, 'rust-callbacks')->pop())->toBeNull();
});
