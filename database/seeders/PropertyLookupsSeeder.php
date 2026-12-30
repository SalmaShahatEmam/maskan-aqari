<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Compound;
use App\Models\Location;
use Illuminate\Database\Seeder;

class PropertyLookupsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AmenitySeeder::class);

        $citiesData = [
            'cairo' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
            'giza' => ['ar' => 'الجيزة', 'en' => 'Giza'],
            'alexandria' => ['ar' => 'الإسكندرية', 'en' => 'Alexandria'],
            'new_capital' => ['ar' => 'العاصمة الإدارية الجديدة', 'en' => 'New Administrative Capital'],
            'north_coast' => ['ar' => 'الساحل الشمالي', 'en' => 'North Coast'],
            'red_sea' => ['ar' => 'البحر الأحمر', 'en' => 'Red Sea'],
        ];

        $cities = [];
        foreach ($citiesData as $key => $name) {
            $city = City::query()
                ->where('name->en', $name['en'])
                ->first();

            if (! $city) {
                $city = City::create([
                    'name' => $name,
                    'is_active' => true,
                ]);
            } elseif (! $city->is_active) {
                $city->update(['is_active' => true]);
            }

            $cities[$key] = $city;
        }

        $locationsData = [
            ['city' => 'cairo', 'code' => 'CAI_NEW_CAIRO', 'name' => ['ar' => 'التجمع الخامس / القاهرة الجديدة', 'en' => 'New Cairo / Fifth Settlement']],
            ['city' => 'cairo', 'code' => 'CAI_MAADI', 'name' => ['ar' => 'المعادي', 'en' => 'Maadi']],
            ['city' => 'cairo', 'code' => 'CAI_NASR_CITY', 'name' => ['ar' => 'مدينة نصر', 'en' => 'Nasr City']],
            ['city' => 'cairo', 'code' => 'CAI_HELIOPOLIS', 'name' => ['ar' => 'مصر الجديدة', 'en' => 'Heliopolis']],
            ['city' => 'cairo', 'code' => 'CAI_ZAMALEK', 'name' => ['ar' => 'الزمالك', 'en' => 'Zamalek']],
            ['city' => 'cairo', 'code' => 'CAI_MOSTAKBAL', 'name' => ['ar' => 'مدينة المستقبل', 'en' => 'Mostakbal City']],
            ['city' => 'giza', 'code' => 'GIZ_SHEIKH_ZAYED', 'name' => ['ar' => 'الشيخ زايد', 'en' => 'Sheikh Zayed']],
            ['city' => 'giza', 'code' => 'GIZ_OCTOBER', 'name' => ['ar' => 'السادس من أكتوبر', 'en' => '6th of October']],
            ['city' => 'giza', 'code' => 'GIZ_MOHANDESSIN', 'name' => ['ar' => 'المهندسين', 'en' => 'Mohandessin']],
            ['city' => 'giza', 'code' => 'GIZ_DOKKI', 'name' => ['ar' => 'الدقي', 'en' => 'Dokki']],
            ['city' => 'alexandria', 'code' => 'ALX_SMOUHA', 'name' => ['ar' => 'سموحة', 'en' => 'Smouha']],
            ['city' => 'alexandria', 'code' => 'ALX_STANLEY', 'name' => ['ar' => 'ستانلي', 'en' => 'Stanley']],
            ['city' => 'new_capital', 'code' => 'NAC_R7', 'name' => ['ar' => 'الحي السكني R7', 'en' => 'Residential District R7']],
            ['city' => 'new_capital', 'code' => 'NAC_R8', 'name' => ['ar' => 'الحي السكني R8', 'en' => 'Residential District R8']],
            ['city' => 'north_coast', 'code' => 'NC_SIDI_ABDELRAHMAN', 'name' => ['ar' => 'سيدي عبد الرحمن', 'en' => 'Sidi Abdel Rahman']],
            ['city' => 'north_coast', 'code' => 'NC_RAS_EL_HEKMA', 'name' => ['ar' => 'رأس الحكمة', 'en' => 'Ras El Hekma']],
            ['city' => 'red_sea', 'code' => 'RS_EL_GOUNA', 'name' => ['ar' => 'الجونة', 'en' => 'El Gouna']],
            ['city' => 'red_sea', 'code' => 'RS_HURGHADA', 'name' => ['ar' => 'الغردقة', 'en' => 'Hurghada']],
        ];

        $locations = [];
        foreach ($locationsData as $item) {
            $location = Location::updateOrCreate(
                ['code' => $item['code']],
                [
                    'city_id' => $cities[$item['city']]->id,
                    'name' => $item['name'],
                    'is_active' => true,
                ]
            );

            $locations[$item['code']] = $location;
        }

        $compoundsData = [
            ['city' => 'cairo', 'location' => 'CAI_NEW_CAIRO', 'name' => ['ar' => 'مدينتي', 'en' => 'Madinaty']],
            ['city' => 'cairo', 'location' => 'CAI_NEW_CAIRO', 'name' => ['ar' => 'الرحاب', 'en' => 'Al Rehab']],
            ['city' => 'cairo', 'location' => 'CAI_NEW_CAIRO', 'name' => ['ar' => 'ميفيدا', 'en' => 'Mivida']],
            ['city' => 'cairo', 'location' => 'CAI_NEW_CAIRO', 'name' => ['ar' => 'هايد بارك', 'en' => 'Hyde Park']],
            ['city' => 'cairo', 'location' => 'CAI_NEW_CAIRO', 'name' => ['ar' => 'ماونتن فيو آي سيتي', 'en' => 'Mountain View iCity']],
            ['city' => 'cairo', 'location' => 'CAI_MAADI', 'name' => ['ar' => 'المعادي جاردنز', 'en' => 'Maadi Gardens']],
            ['city' => 'giza', 'location' => 'GIZ_SHEIKH_ZAYED', 'name' => ['ar' => 'زيد الشيخ زايد', 'en' => 'ZED El Sheikh Zayed']],
            ['city' => 'giza', 'location' => 'GIZ_SHEIKH_ZAYED', 'name' => ['ar' => 'بيفرلي هيلز', 'en' => 'Beverly Hills']],
            ['city' => 'giza', 'location' => 'GIZ_SHEIKH_ZAYED', 'name' => ['ar' => 'سوديك ويست', 'en' => 'SODIC West']],
            ['city' => 'giza', 'location' => 'GIZ_OCTOBER', 'name' => ['ar' => 'بالم هيلز أكتوبر', 'en' => 'Palm Hills October']],
            ['city' => 'giza', 'location' => 'GIZ_OCTOBER', 'name' => ['ar' => 'باديا بالم هيلز', 'en' => 'Badya Palm Hills']],
            ['city' => 'new_capital', 'location' => 'NAC_R7', 'name' => ['ar' => 'إل بوسكو', 'en' => 'IL Bosco']],
            ['city' => 'north_coast', 'location' => 'NC_SIDI_ABDELRAHMAN', 'name' => ['ar' => 'مراسي', 'en' => 'Marassi']],
            ['city' => 'north_coast', 'location' => 'NC_SIDI_ABDELRAHMAN', 'name' => ['ar' => 'هاسيندا باي', 'en' => 'Hacienda Bay']],
        ];

        foreach ($compoundsData as $item) {
            $exists = Compound::query()
                ->where('name->en', $item['name']['en'])
                ->first();

            if (! $exists) {
                Compound::create([
                    'city_id' => $cities[$item['city']]->id,
                    'location_id' => $locations[$item['location']]->id,
                    'name' => $item['name'],
                    'is_active' => true,
                ]);
            }
        }
    }
}
