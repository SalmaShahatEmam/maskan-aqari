<?php

namespace App\Services\Client;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\FinishingTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Enum\PropertyTypeEnum;
use App\Enum\PublicIdentityTypeEnum;
use App\Enum\UserTypeEnum;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Owner;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mccarlosen\LaravelMpdf\Facades\LaravelMpdf as PDF;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class BrokerPdfExportService
{
    /**
     * @param  array<string, mixed>  $validated
     * @return array{pdf_url: string, file_name: string, properties_count: int, binary: string}
     */
    public function generate(User $user, array $validated): array
    {
        $presenter = $this->resolvePresenter($user);
        $locale = (string) ($validated['locale'] ?? app()->getLocale());
        $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'ar';

        $itemsInput = $validated['properties'];
        $propertyIds = array_values(array_map(fn (array $item): int => (int) $item['property_id'], $itemsInput));

        $propertiesById = Property::query()
            ->with(['governorate', 'city', 'location', 'compound', 'amenities', 'media'])
            ->whereIn('id', $propertyIds)
            ->get()
            ->keyBy('id');

        $preparedProperties = [];
        foreach ($itemsInput as $item) {
            /** @var Property|null $property */
            $property = $propertiesById->get((int) $item['property_id']);
            if (! $property || ! $this->canIncludeProperty($user, $property)) {
                continue;
            }

            $preparedProperties[] = $this->formatPropertyForPdf($property, $item, $locale);
        }

        if (empty($preparedProperties)) {
            throw ValidationException::withMessages([
                'properties' => [__('No valid properties were found for PDF export.')],
            ]);
        }

        $options = [
            'show_phone' => (bool) ($validated['show_phone'] ?? true),
            'show_whatsapp' => (bool) ($validated['show_whatsapp'] ?? true),
            'show_brand' => (bool) ($validated['show_brand'] ?? true),
            'include_map' => (bool) ($validated['include_map'] ?? true),
        ];

        $tempDir = storage_path('app/mpdf-tmp');
        File::ensureDirectoryExists($tempDir);

        $previousLocale = app()->getLocale();
        app()->setLocale($locale);

        try {
            $pdf = PDF::loadView(
                'pdf.broker-properties',
                [
                    'locale' => $locale,
                    'isAr' => $locale === 'ar',
                    'presenter' => $presenter,
                    'options' => $options,
                    'properties' => $preparedProperties,
                    'generatedAt' => now()->format('Y-m-d'),
                ],
                [],
                [
                    'mode' => 'utf-8',
                    'format' => 'A4',
                    'margin_left' => 10,
                    'margin_right' => 10,
                    'margin_top' => 12,
                    'margin_bottom' => 14,
                    'auto_language_detection' => true,
                    'temp_dir' => $tempDir,
                    'title' => ($presenter['name'] ?: 'MASKAN') . ' - Property Brochure',
                    'author' => $presenter['name'] ?: 'MASKAN',
                ]
            );

            $binary = (string) $pdf->output();
        } finally {
            app()->setLocale($previousLocale);
        }

        $fileName = 'maskan-brochure-' . $user->id . '-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(6)) . '.pdf';
        $relativePath = 'exports/brochures/' . $fileName;

        Storage::disk('public')->put($relativePath, $binary);

        return [
            'pdf_url' => asset('storage/' . $relativePath),
            'file_name' => $fileName,
            'properties_count' => count($preparedProperties),
            'binary' => $binary,
        ];
    }

    /**
     * @return array{name: string, subtitle_ar: string, subtitle_en: string, phone: ?string, whatsapp: ?string, whatsapp_url: ?string, logo_path: ?string, initials: string}
     */
    private function resolvePresenter(User $user): array
    {
        if ($user->type === UserTypeEnum::BROKER) {
            $broker = $user->broker()->with('media')->first();
            if (! $broker instanceof Broker) {
                throw new AccessDeniedHttpException(__('You must complete a broker profile first.'));
            }

            $publicIdentityType = $broker->public_identity_type instanceof PublicIdentityTypeEnum
                ? $broker->public_identity_type->value
                : $broker->public_identity_type;

            $name = $publicIdentityType === PublicIdentityTypeEnum::BRAND->value
                ? (string) ($broker->display_name ?: $broker->name)
                : (string) $broker->name;

            $logoMedia = $broker->getFirstMedia('public_logo');
            $logoPath = ($logoMedia && file_exists($logoMedia->getPath())) ? $logoMedia->getPath() : null;

            return $this->buildPresenterPayload(
                name: $name,
                subtitleAr: 'وسيط عقاري موثّق • مسكن',
                subtitleEn: 'Verified Real Estate Broker • MASKAN',
                countryCode: $broker->country_code,
                mobile: $broker->mobile,
                whatsappCountryCode: $broker->whatsapp_country_code,
                whatsapp: $broker->whatsapp,
                logoPath: $logoPath
            );
        }

        if (in_array($user->type, UserTypeEnum::companyTypes(), true)) {
            $company = $user->company_id
                ? Company::with('media')->find($user->company_id)
                : $user->ownedCompany()->with('media')->first();

            if (! $company instanceof Company) {
                throw new AccessDeniedHttpException(__('You must complete a company profile first.'));
            }

            $logoMedia = $company->getFirstMedia('logo');
            $logoPath = ($logoMedia && file_exists($logoMedia->getPath())) ? $logoMedia->getPath() : null;

            return $this->buildPresenterPayload(
                name: (string) $company->name,
                subtitleAr: 'شركة عقارية معتمدة • مسكن',
                subtitleEn: 'Verified Real Estate Company • MASKAN',
                countryCode: $company->country_code,
                mobile: $company->mobile,
                whatsappCountryCode: $company->whatsapp_country_code,
                whatsapp: $company->whatsapp,
                logoPath: $logoPath
            );
        }

        if ($user->type === UserTypeEnum::OWNER) {
            $owner = $user->owner()->first();
            if (! $owner instanceof Owner) {
                throw new AccessDeniedHttpException(__('You must complete an owner profile first.'));
            }

            return $this->buildPresenterPayload(
                name: (string) $owner->name,
                subtitleAr: 'مالك عقار • مسكن',
                subtitleEn: 'Property Owner • MASKAN',
                countryCode: $owner->country_code,
                mobile: $owner->mobile,
                whatsappCountryCode: $owner->whatsapp_country_code,
                whatsapp: $owner->whatsapp,
                logoPath: null
            );
        }

        throw new AccessDeniedHttpException(__('Forbidden'));
    }

    /**
     * @return array{name: string, subtitle_ar: string, subtitle_en: string, phone: ?string, whatsapp: ?string, whatsapp_url: ?string, logo_path: ?string, initials: string}
     */
    private function buildPresenterPayload(
        string $name,
        string $subtitleAr,
        string $subtitleEn,
        ?string $countryCode,
        ?string $mobile,
        ?string $whatsappCountryCode,
        ?string $whatsapp,
        ?string $logoPath
    ): array {
        $phone = filled($mobile) ? trim(($countryCode ? $countryCode . ' ' : '') . $mobile) : null;
        $waText = filled($whatsapp) ? trim(($whatsappCountryCode ? $whatsappCountryCode . ' ' : '') . $whatsapp) : null;
        $waDigits = filled($whatsapp) ? preg_replace('/\D+/', '', ($whatsappCountryCode ?? '') . $whatsapp) : null;

        return [
            'name' => $name,
            'subtitle_ar' => $subtitleAr,
            'subtitle_en' => $subtitleEn,
            'phone' => $phone,
            'whatsapp' => $waText,
            'whatsapp_url' => filled($waDigits) ? "https://wa.me/{$waDigits}" : null,
            'logo_path' => $logoPath,
            'initials' => mb_strtoupper(mb_substr(trim($name) ?: 'MK', 0, 2)),
        ];
    }

    private function canIncludeProperty(User $user, Property $property): bool
    {
        $status = $property->status instanceof PropertyStatusEnum
            ? $property->status->value
            : (string) $property->status;

        if ($status === PropertyStatusEnum::PUBLISHED->value && (bool) $property->is_active) {
            return true;
        }

        if ($property->created_by !== null && (int) $property->created_by === (int) $user->id) {
            return true;
        }

        if ($user->type === UserTypeEnum::BROKER && in_array($property->publisher_type, [Broker::class, 'Broker'], true)) {
            $brokerId = $user->broker()->value('id');

            return $brokerId !== null && (int) $property->publisher_id === (int) $brokerId;
        }

        if (in_array($user->type, UserTypeEnum::companyTypes(), true) && in_array($property->publisher_type, [Company::class, 'Company'], true)) {
            $companyId = $user->company_id ?? $user->ownedCompany()->value('id');

            return $companyId !== null && (int) $property->publisher_id === (int) $companyId;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $customItem
     * @return array<string, mixed>
     */
    private function formatPropertyForPdf(Property $property, array $customItem, string $locale): array
    {
        $isAr = $locale === 'ar';

        $coverMedia = $property->getFirstMedia('cover');
        $coverPath = ($coverMedia && file_exists($coverMedia->getPath())) ? $coverMedia->getPath() : null;

        $galleryPaths = $property->getMedia('gallery')
            ->take(3)
            ->map(fn ($media) => file_exists($media->getPath()) ? $media->getPath() : null)
            ->filter()
            ->values()
            ->all();

        $currency = $property->currency ?: 'EGP';
        $currencyLabel = ($isAr && strtoupper($currency) === 'EGP') ? 'ج.م' : $currency;

        $dailyPrice = array_key_exists('daily_price', $customItem) && $customItem['daily_price'] !== null
            ? (float) $customItem['daily_price']
            : null;
        $weeklyPrice = array_key_exists('weekly_price', $customItem) && $customItem['weekly_price'] !== null
            ? (float) $customItem['weekly_price']
            : ($property->weekly_price !== null ? (float) $property->weekly_price : null);
        $monthlyPrice = array_key_exists('monthly_price', $customItem) && $customItem['monthly_price'] !== null
            ? (float) $customItem['monthly_price']
            : ($property->monthly_price !== null ? (float) $property->monthly_price : null);
        $yearlyPrice = array_key_exists('yearly_price', $customItem) && $customItem['yearly_price'] !== null
            ? (float) $customItem['yearly_price']
            : ($property->yearly_price !== null ? (float) $property->yearly_price : null);

        $locationParts = array_values(array_filter([
            $property->governorate?->getTranslation('name', $locale, false) ?: $property->governorate?->name,
            $property->city?->getTranslation('name', $locale, false) ?: $property->city?->name,
            $property->location?->getTranslation('name', $locale, false) ?: $property->location?->name,
            $property->district,
            $property->compound?->getTranslation('name', $locale, false) ?: $property->compound_name,
        ]));

        $mapUrl = null;
        if ($property->latitude !== null && $property->longitude !== null) {
            $mapUrl = "https://www.google.com/maps/search/?api=1&query={$property->latitude},{$property->longitude}";
        } elseif (! empty($locationParts)) {
            $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(implode(', ', $locationParts));
        }

        $propertyType = $property->property_type instanceof PropertyTypeEnum
            ? $property->property_type->value
            : (string) $property->property_type;

        $finishingType = $property->finishing_type instanceof FinishingTypeEnum
            ? $property->finishing_type->value
            : (string) ($property->finishing_type ?? '');

        $availabilityType = $property->availability_type instanceof AvailabilityTypeEnum
            ? $property->availability_type->value
            : (string) $property->availability_type;

        return [
            'id' => $property->id,
            'title' => (string) $property->title,
            'property_code' => $property->property_code,
            'property_type_label' => $this->translatePropertyType($propertyType, $isAr),
            'finishing_label' => $this->translateFinishing($finishingType, $isAr),
            'availability_label' => $this->translateAvailability($availabilityType, $isAr),
            'available_from' => $property->available_from?->toDateString(),
            'available_to' => $property->available_to?->toDateString(),
            'description' => $property->description,
            'location_line' => implode(' • ', $locationParts),
            'address' => $property->address,
            'map_url' => $mapUrl,
            'area_size' => rtrim(rtrim((string) $property->area_size, '0'), '.'),
            'bedrooms' => (int) $property->bedrooms,
            'bathrooms' => (int) $property->bathrooms,
            'reception_rooms' => $property->reception_rooms !== null ? (int) $property->reception_rooms : null,
            'floor' => $property->floor !== null ? (int) $property->floor : null,
            'currency_label' => $currencyLabel,
            'prices' => [
                'daily' => $dailyPrice,
                'weekly' => $weeklyPrice,
                'monthly' => $monthlyPrice,
                'yearly' => $yearlyPrice,
            ],
            'amenities' => $property->amenities
                ->map(fn ($amenity): string => (string) ($amenity->getTranslation('name', $locale, false) ?: $amenity->name))
                ->filter()
                ->values()
                ->all(),
            'cover_path' => $coverPath,
            'gallery_paths' => $galleryPaths,
        ];
    }

    private function translatePropertyType(string $type, bool $isAr): string
    {
        return match ($type) {
            PropertyTypeEnum::APARTMENT->value => $isAr ? 'شقة' : 'Apartment',
            PropertyTypeEnum::HOTEL_APARTMENT->value => $isAr ? 'شقة فندقية' : 'Hotel Apartment',
            PropertyTypeEnum::VILLA->value => $isAr ? 'فيلا' : 'Villa',
            PropertyTypeEnum::DUPLEX->value => $isAr ? 'دوبلكس' : 'Duplex',
            PropertyTypeEnum::PENTHOUSE->value => $isAr ? 'بنتهاوس' : 'Penthouse',
            PropertyTypeEnum::STUDIO->value => $isAr ? 'ستوديو' : 'Studio',
            PropertyTypeEnum::COMMERCIAL->value => $isAr ? 'تجاري' : 'Commercial',
            PropertyTypeEnum::OFFICE->value => $isAr ? 'مكتب' : 'Office',
            PropertyTypeEnum::CLINIC->value => $isAr ? 'عيادة' : 'Clinic',
            PropertyTypeEnum::CHALET->value => $isAr ? 'شاليه' : 'Chalet',
            default => $isAr ? 'أخرى' : 'Other',
        };
    }

    private function translateFinishing(string $type, bool $isAr): ?string
    {
        return match ($type) {
            FinishingTypeEnum::UNFINISHED->value => $isAr ? 'بدون تشطيب' : 'Unfinished',
            FinishingTypeEnum::SEMI_FINISHED->value => $isAr ? 'نصف تشطيب' : 'Semi Finished',
            FinishingTypeEnum::FULLY_FINISHED->value => $isAr ? 'تشطيب كامل' : 'Fully Finished',
            FinishingTypeEnum::SUPER_LUX->value => $isAr ? 'سوبر لوكس' : 'Super Lux',
            FinishingTypeEnum::ULTRA_SUPER_LUX->value => $isAr ? 'ألترا سوبر لوكس' : 'Ultra Super Lux',
            default => null,
        };
    }

    private function translateAvailability(string $type, bool $isAr): string
    {
        return match ($type) {
            AvailabilityTypeEnum::AVAILABLE_NOW->value => $isAr ? 'متاح الآن' : 'Available Now',
            AvailabilityTypeEnum::AVAILABLE_LATER->value => $isAr ? 'متاح لاحقاً' : 'Available Later',
            AvailabilityTypeEnum::UNAVAILABLE->value => $isAr ? 'غير متاح' : 'Unavailable',
            default => $type,
        };
    }
}
