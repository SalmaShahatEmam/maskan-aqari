<?php

namespace App\Filament\Widgets;

use App\Models\Property;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class PlatformGrowthChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected static ?string $maxHeight = '280px';

    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 7,
    ];

    public function getHeading(): string
    {
        return app()->getLocale() === 'ar'
            ? 'نمو المنصة (آخر 6 أشهر)'
            : 'Platform Growth (Last 6 Months)';
    }

    public function getDescription(): ?string
    {
        return app()->getLocale() === 'ar'
            ? 'مقارنة عدد العقارات المضافة والمستخدمين الجدد شهرياً'
            : 'Monthly comparison of new properties and registered users';
    }

    protected function getData(): array
    {
        $isAr = app()->getLocale() === 'ar';
        $months = collect(range(5, 0))->map(fn (int $offset): Carbon => now()->startOfMonth()->subMonths($offset));

        $labels = [];
        $propertyCounts = [];
        $userCounts = [];

        foreach ($months as $month) {
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $labels[] = $isAr
                ? $month->locale('ar')->translatedFormat('M Y')
                : $month->format('M Y');

            $propertyCounts[] = Property::query()
                ->whereBetween('created_at', [$start, $end])
                ->count();

            $userCounts[] = User::query()
                ->whereBetween('created_at', [$start, $end])
                ->count();
        }

        return [
            'datasets' => [
                [
                    'label' => $isAr ? 'العقارات' : 'Properties',
                    'data' => $propertyCounts,
                    'borderColor' => '#2563EB',
                    'backgroundColor' => 'rgba(37, 99, 235, 0.14)',
                    'fill' => true,
                    'tension' => 0.36,
                    'pointRadius' => 4,
                    'pointBackgroundColor' => '#2563EB',
                ],
                [
                    'label' => $isAr ? 'المستخدمون' : 'Users',
                    'data' => $userCounts,
                    'borderColor' => '#059669',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.10)',
                    'fill' => true,
                    'tension' => 0.36,
                    'pointRadius' => 4,
                    'pointBackgroundColor' => '#059669',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}
