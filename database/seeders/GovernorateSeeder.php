<?php

namespace Database\Seeders;

use App\Models\Governorate;
use Illuminate\Database\Seeder;

class GovernorateSeeder extends Seeder
{
    /**
     * Seed the 27 Egyptian governorates.
     * IDs match governorate_id in database/seeders/data/egypt_locations.json.
     */
    public function run(): void
    {
        $governorates = [
            ['id' => 1, 'code' => 'EG-GOV-01', 'ar' => 'القاهرة', 'en' => 'Cairo'],
            ['id' => 2, 'code' => 'EG-GOV-02', 'ar' => 'الجيزة', 'en' => 'Giza'],
            ['id' => 3, 'code' => 'EG-GOV-03', 'ar' => 'الإسكندرية', 'en' => 'Alexandria'],
            ['id' => 4, 'code' => 'EG-GOV-04', 'ar' => 'الدقهلية', 'en' => 'Dakahlia'],
            ['id' => 5, 'code' => 'EG-GOV-05', 'ar' => 'البحر الأحمر', 'en' => 'Red Sea'],
            ['id' => 6, 'code' => 'EG-GOV-06', 'ar' => 'البحيرة', 'en' => 'Beheira'],
            ['id' => 7, 'code' => 'EG-GOV-07', 'ar' => 'الفيوم', 'en' => 'Fayoum'],
            ['id' => 8, 'code' => 'EG-GOV-08', 'ar' => 'الغربية', 'en' => 'Gharbia'],
            ['id' => 9, 'code' => 'EG-GOV-09', 'ar' => 'الإسماعيلية', 'en' => 'Ismailia'],
            ['id' => 10, 'code' => 'EG-GOV-10', 'ar' => 'المنوفية', 'en' => 'Menofia'],
            ['id' => 11, 'code' => 'EG-GOV-11', 'ar' => 'المنيا', 'en' => 'Minya'],
            ['id' => 12, 'code' => 'EG-GOV-12', 'ar' => 'القليوبية', 'en' => 'Qalyubia'],
            ['id' => 13, 'code' => 'EG-GOV-13', 'ar' => 'الوادي الجديد', 'en' => 'New Valley'],
            ['id' => 14, 'code' => 'EG-GOV-14', 'ar' => 'السويس', 'en' => 'Suez'],
            ['id' => 15, 'code' => 'EG-GOV-15', 'ar' => 'أسوان', 'en' => 'Aswan'],
            ['id' => 16, 'code' => 'EG-GOV-16', 'ar' => 'أسيوط', 'en' => 'Assiut'],
            ['id' => 17, 'code' => 'EG-GOV-17', 'ar' => 'بني سويف', 'en' => 'Beni Suef'],
            ['id' => 18, 'code' => 'EG-GOV-18', 'ar' => 'بورسعيد', 'en' => 'Port Said'],
            ['id' => 19, 'code' => 'EG-GOV-19', 'ar' => 'دمياط', 'en' => 'Damietta'],
            ['id' => 20, 'code' => 'EG-GOV-20', 'ar' => 'الشرقية', 'en' => 'Sharkia'],
            ['id' => 21, 'code' => 'EG-GOV-21', 'ar' => 'جنوب سيناء', 'en' => 'South Sinai'],
            ['id' => 22, 'code' => 'EG-GOV-22', 'ar' => 'كفر الشيخ', 'en' => 'Kafr El Sheikh'],
            ['id' => 23, 'code' => 'EG-GOV-23', 'ar' => 'مطروح', 'en' => 'Matrouh'],
            ['id' => 24, 'code' => 'EG-GOV-24', 'ar' => 'الأقصر', 'en' => 'Luxor'],
            ['id' => 25, 'code' => 'EG-GOV-25', 'ar' => 'قنا', 'en' => 'Qena'],
            ['id' => 26, 'code' => 'EG-GOV-26', 'ar' => 'شمال سيناء', 'en' => 'North Sinai'],
            ['id' => 27, 'code' => 'EG-GOV-27', 'ar' => 'سوهاج', 'en' => 'Sohag'],
        ];

        foreach ($governorates as $gov) {
            Governorate::query()->updateOrCreate(
                ['id' => $gov['id']],
                [
                    'code' => $gov['code'],
                    'name' => [
                        'ar' => $gov['ar'],
                        'en' => $gov['en'],
                    ],
                    'is_active' => true,
                ]
            );
        }
    }
}
