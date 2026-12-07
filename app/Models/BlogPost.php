<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'author_id',
        'author_name',
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'cover_image',
        'status',
        'is_featured',
        'reading_time_minutes',
        'views_count',
        'meta_title',
        'meta_description',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'reading_time_minutes' => 'integer',
            'views_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @param  Builder<BlogPost>  $query
     * @return Builder<BlogPost>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function coverImageUrl(): string
    {
        $path = trim((string) $this->cover_image);

        if ($path === '') {
            return asset('images/hero_caregiver.jpg');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, '/images/') || str_starts_with($path, 'images/')) {
            return asset(ltrim($path, '/'));
        }

        return url('/media/'.ltrim($path, '/'));
    }

    public static function estimateReadingTime(string $content): int
    {
        $words = str_word_count(strip_tags($content));

        return max(1, (int) ceil($words / 180));
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'caremate-article-'.now()->format('YmdHis');
        }

        $slug = $base;
        $counter = 2;

        while (static::where('slug', $slug)
            ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Render clean, XSS-safe editorial HTML from plain text / lightweight Markdown.
     */
    public function renderedContent(): string
    {
        $lines = preg_split('/\r\n|\r|\n/', trim((string) $this->content)) ?: [];
        $html = [];
        $inList = false;

        $formatInline = static function (string $text): string {
            $escaped = e($text);
            $linkPlaceholders = [];

            // 1. Convert Markdown links: [Label](https://... or /relative/path)
            $escaped = preg_replace_callback(
                '/\[([^\]]+)\]\(([^)\s]+)\)/',
                static function (array $matches) use (&$linkPlaceholders): string {
                    $label = $matches[1];
                    $rawUrl = html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                    // Allow only safe http(s), mailto, tel, or relative / paths
                    if (! preg_match('#^(https?://|mailto:|tel:|/)#i', $rawUrl)) {
                        return $matches[0];
                    }

                    $safeHref = e($rawUrl);
                    $isExternal = (bool) preg_match('#^https?://#i', $rawUrl)
                        && ! str_contains(strtolower($rawUrl), 'carematebd.com');

                    $attrs = $isExternal
                        ? ' target="_blank" rel="noopener noreferrer"'
                        : '';

                    $token = '%%LINK_TOKEN_'.count($linkPlaceholders).'%%';
                    $linkPlaceholders[$token] = '<a href="'.$safeHref.'"'.$attrs.'>'.$label.'</a>';

                    return $token;
                },
                $escaped
            ) ?? $escaped;

            // 2. Auto-link plain bare URLs (https://... or http://...)
            $escaped = preg_replace_callback(
                '#(?<!["\'=>])(https?://[^\s<]+)#i',
                static function (array $matches) use (&$linkPlaceholders): string {
                    $url = $matches[1];
                    $trailing = '';

                    while ($url !== '' && in_array(substr($url, -1), ['.', ',', ';', ':', '!', '?', ')'], true)) {
                        $trailing = substr($url, -1).$trailing;
                        $url = substr($url, 0, -1);
                    }

                    $rawUrl = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $safeHref = e($rawUrl);
                    $isExternal = ! str_contains(strtolower($rawUrl), 'carematebd.com');
                    $attrs = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';

                    $token = '%%LINK_TOKEN_'.count($linkPlaceholders).'%%';
                    $linkPlaceholders[$token] = '<a href="'.$safeHref.'"'.$attrs.'>'.$safeHref.'</a>'.$trailing;

                    return $token;
                },
                $escaped
            ) ?? $escaped;

            // 3. Bold & italic formatting
            $escaped = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped;
            $escaped = preg_replace('/(?<!\*)\*([^*]+?)\*(?!\*)/', '<em>$1</em>', $escaped) ?? $escaped;

            // 4. Restore link HTML tokens
            if ($linkPlaceholders !== []) {
                $escaped = strtr($escaped, $linkPlaceholders);
            }

            return $escaped;
        };

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);

            if ($line === '') {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }

                continue;
            }

            if (str_starts_with($line, '### ')) {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }
                $html[] = '<h3>'.$formatInline(substr($line, 4)).'</h3>';

                continue;
            }

            if (str_starts_with($line, '## ')) {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }
                $html[] = '<h2>'.$formatInline(substr($line, 3)).'</h2>';

                continue;
            }

            if (str_starts_with($line, '- ') || str_starts_with($line, '* ')) {
                if (! $inList) {
                    $html[] = '<ul>';
                    $inList = true;
                }
                $html[] = '<li>'.$formatInline(substr($line, 2)).'</li>';

                continue;
            }

            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }

            $html[] = '<p>'.$formatInline($line).'</p>';
        }

        if ($inList) {
            $html[] = '</ul>';
        }

        return implode("\n", $html);
    }

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return [
            'Elderly Care',
            'Home Nursing',
            'Child Care',
            'Safety & Trust',
            'Family Guide',
            'Caregiver Career',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function presetCovers(): array
    {
        return [
            '/images/services/elderly.jpg' => 'Elderly Care',
            '/images/services/nursing.jpg' => 'Home Nursing',
            '/images/services/child.jpg' => 'Child & Baby Care',
            '/images/services/transport.jpg' => 'Medical Escort',
            '/images/hero_caregiver.jpg' => 'CareMate Caregiver',
            '/images/become_caregiver.jpg' => 'Caregiver Career',
        ];
    }

    /**
     * Ensure the blog_posts table exists on shared hosting deployments where artisan migrate isn't run automatically.
     */
    public static function ensureTableExistsAndSeeded(bool $seedIfEmpty = true): void
    {
        try {
            if (! Schema::hasTable('blog_posts')) {
                Schema::create('blog_posts', function (Blueprint $table): void {
                    $table->id();
                    $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                    $table->string('author_name', 120)->default('CareMate Editorial Team');
                    $table->string('title', 200);
                    $table->string('slug', 220)->unique();
                    $table->string('category', 80)->default('Elderly Care')->index();
                    $table->text('excerpt');
                    $table->longText('content');
                    $table->string('cover_image', 500)->nullable();
                    $table->string('status', 20)->default('published')->index();
                    $table->boolean('is_featured')->default(false)->index();
                    $table->unsignedSmallInteger('reading_time_minutes')->default(4);
                    $table->unsignedInteger('views_count')->default(0);
                    $table->string('meta_title', 200)->nullable();
                    $table->string('meta_description', 320)->nullable();
                    $table->timestamp('published_at')->nullable()->index();
                    $table->timestamps();
                });
            }

            if ($seedIfEmpty && static::count() === 0) {
                static::seedInitialPosts();
            }
        } catch (\Throwable) {
            // Never crash public pages if DB is temporarily unavailable
        }
    }

    public static function seedInitialPosts(): void
    {
        $posts = [
            [
                'title' => 'Complete Guide to Hiring a Verified Elderly Caregiver in Dhaka (2026)',
                'slug' => 'complete-guide-hiring-verified-elderly-caregiver-dhaka',
                'category' => 'Elderly Care',
                'excerpt' => 'Finding trustworthy, trained elder care at home in Dhaka does not have to be stressful. Learn what qualifications, verification checks, shift types, and daily rates Bangladeshi families should expect.',
                'cover_image' => '/images/services/elderly.jpg',
                'is_featured' => true,
                'views_count' => 148,
                'published_at' => now()->subDays(1),
                'meta_title' => 'Hiring a Verified Elderly Caregiver in Dhaka (2026 Guide) | CareMate BD',
                'meta_description' => 'Step-by-step guide for Bangladeshi families on hiring NID-verified elderly caregivers in Dhaka, including shift options, safety checks, and transparent pricing.',
                'content' => <<<'MD'
Caring for aging parents in Dhaka has become one of the biggest priorities for modern Bangladeshi families. Whether you live in Dhanmondi, Gulshan, Banani, Uttara, Mirpur, or abroad as an expatriate supporting parents back home, choosing the right home caregiver directly impacts your loved one's health, dignity, and daily happiness.

## Why Families in Dhaka Prefer Home Caregivers Over Extended Hospital Stays
Seniors recover faster and stay emotionally healthier in familiar home surroundings. A dedicated elderly caregiver provides one-on-one attention that busy hospital wards simply cannot match — from timely medication reminders and blood pressure checks to safe mobility assistance and warm companionship.

## 4 Key Things to Check Before Hiring an Elderly Caregiver
- **Government NID & Identity Verification:** Never invite an unverified individual into your home. Ensure their National ID, permanent address, and emergency family reference have been formally vetted.
- **Relevant Senior Care Experience:** Ask whether the caregiver has hands-on experience with mobility support, diabetic diet routines, dementia patience, or bedridden patient hygiene.
- **Shift Structure That Matches Your Home:** Decide between a **Day Shift (8–12 hours)** for daytime supervision or **24/7 Live-In Care** for seniors who need overnight assistance.
- **Admin-Mediated Accountability:** Working through a managed platform like CareMate BD ensures clear contracts, escrow payment protection via bKash/Nagad/Bank, and free replacement if a match is not right.

## Typical Elderly Caregiver Rates in Bangladesh
In Dhaka and major cities, verified elderly caregivers typically range from **৳700 to ৳1,500 per day** for day shifts, and **৳18,000 to ৳35,000 per month** for full-time or 24/7 live-in arrangements depending on medical complexity and experience level.

## How CareMate BD Makes Home Elder Care Safe & Simple
On CareMate BD, every published caregiver completes a multi-step identity, background, and qualification screening. You browse verified profiles, submit a care request with your parent's exact needs, and our Care Coordinator handles scheduling, privacy protection, and ongoing check-ins from day one.
MD,
            ],
            [
                'title' => 'Home Nursing vs Hospital Stay: When Post-Surgery Recovery at Home Is Safer',
                'slug' => 'home-nursing-vs-hospital-stay-post-surgery-recovery-bangladesh',
                'category' => 'Home Nursing',
                'excerpt' => 'After discharge from a hospital in Dhaka, skilled home nursing can reduce infection risk, cut costs dramatically, and help patients heal comfortably with family nearby.',
                'cover_image' => '/images/services/nursing.jpg',
                'is_featured' => false,
                'views_count' => 112,
                'published_at' => now()->subDays(3),
                'meta_title' => 'Home Nursing vs Hospital Stay in Bangladesh | CareMate BD',
                'meta_description' => 'Compare skilled home nursing care with extended hospital stays in Dhaka. Learn when post-surgery home nursing is safer and more affordable.',
                'content' => <<<'MD'
Once a surgeon or specialist clears a patient for discharge, many families in Bangladesh still feel anxious about managing wound dressings, IV medications, catheter care, or vital monitoring at home. Extending a private hospital cabin stay can cost tens of thousands of taka per week — and exposes recovering patients to hospital-acquired infections.

## When Skilled Home Nursing Is the Better Choice
With your doctor's discharge plan in hand, a certified home nurse can safely manage most recovery routines right at your residence:
- **Post-operative wound dressing & stitch care** under sterile protocols
- **Vital sign tracking** (BP, SpO2, pulse, blood sugar, temperature) logged daily for your physician
- **Medication & injection administration** strictly on schedule
- **Post-stroke rehabilitation support** including gentle mobility exercises and safe feeding

## Benefits Families Notice Immediately
- **Lower infection risk:** Home environments avoid crowded hospital corridors and multi-patient wards.
- **Better sleep and emotional recovery:** Patients eat familiar home-cooked food and stay surrounded by family.
- **Up to 60% cost savings:** Compared to private hospital cabins and ICU step-down beds, dedicated home nursing is significantly more sustainable for multi-week recovery.

## Coordinating Safely with CareMate BD
When requesting a home nurse on CareMate BD, simply mention the patient's discharge summary needs and preferred shift hours. Our Care Coordinators match you with qualified nursing professionals who serve your exact area in Dhaka or nationwide.
MD,
            ],
            [
                'title' => '5-Point Background Check Every Bangladeshi Family Should Verify Before Hiring Home Care',
                'slug' => '5-point-background-check-before-hiring-home-care-bangladesh',
                'category' => 'Safety & Trust',
                'excerpt' => 'Inviting a caregiver into your home requires complete peace of mind. Here is the 5-point safety checklist CareMate BD uses to protect families and maintain zero-leak privacy.',
                'cover_image' => '/images/hero_caregiver.jpg',
                'is_featured' => false,
                'views_count' => 96,
                'published_at' => now()->subDays(5),
                'meta_title' => '5-Point Background Check for Home Caregivers in Bangladesh | CareMate BD',
                'meta_description' => 'Discover the 5 essential verification steps every Bangladeshi family should check before hiring a home caregiver or nurse.',
                'content' => <<<'MD'
Trust is the foundation of every caregiving relationship. In Bangladesh, many families still rely on informal word-of-mouth referrals without verifying identity documents or employment history — which can lead to sudden no-shows, unverified skills, or privacy concerns.

## The 5-Point CareMate BD Safety Standard
Before any caregiver is approved and published on CareMate BD, they go through five structured checks:
- **1. Government NID Verification:** Both front and back of the National ID are inspected and cross-checked against the applicant's personal profile.
- **2. Live Selfie & Identity Match:** A clear profile photo is verified against official ID records to eliminate impersonation.
- **3. Permanent & Present Address Documentation:** Both hometown permanent address and active Dhaka/city service areas are recorded separately for complete accountability.
- **4. Qualification & Experience Review:** Nursing diplomas, caregiving certificates, and past workplace history are reviewed by our admin verification team.
- **5. Admin-Mediated Privacy Shielding:** Direct personal phone numbers and home addresses are never exposed publicly. All hiring coordination happens safely through CareMate Care Coordinators.

## Why Escrow Payment Protects Both Sides
Paying through verified bKash, Nagad, or Bank escrow means families never risk losing advance cash to unverified brokers, while honest caregivers are guaranteed timely, transparent payouts after verified care hours.
MD,
            ],
            [
                'title' => 'How Working Parents in Bangladesh Choose a Safe & Trained Nanny or Baby Caregiver',
                'slug' => 'how-working-parents-bangladesh-choose-safe-trained-nanny',
                'category' => 'Child Care',
                'excerpt' => 'Balancing a full-time career and newborn or toddler care in Dhaka is challenging. Learn how to evaluate patience, hygiene habits, emergency readiness, and daily routines.',
                'cover_image' => '/images/services/child.jpg',
                'is_featured' => false,
                'views_count' => 84,
                'published_at' => now()->subDays(8),
                'meta_title' => 'Choosing a Safe Baby Caregiver or Nanny in Dhaka | CareMate BD',
                'meta_description' => 'Practical checklist for working parents in Dhaka to hire a verified, trained nanny or newborn caregiver with confidence.',
                'content' => <<<'MD'
For dual-income parents in Dhaka, Chittagong, and Sylhet, leaving a newborn or toddler in someone else's hands is one of the hardest decisions you will ever make. A great child caregiver does far more than watch over your baby — they support healthy feeding, safe sleep, hygiene, and joyful early development.

## What Separates a Trained Baby Caregiver from General Domestic Help
- **Newborn & Infant Hygiene:** Proper bottle sterilization, burping techniques, diaper hygiene, and hand-washing discipline before touching the baby.
- **Age-Appropriate Feeding Patience:** Calm, screen-free mealtime routines without force-feeding.
- **Safety & Emergency Awareness:** Knowing how to keep sharp objects, medicines, and hot liquids out of reach, and immediately alerting parents or calling emergency contacts if a fever or fall occurs.
- **Clear Daily Communication:** Sharing quick updates on naps, meals, and mood so working parents stay connected throughout the workday.

## Starting with a Structured Trial
With CareMate BD, you can filter verified female child caregivers by your exact neighborhood (such as Uttara, Dhanmondi, Bashundhara, or Mirpur), review experience and ratings, and request a day-shift or full-time arrangement backed by our 100% free replacement guarantee.
MD,
            ],
            [
                'title' => 'Safe Medical Escort & Hospital Companion Services for Senior Parents in Dhaka',
                'slug' => 'safe-medical-escort-hospital-companion-dhaka',
                'category' => 'Family Guide',
                'excerpt' => 'Cannot take leave from work or living abroad when your parents have a hospital appointment in Dhaka? Learn how trained medical escorts assist from doorstep to doctor chamber.',
                'cover_image' => '/images/services/transport.jpg',
                'is_featured' => false,
                'views_count' => 71,
                'published_at' => now()->subDays(11),
                'meta_title' => 'Medical Escort & Hospital Companion in Dhaka | CareMate BD',
                'meta_description' => 'How verified medical escort caregivers help elderly parents attend doctor appointments, diagnostic tests, and dialysis visits safely in Dhaka.',
                'content' => <<<'MD'
Navigating Dhaka traffic, hospital queues, diagnostic labs, and pharmacy counters can be exhausting even for healthy adults — and overwhelming for elderly parents with joint pain, weak vision, or chronic conditions.

## What a Verified Medical Escort Caregiver Does
- **Doorstep Pickup Assistance:** Helps your parent safely board the car, wheelchair, or ambulance from home.
- **Hospital Queue & Diagnostic Support:** Manages registration slips, wheelchair transport between floors, and pathology sample wait times.
- **Doctor Visit Note-Taking:** Carefully collects prescriptions, test reports, and follow-up dates so nothing is missed — especially helpful for children living abroad (NRB families).
- **Safe Return Home:** Ensures your parent returns home comfortably, settles in, and takes any newly prescribed medication on time.

## Ideal for Recurring Visits
Many Dhaka families book CareMate BD medical escorts for monthly cardiology follow-ups, dialysis sessions, eye checkups, or physiotherapy visits. Simply specify the appointment date, hospital name, and pickup area when booking.
MD,
            ],
            [
                'title' => 'How to Build a Respected Caregiving & Home Nursing Career in Bangladesh',
                'slug' => 'build-respected-caregiving-home-nursing-career-bangladesh',
                'category' => 'Caregiver Career',
                'excerpt' => 'Demand for trained caregivers and home nurses in Bangladesh is growing rapidly. Learn how verified professionals earn steady income with dignity and safety on CareMate BD.',
                'cover_image' => '/images/become_caregiver.jpg',
                'is_featured' => false,
                'views_count' => 63,
                'published_at' => now()->subDays(14),
                'meta_title' => 'Caregiver & Home Nursing Jobs in Bangladesh | CareMate BD',
                'meta_description' => 'Join CareMate BD as a verified caregiver or nurse. Enjoy transparent payouts, flexible shifts, and respected placements with verified families.',
                'content' => <<<'MD'
Professional caregiving and home nursing are among the fastest-growing healthcare careers in Bangladesh. As urban families seek reliable home support for elderly parents, new mothers, and recovering patients, trained caregivers who prioritize empathy and professionalism are in high demand.

## Why Verified Caregivers Choose CareMate BD
- **Respectful, Vetted Families:** Every client hiring request is reviewed by our Care Coordination team before dispatch.
- **Choose Your Own Service Areas:** Select the exact neighborhoods where you want to work — independent of your hometown permanent address.
- **Transparent Earnings & Guaranteed Payouts:** Set clear daily or monthly rates and receive verified payouts directly without middleman exploitation.
- **Build Your Verified Reputation:** Completed bookings and 5-star family reviews help top caregivers stand out and earn higher rates over time.

## How to Get Started in 10 Minutes
Visit the **Become a Caregiver** page on CareMate BD, complete your profile with your skills, experience, service areas, and NID verification, and our team will review and publish your verified profile quickly.
MD,
            ],
        ];

        foreach ($posts as $item) {
            static::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'author_name' => 'CareMate Editorial Team',
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'excerpt' => $item['excerpt'],
                    'content' => $item['content'],
                    'cover_image' => $item['cover_image'],
                    'status' => 'published',
                    'is_featured' => $item['is_featured'],
                    'reading_time_minutes' => static::estimateReadingTime($item['content']),
                    'views_count' => $item['views_count'],
                    'meta_title' => $item['meta_title'],
                    'meta_description' => $item['meta_description'],
                    'published_at' => $item['published_at'],
                ]
            );
        }
    }
}
