<?php

namespace App\Console\Commands;

use App\Jobs\ConsumeMqttMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class MqttConsumeCommand extends Command
{
    protected $signature = 'mqtt:consume';

    protected $description = 'Consume messages from an MQTT topic';

    public function handle()
    {
        $this->info('Starting MQTT consumer...');

        $server   = 'mosquitto';
        $port     = 1883;
        $clientId = 'laravel-consumer';

        $mqtt = new MqttClient($server, $port, $clientId);

        $connectionSettings = (new ConnectionSettings)
            ->setKeepAliveInterval(60);

        $mqtt->connect($connectionSettings, true);

        $mqtt->subscribe('main/test', function (string $topic, string $message) {
            $this->info("Received message on topic [{$topic}]: {$message}");
        }, 0);

        while ($mqtt->isConnected()) {
            $mqtt->loop();
        }

        $mqtt->disconnect();
    }
}
