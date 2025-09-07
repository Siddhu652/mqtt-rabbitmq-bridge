<?php
// consumer_notification.php
$amqpHost   = 'localhost';
$amqpPort   = 5672;
$amqpUser   = 'siddhu';
$amqpPass   = 'siddhu652';
$amqpVhost  = '/';
$exchangeName = 'fanout_exchange';
$queueName    = 'notification_queue';

$connection = new AMQPConnection([
    'host' => $amqpHost,
    'port' => $amqpPort,
    'login' => $amqpUser,
    'password' => $amqpPass,
    'vhost' => $amqpVhost,
]);

try {
    $connection->connect();
    echo "✅ RabbitMQ connected\n";
} catch (AMQPConnectionException $e) {
    die("❌ RabbitMQ connection failed: " . $e->getMessage() . "\n");
}


$channel = new AMQPChannel($connection);

// declare exchange
$exchange = new AMQPExchange($channel);
$exchange->setName($exchangeName);
$exchange->setType(AMQP_EX_TYPE_FANOUT);
$exchange->declareExchange();

// declare queue and bind to fanout
$queue = new AMQPQueue($channel);
$queue->setName($queueName);
$queue->setFlags(AMQP_DURABLE);
$queue->declareQueue();
$queue->bind($exchangeName);

echo "[*] Notification Consumer waiting (queue={$queueName})\n";

$queue->consume(function(AMQPEnvelope $envelope, AMQPQueue $queue) {
    $body = $envelope->getBody();
    echo "[NOTIFY] " . date('H:i:s') . " Received: $body\n";
    // TODO: call email/SMS service here

    $queue->ack($envelope->getDeliveryTag());
});
