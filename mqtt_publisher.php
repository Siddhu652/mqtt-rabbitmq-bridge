<?php
require __DIR__ . '/phpMQTT.php'; // Bluerhinos/phpMQTT

$server   = 'localhost';
$port     = 1883;
$username = 'siddhu';
$password = 'siddhu652';
$client_id = 'php-hardware-simulator-' . uniqid();

$mqtt = new Bluerhinos\phpMQTT($server, $port, $client_id);

if (!$mqtt->connect(true, NULL, $username, $password)) {
    exit("❌ Could not connect to MQTT broker\n");
}

echo "[*] Publishing 100 fake hardware messages...\n";

for ($i = 1; $i <= 100; $i++) {
    // Example fake sensor data (replace with your own hardware values)
    $data = [
        "device_id" => "HW-" . rand(1000, 9999),
        "temperature" => rand(20, 40),
        "humidity" => rand(30, 80),
        "timestamp" => date("Y-m-d H:i:s")
    ];

    $msg = json_encode($data);

    // Publish to sensor topic (fanout bridge listens to sensor/#)
    $mqtt->publish("sensor/temp", $msg, 0);

    echo "✅ Published message #$i: $msg\n";

    usleep(200000); // 0.2 sec delay to mimic hardware speed
}

$mqtt->close();
echo "[*] Finished publishing\n";
