<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Laravel\Dusk\Browser;
use Symfony\Component\Process\Process;
use Illuminate\Support\Str;

class ScraperController extends Controller
{
    protected $chromeProcess;

    public function analyzeUrl(Request $request)
    {
        $inputUrl = $request->input('url', "https://acmela.online/");

        // Force HTTPS
        $url = str_starts_with($inputUrl, 'http') ? $inputUrl : 'https://' . $inputUrl;
        $url = str_replace('http://', 'https://', $url);

        $results = ['url' => $url, 'timestamp' => now()->toDateTimeString()];

        // SSL Check
        try {
            $results['ssl_precise'] = Http::withOptions(['verify' => true])->get($url)->ok() ? 'Valid & Secure' : 'Insecure';
        } catch (\Exception $e) {
            $results['ssl_precise'] = 'Check Failed';
        }

        $this->startChromeDriver();

        $options = (new ChromeOptions)->addArguments([
            '--disable-gpu', '--headless', '--no-sandbox', '--ignore-certificate-errors', '--window-size=1920,1080'
        ]);

        $capabilities = DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            $driver = RemoteWebDriver::create('http://localhost:9515', $capabilities);
            $browser = new Browser($driver);

            // Visit & Speed
            $start = microtime(true);
            $browser->visit($url);
            $end = microtime(true);
            $results['loading_time_seconds'] = round($end - $start, 4);

            // Precise Size (Assets)
            $totalSize = $browser->script("
                return window.performance.getEntriesByType('resource')
                    .reduce((total, r) => total + (r.transferSize || 0), 0)
                    + (window.performance.getEntriesByType('navigation')[0].transferSize || 0);
            ")[0];
            $results['page_size_kb'] = round($totalSize / 1024, 2);

            // Full Height Screenshot
            $height = $browser->script("return Math.max(document.body.scrollHeight, document.documentElement.scrollHeight, document.body.offsetHeight);")[0];
            $browser->resize(375, $height);
            usleep(800000);

            $domain = parse_url($url, PHP_URL_HOST);
            $fileName = $domain . '_' . time() . '.png';
            $savePath = public_path("report/mobile");
            if (!file_exists($savePath)) mkdir($savePath, 0777, true);
            $driver->takeScreenshot($savePath . '/' . $fileName);

            $results['screenshot_url'] = asset("report/mobile/{$fileName}");
            $results['mobile_responsive'] = 'Yes'; // Default set for viewport check

            // Meta Tags
            $results['meta_tags'] = $browser->script("
                let getM = (q) => document.querySelector(q)?.content || 'N/A';
                let getH = (q) => document.querySelector(q)?.href || 'N/A';
                return {
                    'title': document.title || getM('meta[property=\"og:title\"]') || 'N/A',
                    'description': getM('meta[name=\"description\"]') !== 'N/A' ? getM('meta[name=\"description\"]') : getM('meta[property=\"og:description\"]'),
                    'keywords': getM('meta[name=\"keywords\"]'),
                    'social_thumb': getM('meta[property=\"og:image\"]') || 'N/A',
                    'og_title': getM('meta[property=\"og:title\"]'),
                    'favicon': getH('link[rel*=\"icon\"]')
                };
            ")[0];

            // Content Extraction
            $html = $browser->driver->getPageSource();
            $results['full_page_text'] = $browser->script("return document.body.innerText;")[0];

            preg_match_all('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,4}/i', $html, $emails);
            $results['emails'] = array_values(array_unique($emails[0]));

            preg_match_all('/(\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/', $html, $phones);
            $results['phones'] = array_values(array_unique($phones[0]));

            preg_match('/\d{1,5}\s[\w\s,]{10,50}\s[A-Z]{2}\s\d{5}/', $html, $addr);
            $results['address'] = $addr[0] ?? 'N/A';

            $results['analytics'] = [
                'google_analytics' => (bool)preg_match('/googletagmanager|ga\.js/', $html),
                'facebook_pixel' => (bool)str_contains($html, 'fbevents.js'),
            ];

            // Social links
            $social_links = [];
            $links = $browser->script("return Array.from(document.querySelectorAll('a[href]')).map(a => a.href);")[0];
            foreach ($links as $link) {
                foreach (['facebook', 'twitter', 'linkedin', 'instagram', 'youtube', 'x'] as $s) {
                    if (str_contains(strtolower($link), $s . '.com') && strlen(parse_url($link, PHP_URL_PATH)) > 1) {
                        $social_links[$s][] = $link;
                    }
                }
            }
            $results['social_links'] = array_map(fn($i) => array_values(array_unique($i)), $social_links);

            // CMS & Score
            $results['cms'] = str_contains($html, 'wp-content') ? 'WordPress' : 'Custom Stack';

            // SCORE CALCULATION
            $s = 0;
            if ($results['loading_time_seconds'] < 3) $s += 30;
            if ($results['ssl_precise'] === 'Valid & Secure') $s += 20;
            if ($results['meta_tags']['description'] !== 'N/A') $s += 25;
            if (!empty($results['social_links'])) $s += 25;
            $results['overall_score'] = $s . "/100";

            // Reasons for Eligibility
            $reasons = [];
            if ($results['loading_time_seconds'] > 3) $reasons[] = "Slow Load Speed ({$results['loading_time_seconds']}s)";
            if ($results['meta_tags']['description'] === 'N/A') $reasons[] = "Missing SEO Description";
            if ($results['ssl_precise'] !== 'Valid & Secure') $reasons[] = "Security (SSL) Issues";
            if (!$results['analytics']['google_analytics']) $reasons[] = "No Marketing Analytics";

            $results['eligible_for_improvement'] = count($reasons) > 0;
            $results['improvement_reasons'] = $reasons;

            $browser->quit();
        } finally {
            $this->stopChromeDriver();
        }

        return view('welcome', ['results' => $results]);
    }

    private function startChromeDriver() {
        $binary = base_path('vendor/laravel/dusk/bin/chromedriver-win.exe');
        if (!file_exists($binary)) $binary = base_path('vendor/laravel/dusk/bin/chromedriver-linux');
        $this->chromeProcess = new Process([$binary, '--port=9515']);
        $this->chromeProcess->start();
        usleep(800000);
    }

    private function stopChromeDriver() {
        if ($this->chromeProcess) $this->chromeProcess->stop();
    }
}
