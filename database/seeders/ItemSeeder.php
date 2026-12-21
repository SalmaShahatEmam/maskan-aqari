<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'name' => ['en' => 'Portland Cement Bag (50kg)', 'ar' => 'كيس أسمنت بورتلاندي (50 كجم)'],
                'description' => ['en' => 'High-strength ordinary Portland cement for structural works.', 'ar' => 'أسمنت بورتلاندي عادي عالي المقاومة للأعمال الإنشائية.'],
                'price' => 22.50,
                'is_active' => true,
            ],
            [
                'name' => ['en' => 'Reinforced Steel Rebar (16mm)', 'ar' => 'حديد تسليح (16 مم)'],
                'description' => ['en' => 'Deformed carbon steel rebar bar for concrete reinforcement.', 'ar' => 'أسياخ حديد تسليح مجدولة لتدعيم الخرسانة.'],
                'price' => 145.00,
                'is_active' => true,
            ],
            [
                'name' => ['en' => 'Red Clay Hollow Brick (Pallet)', 'ar' => 'طوب أحمر مفرغ (طبلية)'],
                'description' => ['en' => 'Insulated hollow clay bricks suitable for exterior and interior walls.', 'ar' => 'طوب أحمر مفرغ عازل مناسب للجدران الخارجية والداخلية.'],
                'price' => 380.00,
                'is_active' => true,
            ],
            [
                'name' => ['en' => 'Ready-Mix Concrete (m3)', 'ar' => 'خرسانة جاهزة (متر مكعب)'],
                'description' => ['en' => 'C30 grade ready-mix concrete delivered to site.', 'ar' => 'خرسانة جاهزة درجة C30 شاملة التوريد للموقع.'],
                'price' => 265.00,
                'is_active' => true,
            ],
            [
                'name' => ['en' => 'Waterproofing Membrane Roll', 'ar' => 'لفة عزل مائي'],
                'description' => ['en' => 'Bituminous waterproofing roll for roofs and foundations.', 'ar' => 'لفائف عزل مائي بيتومينية للأسطح والأساسات.'],
                'price' => 195.75,
                'is_active' => true,
            ],
            [
                'name' => ['en' => 'Archived Specialty Tile', 'ar' => 'بلاط خاص مؤرشف'],
                'description' => ['en' => 'Inactive sample item used to verify active-only filtering.', 'ar' => 'عنصر تجريبي غير نشط للتحقق من تصفية العناصر النشطة.'],
                'price' => 90.00,
                'is_active' => false,
            ],
        ];

        $created = 0;
        foreach ($items as $itemData) {
            $item = Item::query()->where('name->en', $itemData['name']['en'])->first();

            if (! $item) {
                Item::query()->create($itemData);
                $created++;
            }
        }

        $this->command?->info("Items seeded. Created: {$created}.");
    }
}
