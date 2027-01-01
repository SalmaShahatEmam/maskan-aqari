<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $presenter['name'] ?: 'MASKAN' }}</title>
    <style>
        body {
            font-family: dejavusans, sans-serif;
            color: #0f172a;
            font-size: 11px;
            line-height: 1.6;
            direction: {{ $isAr ? 'rtl' : 'ltr' }};
        }
        .header-box {
            background-color: #0f172a;
            color: #ffffff;
            padding: 16px 18px;
            border-radius: 10px;
            margin-bottom: 16px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-logo {
            width: 56px;
            height: 56px;
            border-radius: 10px;
            border: 1px solid #334155;
            background: #ffffff;
        }
        .brand-initials {
            width: 56px;
            height: 56px;
            background-color: #2563eb;
            color: #ffffff;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            border-radius: 10px;
        }
        .brand-name {
            font-size: 17px;
            font-weight: bold;
            color: #ffffff;
        }
        .brand-sub {
            font-size: 10px;
            color: #93c5fd;
        }
        .contact-bar {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #334155;
            font-size: 10.5px;
            color: #e2e8f0;
        }
        .contact-link {
            color: #93c5fd;
            text-decoration: none;
            font-weight: bold;
        }
        .property-card {
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 16px;
            background-color: #ffffff;
            page-break-inside: avoid;
        }
        .property-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 4px 0;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 9.5px;
            font-weight: bold;
            background-color: #dbeafe;
            color: #1d4ed8;
        }
        .badge-green {
            background-color: #dcfce7;
            color: #166534;
        }
        .location-text {
            font-size: 10.5px;
            color: #475569;
            margin-top: 4px;
        }
        .cover-img {
            width: 100%;
            max-height: 210px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        .gallery-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .gallery-img {
            width: 100%;
            height: 78px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
        .price-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .price-cell {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 7px 10px;
            text-align: center;
        }
        .price-label {
            font-size: 9.5px;
            color: #475569;
        }
        .price-value {
            font-size: 13px;
            font-weight: bold;
            color: #1d4ed8;
        }
        .specs-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .specs-cell {
            padding: 6px 8px;
            text-align: center;
            font-size: 10px;
            color: #334155;
            border-left: 1px solid #e2e8f0;
        }
        .desc-box {
            margin-top: 10px;
            font-size: 10.5px;
            color: #334155;
        }
        .amenities-box {
            margin-top: 8px;
            font-size: 9.5px;
            color: #1e293b;
        }
        .amenity-pill {
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 2px 7px;
            border-radius: 4px;
        }
        .map-box {
            margin-top: 10px;
            padding: 7px 10px;
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 6px;
            font-size: 10px;
            color: #166534;
        }
        .map-link {
            color: #15803d;
            font-weight: bold;
            text-decoration: underline;
        }
        .footer-note {
            margin-top: 8px;
            text-align: center;
            font-size: 9px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }
    </style>
</head>
<body>

    {{-- Header / Broker Public Identity --}}
    @if ($options['show_brand'] || $options['show_phone'] || $options['show_whatsapp'])
        <div class="header-box">
            <table class="header-table">
                <tr>
                    @if ($options['show_brand'])
                        <td style="width: 68px; vertical-align: middle;">
                            @if ($presenter['logo_path'])
                                <img src="{{ $presenter['logo_path'] }}" class="brand-logo" alt="Logo" />
                            @else
                                <table style="width: 56px; height: 56px; background-color: #2563eb; border-radius: 10px;">
                                    <tr>
                                        <td style="text-align: center; vertical-align: middle; color: #ffffff; font-size: 18px; font-weight: bold;">
                                            {{ $presenter['initials'] }}
                                        </td>
                                    </tr>
                                </table>
                            @endif
                        </td>
                        <td style="vertical-align: middle; padding: 0 10px;">
                            <div class="brand-name">{{ $presenter['name'] }}</div>
                            <div class="brand-sub">{{ $isAr ? $presenter['subtitle_ar'] : $presenter['subtitle_en'] }}</div>
                        </td>
                    @else
                        <td style="vertical-align: middle;">
                            <div class="brand-name">{{ $isAr ? 'كتالوج العقارات المقترحة' : 'Selected Properties Brochure' }}</div>
                        </td>
                    @endif
                    <td style="text-align: {{ $isAr ? 'left' : 'right' }}; vertical-align: middle; font-size: 10px; color: #cbd5e1;">
                        <div>{{ $isAr ? 'التاريخ:' : 'Date:' }} {{ $generatedAt }}</div>
                        <div>{{ $isAr ? 'عدد العقارات:' : 'Properties:' }} {{ count($properties) }}</div>
                    </td>
                </tr>
            </table>

            @if (($options['show_phone'] && $presenter['phone']) || ($options['show_whatsapp'] && $presenter['whatsapp']))
                <div class="contact-bar">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            @if ($options['show_phone'] && $presenter['phone'])
                                <td style="color: #e2e8f0;">
                                    {{ $isAr ? 'الهاتف:' : 'Phone:' }}
                                    <span dir="ltr" style="font-weight: bold; color: #ffffff;">{{ $presenter['phone'] }}</span>
                                </td>
                            @endif
                            @if ($options['show_whatsapp'] && $presenter['whatsapp'])
                                <td style="text-align: {{ $isAr ? 'left' : 'right' }}; color: #e2e8f0;">
                                    {{ $isAr ? 'واتساب:' : 'WhatsApp:' }}
                                    @if ($presenter['whatsapp_url'])
                                        <a href="{{ $presenter['whatsapp_url'] }}" class="contact-link" dir="ltr">{{ $presenter['whatsapp'] }}</a>
                                    @else
                                        <span dir="ltr" style="font-weight: bold; color: #ffffff;">{{ $presenter['whatsapp'] }}</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- Properties List --}}
    @foreach ($properties as $index => $property)
        <div class="property-card">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
                <tr>
                    <td style="vertical-align: top;">
                        <div class="property-title">{{ $index + 1 }}. {{ $property['title'] }}</div>
                        <div>
                            <span class="badge">{{ $property['property_type_label'] }}</span>
                            <span class="badge badge-green">{{ $property['availability_label'] }}</span>
                            @if (! empty($property['finishing_label']))
                                <span class="badge" style="background-color: #f1f5f9; color: #334155;">{{ $property['finishing_label'] }}</span>
                            @endif
                            @if (! empty($property['property_code']))
                                <span class="badge" style="background-color: #fef3c7; color: #92400e;">#{{ $property['property_code'] }}</span>
                            @endif
                        </div>
                        @if (! empty($property['location_line']))
                            <div class="location-text">{{ $property['location_line'] }}</div>
                        @endif
                    </td>
                </tr>
            </table>

            {{-- Cover Image --}}
            @if (! empty($property['cover_path']))
                <div style="margin-top: 6px; text-align: center;">
                    <img src="{{ $property['cover_path'] }}" class="cover-img" alt="Cover" />
                </div>
            @endif

            {{-- Gallery Thumbnails --}}
            @if (! empty($property['gallery_paths']))
                <table class="gallery-table">
                    <tr>
                        @foreach ($property['gallery_paths'] as $imgPath)
                            <td style="width: 33.33%; padding: 2px;">
                                <img src="{{ $imgPath }}" class="gallery-img" alt="Gallery" />
                            </td>
                        @endforeach
                    </tr>
                </table>
            @endif

            {{-- Custom Offer Prices (PDF-only) --}}
            @php
                $priceItems = [];
                if ($property['prices']['daily'] !== null) {
                    $priceItems[] = ['label' => $isAr ? 'يومي' : 'Daily', 'value' => $property['prices']['daily']];
                }
                if ($property['prices']['weekly'] !== null) {
                    $priceItems[] = ['label' => $isAr ? 'أسبوعي' : 'Weekly', 'value' => $property['prices']['weekly']];
                }
                if ($property['prices']['monthly'] !== null) {
                    $priceItems[] = ['label' => $isAr ? 'شهري' : 'Monthly', 'value' => $property['prices']['monthly']];
                }
                if ($property['prices']['yearly'] !== null) {
                    $priceItems[] = ['label' => $isAr ? 'سنوي' : 'Yearly', 'value' => $property['prices']['yearly']];
                }
            @endphp

            @if (! empty($priceItems))
                <table class="price-table">
                    <tr>
                        @foreach ($priceItems as $p)
                            <td style="padding: 0 3px;">
                                <div class="price-cell">
                                    <div class="price-label">{{ $p['label'] }}</div>
                                    <div class="price-value">
                                        {{ number_format((float) $p['value'], 0) }} {{ $property['currency_label'] }}
                                    </div>
                                </div>
                            </td>
                        @endforeach
                    </tr>
                </table>
            @endif

            {{-- Specs Row --}}
            <table class="specs-table">
                <tr>
                    <td class="specs-cell">
                        <strong>{{ $property['area_size'] }}</strong> {{ $isAr ? 'م²' : 'sqm' }}
                    </td>
                    <td class="specs-cell">
                        <strong>{{ $property['bedrooms'] }}</strong> {{ $isAr ? 'غرف نوم' : 'Bedrooms' }}
                    </td>
                    <td class="specs-cell">
                        <strong>{{ $property['bathrooms'] }}</strong> {{ $isAr ? 'حمامات' : 'Bathrooms' }}
                    </td>
                    @if ($property['reception_rooms'] !== null)
                        <td class="specs-cell">
                            <strong>{{ $property['reception_rooms'] }}</strong> {{ $isAr ? 'ريسبشن' : 'Reception' }}
                        </td>
                    @endif
                    @if ($property['floor'] !== null)
                        <td class="specs-cell">
                            {{ $isAr ? 'الدور' : 'Floor' }} <strong>{{ $property['floor'] }}</strong>
                        </td>
                    @endif
                </tr>
            </table>

            {{-- Description --}}
            @if (! empty($property['description']))
                <div class="desc-box">
                    {{ $property['description'] }}
                </div>
            @endif

            {{-- Amenities --}}
            @if (! empty($property['amenities']))
                <div class="amenities-box">
                    <strong>{{ $isAr ? 'المميزات:' : 'Amenities:' }}</strong>
                    @foreach ($property['amenities'] as $amenity)
                        <span class="amenity-pill">{{ $amenity }}</span>
                    @endforeach
                </div>
            @endif

            {{-- Map & General Location --}}
            @if ($options['include_map'] && (! empty($property['location_line']) || ! empty($property['map_url'])))
                <div class="map-box">
                    <strong>{{ $isAr ? 'الموقع العام:' : 'General Location:' }}</strong>
                    {{ $property['address'] ?: $property['location_line'] }}
                    @if (! empty($property['map_url']))
                        &nbsp;—&nbsp;
                        <a href="{{ $property['map_url'] }}" class="map-link">
                            {{ $isAr ? 'فتح على خرائط جوجل ↗' : 'Open in Google Maps ↗' }}
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endforeach

    <div class="footer-note">
        @if ($options['show_brand'])
            {{ $presenter['name'] }} &nbsp;•&nbsp;
        @endif
        @if ($options['show_phone'] && $presenter['phone'])
            <span dir="ltr">{{ $presenter['phone'] }}</span> &nbsp;•&nbsp;
        @endif
        {{ $isAr ? 'تم إنشاء هذا الملف عبر منصة مسكن' : 'Generated via MASKAN Platform' }}
    </div>

</body>
</html>
