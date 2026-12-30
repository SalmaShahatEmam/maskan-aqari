<?php

namespace App\Filament\Widgets;

use App\Enum\PropertyStatusEnum;
use App\Models\Property;
use Filament\Widgets\ChartWidget;

class PropertiesBreakdownChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected static ?string $maxHeight = '280px';

    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 5,
    ];

    public function getHeading(): string
    {
        return app()->getLocale() === 'ar'
            ? 'توزيع العقارات حسب الحالة'
            : 'Properties by Status';
    }

    public function getDescription(): ?string
    {
        return app()->getLocale() === 'ar'
            ? 'ملخص المنشور، المسودات، والمؤرشف'
            : 'Published, draft, and archived listings breakdown';
    }

    protected function getData(): array
    {
        $isAr = app()->getLocale() === 'ar';

        $counts = Property::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $published = (int) ($counts[PropertyStatusEnum::PUBLISHED->value] ?? 0);
        $draft = (int) ($counts[PropertyStatusEnum::DRAFT->value] ?? 0);
        $archived = (int) ($counts[PropertyStatusEnum::ARCHIVED->value] ?? 0);

        return [
            'datasets' => [
                [
                    'data' => [$published, $draft, $archived],
                    'backgroundColor' => ['#10B981', '#F59E0B', '#64748B'],
                    'borderColor' => ['#ECFDF5', '#FFFBEB', '#F1F5F9'],
                    'borderWidth' => 2,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => [
                $isAr ? "منشور ({$published})" : "Published ({$published})",
                $isAr ? "مسودة ({$draft})" : "Draft ({$draft})",
                $isAr ? "مؤرشف ({$archived})" : "Archived ({$archived})",
            ],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '64%',
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
