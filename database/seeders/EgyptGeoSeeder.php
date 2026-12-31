<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Governorate;
use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class EgyptGeoSeeder extends Seeder
{
    /**
     * Seed Egypt's full 3-level hierarchy (Governorate -> City -> District/Location)
     * from database/seeders/data/egypt_hierarchy.json.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/egypt_hierarchy.json');
        $payload = json_decode(File::get($path), true);

        if (! is_array($payload) || empty($payload['governorates'])) {
            $this->command?->error("Invalid JSON in {$path}");

            return;
        }

        $citySeq = 1;
        $districtSeq = 1;

        foreach ($payload['governorates'] as $govData) {
            $govId = (int) $govData['id'];
            $govCode = 'EG-GOV-' . str_pad((string) $govId, 2, '0', STR_PAD_LEFT);

            $governorate = Governorate::query()->updateOrCreate(
                ['id' => $govId],
                [
                    'code' => $govCode,
                    'name' => [
                        'ar' => $govData['name_ar'],
                        'en' => $govData['name_en'] ?? $govData['name_ar'],
                    ],
                    'is_active' => true,
                ]
            );

            foreach ($govData['cities'] ?? [] as $cityData) {
                $cityNameAr = $cityData['name_ar'];
                $cityNameEn = $cityData['name_en'] ?? $cityNameAr;

                $city = City::query()->updateOrCreate(
                    ['id' => $citySeq],
                    [
                        'governorate_id' => $governorate->id,
                        'name' => [
                            'ar' => $cityNameAr,
                            'en' => $cityNameEn,
                        ],
                        'is_active' => true,
                    ]
                );

                foreach ($cityData['districts'] ?? [] as $districtNameAr) {
                    $districtCode = 'EG-D-' . str_pad((string) $districtSeq, 4, '0', STR_PAD_LEFT);

                    Location::query()->updateOrCreate(
                        ['code' => $districtCode],
                        [
                            'city_id' => $city->id,
                            'name' => [
                                'ar' => $districtNameAr,
                                'en' => $districtNameAr,
                            ],
                            'is_active' => true,
                        ]
                    );

                    $districtSeq++;
                }

                $citySeq++;
            }
        }
    }
}
