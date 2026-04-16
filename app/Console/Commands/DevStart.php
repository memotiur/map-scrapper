<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DevStart extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dev:start';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting ChromeDriver on port 9515...');

        // ChromeDriver-er path variable-e rakha valo
        $chromeDriverPath = base_path('vendor/laravel/dusk/bin/chromedriver-win.exe');

        // Background-e run korar command
        pclose(popen("start /B $chromeDriverPath --port=9515", "r"));

        $this->info('Starting Laravel Server...');

        // Laravel server shuru kora
        passthru("php artisan serve");
    }
}
