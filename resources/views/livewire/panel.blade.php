<?php

use App\Models\Device;
use Livewire\Volt\Component;

new class extends Component {
    public $count = 0;

mount(function (UserCounter $counter, $users) {
        $counter->store('userCount', count($users));

        // ...
    });

    public function increment() {
        $devices = Device::all();
    }
} ?>

<div>
    <h1>{{ $count }}</h1>
    <button wire:click="increment">+</button>
</div>
