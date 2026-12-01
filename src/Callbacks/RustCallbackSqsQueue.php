<?php declare(strict_types=1);

namespace SanderMuller\LaravelRustBridge\Callbacks;

use Illuminate\Queue\SqsQueue;
use Override;
use UnitEnum;

final class RustCallbackSqsQueue extends SqsQueue
{
    /**
     * @param  string|UnitEnum|null  $queue
     */
    #[Override]
    public function pop($queue = null): ?RustCallbackSqsJob
    {
        $response = $this->sqs->receiveMessage([
            'QueueUrl' => $queue = $this->getQueue($queue),
            // Laravel still sends the deprecated AttributeNames; every SDK its SQS driver allows (^3.322.9) knows this.
            'MessageSystemAttributeNames' => ['ApproximateReceiveCount'],
        ]);

        $messages = $response['Messages'] ?? null;
        $message = is_array($messages) ? ($messages[0] ?? null) : null;

        return is_array($message)
            ? new RustCallbackSqsJob($this->container, $this->sqs, $message, $this->connectionName, $queue)
            : null;
    }
}
