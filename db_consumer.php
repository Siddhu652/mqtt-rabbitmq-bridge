<?php
// consumer_db.php
$amqpHost   = 'localhost';
$amqpPort   = 5672;
$amqpUser   = 'siddhu';
$amqpPass   = 'siddhu652';
$amqpVhost  = '/';
$exchangeName = 'fanout_exchange';
$queueName    = 'db_queue';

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

echo "[*] DB Consumer waiting (queue={$queueName})\n";

$queue->consume(function(AMQPEnvelope $envelope, AMQPQueue $queue) {
    $body = $envelope->getBody();
    echo "[DB] " . date('H:i:s') . " Received: $body\n";
    // TODO: insert into DB (PDO) here
    // Example (pseudo):
    // $pdo->prepare("INSERT INTO messages (payload, created_at) VALUES (?, NOW())")->execute([$body]);

    $queue->ack($envelope->getDeliveryTag());
});
