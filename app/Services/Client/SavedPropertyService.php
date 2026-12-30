<?php

namespace App\Services\Client;

use App\Models\Property;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SavedPropertyService
{
    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $relations
     */
    public function list(User $user, array $filters = [], array $relations = [], int $limit = 10): LengthAwarePaginator
    {
        $perPage = max(1, min($limit, 100));

        $query = $user->savedProperties()->with($relations);

        $term = trim((string) ($filters['search'] ?? $filters['keyword'] ?? $filters['title'] ?? ''));
        if ($term !== '') {
            $query->ofTitle($term);
        }

        if (! empty($filters['property_type'])) {
            $query->ofProperty_type((string) $filters['property_type']);
        }

        if (! empty($filters['availability_type'])) {
            $query->ofAvailability_type((string) $filters['availability_type']);
        }

        if (! empty($filters['city_id'])) {
            $query->ofCity_id($filters['city_id']);
        }

        if (! empty($filters['location_id'])) {
            $query->ofLocation_id($filters['location_id']);
        }

        if (! empty($filters['compound_id'])) {
            $query->ofCompound_id($filters['compound_id']);
        }

        return $query->paginate($perPage);
    }

    /**
     * @return array{is_saved: bool, saved_count: int}
     */
    public function save(User $user, Property $property): array
    {
        $user->savedProperties()->syncWithoutDetaching([$property->id]);

        return [
            'is_saved' => true,
            'saved_count' => $user->savedProperties()->count(),
        ];
    }

    /**
     * @return array{is_saved: bool, saved_count: int}
     */
    public function unsave(User $user, Property $property): array
    {
        $user->savedProperties()->detach($property->id);

        return [
            'is_saved' => false,
            'saved_count' => $user->savedProperties()->count(),
        ];
    }

    /**
     * @return array{is_saved: bool, saved_count: int}
     */
    public function toggle(User $user, Property $property): array
    {
        return DB::transaction(function () use ($user, $property): array {
            $exists = $user->savedProperties()
                ->where('properties.id', $property->id)
                ->exists();

            if ($exists) {
                $user->savedProperties()->detach($property->id);
                $isSaved = false;
            } else {
                $user->savedProperties()->syncWithoutDetaching([$property->id]);
                $isSaved = true;
            }

            return [
                'is_saved' => $isSaved,
                'saved_count' => $user->savedProperties()->count(),
            ];
        });
    }
}
