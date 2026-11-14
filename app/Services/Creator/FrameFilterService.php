<?php

namespace App\Services\Creator;

use App\Models\Frame;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class FrameFilterService
{
    /**
     * Normalisasi parameter filter dari request.
     *
     * @return array{search: string, ratio: string, type: string, creator: string, creator_field: string}
     */
    public function filtersFromRequest(Request $request): array
    {
        $creator = $this->normalizeUserId($request->query('creator') ?? $request->query('creator_id'));
        $creatorField = (string) (
            $request->query('creator_field')
            ?? $request->query('creator_role')
            ?? $request->query('creator_type')
            ?? 'any'
        );

        $createdBy = $this->normalizeUserId($request->query('created_by'));
        $updatedBy = $this->normalizeUserId($request->query('updated_by'));

        if ($createdBy !== '') {
            $creator = $createdBy;
            $creatorField = 'created';
        } elseif ($updatedBy !== '') {
            $creator = $updatedBy;
            $creatorField = 'updated';
        }

        if (! in_array($creatorField, ['any', 'created', 'updated'], true)) {
            $creatorField = 'any';
        }

        return [
            'search' => trim((string) $request->query('search', '')),
            'ratio' => (string) $request->query('ratio', ''),
            'type' => (string) $request->query('type', ''),
            'creator' => $creator,
            'creator_field' => $creatorField,
        ];
    }

    /**
     * Terapkan pencarian dan seluruh filter ke query frame.
     *
     * @param  array{search: string, ratio: string, type: string, creator: string, creator_field: string}  $filters
     */
    public function apply(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] !== '', fn (Builder $q) => $q->search($filters['search']))
            ->when($filters['ratio'] !== '', fn (Builder $q) => $q->where('aspect_ratio', $filters['ratio']))
            ->when($filters['type'] === 'free', fn (Builder $q) => $q->free())
            ->when($filters['type'] === 'premium', fn (Builder $q) => $q->where('price_points', '>', 0))
            ->when(
                $filters['creator'] !== '',
                fn (Builder $q) => $q->filterByCreator($filters['creator'], $filters['creator_field'])
            );
    }

    /**
     * Ambil daftar creator unik dari frame yang dapat diakses pengguna.
     *
     * @return Collection<int, User>
     */
    public function creatorOptions(Builder $query): Collection
    {
        $creatorIds = (clone $query)->whereNotNull('creator_id')->distinct()->pluck('creator_id');
        $updaterIds = Schema::hasColumn('frames', 'updated_by')
            ? (clone $query)->whereNotNull('updated_by')->distinct()->pluck('updated_by')
            : collect();

        $userIds = $creatorIds
            ->merge($updaterIds)
            ->filter()
            ->unique()
            ->values();

        if ($userIds->isEmpty()) {
            return collect();
        }

        return User::query()
            ->whereIn('id', $userIds)
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);
    }

    /**
     * Cek apakah ada filter aktif yang perlu ditampilkan tombol reset-nya.
     *
     * @param  array{search: string, ratio: string, type: string, creator: string, creator_field: string}  $filters
     */
    public function hasActiveFilters(array $filters): bool
    {
        return $filters['search'] !== ''
            || $filters['ratio'] !== ''
            || $filters['type'] !== ''
            || $filters['creator'] !== '';
    }

    /**
     * Pastikan nilai ID pengguna yang datang dari request valid dan positif.
     */
    private function normalizeUserId(mixed $value): string
    {
        $value = trim((string) $value);

        return ctype_digit($value) && (int) $value > 0 ? $value : '';
    }
}
