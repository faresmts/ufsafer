<?php

namespace App\Console\Commands;

use App\Jobs\PublishMqttMessage;
use Illuminate\Console\Command;

class DispatchMqttMessage extends Command
{
    protected $signature = 'mqtt:dispatch';

    protected $description = 'Dispatch mqtt message - [TESTING]';

    public function handle(): void
    {
       $job = new PublishMqttMessage();
       $job->handle();
    }
}
