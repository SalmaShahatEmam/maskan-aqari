<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cities = [
            ['en' => 'Cairo', 'ar' => 'القاهرة'],
            ['en' => 'New Cairo', 'ar' => 'القاهرة الجديدة'],
            ['en' => 'New Administrative Capital', 'ar' => 'العاصمة الإدارية الجديدة'],
            ['en' => 'Giza', 'ar' => 'الجيزة'],
            ['en' => '6th of October', 'ar' => 'السادس من أكتوبر'],
            ['en' => 'Sheikh Zayed', 'ar' => 'الشيخ زايد'],
            ['en' => 'Alexandria', 'ar' => 'الإسكندرية'],
            ['en' => 'North Coast', 'ar' => 'الساحل الشمالي'],
            ['en' => 'Ain Sokhna', 'ar' => 'العين السخنة'],
            ['en' => 'Sharm El Sheikh', 'ar' => 'شرم الشيخ'],
            ['en' => 'Hurghada', 'ar' => 'الغردقة'],
            ['en' => 'Mansoura', 'ar' => 'المنصورة'],
            ['en' => 'Tanta', 'ar' => 'طنطا'],
            ['en' => 'Ismailia', 'ar' => 'الإسماعيلية'],
            ['en' => 'Port Said', 'ar' => 'بورسعيد'],
            ['en' => 'Suez', 'ar' => 'السويس'],
        ];

        foreach ($cities as $city) {
            City::query()->updateOrCreate(
                ['name->en' => $city['en']],
                ['name' => $city]
            );
        }
    }
}
