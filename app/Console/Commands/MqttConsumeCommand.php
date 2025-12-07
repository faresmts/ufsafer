<?php

namespace App\Console\Commands;

use App\Jobs\ConsumeMqttMessage;
use App\Models\Alert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Exceptions\ConfigurationInvalidException;
use PhpMqtt\Client\Exceptions\ConnectingToBrokerFailedException;
use PhpMqtt\Client\Exceptions\DataTransferException;
use PhpMqtt\Client\Exceptions\InvalidMessageException;
use PhpMqtt\Client\Exceptions\MqttClientException;
use PhpMqtt\Client\Exceptions\ProtocolNotSupportedException;
use PhpMqtt\Client\Exceptions\ProtocolViolationException;
use PhpMqtt\Client\Exceptions\RepositoryException;
use PhpMqtt\Client\MqttClient;

class MqttConsumeCommand extends Command
{
    protected $signature = 'mqtt:consume';

    protected $description = 'Consume messages from an MQTT topic';

    /**
     * @throws ConnectingToBrokerFailedException
     * @throws MqttClientException
     * @throws RepositoryException
     * @throws ConfigurationInvalidException
     * @throws ProtocolViolationException
     * @throws InvalidMessageException
     * @throws ProtocolNotSupportedException
     * @throws DataTransferException
     */
    public function handle()
    {
        $server = config('services.mqtt.server');
        $port = config('services.mqtt.port');
        $clientId = config('services.mqtt.consumer_client_id');

        $mqtt = new MqttClient($server, $port, $clientId);
        $connectionSettings = (new ConnectionSettings)->setKeepAliveInterval(60);

        $mqtt->connect($connectionSettings, true);
        $topic = config('services.mqtt.topic');
        $mqtt->subscribe($topic, function (string $topic, string $message) {
            $message = json_decode($message, true, 512, JSON_THROW_ON_ERROR);
            Alert::query()->create(['device_id' => $message['device_id']]);

            $this->info("Received message on topic [{$topic}]: {$message}");
        }, 0);

        while ($mqtt->isConnected()) {
            $mqtt->loop();
        }

        $mqtt->disconnect();
    }
}
