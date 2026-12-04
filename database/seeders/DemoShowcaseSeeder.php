<?php

namespace Database\Seeders;

use App\Enums\CashierShiftStatus;
use App\Enums\CashMovementType;
use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ReceiptType;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Enums\TableSessionStatus;
use App\Enums\TableStatus;
use App\Models\Branch;
use App\Models\BranchMenuPublication;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\QrToken;
use App\Models\Receipt;
use App\Models\Restaurant;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionInvoiceItem;
use App\Models\SubscriptionTransaction;
use App\Models\TableSession;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Settings\RestaurantSettings;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoShowcaseSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private array $qrRawTokens = [];

    /**
     * @var array<string, MenuItem>
     */
    private array $menuItems = [];

    /**
     * @var array<int, array<string, ModifierOption>>
     */
    private array $modifierOptionsByGroup = [];

    public function run(): void
    {
        $tenant = Tenant::withoutGlobalScope(TenantScope::class)
            ->where('slug', 'saola-bistro')
            ->firstOrFail();

        $restaurant = Restaurant::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        $branches = Branch::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->whereIn('slug', ['mikocheni', 'masaki'])
            ->get()
            ->keyBy('slug');

        if (! $branches->has('mikocheni') || ! $branches->has('masaki')) {
            $this->command?->error('Expected demo branches mikocheni and masaki were not found.');

            return;
        }

        $users = User::query()
            ->whereIn('email', [
                'platform@saolaserve.test',
                'owner@saolabistro.test',
                'manager@saolabistro.test',
                'cashier@saolabistro.test',
                'kitchen@saolabistro.test',
            ])
            ->get()
            ->keyBy('email');

        $owner = $users->get('owner@saolabistro.test');
        $manager = $users->get('manager@saolabistro.test');
        $cashier = $users->get('cashier@saolabistro.test');
        $kitchen = $users->get('kitchen@saolabistro.test');

        if (! $owner || ! $manager || ! $cashier || ! $kitchen) {
            $this->command?->error('Expected demo staff accounts were not found.');

            return;
        }

        $ownerMembership = TenantMembership::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $owner->id)
            ->firstOrFail();

        app(TenantContext::class)->set($tenant, $ownerMembership);

        DB::transaction(function () use ($tenant, $restaurant, $branches, $owner, $manager, $cashier, $kitchen): void {
            $this->cleanupTenantOperationalData($tenant->id);
            $this->seedTenantSettings($tenant, $owner);
            $menu = $this->seedMenu($tenant, $restaurant, $branches, $owner);
            $tables = $this->seedTables($tenant, $branches);
            $this->seedQrTokens($tenant, $branches, $tables, $owner);
            $this->seedBillingDemo($tenant, $owner);
            $this->seedOrdersAndOperations($tenant, $restaurant, $branches, $menu, $tables, $owner, $manager, $cashier, $kitchen);
        });

        $this->command?->info('Demo showcase data seeded for tenant saola-bistro.');
        foreach ($this->qrRawTokens as $label => $raw) {
            $this->command?->line("QR {$label}: ".url('/menu/'.$raw));
        }
        $this->command?->line('Demo logins: platform@saolaserve.test / owner@saolabistro.test / manager@saolabistro.test / cashier@saolabistro.test / kitchen@saolabistro.test (password: password)');
    }

    private function cleanupTenantOperationalData(int $tenantId): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $tablesWithTenantId = [
            'order_item_modifiers',
            'order_items',
            'order_status_histories',
            'payments',
            'refunds',
            'receipts',
            'cash_movements',
            'cashier_shifts',
            'table_sessions',
            'orders',
            'branch_menu_publications',
            'branch_menu_availability',
            'menu_item_modifier_groups',
            'menu_item_images',
            'menu_items',
            'modifier_options',
            'modifier_groups',
            'menu_categories',
            'qr_tokens',
            'dining_tables',
            'number_sequences',
            'subscription_credit_ledger_entries',
            'subscription_credit_notes',
            'subscription_invoices',
            'subscription_transactions',
        ];

        foreach ($tablesWithTenantId as $table) {
            DB::table($table)->where('tenant_id', $tenantId)->delete();
        }

        DB::table('subscription_credit_note_items')
            ->whereIn('subscription_credit_note_id', function ($query) use ($tenantId): void {
                $query->select('id')->from('subscription_credit_notes')->where('tenant_id', $tenantId);
            })
            ->delete();

        DB::table('subscription_invoice_items')
            ->whereIn('subscription_invoice_id', function ($query) use ($tenantId): void {
                $query->select('id')->from('subscription_invoices')->where('tenant_id', $tenantId);
            })
            ->delete();

        DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->whereIn('notifiable_id', function ($query) use ($tenantId): void {
                $query->select('user_id')
                    ->from('tenant_memberships')
                    ->where('tenant_id', $tenantId);
            })
            ->delete();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function seedTenantSettings(Tenant $tenant, User $owner): void
    {
        RestaurantSettings::for($tenant)->putMany([
            'address_line' => 'Mikocheni B, Dar es Salaam',
            'city' => 'Dar es Salaam',
            'website' => 'https://saolabistro.test',
            'tax_enabled' => true,
            'tax_rate' => 18.0,
            'tax_inclusive' => false,
            'service_charge_enabled' => true,
            'service_charge_rate' => 5.0,
            'default_order_type' => 'dine_in',
            'locale' => 'en',
            'business_hours' => RestaurantSettings::DEFAULT_HOURS,
        ], $owner->id);
    }

    /**
     * @param  Collection<string, Branch>  $branches
     * @return array{categories: array<string, MenuCategory>, items: array<string, MenuItem>}
     */
    private function seedMenu(Tenant $tenant, Restaurant $restaurant, $branches, User $owner): array
    {
        $categoryDefs = [
            'breakfast' => ['Breakfast', 'Morning favorites and light starts', 1],
            'mains' => ['Mains', 'Signature plates and hearty meals', 2],
            'grills' => ['Grills', 'Charcoal-grilled specials', 3],
            'drinks' => ['Drinks', 'Refreshing hot and cold beverages', 4],
            'desserts' => ['Desserts', 'Sweet finishes', 5],
        ];

        $categories = [];
        foreach ($categoryDefs as $key => [$name, $description, $sort]) {
            $categories[$key] = MenuCategory::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'restaurant_id' => $restaurant->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => $description,
                'sort_order' => $sort,
                'is_active' => true,
            ]);
        }

        $sizeGroup = ModifierGroup::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'name' => 'Size',
            'selection_type' => ModifierGroup::TYPE_SINGLE,
            'min_select' => 1,
            'max_select' => 1,
            'is_required' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $this->seedOptions($tenant, $sizeGroup, [
            ['Regular', 0, 1],
            ['Large', 2500, 2],
        ]);

        $spiceGroup = ModifierGroup::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'name' => 'Spice Level',
            'selection_type' => ModifierGroup::TYPE_SINGLE,
            'min_select' => 1,
            'max_select' => 1,
            'is_required' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $this->seedOptions($tenant, $spiceGroup, [
            ['Mild', 0, 1],
            ['Medium', 0, 2],
            ['Hot', 0, 3],
        ]);

        $extrasGroup = ModifierGroup::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'name' => 'Extras',
            'selection_type' => ModifierGroup::TYPE_MULTIPLE,
            'min_select' => 0,
            'max_select' => 3,
            'is_required' => false,
            'is_active' => true,
            'sort_order' => 3,
        ]);
        $this->seedOptions($tenant, $extrasGroup, [
            ['Extra Cheese', 1500, 1],
            ['Avocado', 2000, 2],
            ['Fried Egg', 1000, 3],
        ]);

        $itemDefs = [
            ['key' => 'chapati-eggs', 'category' => 'breakfast', 'name' => 'Chapati & Eggs', 'price' => 6500, 'desc' => 'Fresh chapati served with two spiced eggs.', 'prep' => 10, 'featured' => true, 'groups' => [$extrasGroup]],
            ['key' => 'maandazi-chai', 'category' => 'breakfast', 'name' => 'Maandazi & Chai', 'price' => 4500, 'desc' => 'Swahili doughnuts with spiced tea.', 'prep' => 8, 'featured' => false, 'groups' => []],
            ['key' => 'fruit-platter', 'category' => 'breakfast', 'name' => 'Tropical Fruit Platter', 'price' => 7000, 'desc' => 'Seasonal pineapple, mango, watermelon and passion fruit.', 'prep' => 7, 'featured' => false, 'groups' => []],
            ['key' => 'chicken-pilau', 'category' => 'mains', 'name' => 'Chicken Pilau', 'price' => 12000, 'desc' => 'Aromatic spiced rice with tender chicken.', 'prep' => 20, 'featured' => true, 'groups' => [$spiceGroup, $extrasGroup]],
            ['key' => 'beef-biryani', 'category' => 'mains', 'name' => 'Beef Biryani', 'price' => 13500, 'desc' => 'Slow-cooked beef biryani with kachumbari.', 'prep' => 25, 'featured' => true, 'groups' => [$spiceGroup]],
            ['key' => 'veggie-curry', 'category' => 'mains', 'name' => 'Coconut Vegetable Curry', 'price' => 11000, 'desc' => 'Seasonal vegetables in coconut curry sauce.', 'prep' => 18, 'featured' => false, 'groups' => [$spiceGroup]],
            ['key' => 'grilled-chicken', 'category' => 'grills', 'name' => 'Grilled Chicken Quarter', 'price' => 14000, 'desc' => 'Charcoal-grilled chicken with house sauce.', 'prep' => 22, 'featured' => true, 'groups' => [$spiceGroup, $extrasGroup]],
            ['key' => 'mishkaki', 'category' => 'grills', 'name' => 'Beef Mishkaki Skewers', 'price' => 15000, 'desc' => 'Marinated beef skewers with grilled vegetables.', 'prep' => 20, 'featured' => false, 'groups' => [$spiceGroup]],
            ['key' => 'grilled-tilapia', 'category' => 'grills', 'name' => 'Grilled Tilapia', 'price' => 16500, 'desc' => 'Whole tilapia with lemon and chili.', 'prep' => 25, 'featured' => false, 'groups' => [$spiceGroup]],
            ['key' => 'passion-juice', 'category' => 'drinks', 'name' => 'Fresh Passion Juice', 'price' => 4500, 'desc' => 'Freshly pressed passion fruit juice.', 'prep' => 5, 'featured' => false, 'groups' => [$sizeGroup]],
            ['key' => 'mango-smoothie', 'category' => 'drinks', 'name' => 'Mango Smoothie', 'price' => 6000, 'desc' => 'Mango, yogurt and honey blend.', 'prep' => 5, 'featured' => true, 'groups' => [$sizeGroup]],
            ['key' => 'spiced-chai', 'category' => 'drinks', 'name' => 'Spiced Chai', 'price' => 3500, 'desc' => 'House spiced tea with milk.', 'prep' => 4, 'featured' => false, 'groups' => [$sizeGroup]],
            ['key' => 'soda', 'category' => 'drinks', 'name' => 'Soft Drink', 'price' => 2500, 'desc' => 'Assorted bottled soft drinks.', 'prep' => 1, 'featured' => false, 'groups' => []],
            ['key' => 'coconut-cake', 'category' => 'desserts', 'name' => 'Coconut Cake Slice', 'price' => 5500, 'desc' => 'Moist coconut cake with cream.', 'prep' => 3, 'featured' => false, 'groups' => []],
            ['key' => 'vitumbua', 'category' => 'desserts', 'name' => 'Vitumbua & Cardamom', 'price' => 5000, 'desc' => 'Warm rice pancakes with cardamom.', 'prep' => 6, 'featured' => true, 'groups' => []],
        ];

        $items = [];
        foreach ($itemDefs as $index => $def) {
            $item = MenuItem::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'restaurant_id' => $restaurant->id,
                'category_id' => $categories[$def['category']]->id,
                'sku' => strtoupper('SB-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)),
                'name' => $def['name'],
                'slug' => Str::slug($def['name']),
                'description' => $def['desc'],
                'base_price' => $def['price'],
                'currency' => $tenant->default_currency ?? 'TZS',
                'preparation_time_minutes' => $def['prep'],
                'is_available' => true,
                'is_active' => true,
                'is_featured' => $def['featured'],
                'sort_order' => $index + 1,
            ]);

            foreach ($def['groups'] as $groupIndex => $group) {
                DB::table('menu_item_modifier_groups')->insert([
                    'tenant_id' => $tenant->id,
                    'menu_item_id' => $item->id,
                    'modifier_group_id' => $group->id,
                    'sort_order' => $groupIndex,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ($branches as $branch) {
                BranchMenuPublication::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch->id,
                    'menu_item_id' => $item->id,
                    'publication_status' => BranchMenuPublication::STATUS_PUBLISHED,
                    'published_at' => now()->subDay(),
                    'published_by' => $owner->id,
                    'sync_status' => BranchMenuPublication::SYNC_SYNCED,
                ]);
            }

            $items[$def['key']] = $item;
        }

        $this->menuItems = $items;
        $this->modifierOptionsByGroup = [];
        foreach ([$sizeGroup, $spiceGroup, $extrasGroup] as $group) {
            $this->modifierOptionsByGroup[$group->id] = ModifierOption::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('modifier_group_id', $group->id)
                ->get()
                ->keyBy('name')
                ->all();
        }

        return ['categories' => $categories, 'items' => $items];
    }

    /**
     * @param  array<int, array{0:string,1:int|float,2:int}>  $options
     */
    private function seedOptions(Tenant $tenant, ModifierGroup $group, array $options): void
    {
        foreach ($options as [$name, $price, $sort]) {
            ModifierOption::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'modifier_group_id' => $group->id,
                'name' => $name,
                'price_adjustment' => $price,
                'is_available' => true,
                'sort_order' => $sort,
            ]);
        }
    }

    /**
     * @param  Collection<string, Branch>  $branches
     * @return array<string, array<string, DiningTable>>
     */
    private function seedTables(Tenant $tenant, $branches): array
    {
        $tableDefs = [
            'mikocheni' => [
                ['M1', 'Window 1', 2, 'Indoor', TableStatus::Available, 1],
                ['M2', 'Window 2', 2, 'Indoor', TableStatus::Available, 2],
                ['M3', 'Family 1', 4, 'Indoor', TableStatus::Occupied, 3],
                ['M4', 'Family 2', 4, 'Indoor', TableStatus::Available, 4],
                ['M5', 'Patio 1', 6, 'Patio', TableStatus::Reserved, 5],
                ['M6', 'Counter', 2, 'Counter', TableStatus::Available, 6],
            ],
            'masaki' => [
                ['S1', 'Lounge 1', 2, 'Indoor', TableStatus::Available, 1],
                ['S2', 'Lounge 2', 4, 'Indoor', TableStatus::Occupied, 2],
                ['S3', 'Terrace 1', 4, 'Terrace', TableStatus::Available, 3],
                ['S4', 'Terrace 2', 6, 'Terrace', TableStatus::Available, 4],
                ['S5', 'VIP', 8, 'VIP', TableStatus::Available, 5],
            ],
        ];

        $tables = [];
        foreach ($tableDefs as $branchKey => $defs) {
            $branch = $branches[$branchKey];
            foreach ($defs as [$number, $name, $capacity, $area, $status, $sort]) {
                $tables[$branchKey][$number] = DiningTable::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch->id,
                    'table_number' => $number,
                    'name' => $name,
                    'capacity' => $capacity,
                    'area' => $area,
                    'status' => $status->value,
                    'is_active' => true,
                    'sort_order' => $sort,
                ]);
            }
        }

        return $tables;
    }

    /**
     * @param  Collection<string, Branch>  $branches
     * @param  array<string, array<string, DiningTable>>  $tables
     */
    private function seedQrTokens(Tenant $tenant, $branches, array $tables, User $owner): void
    {
        foreach ($branches as $key => $branch) {
            [$token, $raw] = QrToken::issue([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'dining_table_id' => null,
                'token_type' => 'branch',
                'created_by' => $owner->id,
            ]);
            $this->qrRawTokens['branch:'.$key] = $raw;
        }

        foreach ($tables as $branchKey => $branchTables) {
            foreach ($branchTables as $tableNumber => $table) {
                [$token, $raw] = QrToken::issue([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $table->branch_id,
                    'dining_table_id' => $table->id,
                    'token_type' => 'table',
                    'created_by' => $owner->id,
                ]);
                $this->qrRawTokens['table:'.$branchKey.':'.$tableNumber] = $raw;
            }
        }
    }

    private function seedBillingDemo(Tenant $tenant, User $owner): void
    {
        $subscription = Subscription::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('is_current', true)
            ->first();

        if (! $subscription) {
            return;
        }

        $periodStart = Carbon::parse($subscription->current_period_starts_at ?? now()->startOfMonth());
        $periodEnd = Carbon::parse($subscription->current_period_ends_at ?? now()->addMonth());
        $invoice = SubscriptionInvoice::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'INV-'.now()->format('Y').'-DEMO01',
            'status' => SubscriptionInvoiceStatus::Paid->value,
            'currency' => $subscription->currency ?? 'TZS',
            'issue_date' => $periodStart->toDateString(),
            'due_date' => $periodStart->copy()->addDays(7)->toDateString(),
            'billing_period_start' => $periodStart->toDateString(),
            'billing_period_end' => $periodEnd->toDateString(),
            'subtotal' => $subscription->price_amount,
            'discount_total' => '0.00',
            'tax_total' => '0.00',
            'total' => $subscription->price_amount,
            'amount_paid' => $subscription->price_amount,
            'balance_due' => '0.00',
            'notes' => 'Demo subscription invoice for showcase.',
            'issued_at' => $periodStart->copy()->addHour(),
            'paid_at' => $periodStart->copy()->addHours(2),
            'created_by_user_id' => $owner->id,
        ]);

        SubscriptionInvoiceItem::query()->create([
            'subscription_invoice_id' => $invoice->id,
            'description' => 'Starter plan - monthly subscription',
            'item_type' => 'subscription',
            'quantity' => '1.00',
            'unit_price' => $subscription->price_amount,
            'discount_amount' => '0.00',
            'tax_amount' => '0.00',
            'line_total' => $subscription->price_amount,
        ]);

        SubscriptionTransaction::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'transaction_number' => 'SUB-TXN-DEMO01',
            'transaction_type' => SubscriptionTransactionType::Charge->value,
            'amount' => $subscription->price_amount,
            'currency' => $subscription->currency ?? 'TZS',
            'status' => SubscriptionTransactionStatus::Succeeded->value,
            'payment_provider' => 'manual',
            'provider_reference' => 'DEMO-PAID-001',
            'paid_at' => $periodStart->copy()->addHours(2),
            'metadata' => ['demo' => true, 'invoice_id' => $invoice->id],
        ]);
    }

    /**
     * @param  array{categories: array<string, MenuCategory>, items: array<string, MenuItem>}  $menu
     * @param  array<string, array<string, DiningTable>>  $tables
     * @param  Collection<string, Branch>  $branches
     */
    private function seedOrdersAndOperations(
        Tenant $tenant,
        Restaurant $restaurant,
        $branches,
        array $menu,
        array $tables,
        User $owner,
        User $manager,
        User $cashier,
        User $kitchen,
    ): void {
        $paymentMethods = PaymentMethod::query()->whereIn('code', ['cash', 'mobile_money'])->get()->keyBy('code');
        $cash = $paymentMethods->get('cash');
        $mobile = $paymentMethods->get('mobile_money');

        $mikocheni = $branches['mikocheni'];
        $masaki = $branches['masaki'];

        $mikoShift = $this->seedShift($tenant, $mikocheni, $cashier, $owner, $cash, true);
        $this->seedShift($tenant, $masaki, $manager, $owner, $cash, false);

        $sessionM3 = $this->openSession($tenant, $mikocheni, $tables['mikocheni']['M3'], $cashier, 3, 'Window family, prefers quick service.');
        $sessionS2 = $this->openSession($tenant, $masaki, $tables['masaki']['S2'], $manager, 2, 'Business lunch.');

        $this->createOrder($tenant, $restaurant, $mikocheni, $tables['mikocheni']['M3'], $sessionM3, $cashier, $cash, [
            'order_number' => 'MIK-DEMO-0001',
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
            'order_type' => 'dine_in',
            'source' => 'pos',
            'customer_name' => 'Neema Joseph',
            'items' => [
                ['key' => 'grilled-chicken', 'qty' => 1, 'modifiers' => ['Spice Level' => 'Medium'], 'kitchen' => KitchenStatus::Served],
                ['key' => 'passion-juice', 'qty' => 2, 'modifiers' => ['Size' => 'Regular'], 'kitchen' => KitchenStatus::Served],
            ],
            'payments' => [['method' => $cash, 'amount' => null, 'status' => PaymentTransactionStatus::Succeeded, 'shift' => $mikoShift]],
            'receipt' => true,
            'created_at' => now()->subHours(5),
        ]);

        $this->createOrder($tenant, $restaurant, $mikocheni, $tables['mikocheni']['M3'], $sessionM3, $cashier, $cash, [
            'order_number' => 'MIK-DEMO-0002',
            'status' => OrderStatus::Preparing,
            'payment_status' => PaymentStatus::Unpaid,
            'order_type' => 'dine_in',
            'source' => 'qr',
            'customer_name' => 'Neema Joseph',
            'items' => [
                ['key' => 'chicken-pilau', 'qty' => 2, 'modifiers' => ['Spice Level' => 'Mild'], 'kitchen' => KitchenStatus::Preparing],
                ['key' => 'mango-smoothie', 'qty' => 1, 'modifiers' => ['Size' => 'Large'], 'kitchen' => KitchenStatus::New],
            ],
            'payments' => [],
            'receipt' => false,
            'created_at' => now()->subMinutes(35),
        ]);

        $this->createOrder($tenant, $restaurant, $mikocheni, null, null, $cashier, $mobile, [
            'order_number' => 'MIK-DEMO-0003',
            'status' => OrderStatus::Ready,
            'payment_status' => PaymentStatus::Paid,
            'order_type' => 'takeaway',
            'source' => 'pos',
            'customer_name' => 'Asha Ally',
            'items' => [
                ['key' => 'beef-biryani', 'qty' => 1, 'modifiers' => ['Spice Level' => 'Hot'], 'kitchen' => KitchenStatus::Ready],
                ['key' => 'soda', 'qty' => 1, 'modifiers' => [], 'kitchen' => KitchenStatus::Ready],
            ],
            'payments' => [['method' => $mobile, 'amount' => null, 'status' => PaymentTransactionStatus::Succeeded, 'reference' => 'MM-DEMO-001']],
            'receipt' => true,
            'created_at' => now()->subMinutes(20),
        ]);

        $this->createOrder($tenant, $restaurant, $masaki, $tables['masaki']['S2'], $sessionS2, $manager, $cash, [
            'order_number' => 'MAS-DEMO-0001',
            'status' => OrderStatus::Served,
            'payment_status' => PaymentStatus::Unpaid,
            'order_type' => 'dine_in',
            'source' => 'qr',
            'customer_name' => 'Daniel Kimaro',
            'items' => [
                ['key' => 'grilled-tilapia', 'qty' => 1, 'modifiers' => ['Spice Level' => 'Medium'], 'kitchen' => KitchenStatus::Served],
                ['key' => 'coconut-cake', 'qty' => 1, 'modifiers' => [], 'kitchen' => KitchenStatus::Served],
                ['key' => 'spiced-chai', 'qty' => 2, 'modifiers' => ['Size' => 'Regular'], 'kitchen' => KitchenStatus::Served],
            ],
            'payments' => [],
            'receipt' => false,
            'created_at' => now()->subMinutes(50),
        ]);

        $this->createOrder($tenant, $restaurant, $masaki, null, null, $manager, $mobile, [
            'order_number' => 'MAS-DEMO-0002',
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
            'order_type' => 'takeaway',
            'source' => 'pos',
            'customer_name' => 'Lilian Mwaipopo',
            'items' => [
                ['key' => 'veggie-curry', 'qty' => 1, 'modifiers' => ['Spice Level' => 'Mild'], 'kitchen' => KitchenStatus::Served],
                ['key' => 'vitumbua', 'qty' => 1, 'modifiers' => [], 'kitchen' => KitchenStatus::Served],
            ],
            'payments' => [['method' => $mobile, 'amount' => null, 'status' => PaymentTransactionStatus::Succeeded, 'reference' => 'MM-DEMO-002']],
            'receipt' => true,
            'created_at' => now()->subHours(2),
        ]);

        $this->createOrder($tenant, $restaurant, $mikocheni, null, null, $cashier, $cash, [
            'order_number' => 'MIK-DEMO-0004',
            'status' => OrderStatus::Cancelled,
            'payment_status' => PaymentStatus::Unpaid,
            'order_type' => 'takeaway',
            'source' => 'pos',
            'customer_name' => 'Walk-in customer',
            'items' => [
                ['key' => 'fruit-platter', 'qty' => 1, 'modifiers' => [], 'kitchen' => KitchenStatus::Cancelled],
            ],
            'payments' => [],
            'receipt' => false,
            'created_at' => now()->subHours(3),
            'cancel_reason' => 'Customer changed mind before preparation.',
        ]);

        $this->command?->line('Kitchen user '.$kitchen->email.' can view live preparing/ready tickets.');
    }

    private function seedShift(Tenant $tenant, Branch $branch, User $cashier, User $openedBy, ?PaymentMethod $cashMethod, bool $open): CashierShift
    {
        $shift = CashierShift::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'user_id' => $cashier->id,
            'shift_number' => 'SHF-DEMO-'.$branch->code.'-'.($open ? 'OPEN' : 'CLOSED'),
            'status' => $open ? CashierShiftStatus::Open->value : CashierShiftStatus::Closed->value,
            'opening_cash' => '50000.00',
            'expected_cash' => '50000.00',
            'counted_cash' => $open ? null : '50000.00',
            'variance' => $open ? null : '0.00',
            'opened_at' => now()->subHours($open ? 4 : 30),
            'closed_at' => $open ? null : now()->subHours(22),
            'opened_by' => $openedBy->id,
            'closed_by' => $open ? null : $openedBy->id,
            'closing_note' => $open ? null : 'Demo closed shift with balanced cash.',
        ]);

        if ($open) {
            CashMovement::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'cashier_shift_id' => $shift->id,
                'movement_type' => CashMovementType::CashIn->value,
                'amount' => '10000.00',
                'reason' => 'Float top-up for busy lunch service',
                'recorded_by_user_id' => $openedBy->id,
                'created_at' => now()->subHours(2),
            ]);
            $shift->forceFill(['expected_cash' => '60000.00'])->save();
        }

        return $shift;
    }

    private function openSession(Tenant $tenant, Branch $branch, DiningTable $table, User $actor, int $guestCount, ?string $notes): TableSession
    {
        $session = TableSession::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'dining_table_id' => $table->id,
            'session_number' => 'TS-DEMO-'.$table->table_number,
            'status' => TableSessionStatus::Open->value,
            'guest_count' => $guestCount,
            'opened_by' => $actor->id,
            'opened_at' => now()->subMinutes(70),
            'notes' => $notes,
        ]);

        $table->forceFill(['status' => TableStatus::Occupied->value])->save();

        return $session;
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function createOrder(
        Tenant $tenant,
        Restaurant $restaurant,
        Branch $branch,
        ?DiningTable $table,
        ?TableSession $session,
        User $placedBy,
        ?PaymentMethod $defaultMethod,
        array $spec,
    ): Order {
        $createdAt = $spec['created_at'] ?? now();
        $lines = [];
        $subtotal = 0.0;

        foreach ($spec['items'] as $line) {
            /** @var MenuItem $item */
            $item = $this->menuItems[$line['key']];
            $qty = (int) ($line['qty'] ?? 1);
            $selections = $this->resolveSelections($item, $line['modifiers'] ?? []);
            $modifierTotal = collect($selections)->sum(fn (array $sel): float => (float) $sel['option']->price_adjustment);
            $unit = (float) $item->base_price;
            $lineTotal = ($unit + $modifierTotal) * $qty;
            $subtotal += $lineTotal;
            $lines[] = [
                'item' => $item,
                'qty' => $qty,
                'selections' => $selections,
                'modifier_total' => $modifierTotal,
                'unit' => $unit,
                'line_total' => $lineTotal,
                'kitchen' => $line['kitchen'] ?? KitchenStatus::New,
            ];
        }

        $tax = round($subtotal * 0.18, 2);
        $service = round($subtotal * 0.05, 2);
        $grand = round($subtotal + $tax + $service, 2);

        $order = Order::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'restaurant_id' => $restaurant->id,
            'table_session_id' => $session?->id,
            'dining_table_id' => $table?->id,
            'order_number' => $spec['order_number'],
            'order_type' => $spec['order_type'],
            'source' => $spec['source'],
            'status' => $spec['status']->value,
            'payment_status' => $spec['payment_status']->value,
            'customer_name' => $spec['customer_name'] ?? null,
            'subtotal' => $this->money($subtotal),
            'discount_total' => '0.00',
            'tax_total' => $this->money($tax),
            'service_charge_total' => $this->money($service),
            'delivery_fee' => '0.00',
            'grand_total' => $this->money($grand),
            'amount_paid' => '0.00',
            'amount_refunded' => '0.00',
            'balance_due' => $this->money($grand),
            'currency' => $tenant->default_currency ?? 'TZS',
            'placed_by_user_id' => $placedBy->id,
            'customer_tracking_hash' => hash('sha256', Str::random(40)),
            'confirmed_at' => in_array($spec['status'], [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Served, OrderStatus::Completed], true) ? $createdAt->copy()->addMinutes(2) : null,
            'completed_at' => $spec['status'] === OrderStatus::Completed ? $createdAt->copy()->addMinutes(45) : null,
            'cancelled_at' => $spec['status'] === OrderStatus::Cancelled ? $createdAt->copy()->addMinutes(10) : null,
            'cancellation_reason' => $spec['cancel_reason'] ?? null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        foreach ($lines as $index => $line) {
            $orderItem = OrderItem::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'order_id' => $order->id,
                'menu_item_id' => $line['item']->id,
                'category_id' => $line['item']->category_id,
                'category_name' => $line['item']->category?->name,
                'item_name' => $line['item']->name,
                'item_description' => $line['item']->description,
                'sku_snapshot' => $line['item']->sku,
                'quantity' => $line['qty'],
                'unit_price' => $this->money($line['unit']),
                'modifier_total' => $this->money($line['modifier_total']),
                'discount_total' => '0.00',
                'tax_total' => '0.00',
                'line_total' => $this->money($line['line_total']),
                'currency' => $tenant->default_currency ?? 'TZS',
                'kitchen_status' => $line['kitchen']->value,
                'sort_order' => $index,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            foreach ($line['selections'] as $selection) {
                OrderItemModifier::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $tenant->id,
                    'order_item_id' => $orderItem->id,
                    'modifier_group_id' => $selection['group']->id,
                    'modifier_option_id' => $selection['option']->id,
                    'group_name' => $selection['group']->name,
                    'option_name' => $selection['option']->name,
                    'price_adjustment' => $selection['option']->price_adjustment,
                    'quantity' => 1,
                    'created_at' => $createdAt,
                ]);
            }
        }

        $history = [
            [null, OrderStatus::Pending->value, $createdAt],
        ];
        if (in_array($spec['status'], [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Served, OrderStatus::Completed], true)) {
            $history[] = [OrderStatus::Pending->value, OrderStatus::Confirmed->value, $createdAt->copy()->addMinutes(2)];
        }
        if (in_array($spec['status'], [OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Served, OrderStatus::Completed], true)) {
            $history[] = [OrderStatus::Confirmed->value, OrderStatus::Preparing->value, $createdAt->copy()->addMinutes(5)];
        }
        if (in_array($spec['status'], [OrderStatus::Ready, OrderStatus::Served, OrderStatus::Completed], true)) {
            $history[] = [OrderStatus::Preparing->value, OrderStatus::Ready->value, $createdAt->copy()->addMinutes(15)];
        }
        if (in_array($spec['status'], [OrderStatus::Served, OrderStatus::Completed], true)) {
            $history[] = [OrderStatus::Ready->value, OrderStatus::Served->value, $createdAt->copy()->addMinutes(20)];
        }
        if ($spec['status'] === OrderStatus::Completed) {
            $history[] = [OrderStatus::Served->value, OrderStatus::Completed->value, $createdAt->copy()->addMinutes(45)];
        }
        if ($spec['status'] === OrderStatus::Cancelled) {
            $history[] = [OrderStatus::Pending->value, OrderStatus::Cancelled->value, $createdAt->copy()->addMinutes(10)];
        }

        foreach ($history as [$from, $to, $at]) {
            OrderStatusHistory::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $to,
                'changed_by_user_id' => $placedBy->id,
                'change_source' => 'staff',
                'reason' => $to === OrderStatus::Cancelled->value ? ($spec['cancel_reason'] ?? null) : null,
                'created_at' => $at,
            ]);
        }

        foreach ($spec['payments'] as $paymentSpec) {
            $method = $paymentSpec['method'] ?? $defaultMethod;
            $amount = $paymentSpec['amount'] ?? $grand;
            $payment = Payment::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'order_id' => $order->id,
                'cashier_shift_id' => isset($paymentSpec['shift']) ? $paymentSpec['shift']->id : null,
                'payment_method_id' => $method?->id,
                'payment_number' => 'PAY-DEMO-'.$order->order_number,
                'provider' => $method?->provider_code,
                'internal_reference' => $paymentSpec['reference'] ?? null,
                'amount' => $this->money((float) $amount),
                'currency' => $tenant->default_currency ?? 'TZS',
                'status' => ($paymentSpec['status'] ?? PaymentTransactionStatus::Succeeded)->value,
                'payment_source' => 'cashier',
                'received_by_user_id' => $placedBy->id,
                'initiated_at' => $createdAt->copy()->addMinutes(30),
                'confirmed_at' => ($paymentSpec['status'] ?? PaymentTransactionStatus::Succeeded) === PaymentTransactionStatus::Succeeded ? $createdAt->copy()->addMinutes(30) : null,
            ]);

            if ($payment->status === PaymentTransactionStatus::Succeeded->value) {
                $order->forceFill([
                    'amount_paid' => $this->money((float) $amount),
                    'balance_due' => $this->money(max(0, $grand - (float) $amount)),
                    'payment_status' => $grand - (float) $amount <= 0.00001 ? PaymentStatus::Paid->value : PaymentStatus::PartiallyPaid->value,
                ])->save();
            }
        }

        if ($spec['receipt'] ?? false) {
            $receipt = Receipt::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'order_id' => $order->id,
                'receipt_number' => 'RCT-DEMO-'.$order->order_number,
                'receipt_type' => ReceiptType::Standard->value,
                'content_snapshot' => [
                    'order_number' => $order->order_number,
                    'grand_total' => $order->grand_total,
                    'currency' => $order->currency,
                    'demo' => true,
                ],
                'issued_by_user_id' => $placedBy->id,
                'issued_at' => $createdAt->copy()->addMinutes(31),
                'created_at' => $createdAt->copy()->addMinutes(31),
            ]);
        }

        return $order->fresh();
    }

    /**
     * @param  array<string, string>  $modifiers
     * @return array<int, array{group: ModifierGroup, option: ModifierOption}>
     */
    private function resolveSelections(MenuItem $item, array $modifiers): array
    {
        $selections = [];
        $groups = ModifierGroup::withoutGlobalScope(TenantScope::class)
            ->whereIn('id', $item->modifierGroups()->withoutGlobalScope(TenantScope::class)->pluck('modifier_groups.id'))
            ->get();

        foreach ($groups as $group) {
            $selectedName = $modifiers[$group->name] ?? null;
            if ($selectedName === null) {
                continue;
            }

            $option = ($this->modifierOptionsByGroup[$group->id] ?? [])[$selectedName] ?? null;
            if (! $option) {
                continue;
            }

            $selections[] = ['group' => $group, 'option' => $option];
        }

        return $selections;
    }

    private function money(float $value): string
    {
        return number_format(round($value, 2), 2, '.', '');
    }
}
