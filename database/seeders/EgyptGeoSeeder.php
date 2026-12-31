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
     * Seed Egypt's full bilingual hierarchy (Governorate -> Division/City -> Sub-area/Location)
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

            foreach ($govData['divisions'] ?? [] as $division) {
                $divisionId = (int) $division['id'];
                $divisionNameAr = $division['name_ar'];
                $divisionNameEn = $division['name_en'] ?? $divisionNameAr;

                $city = City::query()->updateOrCreate(
                    ['id' => $divisionId],
                    [
                        'governorate_id' => $governorate->id,
                        'name' => [
                            'ar' => $divisionNameAr,
                            'en' => $divisionNameEn,
                        ],
                        'is_active' => true,
                    ]
                );

                foreach ($division['sub_areas'] ?? [] as $index => $subAreaName) {
                    $subCode = 'EG-D-' . $divisionId . '-' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);

                    Location::query()->updateOrCreate(
                        ['code' => $subCode],
                        [
                            'city_id' => $city->id,
                            'name' => [
                                'ar' => $subAreaName,
                                'en' => $subAreaName,
                            ],
                            'is_active' => true,
                        ]
                    );
                }
            }
        }
    }
}
