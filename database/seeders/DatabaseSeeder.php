<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FreelanceSales;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WaLog;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\PriceCipherService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Dynamic Settings (White-Label Ready)
        $settings = [
            ['key' => 'optik_name', 'value' => 'Alfa Optik', 'description' => 'Nama brand optik'],
            ['key' => 'price_cipher', 'value' => 'rudiyantox', 'description' => '10 huruf cipher angka 1-9,0 untuk kode tag fisik'],
            ['key' => 'commission_exam', 'value' => '5000', 'description' => 'Komisi pemeriksaan per transaksi (Rp)'],
            ['key' => 'commission_facet', 'value' => '5000', 'description' => 'Komisi proses faset per transaksi (Rp)'],
            ['key' => 'commission_sales_pct', 'value' => '10', 'description' => 'Persentase komisi sales freelance (%)'],
            ['key' => 'branch_target', 'value' => '20000000', 'description' => 'Target omzet bulanan per cabang (Rp)'],
            ['key' => 'brand_primary', 'value' => '#014AAD', 'description' => 'Warna utama tema UI'],
            ['key' => 'brand_accent', 'value' => '#FF1616', 'description' => 'Warna aksen brand logo'],
        ];
        foreach ($settings as $s) {
            Setting::updateOrCreate(['key' => $s['key']], $s);
        }

        // 2. Warehouses (2 Cabang + 1 Gudang Rumah Owner)
        $pulung = Warehouse::updateOrCreate(['code' => 'PKC'], [
            'name' => 'Pulung Kencana',
            'type' => 'branch',
            'address' => 'Jl. Raya Pulung Kencana, Tulang Bawang Barat',
            'phone' => '0812-7000-1001',
            'monthly_target' => 20000000,
        ]);
        $penawar = Warehouse::updateOrCreate(['code' => 'PNW'], [
            'name' => 'Penawartama',
            'type' => 'branch',
            'address' => 'Jl. Lintas Timur Penawartama, Tulang Bawang',
            'phone' => '0812-7000-1002',
            'monthly_target' => 20000000,
        ]);
        $rumah = Warehouse::updateOrCreate(['code' => 'RMH'], [
            'name' => 'Gudang Rumah Owner',
            'type' => 'home_owner',
            'address' => 'Gudang Stok Cadangan & Event',
            'phone' => '0812-7000-1000',
            'monthly_target' => 0,
        ]);

        // 3. Users (Owner + 2 Pegawai Pulung Kencana + 2 Pegawai Penawartama)
        $owner = User::updateOrCreate(['email' => 'owner@alfaoptik.id'], [
            'name' => 'Owner Alfa Optik',
            'role' => 'owner',
            'warehouse_id' => null,
            'phone' => '0812-7000-0001',
            'base_salary' => 0,
            'password' => Hash::make('password'),
        ]);
        $rina = User::updateOrCreate(['email' => 'rina@alfaoptik.id'], [
            'name' => 'Rina (Kepala Toko)',
            'role' => 'kepala_toko',
            'warehouse_id' => $pulung->id,
            'phone' => '0812-7000-0002',
            'base_salary' => 2200000,
            'password' => Hash::make('password'),
        ]);
        $dedi = User::updateOrCreate(['email' => 'dedi@alfaoptik.id'], [
            'name' => 'Dedi (Staff)',
            'role' => 'staff',
            'warehouse_id' => $pulung->id,
            'phone' => '0812-7000-0003',
            'base_salary' => 1700000,
            'password' => Hash::make('password'),
        ]);
        $sari = User::updateOrCreate(['email' => 'sari@alfaoptik.id'], [
            'name' => 'Sari (Kepala Toko)',
            'role' => 'kepala_toko',
            'warehouse_id' => $penawar->id,
            'phone' => '0812-7000-0004',
            'base_salary' => 2200000,
            'password' => Hash::make('password'),
        ]);
        $anton = User::updateOrCreate(['email' => 'anton@alfaoptik.id'], [
            'name' => 'Anton (Staff)',
            'role' => 'staff',
            'warehouse_id' => $penawar->id,
            'phone' => '0812-7000-0005',
            'base_salary' => 1700000,
            'password' => Hash::make('password'),
        ]);

        // 4. Freelance Sales
        $hendra = FreelanceSales::updateOrCreate(['phone' => '0813-6621-9911'], [
            'name' => 'Pak Hendra',
            'bank_name' => 'BCA',
            'bank_account' => '8210-4451-09',
            'commission_pct' => 10,
        ]);
        $dewi = FreelanceSales::updateOrCreate(['phone' => '0852-7741-0023'], [
            'name' => 'Mbak Dewi',
            'bank_name' => 'BRI',
            'bank_account' => '0091-01-004821',
            'commission_pct' => 10,
        ]);
        $slamet = FreelanceSales::updateOrCreate(['phone' => '0821-8890-4412'], [
            'name' => 'Pak Slamet',
            'bank_name' => 'Mandiri',
            'bank_account' => '114-00-9812312',
            'commission_pct' => 10,
        ]);

        // 5. Products (Frame + Lens Stock Matrix + Lens Order + Softlens + Accessories)
        $cipher = new PriceCipherService();

        $frames = [
            ['supplier_code' => 'RB-5154', 'name' => 'Frame RB-5154 Clubmaster', 'brand' => 'RayBan Style', 'variant' => 'Hitam Gold', 'hpp' => 120000, 'patokan' => 250000, 'sell' => 300000, 'pkc' => 5, 'pnw' => 3, 'rmh' => 8],
            ['supplier_code' => 'CE-882', 'name' => 'Frame Cat-Eye 882', 'brand' => 'Acetate', 'variant' => 'Maroon', 'hpp' => 95000, 'patokan' => 180000, 'sell' => 250000, 'pkc' => 4, 'pnw' => 2, 'rmh' => 6],
            ['supplier_code' => 'TI-109', 'name' => 'Frame Titanium 109', 'brand' => 'Titanium', 'variant' => 'Gunmetal', 'hpp' => 180000, 'patokan' => 350000, 'sell' => 420000, 'pkc' => 2, 'pnw' => 3, 'rmh' => 4],
            ['supplier_code' => 'TR90-12', 'name' => 'Frame TR90-12 Lentur', 'brand' => 'TR90', 'variant' => 'Matte Navy', 'hpp' => 65000, 'patokan' => 150000, 'sell' => 200000, 'pkc' => 7, 'pnw' => 5, 'rmh' => 10],
        ];
        $frameModels = [];
        foreach ($frames as $f) {
            $p = Product::create([
                'category' => 'frame',
                'supplier_code' => $f['supplier_code'],
                'name' => $f['name'],
                'brand' => $f['brand'],
                'variant' => $f['variant'],
                'hpp_price' => $f['hpp'],
                'patokan_price' => $f['patokan'],
                'sell_price' => $f['sell'],
                'cipher_code' => $cipher->encode($f['patokan'], 'rudiyantox'),
                'min_stock' => 2,
            ]);
            $frameModels[$f['supplier_code']] = $p;
            WarehouseStock::create(['warehouse_id' => $pulung->id, 'product_id' => $p->id, 'quantity' => $f['pkc']]);
            WarehouseStock::create(['warehouse_id' => $penawar->id, 'product_id' => $p->id, 'quantity' => $f['pnw']]);
            WarehouseStock::create(['warehouse_id' => $rumah->id, 'product_id' => $p->id, 'quantity' => $f['rmh']]);
        }

        // Lensa Stok Matriks Bluecromic 1.56 (SPH -0.50 .. -2.00 x CYL 0.00 .. -1.50)
        $sphList = ['-0.50', '-1.00', '-1.50', '-2.00'];
        $cylList = ['0.00', '-0.50', '-1.00', '-1.50'];
        $matrixQty = [
            '-0.50' => ['0.00' => 6, '-0.50' => 4, '-1.00' => 3, '-1.50' => 2],
            '-1.00' => ['0.00' => 8, '-0.50' => 5, '-1.00' => 2, '-1.50' => 1],
            '-1.50' => ['0.00' => 5, '-0.50' => 4, '-1.00' => 1, '-1.50' => 0],
            '-2.00' => ['0.00' => 3, '-0.50' => 2, '-1.00' => 0, '-1.50' => 0],
        ];
        $sampleLens = null;
        foreach ($sphList as $sph) {
            foreach ($cylList as $cyl) {
                $lp = Product::create([
                    'category' => 'lens_stock',
                    'supplier_code' => "BC156-{$sph}-{$cyl}",
                    'name' => 'Lensa Bluecromic 1.56',
                    'brand' => 'Alfa Lens',
                    'variant' => "SPH {$sph} / CYL {$cyl}",
                    'sph' => $sph,
                    'cyl' => $cyl,
                    'hpp_price' => 75000,
                    'patokan_price' => 200000,
                    'sell_price' => 250000,
                    'cipher_code' => $cipher->encode(200000, 'rudiyantox'),
                    'min_stock' => 2,
                ]);
                if ($sph === '-1.50' && $cyl === '-0.50') {
                    $sampleLens = $lp;
                }
                $qtyPkc = $matrixQty[$sph][$cyl];
                WarehouseStock::create(['warehouse_id' => $pulung->id, 'product_id' => $lp->id, 'quantity' => $qtyPkc]);
                WarehouseStock::create(['warehouse_id' => $penawar->id, 'product_id' => $lp->id, 'quantity' => max(0, $qtyPkc - 1)]);
                WarehouseStock::create(['warehouse_id' => $rumah->id, 'product_id' => $lp->id, 'quantity' => 2]);
            }
        }

        // Lensa Order Lab, Softlens & Aksesoris
        $labLens = Product::create([
            'category' => 'lens_order',
            'supplier_code' => 'LAB-PROG-161',
            'name' => 'Lensa Progresif 1.61 (Order Lab)',
            'brand' => 'Lab Partner',
            'variant' => 'Custom Rx',
            'hpp_price' => 260000,
            'patokan_price' => 550000,
            'sell_price' => 650000,
            'cipher_code' => $cipher->encode(550000, 'rudiyantox'),
            'min_stock' => 0,
        ]);

        $softlens = Product::create([
            'category' => 'softlens',
            'supplier_code' => 'SL-X2-150',
            'name' => 'Softlens X2 Bio (-1.50)',
            'brand' => 'X2',
            'variant' => 'Normal / -1.50',
            'sph' => '-1.50',
            'hpp_price' => 35000,
            'patokan_price' => 65000,
            'sell_price' => 85000,
            'cipher_code' => $cipher->encode(65000, 'rudiyantox'),
            'min_stock' => 2,
            'expired_at' => now()->addDays(35)->toDateString(),
        ]);
        WarehouseStock::create(['warehouse_id' => $pulung->id, 'product_id' => $softlens->id, 'quantity' => 4]);
        WarehouseStock::create(['warehouse_id' => $rumah->id, 'product_id' => $softlens->id, 'quantity' => 6]);

        $liquid = Product::create([
            'category' => 'liquid',
            'supplier_code' => 'LIQ-60',
            'name' => 'Cairan Pembersih Lensa 60ml',
            'brand' => 'Alfa Care',
            'hpp_price' => 8000,
            'patokan_price' => 20000,
            'sell_price' => 25000,
            'cipher_code' => $cipher->encode(20000, 'rudiyantox'),
            'min_stock' => 5,
        ]);
        WarehouseStock::create(['warehouse_id' => $pulung->id, 'product_id' => $liquid->id, 'quantity' => 12]);
        WarehouseStock::create(['warehouse_id' => $penawar->id, 'product_id' => $liquid->id, 'quantity' => 10]);

        // Transfer Stock History Example
        StockMovement::create([
            'product_id' => $frameModels['RB-5154']->id,
            'from_warehouse_id' => $rumah->id,
            'to_warehouse_id' => $pulung->id,
            'user_id' => $owner->id,
            'type' => 'transfer',
            'quantity' => 2,
            'notes' => 'Suplai frame dari Gudang Rumah Owner ke Pulung Kencana',
        ]);

        // 6. Customers + Orders (Termasuk yang jatuh tempo 6 bulan lalu untuk demo reminder WA)
        $budi = Customer::create([
            'name' => 'Budi Santoso',
            'age' => 34,
            'phone' => '081278901234',
            'address' => 'Pulung Kencana RT 03',
            'last_transaction_at' => now()->subDays(1),
        ]);
        $siti = Customer::create([
            'name' => 'Siti Aminah',
            'age' => 28,
            'phone' => '085211223344',
            'address' => 'Tiyuh Candra Mukti',
            'last_transaction_at' => now()->subDays(2),
        ]);
        $agus = Customer::create([
            'name' => 'Agus Pratama',
            'age' => 46,
            'phone' => '082144556677',
            'address' => 'Penawartama Blok B',
            'last_transaction_at' => now()->subDays(3),
        ]);
        $kartini = Customer::create([
            'name' => 'Ibu Kartini',
            'age' => 51,
            'phone' => '081399887766',
            'address' => 'Simpang Penawar',
            'last_transaction_at' => now()->subDays(5),
        ]);
        $rahmat = Customer::create([
            'name' => 'Bapak Rahmat',
            'age' => 42,
            'phone' => '081288776655',
            'address' => 'Pulung Kencana Blok A',
            'last_transaction_at' => now()->subMonths(6)->subDays(3),
        ]);

        // Order 1: Budi (DP, Proses Faset, Sales Pak Hendra)
        $o1 = Order::create([
            'invoice_no' => 'AO-2612-048',
            'warehouse_id' => $pulung->id,
            'customer_id' => $budi->id,
            'cashier_id' => $rina->id,
            'examiner_id' => $rina->id,
            'facet_worker_id' => $dedi->id,
            'freelance_sales_id' => $hendra->id,
            'order_status' => 'facet_process',
            'payment_scheme' => 'dp',
            'payment_status' => 'partial',
            'subtotal_patokan' => 450000,
            'subtotal_deal' => 550000,
            'discount_type' => 'nominal_rp',
            'discount_amount' => 50000,
            'total_deal' => 500000,
            'total_hpp' => 195000,
            'nego_surplus' => 50000,
            'paid_amount' => 250000,
            'sales_commission_amount' => 50000,
            'exam_commission_amount' => 5000,
            'facet_commission_amount' => 5000,
            'estimated_ready_date' => now()->addDays(1)->toDateString(),
            'notes' => 'Potongan Rp 50rb atas izin owner via telpon',
        ]);
        OrderItem::create(['order_id' => $o1->id, 'product_id' => $frameModels['RB-5154']->id, 'item_name' => 'Frame RB-5154 Clubmaster', 'item_category' => 'frame', 'quantity' => 1, 'hpp_price' => 120000, 'patokan_price' => 250000, 'deal_price' => 300000, 'nego_surplus' => 50000]);
        OrderItem::create(['order_id' => $o1->id, 'product_id' => $sampleLens->id, 'item_name' => 'Lensa Bluecromic 1.56 (-1.50/-0.50)', 'item_category' => 'lens_stock', 'quantity' => 1, 'hpp_price' => 75000, 'patokan_price' => 200000, 'deal_price' => 250000, 'nego_surplus' => 50000]);
        Prescription::create(['order_id' => $o1->id, 'customer_id' => $budi->id, 'od_sph' => '-1.50', 'od_cyl' => '-0.50', 'od_axis' => '90', 'os_sph' => '-1.25', 'os_cyl' => '-0.25', 'os_axis' => '85', 'pd' => '64', 'prisma' => '-']);
        OrderPayment::create(['order_id' => $o1->id, 'received_by' => $rina->id, 'method' => 'qris', 'amount' => 250000, 'note' => 'DP Awal', 'paid_at' => now()->subHours(4)]);

        // Order 2: Siti Aminah (Lunas & Siap Diambil, Sales Pak Hendra)
        $o2 = Order::create([
            'invoice_no' => 'AO-2612-045',
            'warehouse_id' => $pulung->id,
            'customer_id' => $siti->id,
            'cashier_id' => $rina->id,
            'examiner_id' => $rina->id,
            'facet_worker_id' => $rina->id,
            'freelance_sales_id' => $hendra->id,
            'order_status' => 'ready',
            'payment_scheme' => 'full',
            'payment_status' => 'paid',
            'subtotal_patokan' => 380000,
            'subtotal_deal' => 650000,
            'discount_type' => 'none',
            'discount_amount' => 0,
            'total_deal' => 650000,
            'total_hpp' => 170000,
            'nego_surplus' => 270000,
            'paid_amount' => 650000,
            'sales_commission_amount' => 65000,
            'exam_commission_amount' => 5000,
            'facet_commission_amount' => 5000,
            'sales_notified_wa' => true,
            'paid_at' => now()->subDay(),
        ]);
        OrderItem::create(['order_id' => $o2->id, 'product_id' => $frameModels['CE-882']->id, 'item_name' => 'Frame Cat-Eye 882', 'item_category' => 'frame', 'quantity' => 1, 'hpp_price' => 95000, 'patokan_price' => 180000, 'deal_price' => 350000, 'nego_surplus' => 170000]);
        OrderItem::create(['order_id' => $o2->id, 'product_id' => $sampleLens->id, 'item_name' => 'Lensa Photocromic (-2.00)', 'item_category' => 'lens_stock', 'quantity' => 1, 'hpp_price' => 75000, 'patokan_price' => 200000, 'deal_price' => 300000, 'nego_surplus' => 100000]);
        Prescription::create(['order_id' => $o2->id, 'customer_id' => $siti->id, 'od_sph' => '-2.00', 'os_sph' => '-2.00', 'pd' => '62']);
        OrderPayment::create(['order_id' => $o2->id, 'received_by' => $rina->id, 'method' => 'cash', 'amount' => 650000, 'note' => 'Lunas Langsung', 'paid_at' => now()->subDay()]);

        // Order 3: Agus Pratama (Pesan Lensa Lab di Penawartama)
        $o3 = Order::create([
            'invoice_no' => 'AO-2612-044',
            'warehouse_id' => $penawar->id,
            'customer_id' => $agus->id,
            'cashier_id' => $sari->id,
            'examiner_id' => $sari->id,
            'facet_worker_id' => $anton->id,
            'order_status' => 'lab_order',
            'payment_scheme' => 'dp',
            'payment_status' => 'partial',
            'subtotal_patokan' => 900000,
            'subtotal_deal' => 1050000,
            'total_deal' => 1050000,
            'total_hpp' => 440000,
            'nego_surplus' => 150000,
            'paid_amount' => 600000,
            'exam_commission_amount' => 5000,
            'facet_commission_amount' => 5000,
            'estimated_ready_date' => now()->addDays(2)->toDateString(),
        ]);
        OrderItem::create(['order_id' => $o3->id, 'product_id' => $frameModels['TI-109']->id, 'item_name' => 'Frame Titanium 109', 'item_category' => 'frame', 'quantity' => 1, 'hpp_price' => 180000, 'patokan_price' => 350000, 'deal_price' => 400000, 'nego_surplus' => 50000]);
        OrderItem::create(['order_id' => $o3->id, 'product_id' => $labLens->id, 'item_name' => 'Lensa Progresif 1.61 (Order Lab)', 'item_category' => 'lens_order', 'quantity' => 1, 'hpp_price' => 260000, 'patokan_price' => 550000, 'deal_price' => 650000, 'nego_surplus' => 100000]);
        Prescription::create(['order_id' => $o3->id, 'customer_id' => $agus->id, 'od_sph' => '-1.00', 'od_add' => '+1.50', 'os_sph' => '-1.00', 'os_add' => '+1.50', 'pd' => '65']);
        OrderPayment::create(['order_id' => $o3->id, 'received_by' => $sari->id, 'method' => 'transfer', 'amount' => 600000, 'note' => 'DP Lensa Lab', 'paid_at' => now()->subDays(2)]);

        // Order 4: Ibu Kartini (Cicilan Khusus + Ditautkan ke Sales Mbak Dewi)
        $o4 = Order::create([
            'invoice_no' => 'AO-2612-031',
            'warehouse_id' => $penawar->id,
            'customer_id' => $kartini->id,
            'cashier_id' => $sari->id,
            'examiner_id' => $sari->id,
            'facet_worker_id' => $anton->id,
            'freelance_sales_id' => $dewi->id,
            'order_status' => 'completed',
            'payment_scheme' => 'installment_special',
            'payment_status' => 'partial',
            'subtotal_patokan' => 350000,
            'subtotal_deal' => 600000,
            'total_deal' => 600000,
            'total_hpp' => 140000,
            'nego_surplus' => 250000,
            'paid_amount' => 300000,
            'sales_commission_amount' => 60000,
            'exam_commission_amount' => 5000,
            'facet_commission_amount' => 5000,
            'notes' => 'Cicilan 3x atas izin owner',
        ]);
        OrderItem::create(['order_id' => $o4->id, 'product_id' => $frameModels['TR90-12']->id, 'item_name' => 'Frame TR90-12 Lentur', 'item_category' => 'frame', 'quantity' => 1, 'hpp_price' => 65000, 'patokan_price' => 150000, 'deal_price' => 250000, 'nego_surplus' => 100000]);
        OrderPayment::create(['order_id' => $o4->id, 'received_by' => $sari->id, 'method' => 'cash', 'amount' => 300000, 'note' => 'Angsuran 1 & 2', 'paid_at' => now()->subDays(4)]);

        AuditLog::create([
            'user_id' => $owner->id,
            'action' => 'reassign_sales',
            'entity_type' => 'Order',
            'entity_id' => $o4->id,
            'description' => 'Nota #AO-2612-031 ditautkan ke sales Mbak Dewi oleh Owner (konfirmasi susulan).',
            'old_values' => ['freelance_sales_id' => null],
            'new_values' => ['freelance_sales_id' => $dewi->id],
        ]);

        // 7. Expenses
        Expense::create(['warehouse_id' => $pulung->id, 'created_by' => $owner->id, 'category' => 'Listrik & WiFi', 'title' => 'Tagihan Listrik & Internet Pulung Kencana', 'amount' => 450000, 'expense_date' => now()->toDateString()]);
        Expense::create(['warehouse_id' => $penawar->id, 'created_by' => $owner->id, 'category' => 'Promosi', 'title' => 'Cetak Banner Promo Akhir Tahun', 'amount' => 250000, 'expense_date' => now()->subDays(2)->toDateString()]);

        // 8. Sample WA Log
        WaLog::create([
            'recipient_type' => 'freelance_sales',
            'recipient_id' => $hendra->id,
            'phone' => $hendra->phone,
            'message_type' => 'sales_commission',
            'message' => 'Halo Pak Hendra! Pelanggan a/n Siti Aminah telah LUNAS Rp 650.000 di Alfa Optik Pulung Kencana. Komisi 10% (Rp 65.000) masuk rekap tutup buku akhir bulan.',
            'status' => 'sent',
            'sent_at' => now()->subDay(),
        ]);
    }
}
