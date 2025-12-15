<?php

use App\Models\Device;
use Livewire\Volt\Component;

new class extends Component {
    // Armazena todos os dispositivos
    public $devices = [];

    // Estado visual de pânico [id => true]
    public $panicStates = [];

    // Para o Modal
    public $selectedDevice = null;

    public function mount()
    {
        $this->loadDevices();
    }

    // Chamado a cada 2 segundos pelo wire:poll
    public function loadDevices()
    {
        // 1. Guarda o estado anterior para saber se algo mudou (para tocar som)
        $previousPanics = $this->panicStates;

        // 2. Carrega dados frescos do banco
        $allDevices = Device::with('activeAlert')->orderBy('created_at', 'desc')->get();
        $this->devices = $allDevices;

        // 3. Recalcula quem está em pânico
        $currentPanics = [];
        foreach($allDevices as $device) {
            if ($device->activeAlert) {
                $currentPanics[$device->id] = true;
            }
        }

        $this->panicStates = $currentPanics;

        // 4. Verifica se surgiu um NOVO pânico que não existia antes
        // (Isso evita que a sirene toque repetidamente se você já estiver vendo a tela vermelha)
        $newPanicDetected = false;
        foreach ($currentPanics as $id => $status) {
            if (!isset($previousPanics[$id])) {
                $newPanicDetected = true;
                break;
            }
        }

        if ($newPanicDetected) {
            $this->dispatch('play-siren');
        }
    }

    // --- AÇÕES DO USUÁRIO ---

    public function openResolveModal($deviceId)
    {
        if (isset($this->panicStates[$deviceId])) {
            $this->selectedDevice = Device::find($deviceId);
            $this->modal('resolve-modal')->show();
        }
    }

    public function confirmResolution()
    {
        if (!$this->selectedDevice) return;

        $alert = $this->selectedDevice->activeAlert;

        $alert->resolved_at = now();
        $alert->save();
        $alert->refresh();

        $this->loadDevices();

        $this->modal('resolve-modal')->close();
    }
}; ?>

    <!-- Adicionado wire:poll.2s para atualizar a cada 2 segundos -->
<div class="p-6" wire:poll.2s="loadDevices">
    <!-- Título e Status -->
    <div class="flex justify-between items-center mb-6">
        <flux:heading size="xl">Dispositivos Monitorados</flux:heading>

        <!-- Indicador de Status (Pooling) -->
        <div class="flex items-center gap-2 text-xs text-zinc-500">
            <span class="relative flex h-3 w-3">
              <span class="animate-pulse absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
              <span class="relative inline-flex rounded-full h-3 w-3 bg-blue-500"></span>
            </span>
            Atualização em Tempo Real (Polling)
        </div>
    </div>

    <!-- Grid de Dispositivos -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach($devices as $device)
            @php
                $isPanic = isset($panicStates[$device->id]);
            @endphp

            <div
                wire:key="dev-{{ $device->id }}"
                wire:click="openResolveModal({{ $device->id }})"
                @class([
                    'transition-all duration-300 cursor-pointer space-y-2 border rounded-lg p-6 relative overflow-hidden group',
                    // ESTADO VERDE (Normal)
                    'bg-emerald-800 hover:bg-emerald-700 border-emerald-900' => !$isPanic,
                    // ESTADO VERMELHO (Pânico)
                    'bg-red-600 border-red-500 animate-pulse ring-4 ring-red-500/30' => $isPanic
                ])
            >
                <div class="flex items-center justify-between relative z-10">
                    <flux:heading level="3" class="text-white font-bold tracking-tight">
                        {{ $device->name ?? 'Dispositivo ' . $device->id }}
                    </flux:heading>

                    <!-- Ícone Dinâmico -->
                    @if($isPanic)
                        <flux:icon.exclamation-triangle variant="solid" class="text-white size-6 animate-bounce" />
                    @else
                        <flux:icon.check-circle class="text-emerald-200/50 group-hover:text-white size-6" />
                    @endif
                </div>

                <flux:subheading class="text-white/70">
                    ID: {{ $device->identifier ?? $device->id }}
                    @if($isPanic)
                        <span class="block mt-2 font-bold text-white bg-red-800/50 px-2 py-1 rounded text-xs w-fit">
                            EMERGÊNCIA ATIVA
                        </span>
                    @endif
                </flux:subheading>

                @if($isPanic)
                    <div class="absolute inset-0 bg-red-500/20 z-0"></div>
                @endif
            </div>
        @endforeach
    </div>

    @if($devices->isEmpty())
        <div class="text-center py-12">
            <flux:heading>Nenhum dispositivo encontrado</flux:heading>
            <flux:subheading>O sistema está aguardando conexões.</flux:subheading>
        </div>
    @endif

    <!-- MODAL DE CONFIRMAÇÃO -->
    <flux:modal name="resolve-modal" class="md:w-96">
        <div class="space-y-6">
            <div>
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-100 dark:bg-red-900">
                    <flux:icon.exclamation-triangle class="h-6 w-6 text-red-600 dark:text-red-100" />
                </div>
                <div class="mt-3 text-center sm:mt-5">
                    <flux:heading size="lg">Atender Chamado?</flux:heading>
                    <div class="mt-2">
                        <p class="text-sm text-zinc-500">
                            Você confirma que a segurança foi enviada para o local:
                            <br>
                            <span class="font-bold text-zinc-900 dark:text-white">
                                {{ $selectedDevice?->name }}
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex gap-2">
                <flux:button class="w-full" x-on:click="$flux.modal('resolve-modal').close()">
                    Cancelar
                </flux:button>

                <flux:button variant="danger" class="w-full" wire:click="confirmResolution">
                    Confirmar e Normalizar
                </flux:button>
            </div>
        </div>
    </flux:modal>

    <script>
        document.addEventListener('livewire:init', () => {
            const sirenAudio = new Audio('/alert.mp3');

            Livewire.on('play-siren', () => {
                console.log('🚨 SIRENE TOCANDO (Polling Detectou Pânico) 🚨');
                sirenAudio.play().catch(e => console.log('Áudio bloqueado'));
            });

            Livewire.on('stop-siren', () => {
                console.log('🔇 SIRENE PARADA 🔇');
                sirenAudio.pause();
            });
        });
    </script>
</div>
