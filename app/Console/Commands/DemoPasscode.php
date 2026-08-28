<?php

namespace App\Console\Commands;

use App\Services\DemoPasscodeService;
use Illuminate\Console\Command;

class DemoPasscode extends Command
{
    protected $signature = 'demo:code';

    protected $description = 'Show the current time-based client demo passcode';

    public function handle(DemoPasscodeService $passcodes): int
    {
        $this->newLine();
        $this->components->info('Current demo passcode: '.$passcodes->currentCode());
        $this->line('Code rotates at: '.now()->setTimestamp($passcodes->expiresAt())->toDateTimeString().' '.config('app.timezone'));
        $this->line('Client entry: '.url('/demo'));
        $this->newLine();

        return self::SUCCESS;
    }
}
