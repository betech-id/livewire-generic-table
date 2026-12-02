{{-- Skeleton saat komponen dimuat dengan `lazy`. Override di
     resources/views/vendor/livewire-generic-table/livewire/generic-table-placeholder.blade.php --}}
<div class="space-y-4">
    <div class="flex items-center justify-between gap-2">
        <div></div>
        <div class="h-9 w-full max-w-xs rounded-lg bg-gray-100 dark:bg-gray-800 animate-pulse"></div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-gray-100 dark:border-gray-800">
                    @foreach ($columns as $column)
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider whitespace-nowrap">
                            {{ $column['label'] ?? ucfirst($column['field'] ?? '') }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @for ($i = 0; $i < 5; $i++)
                    <tr class="border-b border-gray-50 dark:border-gray-800/50">
                        @foreach ($columns as $column)
                            <td class="px-4 py-3">
                                <div class="h-4 rounded bg-gray-100 dark:bg-gray-800 animate-pulse"></div>
                            </td>
                        @endforeach
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>
</div>
