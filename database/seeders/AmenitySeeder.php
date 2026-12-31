<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $amenities = [
            ['icon' => 'furnished', 'name' => ['ar' => 'مفروش', 'en' => 'Furnished']],
            ['icon' => 'unfurnished', 'name' => ['ar' => 'غير مفروش', 'en' => 'Unfurnished']],
            ['icon' => 'central_ac', 'name' => ['ar' => 'تكييف مركزي', 'en' => 'Central AC']],
            ['icon' => 'elevator', 'name' => ['ar' => 'مصعد', 'en' => 'Elevator']],
            ['icon' => 'parking', 'name' => ['ar' => 'موقف سيارات', 'en' => 'Parking']],
            ['icon' => 'security', 'name' => ['ar' => 'أمن وحراسة', 'en' => 'Security & Guard']],
            ['icon' => 'pool', 'name' => ['ar' => 'حمام سباحة', 'en' => 'Swimming Pool']],
            ['icon' => 'garden', 'name' => ['ar' => 'حديقة خاصة', 'en' => 'Private Garden']],
            ['icon' => 'balcony', 'name' => ['ar' => 'شرفة بإطلالة', 'en' => 'Balcony with View']],
            ['icon' => 'kitchen', 'name' => ['ar' => 'مطبخ مجهز بالكامل', 'en' => 'Fully Equipped Kitchen']],
        ];

        foreach ($amenities as $amenity) {
            Amenity::updateOrCreate(
                ['icon' => $amenity['icon']],
                [
                    'name' => $amenity['name'],
                    'is_active' => true,
                ]
            );
        }
    }
}
