<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $amenities = [
            ['icon' => 'balcony', 'name' => ['ar' => 'بلكونة', 'en' => 'Balcony']],
            ['icon' => 'wifi', 'name' => ['ar' => 'إنترنت وواي فاي', 'en' => 'Internet & Wi-Fi']],
            ['icon' => 'elevator', 'name' => ['ar' => 'مصعد', 'en' => 'Elevator']],
            ['icon' => 'parking', 'name' => ['ar' => 'مواقف سيارات', 'en' => 'Parking']],
            ['icon' => 'pool', 'name' => ['ar' => 'مسبح', 'en' => 'Swimming Pool']],
            ['icon' => 'garden', 'name' => ['ar' => 'حديقة خاصة', 'en' => 'Private Garden']],
            ['icon' => 'security', 'name' => ['ar' => 'أمن وحراسة', 'en' => 'Security & Guard']],
            ['icon' => 'kitchen', 'name' => ['ar' => 'مطبخ مجهز بالكامل', 'en' => 'Equipped Kitchen']],
            ['icon' => 'ac', 'name' => ['ar' => 'تكييف', 'en' => 'Air Conditioning']],
            ['icon' => 'private_entrance', 'name' => ['ar' => 'مدخل خاص', 'en' => 'Private Entrance']],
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
