<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Governorate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class CitySeeder extends Seeder
{
    /**
     * Seed the 396 Egyptian cities linked to their governorate_id (1..27).
     */
    public function run(): void
    {
        $path = database_path('seeders/data/egypt_locations.json');
        $rows = json_decode(File::get($path), true);

        if (! is_array($rows)) {
            $this->command?->error("Invalid JSON in {$path}");

            return;
        }

        if (Governorate::query()->count() === 0) {
            $this->call(GovernorateSeeder::class);
        }

        $validGovIds = array_flip(Governorate::query()->pluck('id')->all());

        foreach ($rows as $row) {
            $govId = (int) $row['governorate_id'];

            City::query()->updateOrCreate(
                ['id' => (int) $row['id']],
                [
                    'governorate_id' => isset($validGovIds[$govId]) ? $govId : null,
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
