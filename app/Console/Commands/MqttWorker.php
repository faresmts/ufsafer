<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use App\Models\Alert;
use App\Events\EmergencyTriggered;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class MqttWorker extends Command
{
    protected $signature = 'system:mqtt-listen';

    protected $description = 'Continuously listens to MQTT messages for security alerts';

    public function handle(): void
    {
        $this->info("📡 Iniciando Worker MQTT de Segurança...");
        $this->info("   - Conectando ao Broker...");

        try {
            $server = config('services.mqtt.server');
            $port = config('services.mqtt.port');
            $clientId = config('services.mqtt.consumer_client_id');

            $mqtt = new MqttClient($server, $port, $clientId);
            $connectionSettings = (new ConnectionSettings)->setKeepAliveInterval(60);
            $mqtt->connect($connectionSettings, true);

            $mqtt->subscribe('univ/#', function (string $topic, string $message) {

                // Log visual no terminal
                $this->line("[" . now()->format('H:i:s') . "] Mensagem em: <comment>$topic</comment>");

                $payload = json_decode($message, true);

                if (!$payload || !isset($payload['id'])) {
                    Log::warning("Payload MQTT inválido recebido: $message");
                    return;
                }

                $deviceId = $payload['id'];

                $activeAlert = Alert::where('device_id', $deviceId)
                    ->whereNull('resolved_at')
                    ->first();

                if (!$activeAlert) {
                    Alert::query()->create([
                        'device_id' => $deviceId,
                    ]);

                    $this->error("🚨 ALERTA CRÍTICO: Dispositivo ID {$deviceId} acionou o alarme!");

                    EmergencyTriggered::dispatch($deviceId);
                } else {
                    $this->warn("⚠️ Alerta duplicado ignorado para o dispositivo {$deviceId}");
                }
            });

            $this->info("✅ Conectado e escutando...");

            $mqtt->loop();

        } catch (\Exception $e) {
            $this->error("❌ Erro fatal na conexão MQTT: " . $e->getMessage());
        }
    }
}
