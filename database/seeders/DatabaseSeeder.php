<?php

namespace Database\Seeders;

use App\Enums\AppointmentType;
use App\Enums\MeasurementType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with a demo designer account and
     * enough CRM/production data for the /dashboard/summary endpoint to
     * return realistic numbers matching the mobile dashboard mock:
     *   Today's Revenue: ₦2,400
     *   Outstanding Balances: ₦850 across 3 clients
     *   Orders in Production: 14 (4 due this week)
     *   2 deliveries due today, 2 appointments today.
     */
    public function run(): void
    {
        $designer = User::create([
            'name' => 'Alex Morgan',
            'email' => 'alex@stitchflow.test',
            'phone' => '+1 555 0100',
            'password' => Hash::make('password'),
            'role' => UserRole::Designer,
            'business_name' => 'Morgan Atelier',
            'trial_ends_at' => now()->addYear(),
        ]);

        if ($email = env('SUPER_ADMIN_EMAIL')) {
            User::updateOrCreate(['email' => $email], [
                'name' => env('SUPER_ADMIN_NAME', 'StitchFlow Admin'),
                'password' => Hash::make(env('SUPER_ADMIN_PASSWORD', 'ChangeMe123!')),
                'role' => UserRole::Designer,
                'business_name' => 'StitchFlow',
                'is_admin' => true,
                'trial_ends_at' => now()->addYears(10),
            ]);
        }

        $names = ['Marcus Thorne', 'Elena Rostova', 'David Chen', 'Sarah Jenkins', 'James Cooper'];

        /** @var array<int, Customer> $customers */
        $customers = [];
        foreach ($names as $i => $name) {
            $customers[] = Customer::create([
                'user_id' => $designer->id,
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
                'phone' => '+1 555 01'.str_pad((string) (10 + $i), 2, '0', STR_PAD_LEFT),
                'notes' => 'Demo client seeded for local development.',
                'birthday' => now()->subYears(25 + $i)->subDays($i * 17),
                'loyalty_points' => 10 * ($i + 1),
            ]);

            // Give each customer a starter measurement sheet.
            Measurement::create([
                'customer_id' => end($customers)->id,
                'type' => $i % 2 === 0 ? MeasurementType::Male : MeasurementType::Female,
                'fields' => [
                    'chest' => 38 + $i,
                    'waist' => 32 + $i,
                    'hip' => 40 + $i,
                    'shoulder' => 18,
                    'sleeve_length' => 24,
                ],
                'version' => 1,
                'notes' => 'Initial measurements.',
            ]);
        }

        [$marcus, $elena, $david, $sarah, $james] = $customers;
        $today = Carbon::today();

        // Orders "in production" (not yet delivered) - 14 total, 4 due this week.
        // Columns: customer, status, due_date, price, deposit_paid, balance_due
        $inProduction = [
            [$marcus, 'pending', $today->copy()->addDays(21), 800, 500, 300], // outstanding #1
            [$elena, 'measurement', $today->copy()->addDays(18), 700, 400, 300], // outstanding #2
            [$david, 'cutting', $today->copy()->addDays(16), 550, 300, 250], // outstanding #3
            [$sarah, 'sewing', $today->copy(), 900, 900, 0], // due today (delivery #1)
            [$james, 'embellishment', $today->copy(), 650, 650, 0], // due today (delivery #2)
            [$marcus, 'ironing', $today->copy()->addDays(2), 500, 500, 0], // due this week
            [$elena, 'quality_check', $today->copy()->addDays(4), 480, 480, 0], // due this week
            [$david, 'ready', $today->copy()->addDays(14), 620, 620, 0],
            [$sarah, 'pending', $today->copy()->addDays(20), 700, 700, 0],
            [$james, 'measurement', $today->copy()->addDays(25), 550, 550, 0],
            [$marcus, 'cutting', $today->copy()->addDays(30), 800, 800, 0],
            [$elena, 'sewing', $today->copy()->addDays(35), 720, 720, 0],
            [$david, 'embellishment', $today->copy()->addDays(40), 690, 690, 0],
            [$sarah, 'ironing', $today->copy()->addDays(45), 610, 610, 0],
        ];

        // Delivered orders, for realism (excluded from "in production" counts).
        $delivered = [
            [$james, 'delivered', $today->copy()->subDays(10), 500, 500, 0],
            [$marcus, 'delivered', $today->copy()->subDays(20), 450, 450, 0],
            [$elena, 'delivered', $today->copy()->subDays(30), 600, 600, 0],
            [$david, 'delivered', $today->copy()->subDays(15), 550, 550, 0],
            [$sarah, 'delivered', $today->copy()->subDays(25), 480, 480, 0],
            [$james, 'delivered', $today->copy()->subDays(35), 520, 520, 0],
        ];

        $createdOrders = [];

        foreach ([...$inProduction, ...$delivered] as [$customer, $status, $dueDate, $price, $deposit, $balance]) {
            $order = Order::create([
                'user_id' => $designer->id,
                'customer_id' => $customer->id,
                'title' => "{$customer->name}'s ".fake()->randomElement(['Kaftan', 'Suit', 'Gown', 'Agbada', 'Dress']),
                'description' => 'Demo order seeded for local development.',
                'status' => $status,
                'price' => $price,
                'deposit_paid' => $deposit,
                'balance_due' => $balance,
                'due_date' => $dueDate,
            ]);

            $order->statusHistory()->create([
                'status' => $status,
                'changed_at' => $order->created_at,
            ]);

            // Record the deposit as a historical (non-today) payment for realism.
            if ($deposit > 0) {
                Payment::create([
                    'order_id' => $order->id,
                    'amount' => $deposit,
                    'method' => fake()->randomElement(PaymentMethod::cases())->value,
                    'reference' => null,
                    'paid_at' => $today->copy()->subDays(3),
                ]);
            }

            $createdOrders[] = $order;
        }

        // Today's revenue: ₦2,400 across 3 payments recorded today.
        Payment::create([
            'order_id' => $createdOrders[7]->id, // David, "ready"
            'amount' => 1000,
            'method' => PaymentMethod::Card->value,
            'reference' => 'TXN-1001',
            'paid_at' => now(),
        ]);
        Payment::create([
            'order_id' => $createdOrders[8]->id, // Sarah, "pending"
            'amount' => 800,
            'method' => PaymentMethod::Transfer->value,
            'reference' => 'TXN-1002',
            'paid_at' => now(),
        ]);
        Payment::create([
            'order_id' => $createdOrders[9]->id, // James, "measurement"
            'amount' => 600,
            'method' => PaymentMethod::Cash->value,
            'reference' => null,
            'paid_at' => now(),
        ]);

        // 2 appointments today + 3 upcoming, for the dashboard's appointments list.
        Appointment::create([
            'user_id' => $designer->id,
            'customer_id' => $marcus->id,
            'title' => 'Fitting session',
            'type' => AppointmentType::Fitting,
            'starts_at' => now()->addHours(2),
            'ends_at' => now()->addHours(2)->addMinutes(30),
            'notes' => 'Second fitting for the kaftan.',
        ]);
        Appointment::create([
            'user_id' => $designer->id,
            'customer_id' => $elena->id,
            'title' => 'New client consultation',
            'type' => AppointmentType::Consultation,
            'starts_at' => now()->addHours(5),
            'ends_at' => now()->addHours(5)->addMinutes(30),
            'notes' => 'Discuss gown design and fabric options.',
        ]);
        Appointment::create([
            'user_id' => $designer->id,
            'customer_id' => $david->id,
            'title' => 'Fabric selection',
            'type' => AppointmentType::FabricSelection,
            'starts_at' => now()->addDays(2)->setTime(11, 0),
            'ends_at' => now()->addDays(2)->setTime(11, 30),
        ]);
        Appointment::create([
            'user_id' => $designer->id,
            'customer_id' => $sarah->id,
            'title' => 'Order delivery',
            'type' => AppointmentType::Delivery,
            'starts_at' => now()->addDays(3)->setTime(15, 0),
            'ends_at' => now()->addDays(3)->setTime(15, 30),
        ]);
        Appointment::create([
            'user_id' => $designer->id,
            'customer_id' => $james->id,
            'title' => 'Follow-up call',
            'type' => AppointmentType::Other,
            'starts_at' => now()->addDays(5)->setTime(9, 0),
            'ends_at' => now()->addDays(5)->setTime(9, 15),
        ]);

        // A demo customer-role login, linked to Sarah Jenkins' CRM record so
        // her orders/measurements show up when browsing the customer app.
        $sarahAccount = User::create([
            'name' => 'Sarah Jenkins',
            'email' => 'sarah@stitchflow.test',
            'phone' => '+1 555 0199',
            'password' => Hash::make('password'),
            'role' => UserRole::Customer,
        ]);
        $sarah->update(['customer_user_id' => $sarahAccount->id]);
    }
}
