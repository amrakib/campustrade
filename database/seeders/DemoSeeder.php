<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\AdminAction;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Coupon;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\ListingView;
use App\Models\Meetup;
use App\Models\Message;
use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\Rental;
use App\Models\Report;
use App\Models\Review;
use App\Models\ServiceBooking;
use App\Models\ServiceSlot;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\WantedRequest;
use App\Models\Wishlist;
use Database\Factories\ServiceBookingFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Believable demo data touching every table. All accounts use the password "password".
 */
class DemoSeeder extends Seeder
{
    /** [title, category, type, condition, price | [daily_rate, deposit], description, pickup] */
    private const LISTINGS = [
        ['Introduction to Algorithms (CLRS), 3rd ed.', 'Textbooks', 'sale', 'good', 1800, 'Some highlighting in chapters 2 to 6, otherwise clean. Perfect for CSE221.', 'Library'],
        ['Discrete Mathematics by Rosen', 'Textbooks', 'sale', 'like_new', 1200, 'Used for one semester of CSE230. No marks inside.', 'CSE building'],
        ['Campbell Biology, 11th ed.', 'Textbooks', 'sale', 'fair', 900, 'Cover is worn but every page is intact.', 'Library'],
        ['Engineering Mechanics: Statics (Hibbeler)', 'Textbooks', 'sale', 'good', 1100, 'Includes my solved problem notes on sticky tabs.', 'Main gate'],
        ['Casio fx-991EX ClassWiz calculator', 'Electronics', 'sale', 'like_new', 1500, 'Exam approved. Comes with the original cover.', 'Cafeteria'],
        ['Logitech M331 silent mouse', 'Electronics', 'sale', 'good', 750, 'Silent clicks, great for the library. Battery included.', 'Library'],
        ['Xiaomi 20000 mAh power bank', 'Electronics', 'sale', 'good', 1400, 'Charges a phone about four times. Two USB ports.', 'Hall A'],
        ['Arduino Uno starter kit', 'Electronics', 'sale', 'like_new', 2600, 'Board, breadboard, sensors and jumper wires. Used for CSE360.', 'CSE building'],
        ['Study desk lamp with USB port', 'Furniture', 'sale', 'good', 650, 'Three brightness levels, flexible neck.', 'Hall A'],
        ['Foldable study table', 'Furniture', 'sale', 'fair', 1300, 'Fits on a hostel bed. One small scratch on top.', 'Hall B'],
        ['Plastic chair (set of 2)', 'Furniture', 'sale', 'good', 800, 'Sturdy, stackable. Moving out, must go this week.', 'Main gate'],
        ['Navy zip hoodie (M)', 'Clothing', 'sale', 'like_new', 700, 'Warm fleece lining, worn twice.', 'Cafeteria'],
        ['Formal blazer, black (L)', 'Clothing', 'sale', 'good', 1600, 'Bought for presentations, dry cleaned.', 'Main gate'],
        ['Badminton racket pair with shuttles', 'Sports & Outdoors', 'sale', 'good', 1100, 'Yonex rackets plus a tube of six shuttles.', 'Sports complex'],
        ['Engineering drawing set', 'Stationery', 'sale', 'good', 450, 'Compass, set squares and protractor in a hard case.', 'CSE building'],
        ['Yamaha acoustic guitar F310', 'Musical Instruments', 'sale', 'good', 7500, 'New strings last month. Soft case included.', 'Hall A'],
        ['DSLR camera Canon 1300D with kit lens', 'Electronics', 'rent', 'good', [450, 5000], 'Great for events and photography assignments. Charger and 32 GB card included.', 'Main gate'],
        ['Camping tent (4 person)', 'Sports & Outdoors', 'rent', 'good', [200, 1500], 'Easy setup, waterproof. Used on two study tours.', 'Sports complex'],
        ['Graphing calculator TI-84 Plus', 'Electronics', 'rent', 'like_new', [80, 2000], 'Rent it for the exam week.', 'Library'],
        ['Projector for club events', 'Electronics', 'rent', 'good', [600, 6000], '3000 lumens, HDMI cable included.', 'Student center'],
        ['Calculus and Linear Algebra tutoring', 'Tutoring', 'service', null, 500, 'MAT110 and MAT120 one-to-one sessions. I scored A in both.', 'Library'],
        ['Python and DSA tutoring', 'Tutoring', 'service', null, 600, 'Help with CSE110, CSE220 and CSE221 labs and problem solving.', 'CSE building'],
        ['Laptop cleaning and thermal paste', 'Repairs & Services', 'service', null, 800, 'Fans cleaned, thermal paste replaced, done in about an hour.', 'Hall A'],
        ['Phone screen protector fitting', 'Repairs & Services', 'service', null, 150, 'Bubble free fitting, bring your own protector.', 'Cafeteria'],
    ];

    /** [enamel ground, medallion, object fill] per category, from the site palette. */
    private const CATEGORY_COLORS = [
        'Textbooks' => ['#3B5A8F', '#F7C531', '#FFFFFF'],
        'Electronics' => ['#E8DFCB', '#F7C531', '#FFFFFF'],
        'Furniture' => ['#F7C531', '#BB3F5A', '#FFFFFF'],
        'Clothing' => ['#BB3F5A', '#F7C531', '#FFFFFF'],
        'Sports & Outdoors' => ['#24272C', '#BB3F5A', '#FFFFFF'],
        'Stationery' => ['#3B5A8F', '#BB3F5A', '#FFFFFF'],
        'Musical Instruments' => ['#BB3F5A', '#24272C', '#F7C531'],
        'Tutoring' => ['#F7C531', '#3B5A8F', '#FFFFFF'],
        'Repairs & Services' => ['#16120F', '#F7C531', '#FFFFFF'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            [$admin, $students] = $this->seedUsers();
            $categories = Category::all()->keyBy('name');
            $listings = $this->seedListings($students, $categories);

            $this->seedBuyingFlow($students, $listings);
            $this->seedRentalsAndServices($students, $listings);
            $this->seedDiscovery($students, $listings, $categories);
            $this->seedMessaging($students, $listings);
            $this->seedQuestions($students, $listings);
            $this->seedModeration($admin, $students, $listings);
            $this->seedCoupons($admin);
        });
    }

    /** @return array{0: User, 1: Collection<int, User>} */
    private function seedUsers(): array
    {
        $admin = User::factory()->admin()->create([
            'name' => 'CampusTrade Admin',
            'email' => 'admin@campustrade.test',
        ]);

        // Three campuses, so the campus filter has something to filter; the four extra students are BRACU (factory default).
        $named = collect([
            ['Nusrat Jahan', 'nusrat@g.bracu.ac.bd'],
            ['Tanvir Ahmed', 'tanvir@northsouth.edu'],
            ['Farhan Hossain', 'farhan@iub.edu.bd'],
            ['Sadia Islam', 'sadia@g.bracu.ac.bd'],
            ['Rafiq Karim', 'rafiq@northsouth.edu'],
            ['Mehjabin Chowdhury', 'mehjabin@iub.edu.bd'],
        ])->map(fn (array $u) => User::factory()->create(['name' => $u[0], 'email' => $u[1]]));

        $students = $named->merge(User::factory()->count(4)->create())->values();

        return [$admin, $students];
    }

    /** @return Collection<int, Listing> */
    private function seedListings(Collection $students, Collection $categories): Collection
    {
        Storage::disk('public')->makeDirectory('listings/seed');

        return collect(self::LISTINGS)->values()->map(function (array $row, int $i) use ($students, $categories) {
            [$title, $category, $type, $condition, $price, $description, $pickup] = $row;

            $listing = Listing::factory()->create([
                'user_id' => $students[$i % $students->count()]->id,
                'category_id' => $categories[$category]->id,
                'type' => $type,
                'title' => $title,
                'description' => $description,
                'condition' => $condition,
                'price' => is_array($price) ? null : $price,
                'daily_rate' => is_array($price) ? $price[0] : null,
                'deposit_amount' => is_array($price) ? $price[1] : null,
                'pickup_location' => $pickup,
                'views_count' => fake()->numberBetween(3, 120),
                'created_at' => now()->subDays(fake()->numberBetween(0, 20)),
            ]);

            $path = 'listings/seed/'.Str::slug($title).'.svg';
            Storage::disk('public')->put($path, $this->placeholderSvg($title, $category));
            ListingImage::factory()->create(['listing_id' => $listing->id, 'path' => $path, 'position' => 0]);

            return $listing;
        });
    }

    private function seedBuyingFlow(Collection $students, Collection $listings): void
    {
        $sale = $listings->filter(fn (Listing $l) => $l->type->value === 'sale')->values();

        // A completed purchase with its full history, meetup, review and wallet credit.
        $completed = $this->createOrder($students[1], $sale[0]);
        $completed->transitionTo(OrderStatus::Placed);
        $completed->transitionTo(OrderStatus::Confirmed, $sale[0]->seller);
        Meetup::factory()->agreed()->create([
            'order_id' => $completed->id,
            'proposed_by' => $students[1]->id,
            'location' => 'Library ground floor',
            'scheduled_at' => now()->subDays(2)->setTime(15, 0),
        ]);
        $completed->transitionTo(OrderStatus::HandedOver, $sale[0]->seller, 'Handover code verified');
        $completed->transitionTo(OrderStatus::Completed, $students[1], 'Buyer confirmed receipt');
        $sale[0]->forceFill(['status' => 'sold'])->save();

        Review::factory()->create([
            'reviewable_id' => $completed->id,
            'reviewer_id' => $students[1]->id,
            'seller_id' => $completed->seller_id,
            'rating' => 5,
            'comment' => 'Book exactly as described and the seller was on time.',
        ]);
        $completed->seller->recalculateTrustScore();

        $net = $completed->subtotal - $completed->commission_amount;
        $wallet = Wallet::factory()->create(['user_id' => $completed->seller_id, 'balance' => $net]);
        WalletTransaction::factory()->create([
            'wallet_id' => $wallet->id,
            'type' => 'sale_credit',
            'amount' => $net,
            'balance_after' => $net,
            'source_type' => 'order',
            'source_id' => $completed->id,
            'description' => 'Sale of '.$sale[0]->title,
        ]);
        PayoutRequest::factory()->create(['wallet_id' => $wallet->id, 'amount' => min(1000, $net)]);

        // An order waiting for the seller to confirm.
        $placed = $this->createOrder($students[2], $sale[4]);
        $placed->transitionTo(OrderStatus::Placed);
        $sale[4]->forceFill(['status' => 'sold'])->save();

        // Offers: one pending, one countered by the seller.
        Offer::factory()->create(['listing_id' => $sale[15]->id, 'buyer_id' => $students[3]->id, 'amount' => 6500]);
        Offer::factory()->countered()->create(['listing_id' => $sale[7]->id, 'buyer_id' => $students[4]->id, 'amount' => 2000]);

        // Carts.
        foreach ([$sale[2], $sale[5], $sale[8]] as $listing) {
            if ($listing->user_id !== $students[3]->id) {
                CartItem::factory()->create(['user_id' => $students[3]->id, 'listing_id' => $listing->id]);
            }
        }
    }

    private function createOrder(User $buyer, Listing $listing): Order
    {
        $payment = Payment::factory()->paid()->create([
            'user_id' => $buyer->id,
            'subtotal' => $listing->price,
            'amount' => $listing->price,
        ]);

        $order = Order::factory()->create([
            'payment_id' => $payment->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $listing->user_id,
            'status' => 'pending_payment',
            'subtotal' => $listing->price,
            'commission_amount' => round($listing->price * config('campustrade.commission_rate'), 2),
            'handover_code' => '482913', // F10: encrypted by the Order cast
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'listing_id' => $listing->id,
            'title' => $listing->title,
            'price' => $listing->price,
        ]);

        return $order;
    }

    private function seedRentalsAndServices(Collection $students, Collection $listings): void
    {
        $rent = $listings->filter(fn (Listing $l) => $l->type->value === 'rent')->values();
        $services = $listings->filter(fn (Listing $l) => $l->type->value === 'service')->values();

        $renter = $students->first(fn (User $u) => $u->id !== $rent[0]->user_id);

        // An upcoming confirmed rental and a past, settled one with a late fee.
        Rental::factory()->between(now()->addDays(3)->toDateString(), now()->addDays(5)->toDateString())->create([
            'listing_id' => $rent[0]->id,
            'renter_id' => $renter->id,
        ]);
        Rental::factory()->between(now()->subDays(12)->toDateString(), now()->subDays(10)->toDateString())->returned()->create([
            'listing_id' => $rent[0]->id,
            'renter_id' => $students->first(fn (User $u) => ! in_array($u->id, [$rent[0]->user_id, $renter->id], true))->id,
            'late_days' => 1,
            'late_fee' => $rent[0]->daily_rate,
            'deposit_refund' => $rent[0]->deposit_amount - $rent[0]->daily_rate,
        ]);

        // Weekly tutoring and repair slots; one booked.
        foreach ($services as $service) {
            foreach ([[0, '10:00', '11:00'], [2, '15:00', '16:00'], [4, '17:00', '18:00']] as [$day, $start, $end]) {
                ServiceSlot::factory()->create([
                    'listing_id' => $service->id,
                    'day_of_week' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                ]);
            }
        }

        $slot = $services[0]->serviceSlots()->first();
        $student = $students->first(fn (User $u) => $u->id !== $services[0]->user_id);
        $date = ServiceBookingFactory::nextOccurrence($slot);
        ServiceBooking::factory()->create([
            'service_slot_id' => $slot->id,
            'student_id' => $student->id,
            'session_date' => $date->toDateString(),
            'starts_at' => $date->copy()->setTimeFromTimeString($slot->start_time),
            'price' => $services[0]->price,
        ]);
    }

    private function seedDiscovery(Collection $students, Collection $listings, Collection $categories): void
    {
        foreach ($students->take(6) as $i => $student) {
            $others = $listings->reject(fn (Listing $l) => $l->user_id === $student->id)->shuffle()->take(5);

            foreach ($others as $listing) {
                ListingView::factory()->create(['user_id' => $student->id, 'listing_id' => $listing->id]);
            }

            Wishlist::factory()->create(['user_id' => $student->id, 'listing_id' => $others->first()->id]);
        }

        WantedRequest::factory()->create([
            'user_id' => $students[0]->id,
            'category_id' => $categories['Textbooks']->id,
            'keywords' => 'operating systems concepts',
            'max_price' => 1500,
        ]);
        WantedRequest::factory()->create([
            'user_id' => $students[5]->id,
            'category_id' => $categories['Electronics']->id,
            'keywords' => 'mechanical keyboard',
            'max_price' => 3000,
        ]);
    }

    /** F21: public questions on a few listings, about half answered by the seller. */
    private function seedQuestions(Collection $students, Collection $listings): void
    {
        $questions = [
            // [listing index, question, the seller's answer or null]
            [0, 'Is the highlighting only in the first few chapters?', 'Mostly chapters 1 to 6. The rest is clean.'],
            [0, 'Is the CD that came with the book still included?', null],
            [4, 'Does it come with the original cover and manual?', 'Yes, both, plus the box.'],
            [6, 'Does it support fast charging?', null],
            [7, 'Are any of the sensors missing from the kit?', 'Everything is there. I only used the LEDs and the ultrasonic sensor.'],
            [12, 'Is it a slim fit or a regular fit?', null],
        ];

        foreach ($questions as $i => [$index, $body, $answer]) {
            $listing = $listings[$index];
            // A different student from the seller asks each one.
            $asker = $students->reject(fn (User $u) => $u->id === $listing->user_id)->values()[$i];

            $listing->questions()->make(['body' => $body])->asker()->associate($asker)->forceFill([
                'answer' => $answer,
                'answered_at' => $answer ? now()->subHours(20 - $i * 2) : null,
                'created_at' => now()->subDays(2)->addHours($i * 3),
            ])->save();
        }
    }

    private function seedMessaging(Collection $students, Collection $listings): void
    {
        $listing = $listings[15]; // the guitar
        $buyer = $students->first(fn (User $u) => $u->id !== $listing->user_id);

        $conversation = Conversation::factory()->create([
            'listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $listing->user_id,
        ]);

        $lines = [
            [$buyer, 'Hi! Is the guitar still available?'],
            [$listing->seller, 'Yes it is. Want to try it out tomorrow?'],
            [$buyer, 'Sure, around 2 pm at Hall A?'],
            [$listing->seller, 'Works for me. See you then.'],
        ];

        foreach ($lines as $i => [$sender, $body]) {
            Message::factory()->create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'body' => $body,
                'created_at' => now()->subMinutes(40 - $i * 10),
                'read_at' => $i < 3 ? now()->subMinutes(30 - $i * 10) : null,
            ]);
        }

        $conversation->forceFill(['last_message_at' => now()->subMinutes(10)])->save();
    }

    private function seedModeration(User $admin, Collection $students, Collection $listings): void
    {
        $report = Report::factory()->create([
            'reporter_id' => $students[2]->id,
            'reportable_type' => 'listing',
            'reportable_id' => $listings[10]->id,
            'reason' => 'spam',
            'details' => 'Same chairs posted three times.',
            'status' => 'actioned',
            'resolved_by' => $admin->id,
            'resolved_at' => now()->subDay(),
            'created_at' => now()->subDays(2),
        ]);

        AdminAction::factory()->create([
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action' => 'warn',
            'target_type' => 'user',
            'target_id' => $listings[10]->user_id,
            'note' => 'Warned about duplicate listings.',
            'created_at' => now()->subDay(),
        ]);

        Report::factory()->aboutUser()->create([
            'reporter_id' => $students[4]->id,
            'reportable_id' => $students[6]->id,
            'reason' => 'scam',
            'details' => 'Asked me to pay outside the platform.',
        ]);
    }

    private function seedCoupons(User $admin): void
    {
        Coupon::factory()->create(['code' => 'WELCOME10', 'created_by' => $admin->id]);
        Coupon::factory()->fixed(150)->create(['code' => 'EXAMWEEK', 'min_order_amount' => 1000, 'created_by' => $admin->id]);
        Coupon::factory()->expired()->create(['code' => 'EID2026', 'created_by' => $admin->id]);
    }

    /**
     * Placeholder photo for a seeded listing, painted in the site's enamel style:
     * a saturated category ground, a scalloped medallion and the listing's object
     * drawn in ink outline. Stand-ins until students upload real photos.
     */
    private function placeholderSvg(string $title, string $category): string
    {
        [$ground, $medallion, $fill] = self::CATEGORY_COLORS[$category] ?? ['#16120F', '#F7C531', '#FFFFFF'];
        $ink = '#16120F';
        $label = e($title);

        $petals = collect(range(0, 11))->map(function (int $i) use ($medallion, $ink) {
            $angle = deg2rad($i * 30);
            $x = round(400 + 172 * cos($angle), 1);
            $y = round(300 + 172 * sin($angle), 1);

            return "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"44\" fill=\"{$medallion}\" stroke=\"{$ink}\" stroke-width=\"8\"/>";
        })->implode('');

        // Draw the listing's own object; fall back to the category's when no drawing fits.
        $key = self::LISTING_PICTOGRAMS[$title] ?? $category;
        $object = str_replace(['{fill}', '{ground}', '{ink}'], [$fill, $ground, $ink], self::PICTOGRAMS[$key] ?? self::PICTOGRAMS['Textbooks']);

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600" role="img" aria-label="{$label}">
              <rect width="800" height="600" fill="{$ground}"/>
              <rect x="22" y="22" width="756" height="556" rx="28" fill="none" stroke="#FFFFFF" stroke-width="4" stroke-dasharray="2 14" stroke-linecap="round"/>
              {$petals}
              <circle cx="400" cy="300" r="172" fill="{$medallion}" stroke="{$ink}" stroke-width="8"/>
              <circle cx="400" cy="300" r="146" fill="none" stroke="#FFFFFF" stroke-width="4" stroke-dasharray="10 12" stroke-linecap="round"/>
              <g stroke="{$ink}" stroke-width="8" stroke-linejoin="round" stroke-linecap="round">{$object}</g>
            </svg>
            SVG;
    }

    /** Seeded listings whose object differs from their category's default drawing. */
    private const LISTING_PICTOGRAMS = [
        'Logitech M331 silent mouse' => 'mouse',
        'Xiaomi 20000 mAh power bank' => 'powerbank',
        'Arduino Uno starter kit' => 'board',
        'Study desk lamp with USB port' => 'lamp',
        'Foldable study table' => 'table',
        'Engineering drawing set' => 'setsquare',
        'DSLR camera Canon 1300D with kit lens' => 'camera',
        'Camping tent (4 person)' => 'tent',
        'Projector for club events' => 'projector',
        'Python and DSA tutoring' => 'laptop',
        'Laptop cleaning and thermal paste' => 'laptop',
        'Phone screen protector fitting' => 'phone',
    ];

    /** Drawn objects, centred on (400, 300): category defaults plus per-listing drawings. */
    private const PICTOGRAMS = [
        'mouse' => '<rect x="340" y="176" width="120" height="208" rx="60" fill="{fill}"/><path d="M340 262h120M400 176v86" fill="none"/><rect x="391" y="200" width="18" height="34" rx="9" fill="#F7C531"/>',
        'powerbank' => '<rect x="330" y="186" width="140" height="224" rx="22" fill="{fill}"/><rect x="358" y="226" width="84" height="124" rx="10" fill="#F7C531"/><path d="M406 244l-26 46h40l-26 46" fill="none"/><rect x="380" y="410" width="40" height="16" rx="4" fill="{ink}"/>',
        'board' => '<rect x="284" y="206" width="232" height="168" rx="14" fill="{fill}"/><rect x="356" y="256" width="88" height="66" rx="6" fill="{ink}"/><g fill="#F7C531"><circle cx="314" cy="232" r="9"/><circle cx="344" cy="232" r="9"/><circle cx="374" cy="232" r="9"/><circle cx="404" cy="232" r="9"/><circle cx="434" cy="232" r="9"/><circle cx="464" cy="232" r="9"/><circle cx="314" cy="348" r="9"/><circle cx="344" cy="348" r="9"/><circle cx="374" cy="348" r="9"/></g><rect x="470" y="324" width="36" height="34" rx="4" fill="#BB3F5A"/>',
        'lamp' => '<path d="M320 420h160" fill="none"/><rect x="330" y="404" width="140" height="22" rx="8" fill="{fill}"/><path d="M400 404V300l-46-60" fill="none"/><path d="M286 228l76-52 46 66-76 52z" fill="#F7C531"/><circle cx="400" cy="300" r="12" fill="{fill}"/>',
        'table' => '<rect x="266" y="236" width="268" height="36" rx="8" fill="{fill}"/><path d="M300 272l-22 140M500 272l22 140M330 272l70 100 70-100" fill="none"/>',
        'setsquare' => '<path d="M286 410V196l214 214z" fill="{fill}"/><path d="M326 370v-80l80 80z" fill="#F7C531"/><path d="M286 250h18M286 300h18M286 350h18" fill="none" stroke-width="6"/>',
        'camera' => '<path d="M350 214l22-32h56l22 32" fill="{fill}"/><rect x="276" y="212" width="248" height="168" rx="22" fill="{fill}"/><circle cx="400" cy="296" r="60" fill="#F7C531"/><circle cx="400" cy="296" r="28" fill="{ink}"/><circle cx="484" cy="246" r="9" fill="{ink}" stroke="none"/>',
        'tent' => '<path d="M254 404 400 186l146 218z" fill="{fill}"/><path d="M400 186 356 404h88z" fill="#F7C531"/><path d="M232 404h336" fill="none"/>',
        'projector' => '<rect x="266" y="236" width="268" height="124" rx="22" fill="{fill}"/><circle cx="338" cy="298" r="42" fill="#F7C531"/><circle cx="338" cy="298" r="17" fill="{ink}"/><path d="M412 280h92M412 314h92" fill="none"/><path d="M300 360v34M500 360v34" fill="none"/>',
        'laptop' => '<rect x="298" y="186" width="204" height="146" rx="12" fill="{fill}"/><rect x="320" y="206" width="160" height="104" rx="6" fill="#F7C531"/><path d="M256 340h288l-22 42H278z" fill="{fill}"/><path d="M346 238l-18 18 18 18M454 238l18 18-18 18" fill="none" stroke-width="6"/>',
        'phone' => '<rect x="344" y="168" width="112" height="236" rx="22" fill="{fill}"/><rect x="360" y="198" width="80" height="166" rx="6" fill="#F7C531"/><path d="M386 384h28" fill="none"/>',
        'Textbooks' => '<rect x="292" y="320" width="216" height="52" rx="8" fill="{fill}"/><rect x="306" y="268" width="196" height="52" rx="8" fill="#F7C531"/><rect x="284" y="216" width="226" height="52" rx="8" fill="{fill}"/><path d="M318 216v52M318 320v52M478 268v52" fill="none"/>',
        'Electronics' => '<rect x="322" y="186" width="156" height="228" rx="20" fill="{fill}"/><rect x="344" y="208" width="112" height="50" rx="8" fill="#F7C531"/><g fill="{ink}" stroke="none"><circle cx="360" cy="290" r="11"/><circle cx="400" cy="290" r="11"/><circle cx="440" cy="290" r="11"/><circle cx="360" cy="330" r="11"/><circle cx="400" cy="330" r="11"/><circle cx="440" cy="330" r="11"/><circle cx="360" cy="370" r="11"/><circle cx="400" cy="370" r="11"/><circle cx="440" cy="370" r="11"/></g>',
        'Furniture' => '<path d="M338 330 326 424M462 330l12 94M350 330v60M450 330v60" fill="none"/><rect x="332" y="176" width="136" height="124" rx="16" fill="{fill}"/><rect x="314" y="296" width="172" height="36" rx="10" fill="{fill}"/>',
        'Clothing' => '<path d="M334 186 372 172c10 22 46 22 56 0l38 14 54 52-38 36-16-16v158H334V258l-16 16-38-36z" fill="{fill}"/><path d="M372 172c10 22 46 22 56 0" fill="none"/>',
        'Sports & Outdoors' => '<g transform="rotate(-32 400 300)"><ellipse cx="400" cy="244" rx="70" ry="92" fill="{fill}"/><path d="M400 152v184M352 196h96M340 244h120M352 292h96" fill="none" stroke-width="5"/><rect x="390" y="336" width="20" height="104" rx="8" fill="#F7C531"/></g>',
        'Stationery' => '<g transform="rotate(-38 400 300)"><rect x="262" y="270" width="226" height="60" rx="6" fill="{fill}"/><path d="M488 270l64 30-64 30z" fill="#F7C531"/><rect x="236" y="270" width="30" height="60" rx="8" fill="#BB3F5A"/></g>',
        'Musical Instruments' => '<g transform="rotate(-30 400 300)"><rect x="388" y="132" width="24" height="150" rx="6" fill="{fill}"/><rect x="380" y="112" width="40" height="34" rx="8" fill="{fill}"/><path d="M400 260c-40 0-58 22-50 48 6 18-34 22-34 62 0 40 40 58 84 58s84-18 84-58c0-40-40-44-34-62 8-26-10-48-50-48z" fill="{fill}"/><circle cx="400" cy="340" r="20" fill="{ink}"/></g>',
        'Tutoring' => '<path d="M322 286v58c22 26 134 26 156 0v-58" fill="{fill}"/><path d="M400 202l150 58-150 58-150-58z" fill="{fill}"/><path d="M528 268v76" fill="none"/><circle cx="528" cy="352" r="12" fill="#BB3F5A"/>',
        'Repairs & Services' => '<g transform="rotate(-40 400 300)"><rect x="352" y="282" width="196" height="40" rx="20" fill="{fill}"/><circle cx="324" cy="302" r="58" fill="{fill}"/><rect x="262" y="288" width="58" height="28" fill="{ground}" stroke="none"/><path d="M266 288h52v28h-52" fill="none"/></g>',
    ];
}
