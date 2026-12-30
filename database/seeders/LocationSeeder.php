<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class LocationSeeder extends Seeder
{
    /**
     * Seed all 396 Egyptian locations/districts from egypt_locations.json.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/egypt_locations.json');
        $rows = json_decode(File::get($path), true);

        if (! is_array($rows)) {
            $this->command?->error("Invalid JSON in {$path}");

            return;
        }

        if (City::query()->count() === 0) {
            $this->call(CitySeeder::class);
        }

        $validCityIds = City::query()->pluck('id')->all();
        $validCityMap = array_flip($validCityIds);

        foreach ($rows as $row) {
            $governorateId = (int) $row['governorate_id'];
            $code = 'EG-' . str_pad((string) $row['id'], 3, '0', STR_PAD_LEFT);

            Location::query()->updateOrCreate(
                ['code' => $code],
                [
                    'city_id' => isset($validCityMap[$governorateId]) ? $governorateId : null,
                    'name' => [
                        'ar' => $row['city_name_ar'],
                        'en' => $row['city_name_en'],
                    ],
                    'is_active' => true,
                ]
            );
        }
    }
}
