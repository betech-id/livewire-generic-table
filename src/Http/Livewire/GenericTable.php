<?php

declare(strict_types=1);

namespace Cakmalik\LivewireGenericTable\Http\Livewire;

use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class GenericTable extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    protected $paginationName = 'tablePage';

    public string $model;

    public array $columns = [];

    /**
     * Filter dari parent. Reactive TANPA #[Url]: nilai dari URL tidak boleh menimpa
     * nilai parent, karena itu memicu CannotMutateReactivePropException dan filter basi.
     */
    #[Reactive]
    public array $queryParams = [];

    public array $baseConditions = [];

    /** Relasi tambahan untuk eager load, mis. untuk kolom accessor yang membaca relasi. */
    public array $with = [];

    /** Relasi yang dihitung lewat withCount, mis. ['heldEvents'] → kolom held_events_count. */
    public array $withCount = [];

    public bool $onlyTrashed = false;

    public bool $withTrashed = false;

    /** Pilihan per page di dropdown; nilai perPage dari URL dibatasi ke maksimum daftar ini. */
    public array $perPageOptions = [5, 10, 25, 50, 100];

    public ?string $defaultSortField = null;

    public string $defaultSortDirection = 'desc';

    public $customQueryCallback = null;

    #[Url]
    public string $search = '';

    #[Url]
    public ?string $sortField = null;

    #[Url]
    public string $sortDirection = 'asc';

    #[Url]
    public int $perPage = 10;

    public ?bool $filterPerPage = true;

    public ?string $permissionPrefix = null;

    /** Hash queryParams terakhir; dipakai reset halaman saat filter dari parent berubah (prop reactive tidak memicu updated hook). */
    public ?string $queryParamsHash = null;

    /** @var array<string, Model|null> Cache model hasil resolve per field (per request). */
    protected array $fieldModelCache = [];

    /** @var array<string, bool> Cache deteksi accessor per model@field (lintas instance). */
    protected static array $accessorCache = [];

    public function mount(
        ?string $model = null,
        array $columns = [],
        array $queryParams = [],
        array $baseConditions = [],
        bool $onlyTrashed = false,
        ?string $defaultSortField = null,
        string $defaultSortDirection = 'desc',
        $customQueryCallback = null
    ) {
        if ($this->permissionPrefix) {
            $this->authorize($this->permissionPrefix . '.view_all');
        }

        if ($model) {
            $this->model = $model;
        }

        $this->columns = $columns;
        // Jangan diubah/di-merge: prop reactive harus sama persis dengan nilai dari parent.
        $this->queryParams = $queryParams;
        $this->baseConditions = $baseConditions;
        $this->onlyTrashed = $onlyTrashed;
        $this->defaultSortField = $defaultSortField;
        $this->defaultSortDirection = $defaultSortDirection;
        $this->customQueryCallback = $customQueryCallback;

        if (! $this->sortField && $this->defaultSortField) {
            $this->sortField = $this->defaultSortField;
            $this->sortDirection = $this->defaultSortDirection;
        }
    }

    protected function applyBaseConditions(Builder $query): void
    {
        if (empty($this->baseConditions)) {
            return;
        }

        foreach ($this->baseConditions as $condition) {
            if (! is_array($condition) || count($condition) < 2) {
                continue;
            }

            $field = $condition[0];
            $operator = count($condition) === 3 ? $condition[1] : '=';
            $value = count($condition) === 3 ? $condition[2] : $condition[1];

            if (str_contains($field, '.')) {
                [$relation, $relField] = explode('.', $field, 2);

                if ($operator === 'not') {
                    $query->whereHas($relation)
                        ->whereDoesntHave($relation, function ($sub) use ($relField, $value) {
                            $sub->where($relField, '=', $value);
                        });

                    continue;
                }

                $query->whereHas($relation, function ($sub) use ($relField, $operator, $value) {
                    $sub->where($relField, $operator, $value);
                });

                continue;
            }

            $query->where($field, $operator, $value);
        }
    }

    protected function applyQueryParams(Builder $query): void
    {
        if (empty($this->queryParams)) {
            return;
        }

        foreach ($this->queryParams as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $scopeMethod = 'scope' . ucfirst($field);
            if (method_exists($this->model, $scopeMethod)) {
                $query->{$field}($value);

                continue;
            }

            if (str_ends_with($field, '_range') && is_array($value) && count($value) === 2) {
                $actualField = str_replace('_range', '', $field);
                [$startDate, $endDate] = $value;

                if ($startDate && $endDate) {
                    $start = Carbon::parse($startDate)->startOfDay();
                    $end = Carbon::parse($endDate)->endOfDay();

                    if (str_contains($actualField, '.')) {
                        $parts = explode('.', $actualField);
                        $column = array_pop($parts);
                        $relations = implode('.', $parts);

                        $query->whereHas($relations, function ($sub) use ($column, $start, $end) {
                            $sub->whereBetween($column, [$start, $end]);
                        });
                    } else {
                        $query->whereBetween($actualField, [$start, $end]);
                    }
                }

                continue;
            }

            if (is_array($value)) {
                if (str_contains($field, '.')) {
                    $parts = explode('.', $field);
                    $column = array_pop($parts);
                    $relations = implode('.', $parts);

                    $query->whereHas($relations, function ($sub) use ($column, $value) {
                        $sub->whereIn($column, $value);
                    });
                } else {
                    $query->whereIn($field, $value);
                }

                continue;
            }

            if (str_contains($field, '.')) {
                $parts = explode('.', $field);
                $column = array_pop($parts);
                $relations = implode('.', $parts);

                $query->whereHas($relations, function ($sub) use ($column, $value) {
                    $sub->where($column, $value);
                });

                continue;
            }

            $query->where($field, $value);
        }
    }

    protected function applySearch(Builder $query): void
    {
        if ($this->search === '' || empty($this->columns)) {
            return;
        }

        $search = $this->search;

        $query->where(function ($q) use ($search) {
            foreach ($this->columns as $col) {
                if (! empty($col['searchable'])) {
                    $fields = [[
                        'display_field' => $col['field'],
                        'search_field' => $col['search_field'] ?? $col['field'],
                    ]];

                    foreach (($col['sub_fields'] ?? []) as $sub) {
                        $fields[] = [
                            'display_field' => $sub['field'],
                            'search_field' => $sub['search_field'] ?? $sub['field'],
                        ];
                    }

                    foreach ($fields as $fieldConfig) {
                        $this->applySearchField(
                            $q,
                            $fieldConfig['display_field'],
                            $fieldConfig['search_field'],
                            $search
                        );
                    }
                }
            }
        });
    }

    protected function applySearchField(Builder $query, string $displayField, string $searchField, string $search): void
    {
        $targetField = $this->normalizeSearchField($displayField, $searchField);
        $targetModel = $this->resolveFieldModel($targetField);

        if ($this->isAccessorMethod($targetField)) {
            return;
        }

        if (str_contains($targetField, '.')) {
            $parts = explode('.', $targetField);
            $column = array_pop($parts);
            $relations = implode('.', $parts);

            $query->orWhereHas($relations, function ($sub) use ($targetModel, $column, $search) {
                if ($column === 'member_code' && $targetModel && method_exists($targetModel, 'scopeByMemberCode')) {
                    $sub->byMemberCode($search);

                    return;
                }

                $sub->where($column, 'like', "%{$search}%");
            });

            return;
        }

        if ($targetField === 'member_code') {
            $modelInstance = $this->resolveFieldModel($targetField);

            if ($modelInstance && method_exists($modelInstance, 'scopeByMemberCode')) {
                $query->orWhere(function ($sub) use ($search) {
                    $sub->byMemberCode($search);
                });

                return;
            }
        }

        $query->orWhere($targetField, 'like', "%{$search}%");
    }

    protected function normalizeSearchField(string $displayField, string $searchField): string
    {
        if ($searchField !== $displayField) {
            return $searchField;
        }

        if (str_ends_with($displayField, 'member_code_short')) {
            return preg_replace('/member_code_short$/', 'member_code', $displayField) ?? $displayField;
        }

        return $displayField;
    }

    protected function resolveFieldModel(string $field): ?Model
    {
        if (array_key_exists($field, $this->fieldModelCache)) {
            return $this->fieldModelCache[$field];
        }

        return $this->fieldModelCache[$field] = $this->resolveFieldModelUncached($field);
    }

    protected function resolveFieldModelUncached(string $field): ?Model
    {
        if (! class_exists($this->model)) {
            return null;
        }

        $modelInstance = new $this->model;

        if (! str_contains($field, '.')) {
            return $modelInstance;
        }

        $parts = explode('.', $field);
        array_pop($parts);

        foreach ($parts as $relation) {
            if (! method_exists($modelInstance, $relation)) {
                return null;
            }

            $related = $modelInstance->{$relation}()->getRelated();

            if (! $related instanceof Model) {
                return null;
            }

            $modelInstance = $related;
        }

        return $modelInstance;
    }

    protected function isAccessorMethod(string $field): bool
    {
        $cacheKey = $this->model.'@'.$field;

        if (array_key_exists($cacheKey, static::$accessorCache)) {
            return static::$accessorCache[$cacheKey];
        }

        $modelInstance = $this->resolveFieldModel($field);

        if (! $modelInstance instanceof Model) {
            return static::$accessorCache[$cacheKey] = false;
        }

        $attribute = str_contains($field, '.') ? (string) last(explode('.', $field)) : $field;

        return static::$accessorCache[$cacheKey] =
            method_exists($modelInstance, lcfirst(Str::studly($attribute)))
            || method_exists($modelInstance, 'get'.Str::studly($attribute).'Attribute');
    }

    /** Field yang boleh di-ORDER BY: kolom sortable / defaultSortField, bukan relasi/accessor. */
    protected function isSortable(?string $field): bool
    {
        if (! $field || str_contains($field, '.') || $this->isAccessorMethod($field)) {
            return false;
        }

        if ($field === $this->defaultSortField) {
            return true;
        }

        foreach ($this->columns as $col) {
            if (($col['field'] ?? null) === $field && ! empty($col['sortable'])) {
                return true;
            }
        }

        return false;
    }

    /** Validasi state dari URL (sortField/sortDirection/perPage) agar tidak memicu SQL error atau query berat. */
    protected function sanitizeState(): void
    {
        $this->sortDirection = strtolower($this->sortDirection) === 'desc' ? 'desc' : 'asc';

        if ($this->sortField && ! $this->isSortable($this->sortField) && ! $this->isAccessorMethod($this->sortField)) {
            $this->sortField = $this->defaultSortField;
        }

        if ($this->perPage < 1) {
            $this->perPage = 10;
        } elseif ($this->perPage > max($this->perPageOptions)) {
            $this->perPage = max($this->perPageOptions);
        }
    }

    /** Relasi yang sudah di-eager-load lewat $with (mis. 'user:id,name' meng-cover 'user'). */
    protected function isCoveredByWith(string $relation): bool
    {
        foreach ($this->with as $key => $value) {
            $name = is_string($key) ? $key : (string) $value;

            if (Str::before($name, ':') === $relation) {
                return true;
            }
        }

        return false;
    }

    public function updatedQueryParams(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    #[On('pageReset')]
    public function pageReset(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! $this->isSortable($field)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function render(): View
    {
        if (! isset($this->model) || ! class_exists($this->model)) {
            $message = isset($this->model)
                ? "Model class {$this->model} tidak ditemukan."
                : 'Property $model belum diset pada GenericTable.';
            throw new \Exception($message);
        }

        $this->sanitizeState();

        $queryParamsHash = md5(json_encode($this->queryParams));
        if ($this->queryParamsHash !== null && $this->queryParamsHash !== $queryParamsHash) {
            $this->resetPage();
        }
        $this->queryParamsHash = $queryParamsHash;

        $query = ($this->model)::query();

        if ($this->onlyTrashed) {
            $query->onlyTrashed();
        } elseif ($this->withTrashed) {
            $query->withTrashed();
        }

        $this->applyBaseConditions($query);
        $this->applyQueryParams($query);
        $this->applySearch($query);

        if ($this->customQueryCallback && is_callable($this->customQueryCallback)) {
            call_user_func($this->customQueryCallback, $query);
        }

        if ($this->withCount !== []) {
            $query->withCount($this->withCount);
        }

        $sortByAccessor = $this->sortField && $this->isAccessorMethod($this->sortField);

        if ($this->sortField && ! $sortByAccessor) {
            $query->orderBy($this->sortField, $this->sortDirection);
        }

        $relations = collect($this->columns)
            ->pluck('field')
            ->merge(
                collect($this->columns)
                    ->pluck('sub_fields')
                    ->filter()
                    ->flatten(1)
                    ->pluck('field')
            )
            ->filter(fn ($f) => is_string($f) && str_contains($f, '.'))
            ->map(fn ($f) => implode('.', array_slice(explode('.', $f), 0, -1)))
            // Relasi yang sudah ada di $with (dengan select kolom) jangan di-load ulang penuh.
            ->reject(fn ($relation) => $this->isCoveredByWith($relation))
            ->merge($this->with)
            ->unique()
            ->values()
            ->all();

        if (! empty($relations)) {
            $query->with($relations);
        }

        $rows = $query->paginate($this->perPage);

        if ($sortByAccessor) {
            $sortedItems = $rows->getCollection()->sortBy(
                fn ($item) => $item->{$this->sortField},
                SORT_REGULAR,
                $this->sortDirection === 'desc'
            );

            $rows->setCollection($sortedItems->values());
        }

        return view('livewire-generic-table::livewire.generic-table', [
            'rows' => $rows,
            'columns' => $this->columns,
            'model' => $this->model,
            // Dihitung sekali per render, bukan per baris × per action di view.
            'abilities' => [
                'editAction' => $this->canPerform('update'),
                'showAction' => $this->canPerform('view'),
                'deleteAction' => $this->canPerform('delete'),
            ],
        ]);
    }

    public function placeholder(): View
    {
        return view('livewire-generic-table::livewire.generic-table-placeholder', [
            'columns' => $this->columns,
        ]);
    }

    #[On('refreshTable')]
    public function refreshTable(): void
    {
        // Cukup memicu re-render.
    }

    public function canPerform(string $action): bool
    {
        if (! $this->permissionPrefix) {
            return true;
        }

        return auth()->user()?->can("{$this->permissionPrefix}.{$action}") ?? false;
    }
}
