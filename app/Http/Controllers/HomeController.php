<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\CaregiverStatus;
use App\Mail\ContactInquiryMail;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\Caregiver;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Review;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $services = Service::where('is_active', true)->orderBy('sort_order')->get();

        $featuredCaregivers = Caregiver::publiclyVisible()
            ->with(['user', 'services', 'district', 'area', 'serviceAreas'])
            ->where('is_featured', true)
            ->take(6)
            ->get();

        if ($featuredCaregivers->isEmpty()) {
            $featuredCaregivers = Caregiver::publiclyVisible()
                ->with(['user', 'services', 'district', 'area', 'serviceAreas'])
                ->orderByDesc('rating_avg')
                ->take(6)
                ->get();
        }

        $stats = [
            'caregivers_count' => Caregiver::whereIn('status', [CaregiverStatus::Approved, CaregiverStatus::Published])->count(),
            'clients_count' => User::where('role', 'client')->count(),
            'completed_bookings' => Booking::where('status', BookingStatus::Completed)->count(),
            'satisfaction_rate' => Review::where('status', 'published')->avg('rating') ? round(Review::where('status', 'published')->avg('rating'), 1) : 4.9,
        ];

        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->take(5)->get();

        $testimonials = Review::where('status', 'published')
            ->where('rating', '>=', 4)
            ->with(['client.user', 'caregiver.user', 'booking.service'])
            ->latest()
            ->take(4)
            ->get();

        $popularAreas = [
            'Dhanmondi', 'Gulshan', 'Banani', 'Uttara', 'Mirpur',
            'Mohammadpur', 'Bashundhara', 'Banasree', 'Sylhet', 'Chittagong',
        ];

        $googleReviewService = app(GoogleReviewService::class);
        $googleReviews = $googleReviewService->getReviews(6);
        $googleStats = $googleReviewService->getStats();
        $googleReviewsEmbed = Setting::get('google_reviews_embed_code');

        return view('pages.home', compact('services', 'featuredCaregivers', 'stats', 'faqs', 'testimonials', 'popularAreas', 'googleReviews', 'googleStats', 'googleReviewsEmbed'));
    }

    public function howItWorks(): View
    {
        return view('pages.how-it-works');
    }

    public function about(): View
    {
        $stats = [
            'caregivers_count' => Caregiver::whereIn('status', [CaregiverStatus::Approved, CaregiverStatus::Published])->count(),
            'completed_bookings' => Booking::where('status', BookingStatus::Completed)->count(),
            'divisions_count' => 4,
        ];

        return view('pages.about', compact('stats'));
    }

    public function faq(): View
    {
        $clientFaqs = Faq::where('is_active', true)->whereIn('audience', ['client', 'general'])->orderBy('sort_order')->get();
        $caregiverFaqs = Faq::where('is_active', true)->whereIn('audience', ['caregiver', 'general'])->orderBy('sort_order')->get();

        return view('pages.faq', compact('clientFaqs', 'caregiverFaqs'));
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $contactMessage = ContactMessage::create(array_merge($validated, [
            'ip_address' => $request->ip(),
        ]));

        try {
            $recipient = Setting::get('contact_email', 'contact@carematebd.com') ?: 'contact@carematebd.com';
            Mail::to($recipient)->send(new ContactInquiryMail($contactMessage));
        } catch (\Throwable $e) {
            Log::error('Failed to dispatch contact inquiry email: '.$e->getMessage());
        }

        return back()->with('success', 'Thank you! Your message has been sent to CareMate Support. Our care coordinator will respond promptly.');
    }

    public function detectLocation(Request $request): JsonResponse
    {
        $lat = $request->query('lat');
        $lon = $request->query('lon');

        if ($lat && $lon) {
            $cleanPart = static function (?string $value): ?string {
                if ($value === null) {
                    return null;
                }
                $cleaned = trim(preg_replace('/\b(Subdistrict|Upazila|District|Division|Metropolitan|City Corporation)\b/i', '', $value) ?? $value);
                $cleaned = trim($cleaned, " ,-\t\n\r");

                return $cleaned !== '' ? $cleaned : null;
            };

            $buildUniqueParts = static function (array $candidates): array {
                $parts = [];
                $seen = [];
                foreach ($candidates as $item) {
                    $val = trim((string) $item);
                    if ($val === '' || strcasecmp($val, 'Bangladesh') === 0) {
                        continue;
                    }
                    $key = strtolower(preg_replace('/[^a-z0-9]/i', '', $val) ?? $val);
                    if ($key === '' || isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $parts[] = $val;
                    if (count($parts) >= 3) {
                        break;
                    }
                }

                return $parts;
            };

            // 1. Optional Google Maps Reverse Geocoding (highest Union/Road/Village precision in Bangladesh when API key is configured)
            $googleMapsKey = trim((string) Setting::get('google_maps_api_key', ''));
            if ($googleMapsKey !== '') {
                try {
                    $gRes = Http::timeout(4)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                        'latlng' => "{$lat},{$lon}",
                        'language' => 'en',
                        'key' => $googleMapsKey,
                    ]);

                    if ($gRes->successful() && $gRes->json('status') === 'OK') {
                        $components = $gRes->json('results.0.address_components') ?? [];
                        $byType = [];
                        foreach ($components as $comp) {
                            foreach ($comp['types'] ?? [] as $type) {
                                $byType[$type] ??= $comp['long_name'] ?? '';
                            }
                        }

                        $granular = $byType['sublocality_level_2']
                            ?? $byType['sublocality_level_1']
                            ?? $byType['sublocality']
                            ?? $byType['neighborhood']
                            ?? $byType['administrative_area_level_4']
                            ?? $byType['route']
                            ?? null;

                        $upazilaOrCity = $cleanPart($byType['locality'] ?? $byType['administrative_area_level_3'] ?? null);
                        $district = $cleanPart($byType['administrative_area_level_2'] ?? null);

                        $parts = $buildUniqueParts([$granular, $upazilaOrCity, $district]);
                        if ($parts !== []) {
                            $searchArea = $upazilaOrCity ?: $parts[0];

                            return response()->json([
                                'success' => true,
                                'area' => $searchArea,
                                'city' => $district ?: ($upazilaOrCity ?: 'Dhaka'),
                                'display' => implode(', ', $parts),
                                'source' => 'gps',
                            ]);
                        }
                    }
                } catch (\Throwable) {
                    // Fall through to OpenStreetMap Nominatim
                }
            }

            // 2. OpenStreetMap Nominatim (zoom=18 + full Bangladesh Union/Village/Road/Upazila/District hierarchy)
            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'CareMateBD/1.0 (contact@carematebd.com)',
                ])->timeout(5)->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $lat,
                    'lon' => $lon,
                    'zoom' => 18,
                    'addressdetails' => 1,
                    'accept-language' => 'en',
                ]);

                if ($response->successful()) {
                    $address = $response->json('address') ?? [];
                    $placeName = trim((string) ($response->json('name') ?? ''));

                    $granular = $address['neighbourhood']
                        ?? $address['suburb']
                        ?? $address['quarter']
                        ?? $address['residential']
                        ?? $address['village']
                        ?? $address['hamlet']
                        ?? $address['locality']
                        ?? $address['isolated_dwelling']
                        ?? $address['municipality']
                        ?? $address['road']
                        ?? ($placeName !== '' ? $placeName : null);

                    $upazilaOrCity = $cleanPart(
                        $address['city']
                        ?? $address['town']
                        ?? $address['city_district']
                        ?? $address['subdistrict']
                        ?? $address['county']
                        ?? null
                    );

                    $district = $cleanPart($address['state_district'] ?? null);
                    $division = $cleanPart($address['state'] ?? null);

                    // If Nominatim didn't find a fine-grained union/village/road, enrich with BigDataCloud admin levels
                    if ($granular === null || (isset($upazilaOrCity) && strcasecmp((string) $granular, $upazilaOrCity) === 0)) {
                        try {
                            $bdc = Http::timeout(3)->get('https://api.bigdatacloud.net/data/reverse-geocode-client', [
                                'latitude' => $lat,
                                'longitude' => $lon,
                                'localityLanguage' => 'en',
                            ]);
                            if ($bdc->successful()) {
                                $bdcLocality = trim((string) ($bdc->json('locality') ?? ''));
                                $adminList = $bdc->json('localityInfo.administrative') ?? [];
                                $fineAdmin = null;
                                foreach ($adminList as $adm) {
                                    if (($adm['adminLevel'] ?? 0) >= 7 && ! empty($adm['name'])) {
                                        $fineAdmin = trim((string) $adm['name']);
                                    }
                                }
                                if ($fineAdmin !== null && $fineAdmin !== '') {
                                    $granular = $fineAdmin;
                                } elseif ($bdcLocality !== '' && (! $upazilaOrCity || strcasecmp($bdcLocality, $upazilaOrCity) !== 0)) {
                                    $granular = $bdcLocality;
                                }
                            }
                        } catch (\Throwable) {
                            // Ignore enrichment failure
                        }
                    }

                    $parts = $buildUniqueParts([$granular, $upazilaOrCity, $district ?: $division]);

                    if ($parts !== []) {
                        $searchArea = $upazilaOrCity ?: $parts[0];
                        $display = count($parts) === 1 ? "{$parts[0]}, Bangladesh" : implode(', ', $parts);

                        return response()->json([
                            'success' => true,
                            'area' => $searchArea,
                            'city' => $district ?: ($upazilaOrCity ?: 'Dhaka'),
                            'display' => $display,
                            'source' => 'gps',
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                // Ignore and fall back to coordinate approximation
            }

            $latF = (float) $lat;
            $lonF = (float) $lon;
            if ($latF >= 23.73 && $latF <= 23.76 && $lonF >= 90.36 && $lonF <= 90.39) {
                return response()->json(['success' => true, 'area' => 'Dhanmondi', 'city' => 'Dhaka', 'display' => 'Dhanmondi, Dhaka', 'source' => 'coordinates']);
            }
            if ($latF >= 23.77 && $latF <= 23.81 && $lonF >= 90.40 && $lonF <= 90.43) {
                return response()->json(['success' => true, 'area' => 'Gulshan', 'city' => 'Dhaka', 'display' => 'Gulshan, Dhaka', 'source' => 'coordinates']);
            }
            if ($latF >= 23.78 && $latF <= 23.81 && $lonF >= 90.39 && $lonF <= 90.41) {
                return response()->json(['success' => true, 'area' => 'Banani', 'city' => 'Dhaka', 'display' => 'Banani, Dhaka', 'source' => 'coordinates']);
            }
            if ($latF >= 23.85 && $latF <= 23.90 && $lonF >= 90.37 && $lonF <= 90.42) {
                return response()->json(['success' => true, 'area' => 'Uttara', 'city' => 'Dhaka', 'display' => 'Uttara, Dhaka', 'source' => 'coordinates']);
            }
            if ($latF >= 23.79 && $latF <= 23.84 && $lonF >= 90.34 && $lonF <= 90.38) {
                return response()->json(['success' => true, 'area' => 'Mirpur', 'city' => 'Dhaka', 'display' => 'Mirpur, Dhaka', 'source' => 'coordinates']);
            }
            if ($latF >= 23.74 && $latF <= 23.78 && $lonF >= 90.34 && $lonF <= 90.37) {
                return response()->json(['success' => true, 'area' => 'Mohammadpur', 'city' => 'Dhaka', 'display' => 'Mohammadpur, Dhaka', 'source' => 'coordinates']);
            }
            if ($latF >= 23.80 && $latF <= 23.84 && $lonF >= 90.42 && $lonF <= 90.45) {
                return response()->json(['success' => true, 'area' => 'Bashundhara', 'city' => 'Dhaka', 'display' => 'Bashundhara, Dhaka', 'source' => 'coordinates']);
            }
            if ($latF >= 23.68 && $latF <= 23.92 && $lonF >= 90.32 && $lonF <= 90.52) {
                return response()->json(['success' => true, 'area' => 'Dhaka', 'city' => 'Dhaka', 'display' => 'Dhaka, Bangladesh', 'source' => 'coordinates']);
            }
            if ($latF >= 22.25 && $latF <= 22.45 && $lonF >= 91.75 && $lonF <= 91.90) {
                return response()->json(['success' => true, 'area' => 'Chittagong', 'city' => 'Chittagong', 'display' => 'Chittagong, Bangladesh', 'source' => 'coordinates']);
            }
            if ($latF >= 24.85 && $latF <= 24.95 && $lonF >= 91.80 && $lonF <= 91.95) {
                return response()->json(['success' => true, 'area' => 'Sylhet', 'city' => 'Sylhet', 'display' => 'Sylhet, Bangladesh', 'source' => 'coordinates']);
            }
        }

        // Try IP detection fallback
        $clientIp = $request->header('CF-Connecting-IP')
            ?? $request->header('X-Forwarded-For')
            ?? $request->ip();

        if (is_string($clientIp) && str_contains($clientIp, ',')) {
            $clientIp = trim(explode(',', $clientIp)[0]);
        }

        if ($clientIp && ! in_array($clientIp, ['127.0.0.1', '::1'])) {
            try {
                $ipRes = Http::timeout(3)->get("https://ipwho.is/{$clientIp}");
                if ($ipRes->successful() && $ipRes->json('success')) {
                    $city = $ipRes->json('city') ?: 'Dhaka';

                    return response()->json([
                        'success' => true,
                        'area' => $city,
                        'city' => $city,
                        'display' => "{$city}, Bangladesh",
                        'source' => 'ip',
                    ]);
                }
            } catch (\Throwable $e) {
            }
        }

        return response()->json([
            'success' => true,
            'area' => 'Dhaka',
            'city' => 'Dhaka',
            'display' => 'Dhaka, Bangladesh',
            'source' => 'default',
        ]);
    }

    public function sitemap(): Response
    {
        $services = Service::where('is_active', true)->get();
        $caregivers = Caregiver::publiclyVisible()->get();
        BlogPost::ensureTableExistsAndSeeded();
        $blogPosts = BlogPost::published()->orderByDesc('published_at')->get();
        BlogPost::ensureTableExistsAndSeeded();
        $blogPosts = BlogPost::published()->orderByDesc('published_at')->get();

        $content = view('pages.sitemap', compact('services', 'caregivers', 'blogPosts'))->render();

        return response($content, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    public function robots(): Response
    {
        $content = "User-agent: *\n"
            ."Allow: /\n"
            ."Disallow: /client/\n"
            ."Disallow: /caregiver/\n"
            ."Disallow: /admin/\n"
            ."Disallow: /secure/\n"
            ."Disallow: /locale/\n"
            ."Disallow: /login\n"
            ."Disallow: /register\n\n"
            .'Sitemap: '.url('/sitemap.xml')."\n";

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
