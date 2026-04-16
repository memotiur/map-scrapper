<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Dusk\Browser;
use Illuminate\Support\Collection;
use Laravel\Dusk\Chrome\ChromeProcess;

class DataTestController extends Controller
{

    public function test()
    {

       return Lead::with('performance')->orderBy('id', 'desc')->get();

    }
    public function scrape(Request $request)
    {
        if (session_id()) session_write_close();
        set_time_limit(0);

        $query = $request->q ?? 'Law firms in UK';
        $limit = (int) $request->get('limit', 100); // লিমিট ১০০ করে দিলাম

        $options = (new ChromeOptions)->addArguments([
            '--headless=new',
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--blink-settings=imagesEnabled=false',
            '--window-size=1920,1080',
            '--disable-blink-features=AutomationControlled',
            '--user-agent=Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ]);

        $capabilities = DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            $driver = RemoteWebDriver::create('http://localhost:9515', $capabilities);
            // hl=en এবং gl=us নিশ্চিত করে ডাটা ফরম্যাট ঠিক রাখা
            $driver->get("https://www.google.com/maps/search/" . urlencode($query) . "?hl=en&gl=us");

            sleep(6); // প্রাথমিক লোড টাইম একটু বাড়াতে হবে

            $finalData = $driver->executeAsyncScript("
            let resolve = arguments[arguments.length - 1];
            let items = new Map();
            let limit = " . $limit . ";
            let feed = document.querySelector('div[role=\"feed\"]');

            if (!feed) {
                resolve([]);
                return;
            }

            async function scrollAndCollect() {
                let lastMapSize = 0;
                let idleRetries = 0;

                while (items.size < limit) {
                    let elements = document.querySelectorAll('div[role=\"article\"]');

                    elements.forEach((el) => {
                        if (items.size >= limit) return;

                        let name = el.getAttribute('aria-label');
                        if (name && !items.has(name)) {
                            let ratingInfo = el.querySelector('span.ZkP5Je')?.getAttribute('aria-label') || '';
                            let ratingMatch = ratingInfo.match(/[0-9.]+/);
                            let rating = ratingMatch ? ratingMatch[0] : '0';

                            // রিভিউ কাউন্ট ফিক্স (UY7F9 ক্লাস থেকে)
                            let reviewText = el.querySelector('span.UY7F9')?.innerText || '';
                            let reviews = reviewText.replace(/[^0-9]/g, '') || '0';

                            let infoLines = el.querySelectorAll('.W4Efsd');
                            let category = 'N/A';
                            let address = 'N/A';

                            if (infoLines.length > 1) {
                                let textParts = infoLines[1].innerText.split('·');
                                category = textParts[0] ? textParts[0].trim() : 'N/A';
                                address = textParts[1] ? textParts[1].trim() : 'N/A';
                            }

                            let cleanAddress = address.replace(/[\\n]/g, ' ').replace('Open', '').replace('Closed', '').replace('', '').trim();

                            items.set(name, {
                                business_name: name,
                                website: el.querySelector('a[aria-label*=\"website\"]')?.href || 'N/A',
                                phone: el.querySelector('span.UsdlK')?.innerText || 'N/A',
                                address: cleanAddress,
                                rating: parseFloat(rating),
                                review_count: parseInt(reviews),
                                category: category
                            });
                        }
                    });

                    // চেক: ম্যাপের সাইজ বাড়ছে কি না
                    if (items.size === lastMapSize) {
                        idleRetries++;
                        // যদি স্ক্রল করেও নতুন ডাটা না আসে (End of list)
                        if (idleRetries > 12) break;
                    } else {
                        lastMapSize = items.size;
                        idleRetries = 0;
                    }

                    // স্ক্রল লজিক: ১০০ ডাটার জন্য বড় জাম্প দরকার
                    feed.scrollBy(0, 3000);
                    // ডাটা রেন্ডার হওয়ার জন্য পর্যাপ্ত সময় (২.৫ সেকেন্ড)
                    await new Promise(r => setTimeout(r, 2500));
                }
                resolve(Array.from(items.values()));
            }

            scrollAndCollect();
        ");

            $driver->quit();
            return response()->json($finalData);

        } catch (\Exception $e) {
            if (isset($driver)) $driver->quit();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }





    public function starstScraping(Request $request)
    {
        $query = $request->q ?? 'Law firms in UK';

        // Chrome Driver Options Configuration
        $options = (new ChromeOptions)->addArguments([
            '--headless=new',
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--window-size=1920,1080',
            '--disable-blink-features=AutomationControlled',
            '--user-agent=Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ]);

        $capabilities = DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            $driver = RemoteWebDriver::create('http://localhost:9515', $capabilities);
            // Force English language for consistent extraction
            $driver->get("https://www.google.com/maps/search/" . urlencode($query) . "?hl=en");

            sleep(6);

            // Scroll loop to populate the lead list
            for ($i = 0; $i < 3; $i++) {
                $driver->executeScript("document.querySelector('div[role=\"feed\"]')?.scrollBy(0, 2000);");
                sleep(2);
            }

            // Extract all lead URLs from the sidebar
            $leadLinks = $driver->executeScript("
            return Array.from(document.querySelectorAll('a.hfpxzc')).map(a => a.href);
        ");

            $finalResults = [];

            // Deep extraction: Visiting each lead profile
            foreach (array_slice($leadLinks, 0, 10) as $link) {
                $driver->get($link);
                sleep(4);

                $data = $driver->executeScript("
                // Category extraction with multiple fallbacks
                let categoryElement = document.querySelector('button[jsaction*=\"pane.rating.category\"]')
                                    || document.querySelector('.DkEaL')
                                    || document.querySelector('.fontBodyMedium.primary-text');

                let category = categoryElement ? categoryElement.innerText.split('·')[0].trim() : 'N/A';

                return {
                    name: document.querySelector('h1.DUwDvf')?.innerText || 'N/A',
                    link: window.location.href,
                    category: category,
                    rating: document.querySelector('div.F7nice span[aria-hidden=\"true\"]')?.innerText || '0.0',
                    reviews: document.querySelector('span[aria-label*=\"reviews\"]')?.innerText.replace(/[^0-9]/g, '') || '0',
                    address: document.querySelector('button[data-item-id=\"address\"]')?.innerText || null,
                    website: document.querySelector('a[data-item-id=\"authority\"]')?.href || null,
                    phone: document.querySelector('button[data-item-id*=\"phone:tel:\"]')?.innerText || null,
                    hours: document.querySelector('div[data-item-id=\"oh\"]')?.innerText || null
                };
            ");

                if ($data['name'] !== 'N/A') {
                    $finalResults[] = $data;

                    // Data sanitization and database sync
                    $cleanPhone = $data['phone'] ? preg_replace('/[^0-9+]/', '', $data['phone']) : 'N/A';

                    Lead::updateOrCreate(
                        ['maps_link' => $data['link']],
                        [
                            'business_name' => $data['name'],
                            'search_query'  => $query,
                            'website'       => $data['website'],
                            'phone'         => $cleanPhone,
                            'address'       => $data['address'],
                            'rating'        => (float)$data['rating'],
                            'review_count'  => (int)$data['reviews'],
                            'category'      => $data['category'], // Now extracted correctly
                            'working_hours' => $data['hours'],
                            'has_website'   => !empty($data['website']),
                            'status'        => 'new'
                        ]
                    );
                }
            }

            $driver->quit();
            return response()->json(['status' => 'success', 'count' => count($finalResults)]);

        } catch (\Exception $e) {
            if (isset($driver)) $driver->quit();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }


    //FOR 500 data
    public function scrapDtaa(Request $request)
    {
        // ১. টাইম লিমিট বাড়িয়ে দেওয়া (৫০০ ডেটার জন্য অনেক সময় লাগবে)
        set_time_limit(1800); // ৩০ মিনিট পর্যন্ত স্ক্রিপ্টটি চলতে পারবে

        $query = $request->q ?? 'Law firms in UK';
        $options = (new ChromeOptions)->addArguments([
            '--headless=new',
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--window-size=1920,1080',
            '--blink-settings=imagesEnabled=false',
            '--disable-blink-features=AutomationControlled'
        ]);

        $capabilities = DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            $driver = RemoteWebDriver::create('http://localhost:9515', $capabilities);
            $driver->get("https://www.google.com/maps/search/" . urlencode($query) . "?hl=en");
            sleep(6);

            // ২. ইনফিনিট স্ক্রল লুপ (৫০০ ডেটার জন্য প্রায় ৪০-৫০ বার স্ক্রল লাগবে)
            for ($i = 0; $i < 5; $i++) {
                $driver->executeScript("document.querySelector('div[role=\"feed\"]')?.scrollBy(0, 5000);");
                usleep(1000000); // ১ সেকেন্ড বিরতি

                // মাঝেমধ্যে চেক করা ৫০০টি লোড হয়েছে কি না (অপশনাল কিন্তু সেফ)
                if ($i % 10 == 0) {
                    $count = count($driver->findElements(\Facebook\WebDriver\WebDriverBy::cssSelector('a.hfpxzc')));
                    if ($count >= 500) break;
                }
            }

            $elements = $driver->findElements(\Facebook\WebDriver\WebDriverBy::cssSelector('a.hfpxzc'));

            // ৩. টার্গেট ৫০০ লিড
            $targetLeads = array_slice($elements, 0, 10);
            $finalCount = 0;

            foreach ($targetLeads as $index => $element) {
                try {
                    // মেমোরি রিলিজ করার জন্য মাঝেমধ্যে ডাটাবেজ ট্রানজ্যাকশন সেভ করা
                    $driver->executeScript("arguments[0].scrollIntoView({behavior: 'auto', block: 'center'});", [$element]);
                    usleep(800000);

                    $driver->getMouse()->click($element->getCoordinates());
                    usleep(1500000);

                    $data = $driver->executeScript("
                    let name = document.querySelector('h1.DUwDvf')?.innerText;
                    if (!name) return null;

                    return {
                        name: name,
                        category: document.querySelector('button[jsaction*=\"pane.rating.category\"]')?.innerText.split('·')[0].trim() || 'N/A',
                        rating: document.querySelector('div.F7nice span[aria-hidden=\"true\"]')?.innerText || '0.0',
                        reviews: (function(){
                            let el = document.querySelector('button[jsaction=\"pane.rating.moreReviews\"]') || document.querySelector('span[aria-label*=\"reviews\"]');
                            let match = (el?.getAttribute('aria-label') || el?.innerText || '0').match(/\\d+/g);
                            return match ? match.join('') : '0';
                        })(),
                        website: document.querySelector('a[data-item-id=\"authority\"]')?.href || null,
                        phone: document.querySelector('button[data-item-id*=\"phone:tel:\"]')?.innerText || null,
                        address: document.querySelector('button[data-item-id=\"address\"]')?.innerText || null,
                        hours: document.querySelector('div[data-item-id=\"oh\"]')?.innerText || null,
                        link: window.location.href
                    };
                ");

                    if ($data && $data['name'] !== 'N/A') {
                        $cleanPhone = $data['phone'] ? preg_replace('/[^0-9+]/', '', $data['phone']) : 'N/A';

                        Lead::updateOrCreate(
                            ['maps_link' => $data['link']],
                            [
                                'business_name' => $data['name'],
                                'search_query'  => $query,
                                'website'       => $data['website'],
                                'phone'         => $cleanPhone,
                                'address'       => $data['address'],
                                'rating'        => (float)$data['rating'],
                                'review_count'  => (int)$data['reviews'],
                                'category'      => $data['category'],
                                'working_hours' => $data['hours'],
                                'has_website'   => !empty($data['website']),
                                'status'        => 'new'
                            ]
                        );
                        $finalCount++;
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }

            $driver->quit();
            return response()->json(['status' => 'success', 'count' => $finalCount]);

        } catch (\Exception $e) {
            if (isset($driver)) $driver->quit();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }



    public function finalstartScraping(Request $request)
    {
        if (session_id()) session_write_close();
        set_time_limit(0);
        ignore_user_abort(false);

        $query = $request->q ?? 'Law firms in UK';
        $processedLinks = $request->processed ?? [];
        $batchLimit = 5; // ছোট ব্যাচে টেস্ট করা ভালো

        Log::info("--- Scraping Started for: $query ---");

        $options = (new ChromeOptions)->addArguments([
            '--headless=new',
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--window-size=1920,1080',
            '--disable-blink-features=AutomationControlled',
            '--lang=en_US'
        ]);

        $capabilities = DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            Log::info("Connecting to ChromeDriver...");
            $driver = RemoteWebDriver::create('http://localhost:9515', $capabilities);

            $url = "https://www.google.com/maps/search/" . urlencode($query) . "?hl=en&gl=us";
            Log::info("Navigating to URL: $url");
            $driver->get($url);

            // ১. পেজ লোড হওয়া পর্যন্ত ওয়েট
            Log::info("Waiting for results to appear...");
            try {
                $driver->wait(15)->until(
                    \Facebook\WebDriver\WebDriverExpectedCondition::presenceOfElementLocated(\Facebook\WebDriver\WebDriverBy::cssSelector('a.hfpxzc'))
                );
            } catch (\Exception $e) {
                Log::error("Timed out waiting for initial results. Content might not have loaded.");
                $driver->quit();
                return response()->json(['status' => 'error', 'message' => 'Results not found.']);
            }

            // ২. স্ক্রলিং লজিক উইথ লগ
            Log::info("Starting scroll to load more data...");
            for ($i = 0; $i < 5; $i++) {
                $driver->executeScript("document.querySelector('div[role=\"feed\"]')?.scrollBy(0, 3000);");
                usleep(800000);
            }

            $elements = $driver->findElements(\Facebook\WebDriver\WebDriverBy::cssSelector('a.hfpxzc'));
            Log::info("Found " . count($elements) . " elements on page.");

            $finalResults = [];

            foreach ($elements as $index => $el) {
                // কানেকশন চেক ফর স্টপ বাটন
                if (connection_aborted() || count($finalResults) >= $batchLimit) {
                    Log::info("Connection aborted or Batch limit reached.");
                    break;
                }

                try {
                    $link = $el->getAttribute('href');
                    Log::info("Processing Item #".($index+1).": $link");

                    if (in_array($link, $processedLinks) || Lead::where('maps_link', $link)->exists()) {
                        Log::info("Skip: Duplicate found.");
                        continue;
                    }

                    // স্ক্রল টু এলিমেন্ট এবং ক্লিক
                    $driver->executeScript("arguments[0].scrollIntoView({behavior: 'smooth', block: 'center'});", [$el]);
                    usleep(500000);
                    $driver->executeScript("arguments[0].click();", [$el]);
                    Log::info("Clicked on element.");

                    // ডিটেইলস প্যানেল লোড হওয়ার ওয়েট
                    sleep(3);

                    $data = $driver->executeScript("
                        let name = document.querySelector('h1.DUwDvf')?.innerText;
                        if (!name) return null;

                        return {
                            name: name,
                            link: window.location.href,
                            category: document.querySelector('button[jsaction*=\"category\"]')?.innerText || 'N/A',
                            rating: document.querySelector('div.F7nice span[aria-hidden=\"true\"]')?.innerText || '0.0',
                            reviews: document.querySelector('span[aria-label*=\"reviews\"]')?.innerText.replace(/[^0-9]/g, '') || '0',
                            address: document.querySelector('button[data-item-id=\"address\"]')?.innerText || null,
                            website: document.querySelector('a[data-item-id=\"authority\"]')?.href || null,
                            phone: document.querySelector('button[data-item-id*=\"phone\"]')?.innerText || null
                        };
                    ");

                    if ($data && $data['name'] !== 'N/A') {
                        Log::info("Saving Lead: " . $data['name']);
                        Lead::updateOrCreate(
                            ['maps_link' => $data['link']],
                            [
                                'business_name' => $data['name'],
                                'search_query'  => $query,
                                'website'       => $data['website'],
                                'phone'         => preg_replace('/[^0-9+]/', '', $data['phone'] ?? 'N/A'),
                                'address'       => trim(str_replace('', '', $data['address'])),
                                'rating'        => (float)$data['rating'],
                                'review_count'  => (int)$data['reviews'],
                                'category'      => $data['category'],
                                'status'        => 'new'
                            ]
                        );

                        $finalResults[] = $data;
                        $processedLinks[] = $data['link'];
                    } else {
                        Log::warning("Failed to extract data for this item (Panel might not be open).");
                    }

                } catch (\Exception $e) {
                    Log::error("Error processing item: " . $e->getMessage());
                    continue;
                }
            }

            Log::info("Batch finished. Saved count: " . count($finalResults));
            $driver->quit();

            return response()->json([
                'status' => count($finalResults) > 0 ? 'success' : 'scrolling',
                'count' => count($finalResults),
                'results' => $finalResults,
                'processed' => $processedLinks
            ]);

        } catch (\Exception $e) {
            Log::critical("CRITICAL ENGINE ERROR: " . $e->getMessage());
            if (isset($driver)) $driver->quit();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
