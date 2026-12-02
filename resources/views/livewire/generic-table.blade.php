@php
    // Badge kolom biasanya hanya berwarna terang (mis. "bg-green-100 text-green-800"). Tambahkan pasangan
    // mode gelap berdasarkan nama warna. Ditulis literal supaya class-nya ikut di-generate Tailwind.
    $badgeDarkMap = [
        'gray' => 'dark:bg-gray-800 dark:text-gray-300',
        'zinc' => 'dark:bg-zinc-800 dark:text-zinc-300',
        'slate' => 'dark:bg-slate-800 dark:text-slate-300',
        'green' => 'dark:bg-green-900/40 dark:text-green-300',
        'emerald' => 'dark:bg-emerald-900/40 dark:text-emerald-300',
        'red' => 'dark:bg-red-900/40 dark:text-red-300',
        'rose' => 'dark:bg-rose-900/40 dark:text-rose-300',
        'yellow' => 'dark:bg-yellow-900/40 dark:text-yellow-300',
        'amber' => 'dark:bg-amber-900/40 dark:text-amber-300',
        'orange' => 'dark:bg-orange-900/40 dark:text-orange-300',
        'blue' => 'dark:bg-blue-900/40 dark:text-blue-300',
        'sky' => 'dark:bg-sky-900/40 dark:text-sky-300',
        'indigo' => 'dark:bg-indigo-900/40 dark:text-indigo-300',
        'purple' => 'dark:bg-purple-900/40 dark:text-purple-300',
        'pink' => 'dark:bg-pink-900/40 dark:text-pink-300',
    ];
    $badgeDark = function (string $classes) use ($badgeDarkMap): string {
        if (str_contains($classes, 'dark:') || ! preg_match('/\bbg-([a-z]+)-\d+/', $classes, $m)) {
            return $classes;
        }

        return trim($classes.' '.($badgeDarkMap[$m[1]] ?? ''));
    };
@endphp
<div class="space-y-4">

    <!-- Search & Per Page -->
    <div class="flex items-center justify-between gap-2">
        @if ($filterPerPage)
            <flux:select wire:model.live="perPage" size="sm" class="max-w-1/3 sm:max-w-20">
                @foreach (collect($perPageOptions)->push($perPage)->unique()->sort() as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </flux:select>
        @else
            <div></div>
        @endif

        <flux:input wire:model.live.debounce.300ms="search" type="text" placeholder="Search..." size="sm"
            class="w-auto sm:max-w-xs">
            @if (!empty($search))
                <x-slot name="iconTrailing">
                    <flux:button size="sm" @click="$wire.set('search', '')" variant="subtle" icon="x-mark"
                        class="-mr-1" />
                </x-slot>
            @endif
        </flux:input>


    </div>

    <!-- Table -->
    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900 relative">

        <x-loading-table class="absolute" wire:loading />

        <table class="min-w-full relative">

            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/50 dark:border-gray-800 dark:bg-gray-800/20">
                    @foreach ($columns as $column)
                        @php
                            $isSortable = !empty($column['sortable']);
                            $isSorted = $isSortable && $sortField === ($column['field'] ?? '');
                            $headAlign = match ($column['align'] ?? 'left') {
                                'right' => 'justify-end text-right',
                                'center' => 'justify-center text-center',
                                default => 'justify-start text-left',
                            };
                        @endphp
                        <th scope="col"
                            class="px-4 py-3 text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider whitespace-nowrap {{ $isSortable ? 'cursor-pointer select-none hover:text-gray-900 dark:hover:text-white' : '' }}"
                            @if ($isSortable) wire:click.prevent="sortBy('{{ $column['field'] ?? '' }}')" @endif>
                            <div class="flex items-center gap-1 {{ $headAlign }}">
                                <span>{{ $column['label'] ?? ucfirst($column['field'] ?? '') }}</span>
                                @if ($isSorted)
                                    @if ($sortDirection === 'asc')
                                        <flux:icon.chevron-up variant="micro" class="text-primary" />
                                    @else
                                        <flux:icon.chevron-down variant="micro" class="text-primary" />
                                    @endif
                                @elseif ($isSortable)
                                    <flux:icon.chevron-up-down variant="micro" class="opacity-40" />
                                @endif
                            </div>
                        </th>
                    @endforeach
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($rows as $row)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                        @click="$dispatch('rowAction', {id:'{{ $row->id }}'})">
                        @foreach ($columns as $column)
                            @php
                                $field = $column['field'] ?? null;
                                $value = data_get($row, $field);
                                $alignClass = match ($column['align'] ?? 'left') {
                                    'right' => 'text-right',
                                    'center' => 'text-center',
                                    default => 'text-left',
                                };
                            @endphp
                            @php
                                $width = $column['width'] ?? '200px';
                                $cellClass = $column['cell_class'] ?? 'truncate';
                            @endphp

                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200 {{ $alignClass }} {{ $cellClass }}"
                                style="max-width: {{ $width }}">
                                {{-- 🔹 Actions --}}
                                @if (!empty($column['sub_fields']) || !empty($column['thumbnail_field']))
                                    <div class="flex items-start gap-3">
                                        @if (!empty($column['thumbnail_field']) && data_get($row, $column['thumbnail_field']))
                                            @php
                                                $thumbnail = data_get($row, $column['thumbnail_field']);
                                                $thumbnailUrl = Str::startsWith($thumbnail, ['http://', 'https://'])
                                                    ? $thumbnail
                                                    : asset($thumbnail);
                                            @endphp
                                            <a href="{{ $thumbnailUrl }}" data-fancybox>
                                                <img
                                                    src="{{ $thumbnailUrl }}"
                                                    alt=""
                                                    class="h-12 w-12 rounded object-cover shrink-0"
                                                    onerror="this.onerror=null; this.src='{{ asset('images/error-image.png') }}'; this.removeAttribute('onerror');"
                                                />
                                            </a>
                                        @endif

                                        <div class="flex flex-col space-y-1 min-w-0">
                                        {{-- Main field --}}
                                        @php
                                            $mainDisplay = data_get($row, $field);
                                            $mainFormat = $column['format'] ?? null;

                                            if (in_array($mainFormat, ['date', 'datetime'], true)) {
                                                $isValidDate = !empty($mainDisplay) && $mainDisplay !== '-' && strtotime($mainDisplay) !== false;
                                                $defaultFormat = $mainFormat === 'datetime' ? 'd/m/Y H:i' : 'd/m/Y';
                                                $mainDisplay = $isValidDate
                                                    ? \Carbon\Carbon::parse($mainDisplay)->format($column['format_date'] ?? $defaultFormat)
                                                    : '-';
                                            }
                                        @endphp
                                        <div>{{ $mainDisplay }}</div>

                                        {{-- Sub fields --}}
                                        @foreach (($column['sub_fields'] ?? []) as $subField)
                                            @php
                                                $subValue = data_get($row, $subField['field']);
                                                $subFormat = $subField['format'] ?? null;
                                                $subDisplay = $subValue;

                                                 if (in_array($subFormat, ['date', 'datetime'], true)) {
                                                    $isValidDate = !empty($subValue) && $subValue !== '-' && strtotime($subValue) !== false;
                                                    $defaultFormat = $subFormat === 'datetime' ? 'd/m/Y H:i' : 'd/m/Y';
                                                    $subDisplay = $isValidDate
                                                        ? \Carbon\Carbon::parse($subValue)->format($subField['format_date'] ?? $defaultFormat)
                                                        : '-';
                                                } elseif ($subFormat === 'member_code') {
                                                    $subDisplay = strlen((string)$subValue) === 16 ? substr((string)$subValue, -10) : $subValue;
                                                }
                                            @endphp
                                            <div class="{{ $subField['class'] ?? 'text-xs text-gray-500' }}">
                                                {{ ($subField['prefix'] ?? '') . $subDisplay }}
                                            </div>
                                        @endforeach
                                        </div>
                                    </div>
                                @elseif (!empty($column['actions']))
                                    <div class="keep-hues flex gap-2 items-center">
                                        @foreach ($column['actions'] as $action)
                                            @php
                                                $showAction = true;

                                                // Jika ada field 'condition_field' dan 'condition_value'
                                                if (isset($action['condition_field'], $action['condition_value'])) {
                                                    $showAction =
                                                        data_get($row, $action['condition_field']) ==
                                                        $action['condition_value'];
                                                }

                                                $event = $action['event'] ?? null;

                                                // ✔ Permission edit/show/delete (dihitung sekali per render)
                                                if ($showAction && $event && array_key_exists($event, $abilities)) {
                                                    $showAction = $abilities[$event];
                                                }
                                            @endphp

                                            @if (!$showAction)
                                                @continue
                                            @endif

                                            {{-- RENDER ACTION BUTTON --}}
                                            @if (($action['type'] ?? '') === 'text')
                                                <button
                                                    @click.stop="$dispatch('{{ $action['event'] ?? '' }}', { id: {{ $row->id }} })"
                                                    class="text-{{ $action['color'] ?? 'gray' }}-600 dark:text-{{ $action['color'] ?? 'gray' }}-400 text-sm hover:underline flex items-center gap-1">
                                                    @if (!empty($action['icon']))
                                                        <x-heroicon-o-{{ $action['icon'] }} class="w-4 h-4" />
                                                    @endif
                                                    {{ $action['label'] ?? '' }}
                                                </button>
                                            @elseif (($action['type'] ?? '') === 'flux')
                                                <button type="button"
                                                    @click.stop="$dispatch('{{ $action['event'] ?? '' }}', {id: '{{ $row->id }}'})"
                                                    style="--action-color: var(--color-{{ \App\Support\ActionColor::for($action['icon'] ?? null, $action['event'] ?? null) ?? $action['color'] ?? 'zinc' }}-500)"
                                                    @class(['action-soft', 'action-soft--icon' => empty($action['label'])])
                                                    aria-label="{{ $action['aria_label'] ?? $action['label'] ?? '' }}"
                                                    title="{{ $action['aria_label'] ?? $action['label'] ?? '' }}">
                                                    @if (!empty($action['icon']))
                                                        <flux:icon :icon="$action['icon']" variant="micro" />
                                                    @endif
                                                    {{ $action['label'] ?? '' }}
                                                </button>
                                            @endif
                                        @endforeach
                                    </div>

                                    {{-- 🔹 Format predefined --}}
                                @elseif (!empty($column['format']))
                                    @switch($column['format'])
                                        @case('image')
                                            @php
                                                $fileUrl = $value
                                                    ? (Str::startsWith($value, ['http://', 'https://'])
                                                        ? $value
                                                        : asset($value))
                                                    : $column['default'] ?? asset('images/no-images.jpg');

                                                // Deteksi ekstensi
                                                $ext = strtolower(pathinfo($fileUrl, PATHINFO_EXTENSION));

                                                $isVideo = in_array($ext, ['mp4', 'mov', 'webm']);
                                                $width = $column['width'] ?? 60;
                                                $height = $column['height'] ?? 60;
                                                $rounded = $column['rounded'] ?? false;
                                            @endphp

                                            @if ($isVideo)
                                                <a href="{{ $fileUrl }}" data-fancybox="videos">
                                                    <video width="{{ $width }}" height="{{ $height }}"
                                                        class="{{ $rounded ? 'rounded-full object-cover' : 'object-cover' }} cursor-pointer"
                                                        muted
                                                        onerror="this.outerHTML = `<img src='{{ asset('images/error-image.png') }}' width='{{ $width }}' height='{{ $height }}' class='{{ $rounded ? 'rounded-full object-cover' : 'object-cover' }} cursor-pointer'/>`">
                                                        <source src="{{ $fileUrl }}" type="video/mp4">
                                                    </video>
                                                </a>
                                            @else
                                                {{-- Image --}}
                                                <a href="{{ $fileUrl }}" data-fancybox>
                                                    <img src="{{ $fileUrl }}" width="{{ $width }}"
                                                        height="{{ $height }}"
                                                        class="{{ $rounded ? 'rounded-full object-cover' : 'object-cover' }} cursor-pointer"
                                                        onerror="this.onerror=null; this.src='{{ asset('images/error-image.png') }}'; this.removeAttribute('onerror');" />

                                                </a>
                                            @endif
                                        @break

                                        @case('avatar')
                                            <flux:avatar circle src="{{ $value }}" alt="Avatar" />
                                        @break

                                        @case('image')
                                            <img src="{{ $value }}" alt="Image"
                                                class="w-10 h-10 rounded-full object-cover" />
                                        @break

                                        @case('custom')
                                            @if (!empty($column['custom_method']) && method_exists($this, $column['custom_method']))
                                                {!! $this->{$column['custom_method']}($row, $value) !!}
                                            @endif
                                        @break

                                        @case('helper')
                                            @php
                                                $helperName = $column['helper_method'] ?? null;
                                            @endphp

                                            @if (!empty($helperName) && function_exists($helperName))
                                                {{ $helperName($value) }}
                                            @endif
                                        @break

                                        @case('badge')
                                            @php
                                                $badgeCfg = $column['badge'] ?? [];

                                                // Default styling
                                                $baseClass =
                                                    $badgeCfg['class'] ??
                                                    'px-2 py-1 rounded-full text-xs font-semibold';

                                                // Nilai default jika tidak ditemukan
                                                $defaultColor = $badgeCfg['default'] ?? 'gray';
                                                $defaultLabel =
                                                    $badgeCfg['default_label'] ??
                                                    strtoupper(
                                                        $value instanceof \BackedEnum ? $value->value : (string) $value,
                                                    );

                                                // Variabel awal
                                                $color = $defaultColor;
                                                $label = $defaultLabel;

                                                // 🧩 Kondisi 1: Jika $value adalah Enum
                                                if ($value instanceof \BackedEnum) {
                                                    $color = method_exists($value, 'color')
                                                        ? $value->color()
                                                        : $defaultColor;
                                                    $label = method_exists($value, 'label')
                                                        ? $value->label()
                                                        : $value->value;
                                                }
                                                // 🧩 Kondisi 2: Jika pakai konfigurasi array (bukan enum)
                                                else {
                                                    $colors = $badgeCfg['colors'] ?? [];
                                                    $labels = $badgeCfg['labels'] ?? [];

                                                    $colorClass = $colors[$value] ?? null;
                                                    $labelText = $labels[$value] ?? null;

                                                    // Jika ada di config array, override default
                                                    if ($colorClass) {
                                                        // Misal value dari config sudah bentuk "bg-green-100 text-green-800"
                                                        $color = $colorClass;
                                                        $label = $labelText ?? $label;
                                                    } else {
                                                        // Kalau tidak ada di config array, fallback ke default
                                                        $color = "bg-{$defaultColor}-100 text-{$defaultColor}-800";
                                                    }
                                                }

                                                // 🧩 Jika enum, color akan berupa nama warna (green/red/etc)
                                                //     maka ubah jadi tailwind class
                                                if (!str_starts_with($color, 'bg-')) {
                                                    $color = "bg-{$color}-100 text-{$color}-800";
                                                }
                                                $color = $badgeDark($color);
                                            @endphp

                                            <span class="{{ $baseClass }} {{ $color }}">
                                                {{ $label }}
                                            </span>
                                        @break

                                        @case('status_toggle')
                                            @php
                                                $badgeCfg = $column['badge'] ?? [];

                                                $baseClass =
                                                    $badgeCfg['class'] ??
                                                    'px-2 py-1 rounded-full text-xs font-semibold';

                                                $defaultColor = $badgeCfg['default'] ?? 'gray';
                                                $defaultLabel =
                                                    $badgeCfg['default_label'] ??
                                                    strtoupper(
                                                        $value instanceof \BackedEnum ? $value->value : (string) $value,
                                                    );

                                                $color = $defaultColor;
                                                $label = $defaultLabel;

                                                if ($value instanceof \BackedEnum) {
                                                    $color = method_exists($value, 'color')
                                                        ? $value->color()
                                                        : $defaultColor;
                                                    $label = method_exists($value, 'label')
                                                        ? $value->label()
                                                        : $value->value;
                                                } else {
                                                    $colors = $badgeCfg['colors'] ?? [];
                                                    $labels = $badgeCfg['labels'] ?? [];

                                                    $colorClass = $colors[$value] ?? null;
                                                    $labelText = $labels[$value] ?? null;

                                                    if ($colorClass) {
                                                        $color = $colorClass;
                                                        $label = $labelText ?? $label;
                                                    } else {
                                                        $color = "bg-{$defaultColor}-100 text-{$defaultColor}-800";
                                                    }
                                                }

                                                if (!str_starts_with($color, 'bg-')) {
                                                    $color = "bg-{$color}-100 text-{$color}-800";
                                                }
                                                $color = $badgeDark($color);

                                                $onValue = $column['toggle_on_value'] ?? 'open';
                                                $onEvent = $column['toggle_on_event'] ?? 'toggleOpen';
                                                $offEvent = $column['toggle_off_event'] ?? 'toggleClose';
                                                $isOn = $value === $onValue;
                                            @endphp

                                            <div class="flex items-center gap-2">
                                                <span class="{{ $baseClass }} {{ $color }}">
                                                    {{ $label }}
                                                </span>

                                                <flux:switch
                                                    :checked="$isOn"
                                                    x-data="{ on: {{ $isOn ? 'true' : 'false' }} }"
                                                    x-bind:data-checked="on ? 'true' : null"
                                                    x-on:click="on = !on; $dispatch(on ? '{{ $onEvent }}' : '{{ $offEvent }}', { id: '{{ $row->id }}' })"
                                                />
                                            </div>
                                        @break

                                        @case('boolean-label')
                                            <span
                                                class="px-2 py-1 text-xs rounded
                                                {{ $value ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                                {{ $value ? 'Active' : 'Inactive' }}
                                            </span>
                                        @break

                                        @case('uppercase')
                                            {{ strtoupper($value) }}
                                        @break

                                        @case('currency')
                                            Rp {{ number_format($value, 0, ',', '.') }}
                                        @break

                                        @case('number')
                                            {{ number_format($value) }}
                                        @break

                                        @case('date')
                                            @php
                                                $isValidDate =
                                                    !empty($value) && $value !== '-' && strtotime($value) !== false;
                                            @endphp

                                            {{ $isValidDate ? \Carbon\Carbon::parse($value)->format($column['format_date'] ?? 'd/m/Y') : '-' }}
                                        @break

                                        @case('datetime')
                                            @php
                                                $isValidDate =
                                                    !empty($value) && $value !== '-' && strtotime($value) !== false;
                                            @endphp

                                            {{ $isValidDate ? \Carbon\Carbon::parse($value)->format($column['format_date'] ?? 'd/m/Y H:i') : '-' }}
                                        @break

                                        @case('html')
                                            {!! $value !!}
                                        @break

                                        @default
                                            {{ $value }}
                                    @endswitch

                                    {{-- 🔹 Field relasi dot notation --}}
                                @elseif (!empty($field) && str_contains($field, '.'))
                                    {{ data_get($row, $field) }}

                                    {{-- 🔹 Field biasa --}}
                                    {{-- @else --}}
                                    {{--     {{ $value }} --}}
                                    {{-- @endif --}}
                                @else
                                    {{ $value === null ? '-' : (is_scalar($value) ? $value : json_encode($value)) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) }}"
                                class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-300">
                                <x-aplus.state-empty :is_animate="false" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="mt-3">
            {{ $rows->links() }}
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                Fancybox.bind('[data-fancybox]', {
                    Thumbs: false,
                    Toolbar: {
                        display: [{
                                id: 'counter',
                                position: 'center'
                            },
                            'zoom',
                            'close',
                        ],
                    },
                });
            });

            document.addEventListener('livewire:navigated', () => {
                Fancybox.bind('[data-fancybox]');
            });

            document.addEventListener('livewire:load', () => {
                Fancybox.bind('[data-fancybox]');
            });
        </script>
    </div>
