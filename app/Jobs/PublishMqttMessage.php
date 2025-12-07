<?php

namespace App\Jobs;

use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use PhpMqtt\Client\MqttClient;

class PublishMqttMessage
{
    use Queueable, Dispatchable;

    public function __construct() {}

    public function handle(): void
    {
        $server   = 'mosquitto';
        $port     = 1883;
        $clientId = 'laravel-publisher';

        $mqtt = new MqttClient($server, $port, $clientId);
        $mqtt->connect();

        $mqtt->publish('main/test', json_encode(['message' => 'hello world']), 0);

        $mqtt->disconnect();
    }
}
