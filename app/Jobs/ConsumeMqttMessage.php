<?php

namespace App\Jobs;

use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

class ConsumeMqttMessage
{
    use Queueable, Dispatchable;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $server   = 'mosquitto';
        $port     = 1883;
        $clientId = 'laravel-consumer';

        $mqtt = new MqttClient($server, $port, $clientId);

        $connectionSettings = (new ConnectionSettings)
            ->setKeepAliveInterval(60);

        $mqtt->connect($connectionSettings, true);

        $mqtt->subscribe('main/test', function (string $topic, string $message) {
            Log::info("Received message on topic [{$topic}]: {$message}");
        }, 0);

        while ($mqtt->isConnected()) {
            $mqtt->loop();
        }

        $mqtt->disconnect();
    }
}
