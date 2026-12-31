<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Seed curated Egyptian real-estate districts/neighborhoods linked to their city_id.
     */
    public function run(): void
    {
        if (City::query()->count() === 0) {
            $this->call(CitySeeder::class);
        }

        // city_id values correspond to IDs in database/seeders/data/egypt_locations.json
        $districts = [
            // New Cairo (id: 17)
            ['city_id' => 17, 'code' => 'NCA-5TH', 'ar' => 'التجمع الخامس', 'en' => 'Fifth Settlement'],
            ['city_id' => 17, 'code' => 'NCA-1ST', 'ar' => 'التجمع الأول', 'en' => 'First Settlement'],
            ['city_id' => 17, 'code' => 'NCA-3RD', 'ar' => 'التجمع الثالث', 'en' => 'Third Settlement'],
            ['city_id' => 17, 'code' => 'NCA-NRS', 'ar' => 'النرجس', 'en' => 'El Narges'],
            ['city_id' => 17, 'code' => 'NCA-YSM', 'ar' => 'الياسمين', 'en' => 'El Yasmeen'],
            ['city_id' => 17, 'code' => 'NCA-BNF', 'ar' => 'البنفسج', 'en' => 'El Banafseg'],
            ['city_id' => 17, 'code' => 'NCA-AND', 'ar' => 'الأندلس', 'en' => 'El Andalus'],
            ['city_id' => 17, 'code' => 'NCA-BTW', 'ar' => 'بيت الوطن', 'en' => 'Beit El Watan'],
            ['city_id' => 17, 'code' => 'NCA-GTN', 'ar' => 'الجولف والتجمع', 'en' => 'Golf District'],
            ['city_id' => 17, 'code' => 'NCA-NRD', 'ar' => 'شمال الرحاب', 'en' => 'North Rehab'],
            ['city_id' => 17, 'code' => 'NCA-LTG', 'ar' => 'اللوتس', 'en' => 'Lotus District'],
            ['city_id' => 17, 'code' => 'NCA-SHZ', 'ar' => 'الحي الأول', 'en' => 'First District'],

            // Capital New (id: 57)
            ['city_id' => 57, 'code' => 'NAC-R07', 'ar' => 'الحي السكني R7', 'en' => 'R7 Residential District'],
            ['city_id' => 57, 'code' => 'NAC-R08', 'ar' => 'الحي السكني R8', 'en' => 'R8 Residential District'],
            ['city_id' => 57, 'code' => 'NAC-R03', 'ar' => 'الحي السكني R3', 'en' => 'R3 Residential District'],
            ['city_id' => 57, 'code' => 'NAC-DTN', 'ar' => 'الداون تاون', 'en' => 'Downtown'],
            ['city_id' => 57, 'code' => 'NAC-MU23', 'ar' => 'MU23', 'en' => 'MU23'],
            ['city_id' => 57, 'code' => 'NAC-INV', 'ar' => 'حي المستثمرين', 'en' => 'Investors District'],

            // Nasr City (id: 39)
            ['city_id' => 39, 'code' => 'NSR-ZHR', 'ar' => 'زهراء مدينة نصر', 'en' => 'Zahraa Nasr City'],
            ['city_id' => 39, 'code' => 'NSR-AB1', 'ar' => 'المنطقة الأولى', 'en' => 'First Zone'],
            ['city_id' => 39, 'code' => 'NSR-AB6', 'ar' => 'المنطقة السادسة', 'en' => 'Sixth Zone'],
            ['city_id' => 39, 'code' => 'NSR-AB8', 'ar' => 'المنطقة الثامنة', 'en' => 'Eighth Zone'],
            ['city_id' => 39, 'code' => 'NSR-10', 'ar' => 'الحي العاشر', 'en' => 'Tenth District'],

            // Maadi (id: 21)
            ['city_id' => 21, 'code' => 'MDI-DGL', 'ar' => 'دجلة المعادي', 'en' => 'Degla Maadi'],
            ['city_id' => 21, 'code' => 'MDI-SRY', 'ar' => 'سرايات المعادي', 'en' => 'Sarayat Maadi'],
            ['city_id' => 21, 'code' => 'MDI-ZHR', 'ar' => 'زهراء المعادي', 'en' => 'Zahraa Maadi'],
            ['city_id' => 21, 'code' => 'MDI-NMD', 'ar' => 'المعادي الجديدة', 'en' => 'New Maadi'],

            // New Heliopolis (id: 40)
            ['city_id' => 40, 'code' => 'HLP-KBR', 'ar' => 'الكوربة', 'en' => 'Korba'],
            ['city_id' => 40, 'code' => 'HLP-RXI', 'ar' => 'روكسي', 'en' => 'Roxy'],
            ['city_id' => 40, 'code' => 'HLP-ARD', 'ar' => 'أرض الجولف', 'en' => 'Ard El Golf'],
            ['city_id' => 40, 'code' => 'HLP-MZR', 'ar' => 'الميرغني', 'en' => 'El Merghany'],

            // Shorouk (id: 14)
            ['city_id' => 14, 'code' => 'SHR-D01', 'ar' => 'الحي الأول', 'en' => 'First District'],
            ['city_id' => 14, 'code' => 'SHR-D02', 'ar' => 'الحي الثاني', 'en' => 'Second District'],
            ['city_id' => 14, 'code' => 'SHR-D07', 'ar' => 'الحي السابع', 'en' => 'Seventh District'],

            // Sixth of October (id: 59)
            ['city_id' => 59, 'code' => 'OCT-MTO', 'ar' => 'الحي المتميز', 'en' => 'El Motamayez District'],
            ['city_id' => 59, 'code' => 'OCT-TWK', 'ar' => 'التوسعات الشمالية', 'en' => 'Northern Expansions'],
            ['city_id' => 59, 'code' => 'OCT-D01', 'ar' => 'الحي الأول', 'en' => 'First District'],
            ['city_id' => 59, 'code' => 'OCT-D06', 'ar' => 'الحي السادس', 'en' => 'Sixth District'],
            ['city_id' => 59, 'code' => 'OCT-WST', 'ar' => 'غرب سوميد', 'en' => 'West Somid'],

            // Sheikh Zayed (id: 60)
            ['city_id' => 60, 'code' => 'SHZ-D01', 'ar' => 'الحي الأول', 'en' => 'First District'],
            ['city_id' => 60, 'code' => 'SHZ-D07', 'ar' => 'الحي السابع', 'en' => 'Seventh District'],
            ['city_id' => 60, 'code' => 'SHZ-D11', 'ar' => 'الحي الحادي عشر', 'en' => 'Eleventh District'],
            ['city_id' => 60, 'code' => 'SHZ-D16', 'ar' => 'الحي السادس عشر', 'en' => 'Sixteenth District'],
            ['city_id' => 60, 'code' => 'SHZ-NZY', 'ar' => 'زايد الجديدة', 'en' => 'New Zayed'],

            // Alexandria - Smouha (id: 109) & North Coast (id: 357)
            ['city_id' => 109, 'code' => 'SMH-CNT', 'ar' => 'سموحة الجديدة', 'en' => 'New Smouha'],
            ['city_id' => 109, 'code' => 'SMH-VTR', 'ar' => 'فوزي معاذ', 'en' => 'Fawzy Moaz'],
            ['city_id' => 357, 'code' => 'NCO-SDH', 'ar' => 'سيدي عبد الرحمن', 'en' => 'Sidi Abdelrahman'],
            ['city_id' => 357, 'code' => 'NCO-RAS', 'ar' => 'رأس الحكمة', 'en' => 'Ras El Hekma'],
            ['city_id' => 357, 'code' => 'NCO-ELM', 'ar' => 'العلمين الجديدة', 'en' => 'New Alamein'],

            // Mansoura (id: 137)
            ['city_id' => 137, 'code' => 'MNS-GMR', 'ar' => 'شارع الجمهورية', 'en' => 'Gomhoria Street'],
            ['city_id' => 137, 'code' => 'MNS-TQR', 'ar' => 'توريل', 'en' => 'Toriel'],
            ['city_id' => 137, 'code' => 'MNS-MHS', 'ar' => 'حي الجامعة', 'en' => 'University District'],
            ['city_id' => 137, 'code' => 'MNS-NML', 'ar' => 'المنصورة الجديدة', 'en' => 'New Mansoura'],
        ];

        $validCityIds = array_flip(City::query()->pluck('id')->all());

        foreach ($districts as $district) {
            if (! isset($validCityIds[$district['city_id']])) {
                continue;
            }

            Location::query()->updateOrCreate(
                ['code' => $district['code']],
                [
                    'city_id' => $district['city_id'],
                    'name' => [
                        'ar' => $district['ar'],
                        'en' => $district['en'],
                    ],
                    'is_active' => true,
                ]
            );
        }
    }
}
