<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Enum\PropertyStatusEnum;
use App\Filament\Resources\PropertyResource;
use App\Models\Property;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProperties extends ListRecords
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $isAr = app()->getLocale() === 'ar';

        $counts = Property::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $total = (int) $counts->sum();
        $published = (int) ($counts[PropertyStatusEnum::PUBLISHED->value] ?? 0);
        $draft = (int) ($counts[PropertyStatusEnum::DRAFT->value] ?? 0);
        $archived = (int) ($counts[PropertyStatusEnum::ARCHIVED->value] ?? 0);
        $featured = Property::query()->where('is_featured', true)->count();

        return [
            'all' => Tab::make($isAr ? 'الكل' : 'All')
                ->badge($total)
                ->badgeColor('gray'),
            'published' => Tab::make($isAr ? 'منشور' : 'Published')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PropertyStatusEnum::PUBLISHED->value))
                ->badge($published)
                ->badgeColor($published > 0 ? 'success' : 'gray'),
            'draft' => Tab::make($isAr ? 'مسودة' : 'Draft')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PropertyStatusEnum::DRAFT->value))
                ->badge($draft)
                ->badgeColor($draft > 0 ? 'warning' : 'gray'),
            'featured' => Tab::make($isAr ? 'مميز' : 'Featured')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_featured', true))
                ->badge($featured)
                ->badgeColor($featured > 0 ? 'primary' : 'gray'),
            'archived' => Tab::make($isAr ? 'مؤرشف' : 'Archived')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PropertyStatusEnum::ARCHIVED->value))
                ->badge($archived)
                ->badgeColor('gray'),
        ];
    }
}
