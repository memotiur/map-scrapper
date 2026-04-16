<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Http\Request;
use Laravel\Dusk\Browser;
use Laravel\Dusk\Chrome\ChromeProcess;

class backupDataTestController extends Controller
{
    /**
     * Scrape Google Maps - Fast & Working Version (Single Function)
     * Call: GET /test?query=Indian+restaurant+London&limit=50
     */
    public function scrapeGoogleMaps(Request $request)
    {
        $searchQuery = $request->get('query', 'Indian restaurant London');
        $limit       = (int) $request->get('limit', 50);

        $results = [];

        // Start ChromeProcess
        $process = (new ChromeProcess())->toProcess();
        $process->start();

        // Chrome Options (Headless + Fast)
        $options = (new ChromeOptions())->addArguments([
            '--disable-gpu',
            '--headless',
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--window-size=1920,1080'
        ]);

        $capabilities = DesiredCapabilities::chrome()->setCapability(
            ChromeOptions::CAPABILITY, $options
        );

        // Create RemoteWebDriver
        $driver = RemoteWebDriver::create('http://localhost:9515', $capabilities);

        $browser = new Browser($driver);

        try {
            $browser->visit('https://www.google.com/maps')
                ->pause(4000);

            // Search
            $browser->type('input[aria-label="Search Google Maps"]', $searchQuery)
                ->pause(1500)
                ->keys('input[aria-label="Search Google Maps"]', '{ENTER}')
                ->pause(6000);

            $scraped = 0;

            while ($scraped < $limit) {

                $cards = $browser->script("
                    return Array.from(document.querySelectorAll('div[role=\"feed\"] div[jsaction]'))
                        .filter(card => card.querySelector('.fontHeadlineSmall, h3, [role=\"heading\"]'));
                ");

                foreach ($cards as $card) {
                    if ($scraped >= $limit) break;

                    $data = $browser->script("
                        let card = arguments[0];

                        function clean(str) {
                            return str ? str.replace(/[·•]/g, '').trim() : 'N/A';
                        }

                        let titleEl = card.querySelector('.fontHeadlineSmall, h3, [role=\"heading\"]');
                        let title = titleEl ? titleEl.innerText.trim() : 'N/A';

                        let website = card.querySelector('a[aria-label*=\"website\"], a[href^=\"http\"]')?.href || 'N/A';
                        let phone   = card.querySelector('span.UsdlK, button[aria-label*=\"Phone\"], [data-value*=\"tel\"]')?.innerText?.trim() || 'N/A';

                        let addressEl = card.querySelector('span[aria-label*=\"Address\"], .fontBodyMedium');
                        let address = addressEl ? clean(addressEl.innerText) : 'N/A';

                        let ratingEl = card.querySelector('span[aria-label*=\"star\"], span[role=\"img\"]');
                        let rating = ratingEl ? parseFloat(ratingEl.getAttribute('aria-label') || ratingEl.innerText) : null;

                        let reviewEl = card.querySelector('span[aria-label*=\"review\"], span[aria-label*=\"reviews\"]');
                        let review_count = reviewEl ? parseInt(reviewEl.innerText.replace(/[^0-9]/g, '')) || 0 : 0;

                        let categoryEl = card.querySelector('.fontBodyMedium span:not([aria-label*=\"star\"])');
                        let category = categoryEl ? categoryEl.innerText.trim() : 'N/A';

                        return {
                            business_name: title,
                            search_query: '" . addslashes($searchQuery) . "',
                            website: website,
                            phone: phone,
                            address: address,
                            country: 'UK',
                            rating: rating,
                            review_count: review_count,
                            category: category,
                            status: 'new'
                        };
                    ", $card);

                    if ($data && !empty($data['business_name']) && $data['business_name'] !== 'N/A') {
                        // Avoid duplicates
                        if (!collect($results)->contains('business_name', $data['business_name'])) {
                            $results[] = $data;
                            $scraped++;
                        }
                    }
                }

                if ($scraped >= $limit) break;

                // Scroll down
                $browser->script("
                    let feed = document.querySelector('div[role=\"feed\"]');
                    if (feed) feed.scrollTop = feed.scrollHeight;
                ");

                $browser->pause(3000);
            }

        } finally {
            $browser->quit();
            $process->stop();
        }

        // Optional: Save to database
        // foreach ($results as $item) {
        //     Lead::create($item);
        // }

        return response()->json([
            'success'      => true,
            'query'        => $searchQuery,
            'limit'        => $limit,
            'total_scraped'=> count($results),
            'data'         => $results
        ]);
    }




    public function starstScraping(Request $request)
    {
        $query = $request->q;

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
            foreach (array_slice($leadLinks, 0, 15) as $link) {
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
            $targetLeads = array_slice($elements, 0, 5);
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
}
