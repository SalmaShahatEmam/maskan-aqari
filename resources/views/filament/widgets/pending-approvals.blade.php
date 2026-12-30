@php
    $isAr = app()->getLocale() === 'ar';
@endphp

<x-filament-widgets::widget>
    <x-filament::section
        :heading="$isAr ? 'طلبات بانتظار المراجعة' : 'Pending Approval Queue'"
        :description="$isAr ? 'أحدث حسابات الشركات والوسطاء والملاك التي تحتاج موافقة الإدارة' : 'Latest companies, brokers, and owners waiting for admin approval'"
        icon="heroicon-o-clock"
    >
        @if ($items->isEmpty())
            <div class="flex flex-col items-center justify-center py-8 text-center">
                <span class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400">
                    <x-filament::icon icon="heroicon-o-check-badge" class="h-6 w-6" />
                </span>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">
                    {{ $isAr ? 'لا توجد طلبات معلقة حالياً' : 'No pending requests right now' }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $isAr ? 'تمت مراجعة جميع الحسابات المقدمة بنجاح.' : 'All submitted provider accounts have been reviewed.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th class="px-3 py-2.5 text-start text-xs font-semibold text-gray-500 dark:text-primary-300">
                                {{ $isAr ? 'النوع' : 'Type' }}
                            </th>
                            <th class="px-3 py-2.5 text-start text-xs font-semibold text-gray-500 dark:text-primary-300">
                                {{ $isAr ? 'الاسم' : 'Name' }}
                            </th>
                            <th class="hidden px-3 py-2.5 text-start text-xs font-semibold text-gray-500 dark:text-primary-300 sm:table-cell">
                                {{ $isAr ? 'الجوال' : 'Mobile' }}
                            </th>
                            <th class="hidden px-3 py-2.5 text-start text-xs font-semibold text-gray-500 dark:text-primary-300 md:table-cell">
                                {{ $isAr ? 'منذ' : 'Submitted' }}
                            </th>
                            <th class="px-3 py-2.5 text-end text-xs font-semibold text-gray-500 dark:text-primary-300">
                                {{ $isAr ? 'الإجراء' : 'Action' }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($items as $item)
                            <tr class="fi-ta-row hover:bg-gray-50 dark:hover:bg-white/5">
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="maskan-pill maskan-pill-{{ $item['type_color'] }}">
                                        {{ $item['type'] }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 font-semibold text-gray-900 dark:text-white">
                                    {{ $item['name'] }}
                                </td>
                                <td class="hidden px-3 py-3 sm:table-cell">
                                    <span class="maskan-ltr-val text-gray-600 dark:text-gray-300">
                                        {{ $item['mobile'] ?: '—' }}
                                    </span>
                                </td>
                                <td class="hidden px-3 py-3 text-xs text-gray-500 dark:text-gray-400 md:table-cell whitespace-nowrap">
                                    {{ $item['created_at'] }}
                                </td>
                                <td class="px-3 py-3 text-end whitespace-nowrap">
                                    <a
                                        href="{{ $item['url'] }}"
                                        class="maskan-link inline-flex items-center gap-1 text-xs font-semibold"
                                    >
                                        <span>{{ $isAr ? 'مراجعة' : 'Review' }}</span>
                                        <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="h-3.5 w-3.5 rtl:-scale-x-100" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
