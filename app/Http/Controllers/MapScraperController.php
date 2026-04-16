<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Lead;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Support\Facades\Log;

class MapScraperController extends Controller
{
    public function index() {
        return view('scraper.index');
    }

    public function startScraping(Request $request)
    {
        if (session_id()) session_write_close();
        set_time_limit(0);

        $query = $request->q ?? 'Law firms in Dubai';
        $processedLinks = $request->processed ?? [];
        $microBatchLimit = 12; // প্রতি রিকোয়েস্টে ১২টি করে লিড প্রসেস করবে

        $options = (new ChromeOptions)->addArguments([
            '--headless=new',
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--window-size=1920,1080',
            '--lang=en-US',
            '--user-agent=Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ]);

        $capabilities = DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            $driver = RemoteWebDriver::create('http://localhost:9515', $capabilities);
            $url = "https://www.google.com/maps/search/" . urlencode($query) . "?hl=en&gl=us";
            $driver->get($url);

            sleep(5);

            // স্মার্ট স্ক্রলিং: ইতিমধ্যে কতগুলো প্রসেস হয়েছে তার ওপর ভিত্তি করে স্ক্রল বাড়ানো
            $scrollCount = count($processedLinks) > 20 ? 6 : 3;
            for ($i = 0; $i < $scrollCount; $i++) {
                $driver->executeScript("document.querySelector('div[role=\"feed\"]')?.scrollBy(0, 3000);");
                usleep(700000);
            }

            $elements = $driver->findElements(WebDriverBy::cssSelector('div.Nv2PK'));
            $batchResults = [];

            foreach ($elements as $el) {
                if (count($batchResults) >= $microBatchLimit) break;

                try {
                    $linkEl = $el->findElement(WebDriverBy::cssSelector('a.hfpxzc'));
                    $link = $linkEl->getAttribute('href');

                    if (!in_array($link, $processedLinks) && !Lead::where('maps_link', $link)->exists()) {
                        $data = $driver->executeScript("
                            let card = arguments[0];
                            let name = card.querySelector('.qBF1Pd')?.innerText || card.querySelector('a.hfpxzc').getAttribute('aria-label');
                            let rating = card.querySelector('.MW4etd')?.innerText || '0.0';
                            let reviews = card.querySelector('.UY7F9')?.innerText.replace(/[^0-9]/g, '') || '0';
                            let phone = card.querySelector('.UsdlK')?.innerText || '';
                            let website = card.querySelector('a.lcr4fd')?.href || card.querySelector('a[data-value=\"Website\"]')?.href || null;

                            let infoDivs = card.querySelectorAll('.W4Efsd');
                            let category = infoDivs[1]?.innerText.split('·')[0].trim() || 'N/A';
                            let address = infoDivs[2]?.innerText.split('·')[0].trim() || infoDivs[1]?.innerText.split('·')[1]?.trim() || 'N/A';

                            return { name, rating, reviews, phone, website, category, address };
                        ", [$el]);

                        $cleanPhone = preg_replace('/[^0-9]/', '', $data['phone']);

                        // গ্লোবাল কান্ট্রি ডিটেকশন
                        $country = "Worldwide";
                        if (preg_match('/in\\s+(.+)$/i', $query, $matches)) {
                            $country = ucwords(trim($matches[1]));
                        }

                        Lead::updateOrCreate(
                            ['maps_link' => $link],
                            [
                                'business_name' => $data['name'],
                                'search_query'  => $query,
                                'website'       => $data['website'],
                                'phone'         => $cleanPhone,
                                'address'       => $data['address'],
                                'country'       => $country,
                                'rating'        => (float)$data['rating'],
                                'review_count'  => (int)$data['reviews'],
                                'category'      => $data['category'],
                                'has_website'   => !empty($data['website']),
                                'status'        => 'new'
                            ]
                        );

                        $batchResults[] = $data;
                        $processedLinks[] = $link;
                    }
                } catch (\Exception $e) { continue; }
            }

            $driver->quit();

            // যদি নতুন কোনো রেজাল্ট না পাওয়া যায়, তবে 'done' স্ট্যাটাস পাঠানো
            if (count($batchResults) === 0) {
                return response()->json([
                    'status' => 'done',
                    'count' => 0,
                    'processed' => $processedLinks
                ]);
            }

            return response()->json([
                'status' => 'success',
                'count' => count($batchResults),
                'processed' => $processedLinks,
                'results' => $batchResults
            ]);

        } catch (\Exception $e) {
            if (isset($driver)) $driver->quit();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
