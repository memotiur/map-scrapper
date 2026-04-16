<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverDimension;
use Illuminate\Support\Facades\File;

class WebsitePerformancesController extends Controller
{
    public function reportInput() {
        return view('website.report_input');
    }

    public function processReport(Request $request) {
        $request->validate(['website' => 'required|url']);
        $url = $request->website;

        $host = '127.0.0.1';
        $port = 9515;

        $options = new ChromeOptions();
        $options->addArguments([
            '--headless',
            '--disable-gpu',
            '--no-sandbox',
            '--window-size=1280,1080',
            '--user-agent=Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ]);

        $capabilities = DesiredCapabilities::chrome();
        $capabilities->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            $driver = RemoteWebDriver::create("http://$host:$port", $capabilities);
            $driver->get($url);
            sleep(6);

            // ১. ক্লিন ফাইলনেম (domain_name.png)
            $cleanName = $this->getCleanFileName($url);
            $siteScreenshotPath = 'reports/' . $cleanName . '.png';

            if (!File::exists(public_path('reports'))) File::makeDirectory(public_path('reports'), 0755, true);

            // ফুল পেজ হাইট সেট করা
            $height = $driver->executeScript("return Math.max(document.body.scrollHeight, document.documentElement.scrollHeight);");
            $driver->manage()->window()->setSize(new WebDriverDimension(375, $height));

            $driver->takeScreenshot(public_path($siteScreenshotPath));

            $source = $driver->getPageSource();
            $title = $driver->getTitle() ?? 'Untitled Project';

            // ২. রিয়েল ক্যালকুলেশন
            $metrics = $driver->executeScript("
                let t = window.performance.timing;
                let resources = window.performance.getEntriesByType('resource');
                let totalSize = resources.reduce((acc, r) => acc + (r.transferSize || 0), 0);
                let loadTime = ((t.loadEventEnd - t.navigationStart) / 1000).toFixed(2);
                let score = 100;
                if (loadTime > 3) score -= 30;
                if (totalSize > 3000000) score -= 20;
                return {
                    load_time: loadTime,
                    page_size: (totalSize / (1024 * 1024)).toFixed(2),
                    requests: resources.length,
                    score: Math.max(score, 10)
                };
            ");

            // ৩. রিপোর্ট ডাটা (সব কি-ওয়ার্ড এখানে নিশ্চিত করা হয়েছে)
            $reportData = [
                'website' => $url,
                'site_title' => $title,
                'screenshot' => asset($siteScreenshotPath),
                'audit_date' => now()->format('M d, Y | h:i A'),
                'performance_score' => $metrics['score'],
                'mobile_score' => max($metrics['score'] - 15, 5),
                'desktop_score' => $metrics['score'],
                'load_speed' => $metrics['load_time'] . 's',
                'page_size' => $metrics['page_size'] . ' MB',
                'http_requests' => $metrics['requests'],
                'cms' => $this->detectCMS($source),
                'ssl' => $this->checkRealSSL($url),
                'seo' => (object)[
                    'rank' => '#107+',
                    'h1' => (strpos($source, '<h1') !== false) ? 'Found' : 'Missing',
                    'robots' => $this->checkFile($url, 'robots.txt'),
                    'meta' => $this->getMeta($driver, 'description'),
                ],
                'marketing' => (object)[
                    'ga' => (bool)preg_match('/(gtag|google-analytics|gtm\.js)/i', $source),
                    'pixel' => (bool)preg_match('/(fbevents\.js|fbq)/i', $source),
                    'has_contact' => (strpos($source, 'tel:') !== false || strpos($source, 'mailto:') !== false),
                ]
            ];

            $driver->quit();
            return view('website.report_view', ['report' => (object)$reportData]);

        } catch (\Exception $e) {
            if (isset($driver)) $driver->quit();
            return back()->withErrors(['error' => 'Audit Error: ' . $e->getMessage()]);
        }
    }

    private function getCleanFileName($url) {
        $host = parse_url($url, PHP_URL_HOST) ?? 'site';
        return preg_replace('/[^A-Za-z0-9\-]/', '_', str_replace('www.', '', $host));
    }

    private function detectCMS($source) {
        if (strpos($source, 'wp-content') !== false) return 'WordPress';
        if (strpos($source, 'shopify.com') !== false) return 'Shopify';
        return 'Legacy / Custom Tech';
    }

    private function getMeta($driver, $name) {
        try {
            return $driver->findElement(\Facebook\WebDriver\WebDriverBy::cssSelector("meta[name='$name']"))->getAttribute('content');
        } catch (\Exception $e) { return 'No description found.'; }
    }

    private function checkRealSSL($url) {
        $host = parse_url($url, PHP_URL_HOST);
        $context = stream_context_create(["ssl" => ["capture_peer_cert" => true]]);
        $socket = @stream_socket_client("ssl://$host:443", $e, $s, 5, STREAM_CLIENT_CONNECT, $context);
        return $socket ? (object)['status' => 'Active', 'issuer' => openssl_x509_parse(stream_context_get_params($socket)["options"]["ssl"]["peer_certificate"])['issuer']['O'] ?? 'Verified'] : (object)['status' => 'Insecure', 'issuer' => 'None'];
    }

    private function checkFile($url, $file) {
        $ch = curl_init(rtrim($url, '/') . '/' . $file);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($code == 200) ? 'Optimized' : 'Missing';
    }
}
