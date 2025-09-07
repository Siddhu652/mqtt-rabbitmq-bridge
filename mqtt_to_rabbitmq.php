<?php
// mqtt_to_rabbitmq.php
// Bridge: subscribe MQTT -> publish to RabbitMQ fanout exchange

require __DIR__ . '/phpMQTT.php'; // Bluerhinos/phpMQTT

// MQTT config
$mqttHost   = 'localhost';
$mqttPort   = 1883;
$mqttUser   = 'siddhu';
$mqttPass   = 'siddhu652';
$clientId   = 'php-mqtt-fanout-bridge-' . uniqid();

// RabbitMQ config
$amqpHost   = 'localhost';
$amqpPort   = 5672;
$amqpUser   = 'guest';
$amqpPass   = 'guest';
$amqpVhost  = '/';
$exchangeName = 'fanout_exchange';
$exchangeType = 'fanout';

echo "[*] Starting MQTT -> RabbitMQ (fanout) bridge\n";

// 1) Connect to RabbitMQ
$connection = new AMQPConnection([
    'host'     => $amqpHost,
    'port'     => $amqpPort,
    'login'    => $amqpUser,
    'password' => $amqpPass,
    'vhost'    => $amqpVhost
]);

try {
    $connection->connect();
    echo "✅ RabbitMQ connected\n";
} catch (AMQPConnectionException $e) {
    die("❌ RabbitMQ connection failed: " . $e->getMessage() . "\n");
}

$channel = new AMQPChannel($connection);
$exchange = new AMQPExchange($channel);
$exchange->setName($exchangeName);
$exchange->setType($exchangeType);
$exchange->declareExchange();

echo "[+] Connected to RabbitMQ, exchange '{$exchangeName}' ready\n";

// 2) Connect to MQTT
$mqtt = new Bluerhinos\phpMQTT($mqttHost, $mqttPort, $clientId);
if (!$mqtt->connect(true, NULL, $mqttUser, $mqttPass)) {
    fwrite(STDERR, "❌ MQTT connect failed\n");
    $connection->disconnect();
    exit(1);
}
echo "[+] Connected to MQTT broker {$mqttHost}:{$mqttPort}\n";

// 3) Subscribe and register callback
$topics = [
    "sensor/#" => [
        "qos" => 0,
        "function" => function($topic, $msg) use ($exchange) {
            try {
                $exchange->publish(
                    $msg,
                    '',
                    AMQP_NOPARAM,
                    ['content_type' => 'text/plain', 'delivery_mode' => 2] // persistent
                );
                echo sprintf("[%s] Bridged MQTT->Fanout: len=%d topic=%s\n",
                    date('H:i:s'), strlen($msg), $topic
                );
            } catch (Exception $e) {
                fwrite(STDERR, "Publish error: " . $e->getMessage() . "\n");
            }
        }
    ]
];

// subscribe with proper structure
$mqtt->subscribe($topics, 0);

// 4) Keep processing messages
while ($mqtt->proc()) {
    // mqtt->proc() blocks internally and calls your callback
    // add sleep if you want to reduce CPU usage
}

// close only when loop ends
$mqtt->close();
$connection->disconnect();
echo "[*] Bridge stopped\n";

