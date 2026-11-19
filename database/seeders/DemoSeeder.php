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
use Illuminate\Support\Facades\Hash;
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
        ['BRAC University hoodie (M)', 'Clothing', 'sale', 'like_new', 700, 'Navy blue, worn twice.', 'Cafeteria'],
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

    private const CATEGORY_COLORS = [
        'Textbooks' => ['#E8F0FE', '#1A56DB'],
        'Electronics' => ['#E6F6F4', '#0F766E'],
        'Furniture' => ['#FDF2E6', '#B45309'],
        'Clothing' => ['#FCE8F3', '#BE185D'],
        'Sports & Outdoors' => ['#EAF7E8', '#15803D'],
        'Stationery' => ['#F3E8FF', '#7E22CE'],
        'Musical Instruments' => ['#FFF1E6', '#C2410C'],
        'Tutoring' => ['#E0F2FE', '#0369A1'],
        'Repairs & Services' => ['#F1F5F9', '#334155'],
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

        $named = collect([
            ['Nusrat Jahan', 'nusrat'],
            ['Tanvir Ahmed', 'tanvir'],
            ['Farhan Hossain', 'farhan'],
            ['Sadia Islam', 'sadia'],
            ['Rafiq Karim', 'rafiq'],
            ['Mehjabin Chowdhury', 'mehjabin'],
        ])->map(fn (array $u) => User::factory()->create([
            'name' => $u[0],
            'email' => $u[1].'@g.bracu.ac.bd',
        ]));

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
            'handover_code_hash' => Hash::make('482913'),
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
        ]);

        AdminAction::factory()->create([
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action' => 'warn',
            'target_type' => 'user',
            'target_id' => $listings[10]->user_id,
            'note' => 'Warned about duplicate listings.',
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

    private function placeholderSvg(string $title, string $category): string
    {
        [$bg, $fg] = self::CATEGORY_COLORS[$category] ?? ['#F1F5F9', '#334155'];
        $initials = e(Str::of($title)->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode(''));
        $label = e($category);

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600">
              <rect width="800" height="600" fill="{$bg}"/>
              <text x="400" y="320" font-family="system-ui, sans-serif" font-size="160" font-weight="700" fill="{$fg}" text-anchor="middle">{$initials}</text>
              <text x="400" y="420" font-family="system-ui, sans-serif" font-size="32" fill="{$fg}" opacity="0.7" text-anchor="middle">{$label}</text>
            </svg>
            SVG;
    }
}
