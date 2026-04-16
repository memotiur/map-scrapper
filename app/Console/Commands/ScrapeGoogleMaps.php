<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\DesiredCapabilities;

class ScrapeGoogleMaps extends Command
{
    // Ekhane kono Trait (SupportsChrome) use kora hobe na error avoid korar jonno
    protected $signature = 'map:scrape {search}';
    protected $description = 'Scrape Google Maps Data using raw WebDriver';

    public function handle()
    {
        $query = $this->argument('search');
        $this->info("Searching for: $query");

        // 1. Chrome Setup (Raw WebDriver configuration)
        $options = (new ChromeOptions)->addArguments([
            '--disable-gpu',
            '--headless=new',
            '--window-size=1920,1080',
            '--no-sandbox',
            '--disable-dev-shm-usage',
        ]);

        $capabilities = DesiredCapabilities::chrome();
        $capabilities->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            // 2. Connect directly to ChromeDriver (Port 9515)
            // Note: Manual Dusk context charai eita connect hobe
            $driver = RemoteWebDriver::create('http://localhost:9515', $capabilities);

            $this->info("Opening Google Maps...");
            $url = "https://www.google.com/maps/search/" . urlencode($query);
            $driver->get($url);

            // Wait for data to load
            $this->info("Waiting for results to load...");
            sleep(6);

            // 3. Extract Business Data using JavaScript
            $results = $driver->executeScript("
                let items = document.querySelectorAll('div[role=\"article\"]');
                let data = [];
                items.forEach(item => {
                    let title = item.querySelector('.qBF1Pd')?.innerText;
                    let link = item.querySelector('a')?.href;
                    if(title) {
                        data.push({
                            'Business Name': title,
                            'Link': link || 'N/A'
                        });
                    }
                });
                return data;
            ");

            if (empty($results)) {
                $this->warn("No results found. Google might be blocking or selectors changed.");
                // Screenshot nite paren jodi check korte chan ki hoche
                // $driver->takeScreenshot(storage_path('map_error.png'));
            } else {
                $this->table(['Business Name', 'Link'], $results);
                $this->info(count($results) . " leads found.");
            }

            $driver->quit();

        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
            $this->info("Make sure 'php artisan dusk:chrome-driver' is running in another terminal.");
        }
    }
}
