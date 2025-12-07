<?php

namespace App\Jobs;

use App\Models\Device;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use PhpMqtt\Client\Exceptions\ConfigurationInvalidException;
use PhpMqtt\Client\Exceptions\ConnectingToBrokerFailedException;
use PhpMqtt\Client\Exceptions\DataTransferException;
use PhpMqtt\Client\Exceptions\ProtocolNotSupportedException;
use PhpMqtt\Client\Exceptions\RepositoryException;
use PhpMqtt\Client\MqttClient;

class PublishMqttMessage
{
    use Queueable, Dispatchable;

    public function __construct() {}

    /**
     * @throws ConnectingToBrokerFailedException
     * @throws ConfigurationInvalidException
     * @throws RepositoryException
     * @throws ProtocolNotSupportedException
     * @throws DataTransferException
     * @throws \JsonException
     */
    public function handle(): void
    {
        $server = config('services.mqtt.server');
        $port = config('services.mqtt.port');
        $clientId = config('services.mqtt.publisher_client_id');

        $message = [
            'device_id' => Device::query()->first()?->getKey(),
        ];

        $mqtt = new MqttClient($server, $port, $clientId);
        $mqtt->connect();
        $mqtt->publish(
            topic: config('services.mqtt.topic'),
            message: json_encode($message, JSON_THROW_ON_ERROR),
        );
        $mqtt->disconnect();
    }
}
