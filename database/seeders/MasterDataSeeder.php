<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Support\ProductCode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterDataSeeder extends Seeder
{
    private const CATEGORIES = [
        'MNM' => ['Minuman', 'Air mineral, teh, soda, minuman isotonik'],
        'SNK' => ['Makanan Ringan', 'Keripik, biskuit, cokelat, wafer'],
        'SMB' => ['Sembako', 'Beras, gula, minyak, telur, tepung'],
        'INS' => ['Mi & Makanan Instan', 'Mi instan dan makanan kaleng'],
        'BMB' => ['Bumbu Dapur', 'Kecap, saus, kaldu, penyedap'],
        'SUS' => ['Susu & Olahan', 'Susu cair, kental manis, susu bubuk'],
        'PRW' => ['Perawatan Diri', 'Sabun, sampo, pasta gigi'],
        'RTG' => ['Kebutuhan Rumah Tangga', 'Deterjen, sabun cuci, pewangi, tisu'],
    ];

    /** nama => [deskripsi, boleh desimal] */
    private const UNITS = [
        'Pcs' => ['Satuan / buah', false],
        'Botol' => ['Botol', false],
        'Bungkus' => ['Bungkus / sachet / pouch', false],
        'Kaleng' => ['Kaleng', false],
        'Kg' => ['Kilogram (bisa pecahan)', true],
        'Liter' => ['Liter (bisa pecahan)', true],
    ];

    /** [kategori, nama, satuan, harga beli, harga jual, stok awal, stok minimum] */
    private const PRODUCTS = [
        ['MNM', 'Aqua Air Mineral 600ml', 'Botol', 2800, 3500, 120, 24],
        ['MNM', 'Le Minerale 600ml', 'Botol', 2700, 3500, 96, 24],
        ['MNM', 'Teh Botol Sosro 450ml', 'Botol', 4000, 5000, 60, 12],
        ['MNM', 'Coca-Cola 390ml', 'Botol', 4500, 6000, 48, 12],
        ['MNM', 'Pocari Sweat 500ml', 'Botol', 6000, 7500, 36, 12],
        ['MNM', 'Teh Pucuk Harum 350ml', 'Botol', 3000, 4000, 72, 24],
        ['MNM', 'Floridina Orange 360ml', 'Botol', 2700, 3500, 8, 12],
        ['MNM', 'Fanta Strawberry Kaleng 330ml', 'Kaleng', 5500, 7000, 24, 6],

        ['SNK', 'Chitato Sapi Panggang 68g', 'Bungkus', 9000, 11500, 30, 10],
        ['SNK', 'Qtela Keripik Singkong 60g', 'Bungkus', 6500, 8000, 25, 10],
        ['SNK', 'Taro Net Seaweed 65g', 'Bungkus', 5500, 7000, 28, 10],
        ['SNK', 'Oreo Original 133g', 'Bungkus', 8000, 10000, 20, 6],
        ['SNK', 'Beng-Beng Wafer Cokelat', 'Pcs', 2000, 2500, 100, 24],
        ['SNK', 'SilverQueen Almond 58g', 'Pcs', 12000, 15000, 4, 6],
        ['SNK', 'Tango Wafer Cokelat 130g', 'Bungkus', 7000, 9000, 18, 6],
        ['SNK', 'Nabati Richeese Wafer 50g', 'Pcs', 1700, 2000, 80, 20],

        ['SMB', 'Beras Pandan Wangi', 'Kg', 13500, 15500, 150, 25],
        ['SMB', 'Gula Pasir', 'Kg', 15000, 17500, 60, 10],
        ['SMB', 'Minyak Goreng Bimoli 2L', 'Botol', 34000, 38500, 24, 6],
        ['SMB', 'Minyak Goreng Curah', 'Liter', 15000, 17000, 40, 10],
        ['SMB', 'Telur Ayam Negeri', 'Kg', 26000, 29000, 30, 5],
        ['SMB', 'Tepung Terigu Segitiga Biru 1kg', 'Bungkus', 12000, 14000, 20, 5],
        ['SMB', 'Garam Refina 250g', 'Bungkus', 2500, 3500, 40, 10],

        ['INS', 'Indomie Goreng Original', 'Bungkus', 2700, 3500, 200, 40],
        ['INS', 'Indomie Rasa Soto Mie', 'Bungkus', 2600, 3300, 120, 40],
        ['INS', 'Mie Sedaap Goreng', 'Bungkus', 2600, 3300, 100, 40],
        ['INS', 'Sarimi Isi 2 Ayam Bawang', 'Bungkus', 3500, 4500, 15, 20],
        ['INS', 'Pop Mie Rasa Ayam 75g', 'Pcs', 4500, 6000, 36, 12],
        ['INS', 'Sarden ABC Saus Tomat 155g', 'Kaleng', 9000, 11500, 24, 6],

        ['BMB', 'Kecap Manis Bango 220ml Refill', 'Bungkus', 9500, 12000, 30, 8],
        ['BMB', 'Saus Sambal ABC 335ml', 'Botol', 10000, 13000, 18, 6],
        ['BMB', 'Masako Rasa Sapi 100g', 'Bungkus', 4000, 5500, 40, 10],
        ['BMB', 'Royco Rasa Ayam 100g', 'Bungkus', 4000, 5500, 35, 10],
        ['BMB', 'Ladaku Merica Bubuk 4g', 'Pcs', 800, 1000, 150, 30],
        ['BMB', 'Sasa Penyedap 250g', 'Bungkus', 9000, 11000, 15, 5],

        ['SUS', 'Susu Bear Brand 189ml', 'Kaleng', 9000, 11000, 48, 12],
        ['SUS', 'Ultra Milk Cokelat 250ml', 'Pcs', 5500, 7000, 60, 12],
        ['SUS', 'Frisian Flag Kental Manis 370g', 'Kaleng', 11000, 13500, 24, 6],
        ['SUS', 'Dancow Fortigro Instant 400g', 'Bungkus', 45000, 52000, 10, 3],
        ['SUS', 'Yakult isi 5', 'Pcs', 9500, 11000, 2, 5],

        ['PRW', 'Lifebuoy Sabun Batang 110g', 'Pcs', 3500, 4500, 60, 12],
        ['PRW', 'Pepsodent Pasta Gigi 190g', 'Pcs', 11000, 14000, 30, 6],
        ['PRW', 'Sunsilk Shampoo Hitam 170ml', 'Botol', 21000, 25500, 15, 4],
        ['PRW', 'Rexona Men Roll On 45ml', 'Botol', 17000, 21000, 12, 4],
        ['PRW', 'Biore Body Foam 450ml Refill', 'Bungkus', 20000, 24500, 14, 4],

        ['RTG', 'Rinso Anti Noda 770g', 'Bungkus', 22000, 26500, 20, 5],
        ['RTG', 'Sunlight Jeruk Nipis 755ml Refill', 'Bungkus', 14000, 17000, 30, 8],
        ['RTG', 'Baygon Aerosol 600ml', 'Kaleng', 35000, 41000, 10, 3],
        ['RTG', 'Tisu Paseo 250 Sheet', 'Bungkus', 13000, 16000, 25, 6],
        ['RTG', 'Molto Pewangi Biru 800ml', 'Bungkus', 13500, 16500, 22, 6],
    ];

    private const SUPPLIERS = [
        ['CV Maju Jaya Distribusi', 'Bapak Hendra', '0811-2201-3344', 'order@majujaya.test', 'Jl. Soekarno-Hatta No. 120, Bandung'],
        ['PT Sinar Sentosa Abadi', 'Ibu Ratna', '022-7301-5566', 'sales@sinarsentosa.test', 'Kawasan Industri Cimareme Blok B2, Bandung Barat'],
        ['UD Berkah Sembako', 'Bapak Ujang', '0813-2045-7788', null, 'Pasar Caringin Blok C No. 8, Bandung'],
        ['PT Mitra Niaga Nusantara', 'Ibu Dewi', '021-5577-9900', 'cs@mitraniaga.test', 'Jl. Daan Mogot KM 14, Jakarta Barat'],
        ['CV Sumber Rejeki', 'Bapak Asep', '0852-1122-3344', null, 'Jl. Raya Cileunyi No. 45, Kab. Bandung'],
    ];

    private const CUSTOMERS = [
        ['Budi Santoso', 'Jl. Dago No. 12, Bandung'],
        ['Siti Rahmawati', 'Jl. Cihampelas No. 45, Bandung'],
        ['Agus Setiawan', 'Jl. Pasteur No. 7, Bandung'],
        ['Dewi Lestari', 'Jl. Buah Batu No. 88, Bandung'],
        ['Rudi Hartono', 'Jl. Antapani No. 3, Bandung'],
        ['Nur Aisyah', 'Jl. Cibaduyut No. 21, Bandung'],
        ['Eko Prasetyo', 'Jl. Setiabudi No. 150, Bandung'],
        ['Rina Marlina', 'Jl. Kopo No. 66, Bandung'],
        ['Dedi Kurniawan', 'Jl. Ujung Berung No. 9, Bandung'],
        ['Yuliani Putri', 'Jl. Sukajadi No. 31, Bandung'],
        ['Hendra Gunawan', 'Jl. Pajajaran No. 14, Bandung'],
        ['Lina Herlina', 'Jl. Gegerkalong No. 5, Bandung'],
        ['Ahmad Fauzi', 'Jl. Cicaheum No. 40, Bandung'],
        ['Wulan Sari', 'Jl. Margahayu No. 18, Bandung'],
        ['Bayu Nugroho', 'Jl. Riau No. 27, Bandung'],
        ['Fitri Handayani', 'Jl. Supratman No. 52, Bandung'],
        ['Joko Susilo', 'Jl. Kiaracondong No. 77, Bandung'],
        ['Maya Anggraini', 'Jl. Sarijadi No. 11, Bandung'],
        ['Iwan Setiadi', 'Jl. Cimahi Raya No. 101, Cimahi'],
        ['Ratna Dewi', 'Jl. Cileunyi No. 6, Kab. Bandung'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $categories = collect(self::CATEGORIES)->map(
                fn (array $c, string $code) => Category::create(['code' => $code, 'name' => $c[0], 'description' => $c[1]])
            );

            $units = collect(self::UNITS)->map(
                fn (array $u, string $name) => Unit::create(['name' => $name, 'description' => $u[0], 'allow_decimal' => $u[1]])
            );

            $adminId = User::where('email', 'admin@pos.test')->value('id');

            foreach (self::PRODUCTS as [$catCode, $name, $unitName, $cost, $price, $stock, $min]) {
                $product = Product::create([
                    'sku' => ProductCode::nextSku($categories[$catCode]),
                    'barcode' => ProductCode::generateEan13(),
                    'name' => $name,
                    'category_id' => $categories[$catCode]->id,
                    'unit_id' => $units[$unitName]->id,
                    'cost_price' => $cost,
                    'selling_price' => $price,
                    'min_stock' => $min,
                    'is_active' => true,
                ]);

                // Stok awal tetap dicatat di kartu stok.
                $product->forceFill(['stock' => $stock])->saveQuietly();

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => StockMovementType::Initial,
                    'qty' => $stock,
                    'stock_before' => 0,
                    'stock_after' => $stock,
                    'user_id' => $adminId,
                    'notes' => 'Stok awal (data demo)',
                ]);
            }

            foreach (self::SUPPLIERS as [$name, $contact, $phone, $email, $address]) {
                Supplier::create(compact('name', 'phone', 'email', 'address') + ['contact_person' => $contact]);
            }

            foreach (self::CUSTOMERS as $i => [$name, $address]) {
                Customer::create([
                    'name' => $name,
                    'phone' => '0812'.str_pad((string) (10000000 + $i * 734219), 8, '0', STR_PAD_LEFT),
                    'address' => $address,
                ]);
            }
        });
    }
}
