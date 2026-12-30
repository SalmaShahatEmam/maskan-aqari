<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            // Cairo
            ['city' => 'Cairo', 'code' => 'CAI-NSR', 'name' => ['en' => 'Nasr City', 'ar' => 'مدينة نصر']],
            ['city' => 'Cairo', 'code' => 'CAI-HLP', 'name' => ['en' => 'Heliopolis', 'ar' => 'مصر الجديدة']],
            ['city' => 'Cairo', 'code' => 'CAI-MDI', 'name' => ['en' => 'Maadi', 'ar' => 'المعادي']],
            ['city' => 'Cairo', 'code' => 'CAI-ZML', 'name' => ['en' => 'Zamalek', 'ar' => 'الزمالك']],
            ['city' => 'Cairo', 'code' => 'CAI-MKT', 'name' => ['en' => 'Mokattam', 'ar' => 'المقطم']],
            ['city' => 'Cairo', 'code' => 'CAI-SHK', 'name' => ['en' => 'Sheraton', 'ar' => 'شيراتون']],
            ['city' => 'Cairo', 'code' => 'CAI-OBR', 'name' => ['en' => 'Obour City', 'ar' => 'مدينة العبور']],
            ['city' => 'Cairo', 'code' => 'CAI-SHR', 'name' => ['en' => 'Shorouk City', 'ar' => 'مدينة الشروق']],
            ['city' => 'Cairo', 'code' => 'CAI-MDN', 'name' => ['en' => 'Madinaty', 'ar' => 'مدينتي']],
            ['city' => 'Cairo', 'code' => 'CAI-MST', 'name' => ['en' => 'Mostakbal City', 'ar' => 'مدينة المستقبل']],

            // New Cairo
            ['city' => 'New Cairo', 'code' => 'NCA-5TH', 'name' => ['en' => 'Fifth Settlement', 'ar' => 'التجمع الخامس']],
            ['city' => 'New Cairo', 'code' => 'NCA-1ST', 'name' => ['en' => 'First Settlement', 'ar' => 'التجمع الأول']],
            ['city' => 'New Cairo', 'code' => 'NCA-3RD', 'name' => ['en' => 'Third Settlement', 'ar' => 'التجمع الثالث']],
            ['city' => 'New Cairo', 'code' => 'NCA-RHB', 'name' => ['en' => 'Rehab City', 'ar' => 'الرحاب']],
            ['city' => 'New Cairo', 'code' => 'NCA-NRS', 'name' => ['en' => 'El Narges', 'ar' => 'النرجس']],
            ['city' => 'New Cairo', 'code' => 'NCA-YSM', 'name' => ['en' => 'El Yasmeen', 'ar' => 'الياسمين']],
            ['city' => 'New Cairo', 'code' => 'NCA-BNF', 'name' => ['en' => 'El Banafseg', 'ar' => 'البنفسج']],
            ['city' => 'New Cairo', 'code' => 'NCA-AND', 'name' => ['en' => 'El Andalus', 'ar' => 'الأندلس']],
            ['city' => 'New Cairo', 'code' => 'NCA-BTW', 'name' => ['en' => 'Beit El Watan', 'ar' => 'بيت الوطن']],

            // New Administrative Capital
            ['city' => 'New Administrative Capital', 'code' => 'NAC-R07', 'name' => ['en' => 'R7 Residential District', 'ar' => 'الحي السكني R7']],
            ['city' => 'New Administrative Capital', 'code' => 'NAC-R08', 'name' => ['en' => 'R8 Residential District', 'ar' => 'الحي السكني R8']],
            ['city' => 'New Administrative Capital', 'code' => 'NAC-DTN', 'name' => ['en' => 'Downtown', 'ar' => 'الداون تاون']],
            ['city' => 'New Administrative Capital', 'code' => 'NAC-MU23', 'name' => ['en' => 'MU23', 'ar' => 'MU23']],

            // Giza
            ['city' => 'Giza', 'code' => 'GIZ-DKI', 'name' => ['en' => 'Dokki', 'ar' => 'الدقي']],
            ['city' => 'Giza', 'code' => 'GIZ-MHD', 'name' => ['en' => 'Mohandessin', 'ar' => 'المهندسين']],
            ['city' => 'Giza', 'code' => 'GIZ-HRM', 'name' => ['en' => 'Haram', 'ar' => 'الهرم']],
            ['city' => 'Giza', 'code' => 'GIZ-FSL', 'name' => ['en' => 'Faisal', 'ar' => 'فيصل']],
            ['city' => 'Giza', 'code' => 'GIZ-HDQ', 'name' => ['en' => 'Hadayek El Ahram', 'ar' => 'حدائق الأهرام']],

            // 6th of October
            ['city' => '6th of October', 'code' => 'OCT-HDQ', 'name' => ['en' => 'Hadayek October', 'ar' => 'حدائق أكتوبر']],
            ['city' => '6th of October', 'code' => 'OCT-MTO', 'name' => ['en' => 'El Motamayez District', 'ar' => 'الحي المتميز']],
            ['city' => '6th of October', 'code' => 'OCT-TWK', 'name' => ['en' => 'El Tawfikia / Northern Expansions', 'ar' => 'التوسعات الشمالية']],

            // Sheikh Zayed
            ['city' => 'Sheikh Zayed', 'code' => 'SHZ-D01', 'name' => ['en' => 'First District', 'ar' => 'الحي الأول']],
            ['city' => 'Sheikh Zayed', 'code' => 'SHZ-D16', 'name' => ['en' => 'Sixteenth District', 'ar' => 'الحي السادس عشر']],
            ['city' => 'Sheikh Zayed', 'code' => 'SHZ-NZY', 'name' => ['en' => 'New Zayed', 'ar' => 'زايد الجديدة']],

            // Alexandria
            ['city' => 'Alexandria', 'code' => 'ALX-SMH', 'name' => ['en' => 'Smouha', 'ar' => 'سموحة']],
            ['city' => 'Alexandria', 'code' => 'ALX-GLL', 'name' => ['en' => 'Gleem', 'ar' => 'جليم']],
            ['city' => 'Alexandria', 'code' => 'ALX-MNT', 'name' => ['en' => 'Montaza', 'ar' => 'المنتزه']],
            ['city' => 'Alexandria', 'code' => 'ALX-SDY', 'name' => ['en' => 'Sidi Gaber', 'ar' => 'سيدي جابر']],
            ['city' => 'Alexandria', 'code' => 'ALX-BGR', 'name' => ['en' => 'Borg El Arab', 'ar' => 'برج العرب']],

            // North Coast
            ['city' => 'North Coast', 'code' => 'NCO-SDH', 'name' => ['en' => 'Sidi Abdelrahman', 'ar' => 'سيدي عبد الرحمن']],
            ['city' => 'North Coast', 'code' => 'NCO-RAS', 'name' => ['en' => 'Ras El Hekma', 'ar' => 'رأس الحكمة']],
            ['city' => 'North Coast', 'code' => 'NCO-ELM', 'name' => ['en' => 'New Alamein', 'ar' => 'العلمين الجديدة']],

            // Ain Sokhna
            ['city' => 'Ain Sokhna', 'code' => 'SOK-GLL', 'name' => ['en' => 'El Galala', 'ar' => 'الجلالة']],
        ];

        $cityIdsByEnglishName = City::query()
            ->get()
            ->mapWithKeys(fn (City $city) => [
                $city->getTranslation('name', 'en', false) => $city->id,
            ]);

        foreach ($locations as $location) {
            Location::query()->updateOrCreate(
                ['code' => $location['code']],
                [
                    'city_id' => $cityIdsByEnglishName->get($location['city']),
                    'name' => $location['name'],
                    'is_active' => true,
                ]
            );
        }
    }
}
