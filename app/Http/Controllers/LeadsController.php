<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\WebsitePerformances;
use Illuminate\Http\Request;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;

class LeadsController extends Controller
{
    public function index(Request $request)
    {
        // ১. ড্রপডাউনের জন্য ইউনিক ডেটা সংগ্রহ
        $categories = Lead::whereNotNull('category')->distinct()->pluck('category');
        $cms_types = WebsitePerformances::whereNotNull('cms_type')->distinct()->pluck('cms_type');

        $query = Lead::with('performance');

        // ২. ফিল্টার লজিক
        if ($request->filled('name')) {
            $query->where('business_name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // CMS Type ফিল্টার (Relationship এর মাধ্যমে)
        if ($request->filled('cms_type')) {
            $query->whereHas('performance', function($q) use ($request) {
                $q->where('cms_type', $request->cms_type);
            });
        }

        // Performance Score Range ফিল্টার
        if ($request->filled('min_score')) {
            $query->whereHas('performance', function($q) use ($request) {
                $q->where('performance_score', '>=', $request->min_score);
            });
        }

        if ($request->filled('max_score')) {
            $query->whereHas('performance', function($q) use ($request) {
                $q->where('performance_score', '<=', $request->max_score);
            });
        }

        $leads = $query->latest()->paginate(100)->withQueryString();

        return view('leads.manage', compact('leads', 'categories', 'cms_types'));
    }

    public function deepSync($id)
    {
        $lead = Lead::findOrFail($id);
        if (!$lead->website) return response()->json(['error' => 'No website available'], 400);

        // --- ChromeDriver Auto-Start & IPv4 Stability ---
        $host = '127.0.0.1';
        $port = 9515;
        $connection = @fsockopen($host, $port);

        if (!$connection) {
            $driverPath = base_path('vendor/laravel/dusk/bin/chromedriver-win.exe');
            if (file_exists($driverPath)) {
                pclose(popen("start /B $driverPath --port=9515 > nul 2>&1", "r"));
                sleep(4);
            }
        } else {
            fclose($connection);
        }

        $options = (new ChromeOptions)->addArguments([
            '--headless=new',
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--blink-settings=imagesEnabled=false',
            '--log-level=3',
            '--disable-gpu'
        ]);

        $capabilities = DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            $driver = RemoteWebDriver::create("http://127.0.0.1:9515", $capabilities);
            $driver->get($lead->website);
            sleep(6);

            $auditData = $driver->executeScript("
                let perfData = window.performance.getEntriesByType('navigation')[0];
                let accurateLoadTime = perfData ? (perfData.duration / 1000).toFixed(2) : 0;
                let isSecure = window.location.protocol === 'https:';
                let htmlSource = document.documentElement.innerHTML;

                let getCleanEmail = () => {
                    let emails = htmlSource.match(/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\\.[a-zA-Z]{2,6}/g);
                    if (!emails) return null;
                    let forbidden = ['.png', '.jpg', '.jpeg', '.gif', '.svg', 'sentry', 'wix'];
                    let validEmails = emails.filter(e => !forbidden.some(word => e.toLowerCase().includes(word)));
                    return validEmails.length > 0 ? validEmails[0] : null;
                };

                let getS = (p) => document.querySelector(`a[href*=\"\${p}\"]`)?.href || null;
                let headSource = document.head.innerHTML;
                let cms = headSource.includes('wp-content') ? 'WordPress' : (headSource.includes('_next') ? 'Next.js' : 'Custom');

                return {
                    contact: {
                        email: getCleanEmail(),
                        facebook: getS('facebook.com'),
                        linkedin: getS('linkedin.com'),
                        instagram: getS('instagram.com'),
                        twitter: getS('twitter.com') || getS('x.com')
                    },
                    audit: {
                        site_title: document.title,
                        meta_description: document.querySelector('meta[name=\"description\"]')?.content || null,
                        cms_type: cms,
                        load_speed: accurateLoadTime,
                        is_ssl: isSecure,
                        has_analytics: headSource.includes('google-analytics.com') || headSource.includes('googletagmanager.com'),
                        has_pixel: headSource.includes('connect.facebook.net'),
                        has_form: document.querySelector('form') !== null,
                        has_schema: document.querySelector('script[type=\"application/ld+json\"]') !== null,
                        is_mobile: document.querySelector('meta[name=\"viewport\"]') !== null
                    }
                };
            ");

            $res = $auditData['audit'];
            $score = 100;
            if ($res['load_speed'] > 3) $score -= 25;
            if (!$res['is_ssl']) $score -= 20;

            // ১. লিড টেবিল আপডেট (Email/Socials)
            $lead->update($auditData['contact']);

            // ২. নতুন পারফরম্যান্স রেকর্ড ইনসার্ট (History)
            $lead->performance()->create([
                'site_title' => $res['site_title'],
                'meta_description' => $res['meta_description'],
                'load_speed' => $res['load_speed'] . 's',
                'cms_type' => $res['cms_type'],
                'ssl_status' => $res['is_ssl'] ? 'Active' : 'Insecure',
                'has_google_analytics' => $res['has_analytics'],
                'has_fb_pixel' => $res['has_pixel'],
                'has_contact_form' => $res['has_form'],
                'is_mobile_friendly' => $res['is_mobile'],
                'is_seo_optimized' => ($res['site_title'] && $res['has_schema']),
                'performance_score' => max($score, 10),
                'audit_note' => "Audit performed on " . now()->toDateTimeString(),
            ]);

            $driver->quit();
            return response()->json(['status' => 'success', 'message' => 'New Audit Created!']);

        } catch (\Exception $e) {
            if (isset($driver)) $driver->quit();
            return response()->json(['error' => 'Audit Error: ' . $e->getMessage()], 500);
        }
    }

    public function fetch() {
        return response()->json(Lead::latest()->get());
    }

    public function exportCSV()
    {
        $leads = Lead::all();
        $filename = "leads_export_" . date('Y-m-d') . ".csv";

        $handle = fopen('php://output', 'w');
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=\"' . $filename . '\"');

        // CSV Header
        fputcsv($handle, ['ID', 'Business Name', 'Category', 'Phone', 'Email', 'Website', 'Rating', 'Reviews', 'Facebook', 'LinkedIn']);

        foreach ($leads as $lead) {
            fputcsv($handle, [
                $lead->id, $lead->business_name, $lead->category, $lead->phone,
                $lead->email, $lead->website, $lead->rating, $lead->review_count,
                $lead->facebook, $lead->linkedin
            ]);
        }

        fclose($handle);
        exit;
    }
    public function show($id)
    {
        $lead = Lead::with('performance')->findOrFail($id);
        return view('leads.view', compact('lead'));
    }
}
