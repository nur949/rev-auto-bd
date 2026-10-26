<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    /**
     * Brand name => pattern matched against the start of a product title.
     *
     * Car makers are only matched for genuine parts and fluids, because titles like
     * "Toyota Non-Slip Dashboard Mat" name the car the item fits, not who made it.
     *
     * @var array<string, string>
     */
    private const BRANDS = [
        'Annex' => '/^Annex\b/i',
        'Bullsone' => '/^Bullsone\b/i',
        'Champion' => '/^Champion\b/i',
        'Denso' => '/^Denso\b/i',
        'DTR' => '/^DTR\b/i',
        'ELF' => '/^ELF\b/i',
        'Getsun' => '/^Getsun\b/i',
        'Hoco' => '/^Hoco\b/i',
        'Jobon' => '/^JOBON\b/i',
        'Kaier' => '/^Kaier\b/i',
        'Kangaroo' => '/^Kangaroo\b/i',
        'Keedin' => '/^Keedin\b/i',
        'Liqui Moly' => '/^Liqui Moly\b/i',
        'Maxell' => '/^Maxell\b/i',
        'Mobil' => '/^Mobil\b/i',
        'Moxom' => '/^MOXOM\b/i',
        'Nakamichi' => '/^Nakamichi\b/i',
        'National' => '/^National\b/i',
        'Olesson' => '/^Olesson\b/i',
        'Pice' => '/^PICE\b/i',
        'Rain-X' => '/^Rain-X\b/i',
        'Scuta' => '/^SCUTA\b/i',
        'Sfida' => '/^SFIDA\b/i',
        'Soft99' => '/^Soft ?99\b/i',
        'Tiger' => '/^Tiger\b/i',
        'Toyota' => '/^Toyota (Genuine|ATF|Engine Oil Filter)\b/i',
        'Yesido' => '/^Yesido\b/i',
    ];

    /**
     * Create brands and attach them to products that have none yet.
     */
    public function run(): void
    {
        $brands = collect(self::BRANDS)->keys()->mapWithKeys(fn (string $name, int $index) => [
            $name => Brand::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => $index]),
        ]);

        Product::whereNull('brand_id')->select(['id', 'name'])->chunkById(200, function ($products) use ($brands) {
            foreach ($products as $product) {
                $match = collect(self::BRANDS)->search(fn (string $pattern) => preg_match($pattern, $product->name) === 1);

                if ($match !== false) {
                    $product->update(['brand_id' => $brands[$match]->id]);
                }
            }
        });
    }
}
