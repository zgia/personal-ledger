<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    CalendarDays,
    Download,
    Filter,
    Plus,
    ReceiptText,
    RotateCcw,
    Search,
    SlidersHorizontal,
    Trash2,
    X,
} from '@lucide/vue';
import CurrencySelect from '@/components/CurrencySelect.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Dialog from '@/components/ui/Dialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import { formatDate, formatMoney, isoWeekday } from '@/lib/utils';
import type {
    Category,
    PageProps,
    TransactionFilters,
    TransactionItem,
    TransactionPagination,
    TransactionSummary,
} from '@/types';

const props = defineProps<
    PageProps & {
        transactions: TransactionPagination;
        filters: TransactionFilters;
        categories: Category[];
        dailyTotals: Record<string, TransactionSummary>;
        summary: TransactionSummary;
        currencies: string[];
        canWrite: boolean;
    }
>();

function formatTotals(summary: TransactionSummary) {
    return Object.entries(summary.totals)
        .map(([code, total]) => formatMoney(total, props.currencySymbols[code]))
        .join(' · ');
}

const from = ref(props.filters.from ?? '');
const to = ref(props.filters.to ?? '');
const categoryId = ref(props.filters.category_id ?? '');
const search = ref(props.filters.search ?? '');
const sort = ref(props.filters.sort ?? 'date_desc');
const mobileFiltersOpen = ref(false);
const deleteTarget = ref<TransactionItem | null>(null);
const deleting = ref(false);

const groupedTransactions = computed(() => {
    const groups: { date: string; items: TransactionItem[] }[] = [];

    for (const transaction of props.transactions.data) {
        const last = groups[groups.length - 1];
        if (last && last.date === transaction.occurred_on) {
            last.items.push(transaction);
        } else {
            groups.push({ date: transaction.occurred_on, items: [transaction] });
        }
    }

    return groups;
});

const activeFilterCount = computed(() => {
    return [
        props.filters.currency,
        props.filters.from,
        props.filters.to,
        props.filters.category_id,
        props.filters.search,
    ].filter((value) => value !== undefined && value !== '').length;
});

const hasActiveFilters = computed(
    () => activeFilterCount.value > 0 || props.filters.sort !== 'date_desc',
);

function buildQuery(currency = props.filters.currency): Record<string, string> {
    const params: Record<string, string> = {};
    if (currency) params.currency = currency;
    if (from.value) params.from = from.value;
    if (to.value) params.to = to.value;
    if (categoryId.value) params.category_id = categoryId.value;
    if (search.value.trim()) params.search = search.value.trim();
    if (sort.value !== 'date_desc') params.sort = sort.value;
    return params;
}

function applyFilters() {
    router.get('/transactions', buildQuery(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
    mobileFiltersOpen.value = false;
}

function resetFilters() {
    from.value = '';
    to.value = '';
    categoryId.value = '';
    search.value = '';
    sort.value = 'date_desc';
    router.get('/transactions', {}, { preserveState: true, preserveScroll: true, replace: true });
    mobileFiltersOpen.value = false;
}

function toggleSort() {
    if (!sort.value.startsWith('amount')) {
        sort.value = 'amount_desc';
    } else if (sort.value === 'amount_desc') {
        sort.value = 'amount_asc';
    } else {
        sort.value = 'date_desc';
    }

    applyFilters();
}

function exportUrl() {
    const params = new URLSearchParams(buildQuery());
    const query = params.toString();
    return `/transactions/export${query ? `?${query}` : ''}`;
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/transactions/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

function pageLinkLabel(label: string): string {
    if (label.includes('Previous') || label.includes('&laquo;')) return '上一页';
    if (label.includes('Next') || label.includes('&raquo;')) return '下一页';
    return label;
}
</script>

<template>
    <Head title="账单" />
    <AppLayout>
        <div class="space-y-5 sm:space-y-6">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1
                        class="flex items-center gap-2 text-[28px] font-semibold tracking-[-0.04em] text-[#30352F] sm:text-[32px] dark:text-[#F2F1EB]"
                    >
                        <ReceiptText />
                        账单记录
                    </h1>
                    <p class="mt-1.5 text-sm text-muted dark:text-[#898A83]"
                        >回看每一次花费，找到消费的节奏。</p
                    >
                </div>
                <div class="flex items-center gap-2">
                    <a :href="exportUrl()" class="inline-flex">
                        <Button variant="outline" size="lg">
                            <Download class="size-4" />
                            <span class="hidden sm:inline">导出 CSV</span>
                            <span class="sm:hidden">导出</span>
                        </Button>
                    </a>
                    <Link v-if="canWrite" href="/transactions/create">
                        <Button size="lg">
                            <Plus class="size-4" />
                            记一笔
                        </Button>
                    </Link>
                </div>
            </header>

            <CurrencySelect
                v-if="currencies.length > 1 || filters.currency"
                :model-value="filters.currency ?? ''"
                :currencies="currencies"
                allow-all
                @update:model-value="
                    router.get('/transactions', buildQuery($event), { preserveScroll: true })
                "
            />

            <Card padding="sm" class="sm:p-4">
                <div class="hidden items-end gap-3 xl:flex">
                    <div class="w-[138px] space-y-1.5">
                        <label class="text-[11px] font-medium text-muted dark:text-[#90928A]"
                            >开始日期</label
                        >
                        <Input v-model="from" type="date" class="h-9 text-xs" />
                    </div>
                    <div class="w-[138px] space-y-1.5">
                        <label class="text-[11px] font-medium text-muted dark:text-[#90928A]"
                            >结束日期</label
                        >
                        <Input v-model="to" type="date" class="h-9 text-xs" />
                    </div>
                    <div class="w-[145px] space-y-1.5">
                        <label class="text-[11px] font-medium text-muted dark:text-[#90928A]"
                            >类目</label
                        >
                        <select
                            v-model="categoryId"
                            class="h-9 w-full rounded-xl border border-control-line bg-white px-3 text-xs text-[#555A53] outline-none focus:border-[#718B75] focus:ring-2 focus:ring-[#718B75]/15 dark:border-[#3C423C] dark:bg-[#272B27] dark:text-[#DADAD3]"
                        >
                            <option value="">全部类目</option>
                            <option
                                v-for="category in categories"
                                :key="category.id"
                                :value="String(category.id)"
                            >
                                {{ category.name }}{{ category.is_active ? '' : '（已停用）' }}
                            </option>
                        </select>
                    </div>
                    <div class="min-w-[180px] flex-1 space-y-1.5">
                        <label class="text-[11px] font-medium text-muted dark:text-[#90928A]"
                            >搜索项目或备注</label
                        >
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute left-3 top-1/2 size-3.5 -translate-y-1/2 text-[#A0A29A]"
                            />
                            <Input
                                v-model="search"
                                placeholder="搜索关键词"
                                class="h-9 pl-9 text-xs"
                                @keydown.enter="applyFilters"
                            />
                        </div>
                    </div>
                    <div class="w-[140px] space-y-1.5">
                        <label class="text-[11px] font-medium text-muted dark:text-[#90928A]"
                            >排序</label
                        >
                        <select
                            v-model="sort"
                            class="h-9 w-full rounded-xl border border-control-line bg-white px-3 text-xs text-[#555A53] outline-none focus:border-[#718B75] dark:border-[#3C423C] dark:bg-[#272B27] dark:text-[#DADAD3]"
                        >
                            <option value="date_desc">日期：最新</option>
                            <option value="date_asc">日期：最早</option>
                            <option value="amount_desc">金额：从高到低</option>
                            <option value="amount_asc">金额：从低到高</option>
                        </select>
                    </div>
                    <Button size="sm" class="h-9 px-4" @click="applyFilters">筛选</Button>
                    <Button
                        v-if="hasActiveFilters"
                        variant="ghost"
                        size="sm"
                        class="h-9 px-3"
                        @click="resetFilters"
                    >
                        <RotateCcw class="size-3.5" />
                        重置
                    </Button>
                </div>

                <div class="space-y-3 xl:hidden">
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <Search
                                class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#A0A29A]"
                            />
                            <Input
                                v-model="search"
                                placeholder="搜索项目或备注"
                                class="pl-9"
                                @keydown.enter="applyFilters"
                            />
                        </div>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="展开筛选"
                            @click="mobileFiltersOpen = !mobileFiltersOpen"
                        >
                            <SlidersHorizontal class="size-4" />
                        </Button>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="切换金额排序"
                            @click="toggleSort"
                        >
                            <ArrowUp v-if="sort === 'amount_asc'" class="size-4" />
                            <ArrowDown v-else-if="sort === 'amount_desc'" class="size-4" />
                            <ArrowUpDown v-else class="size-4" />
                        </Button>
                    </div>
                    <Transition
                        enter-active-class="transition-all duration-200"
                        enter-from-class="max-h-0 opacity-0"
                        enter-to-class="max-h-[420px] opacity-100"
                        leave-active-class="transition-all duration-150"
                        leave-from-class="max-h-[420px] opacity-100"
                        leave-to-class="max-h-0 opacity-0"
                    >
                        <div v-if="mobileFiltersOpen" class="overflow-hidden">
                            <div
                                class="grid grid-cols-2 gap-3 rounded-xl bg-[#F8F7F3] p-3 dark:bg-[#30352F]"
                            >
                                <div class="space-y-1.5">
                                    <label class="text-[11px] text-muted dark:text-[#90928A]"
                                        >开始日期</label
                                    >
                                    <Input
                                        v-model="from"
                                        type="date"
                                        class="h-9 bg-white text-xs dark:bg-[#272B27]"
                                    />
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-[11px] text-muted dark:text-[#90928A]"
                                        >结束日期</label
                                    >
                                    <Input
                                        v-model="to"
                                        type="date"
                                        class="h-9 bg-white text-xs dark:bg-[#272B27]"
                                    />
                                </div>
                                <div class="col-span-2 space-y-1.5">
                                    <label class="text-[11px] text-muted dark:text-[#90928A]"
                                        >类目</label
                                    >
                                    <select
                                        v-model="categoryId"
                                        class="h-9 w-full rounded-xl border border-control-line bg-white px-3 text-xs dark:border-[#3C423C] dark:bg-[#272B27]"
                                    >
                                        <option value="">全部类目</option>
                                        <option
                                            v-for="category in categories"
                                            :key="category.id"
                                            :value="String(category.id)"
                                            >{{ category.name }}</option
                                        >
                                    </select>
                                </div>
                                <div class="col-span-2 space-y-1.5">
                                    <label class="text-[11px] text-muted dark:text-[#90928A]"
                                        >排序</label
                                    >
                                    <select
                                        v-model="sort"
                                        class="h-9 w-full rounded-xl border border-control-line bg-white px-3 text-xs dark:border-[#3C423C] dark:bg-[#272B27]"
                                    >
                                        <option value="date_desc">日期：最新</option>
                                        <option value="date_asc">日期：最早</option>
                                        <option value="amount_desc">金额：从高到低</option>
                                        <option value="amount_asc">金额：从低到高</option>
                                    </select>
                                </div>
                                <div class="col-span-2 flex gap-2">
                                    <Button class="flex-1" @click="applyFilters">
                                        <Filter class="size-3.5" />
                                        应用筛选
                                    </Button>
                                    <Button
                                        v-if="hasActiveFilters"
                                        variant="outline"
                                        @click="resetFilters"
                                    >
                                        <RotateCcw class="size-3.5" />
                                        重置
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </Transition>
                </div>
            </Card>

            <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                <p class="text-xs text-muted dark:text-[#8F9189]">
                    共
                    <span class="font-semibold text-[#50554E] dark:text-[#D9D9D1]">{{
                        summary.count
                    }}</span>
                    笔消费<span v-if="summary.count">，合计</span>
                    <span class="font-semibold text-[#50554E] tabular-nums dark:text-[#D9D9D1]">{{
                        formatTotals(summary)
                    }}</span>
                </p>
                <div v-if="hasActiveFilters" class="flex flex-wrap items-center gap-1.5">
                    <span
                        v-if="filters.from || filters.to"
                        class="inline-flex items-center gap-1 rounded-full bg-[#F1EFE9] px-2 py-1 text-[10px] text-[#777970] dark:bg-[#30352F] dark:text-[#B7B9B1]"
                    >
                        <CalendarDays class="size-3" />
                        {{ filters.from || '最早' }} - {{ filters.to || '最新' }}
                    </span>
                    <button
                        v-for="category in categories.filter(
                            (item) => String(item.id) === filters.category_id,
                        )"
                        :key="category.id"
                        type="button"
                        class="inline-flex items-center gap-1 rounded-full bg-[#E9EFE8] px-2 py-1 text-[10px] text-[#5E7963] dark:bg-[#344238] dark:text-[#AFC8B3]"
                        @click="
                            categoryId = '';
                            applyFilters();
                        "
                    >
                        {{ category.name }}
                        <X class="size-3" />
                    </button>
                    <span
                        v-if="filters.search"
                        class="rounded-full bg-[#F5E9DA] px-2 py-1 text-[10px] text-[#A2713D] dark:bg-[#473C2E] dark:text-[#DFB27E]"
                    >
                        “{{ filters.search }}”
                    </span>
                </div>
            </div>

            <EmptyState
                v-if="transactions.data.length === 0"
                :icon="ReceiptText"
                :title="hasActiveFilters ? '没有找到符合条件的记录' : '还没有消费记录'"
                :description="
                    hasActiveFilters
                        ? '试试调整筛选条件，或者清空筛选重新查看全部账单。'
                        : canWrite
                          ? '记下第一笔消费后，它会出现在这里。'
                          : '暂时没有消费记录。'
                "
            >
                <template #action>
                    <Button v-if="hasActiveFilters" variant="outline" @click="resetFilters">
                        <RotateCcw class="size-4" />
                        清空筛选
                    </Button>
                    <Link v-if="canWrite" href="/transactions/create">
                        <Button>
                            <Plus class="size-4" />
                            记一笔
                        </Button>
                    </Link>
                </template>
            </EmptyState>

            <template v-else>
                <div class="space-y-4">
                    <section
                        v-for="group in groupedTransactions"
                        :key="group.date"
                        class="overflow-hidden rounded-2xl border border-[#EAE8E1] bg-white dark:border-[#3C423C] dark:bg-[#272B27]"
                    >
                        <div
                            class="flex items-center justify-between gap-3 border-b border-[#F0EEE8] bg-[#FCFBF8] px-4 py-3 sm:px-5 dark:border-[#353A35] dark:bg-[#2B302B]"
                        >
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="flex size-7 items-center justify-center rounded-lg bg-[#EDF1EB] text-[#69826D] dark:bg-[#344238] dark:text-[#AFC7B3]"
                                >
                                    <CalendarDays class="size-3.5" />
                                </span>
                                <div>
                                    <p
                                        class="text-sm font-medium text-[#434840] dark:text-[#DEDED7]"
                                        >{{ formatDate(group.date) }}</p
                                    >
                                    <p class="text-[10px] text-muted dark:text-[#989A92]">{{
                                        isoWeekday(group.date)
                                    }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p
                                    class="text-sm font-semibold tabular-nums text-[#424740] dark:text-[#E0E0D9]"
                                >
                                    {{ formatTotals(dailyTotals[group.date]) }}
                                </p>
                                <p class="text-[10px] text-muted dark:text-[#989A92]"
                                    >{{
                                        dailyTotals[group.date]?.count ?? group.items.length
                                    }}
                                    笔</p
                                >
                            </div>
                        </div>

                        <div
                            class="hidden divide-y divide-[#F2F0EB] md:block dark:divide-[#343934]"
                        >
                            <div
                                :class="
                                    canWrite
                                        ? 'grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1.1fr)_104px_76px]'
                                        : 'grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1.1fr)_104px]'
                                "
                                class="grid items-center gap-3 px-5 py-2 text-[10px] font-medium uppercase tracking-[0.1em] text-muted dark:text-[#A0A29A]"
                            >
                                <span>项目</span>
                                <span>类目</span>
                                <span>备注</span>
                                <span class="text-right">金额</span>
                                <span v-if="canWrite" class="text-right">操作</span>
                            </div>
                            <div
                                v-for="transaction in group.items"
                                :key="transaction.id"
                                :class="
                                    canWrite
                                        ? 'grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1.1fr)_104px_76px]'
                                        : 'grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1.1fr)_104px]'
                                "
                                class="group grid items-center gap-3 px-5 py-3 transition hover:bg-[#FCFBF8] dark:hover:bg-[#2B302B]"
                            >
                                <Link
                                    :href="`/transactions/${transaction.id}`"
                                    class="flex min-w-0 items-center gap-3"
                                >
                                    <CategoryIcon
                                        :icon="transaction.category.icon"
                                        :color="transaction.category.color"
                                        size="sm"
                                    />
                                    <span
                                        class="truncate text-sm font-medium text-[#414640] dark:text-[#DEDED7]"
                                        >{{ transaction.project }}</span
                                    >
                                </Link>
                                <span class="truncate text-sm text-[#74776F] dark:text-[#B8BAB2]">{{
                                    transaction.category.name
                                }}</span>
                                <span class="truncate text-sm text-muted dark:text-[#92948C]">{{
                                    transaction.remark || '—'
                                }}</span>
                                <span
                                    class="text-right text-sm font-semibold tabular-nums text-[#3F443E] dark:text-[#E2E1DA]"
                                    >{{
                                        formatMoney(
                                            transaction.amount,
                                            currencySymbols[transaction.currency],
                                        )
                                    }}</span
                                >
                                <div
                                    v-if="canWrite"
                                    class="flex justify-end gap-0.5 opacity-70 transition group-hover:opacity-100"
                                >
                                    <Link
                                        :href="`/transactions/${transaction.id}/edit`"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-[#8B8D85] hover:bg-[#F0EEE8] hover:text-[#516B56] dark:hover:bg-[#353B35]"
                                        title="编辑"
                                    >
                                        <svg
                                            class="size-3.5"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                        >
                                            <path d="M12 20h9" stroke-linecap="round" />
                                            <path
                                                d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-[#A1A39B] hover:bg-[#FBECEA] hover:text-[#CB7770] dark:hover:bg-[#3D2B29]"
                                        title="删除"
                                        @click="deleteTarget = transaction"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="divide-y divide-[#F2F0EB] md:hidden dark:divide-[#343934]">
                            <Link
                                v-for="transaction in group.items"
                                :key="transaction.id"
                                :href="`/transactions/${transaction.id}`"
                                class="flex items-center gap-3 px-4 py-3.5 transition active:bg-[#F7F6F1] dark:active:bg-[#2B302B]"
                            >
                                <CategoryIcon
                                    :icon="transaction.category.icon"
                                    :color="transaction.category.color"
                                    size="sm"
                                />
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-sm font-medium text-[#414640] dark:text-[#DEDED7]"
                                        >{{ transaction.project }}</p
                                    >
                                    <p
                                        class="mt-0.5 truncate text-[11px] text-muted dark:text-[#92948C]"
                                        >{{ transaction.category.name
                                        }}{{
                                            transaction.remark ? ` · ${transaction.remark}` : ''
                                        }}</p
                                    >
                                </div>
                                <span
                                    class="whitespace-nowrap text-sm font-semibold tabular-nums text-[#3F443E] dark:text-[#E2E1DA]"
                                    >{{
                                        formatMoney(
                                            transaction.amount,
                                            currencySymbols[transaction.currency],
                                        )
                                    }}</span
                                >
                            </Link>
                        </div>
                    </section>
                </div>

                <div
                    v-if="transactions.last_page > 1"
                    class="flex flex-col items-center gap-2 py-2 sm:flex-row sm:justify-between"
                >
                    <p class="text-xs text-muted dark:text-[#91938B]">
                        第 {{ transactions.current_page }} / {{ transactions.last_page }} 页 · 共
                        {{ transactions.total }} 条
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-1">
                        <template v-for="link in transactions.links" :key="link.label">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2.5 text-xs transition"
                                :class="
                                    link.active
                                        ? 'bg-sage-strong font-medium text-white dark:bg-[#718B75]'
                                        : 'text-muted hover:bg-[#EEECE6] dark:text-[#B4B6AE] dark:hover:bg-[#30352F]'
                                "
                                :aria-current="link.active ? 'page' : undefined"
                            >
                                {{ pageLinkLabel(link.label) }}
                            </Link>
                            <span
                                v-else
                                class="inline-flex h-8 items-center px-1.5 text-xs text-[#A8AAA2]"
                                >…</span
                            >
                        </template>
                    </div>
                </div>
            </template>
        </div>

        <Dialog
            :open="Boolean(deleteTarget)"
            title="删除这笔消费？"
            :description="
                deleteTarget
                    ? `「${deleteTarget.project}」${formatMoney(deleteTarget.amount, currencySymbols[deleteTarget.currency])} 将被删除，之后不会再出现在账单和统计中。`
                    : ''
            "
            @update:open="deleteTarget = $event ? deleteTarget : null"
        >
            <div class="flex justify-end gap-2">
                <Button variant="outline" @click="deleteTarget = null">取消</Button>
                <Button variant="danger" :disabled="deleting" @click="confirmDelete">
                    {{ deleting ? '正在删除…' : '确认删除' }}
                </Button>
            </div>
        </Dialog>
    </AppLayout>
</template>
