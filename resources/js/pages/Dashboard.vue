<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    ChartNoAxesCombined,
    ReceiptText,
    Plus,
    TrendingUp,
} from '@lucide/vue';
import CurrencySelect from '@/components/CurrencySelect.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import DailyBarChart from '@/components/charts/DailyBarChart.vue';
import CategoryDonutChart from '@/components/charts/CategoryDonutChart.vue';
import { formatDate, formatMoney, isoWeekday } from '@/lib/utils';
import type { DashboardProps, CategoryBreakdown } from '@/types';

const props = defineProps<DashboardProps>();
const symbol = computed(() => props.currencySymbols[props.currency]);
const topCategory = computed(() => props.categoryBreakdown[0] ?? null);
function viewCategory(item: CategoryBreakdown | string) {
    const category =
        typeof item === 'string'
            ? props.categoryBreakdown.find((entry) => entry.name === item)
            : item;

    if (!category) return;

    router.get('/transactions', {
        currency: props.currency,
        from: props.period.start,
        to: props.period.end,
        category_id: String(category.category_id),
    });
}

function selectCategory(name: string) {
    viewCategory(name);
}
</script>

<template>
    <Head title="概览" />
    <AppLayout>
        <div class="space-y-6 sm:space-y-8">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1
                        class="flex items-center gap-2 text-[28px] font-semibold tracking-[-0.04em] text-[#30352F] max-[360px]:text-2xl sm:text-[32px] dark:text-[#F2F1EB]"
                    >
                        <CalendarDays />
                        消费概览 - {{ period.label }}
                    </h1>
                    <p class="mt-1.5 text-sm text-muted dark:text-[#898A83]"
                        >把日常摊开看看，心里会更有数。</p
                    >
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <CurrencySelect
                        v-if="currencies.length > 1"
                        :model-value="currency"
                        :currencies="currencies"
                        @update:model-value="router.get('/dashboard', { currency: $event })"
                    />
                    <Link v-if="canWrite" href="/transactions/create">
                        <Button size="lg">
                            <Plus class="size-4" />
                            记一笔
                        </Button>
                    </Link>
                </div>
            </header>

            <div v-if="!hasAnyTransactions">
                <EmptyState
                    :icon="ReceiptText"
                    title="从第一笔消费开始"
                    description="记下今天的一杯咖啡或一次超市采购，这里就会慢慢长出属于你的消费脉络。"
                >
                    <template #action>
                        <Link v-if="canWrite" href="/transactions/create">
                            <Button>
                                <Plus class="size-4" />
                                记下第一笔
                            </Button>
                        </Link>
                    </template>
                </EmptyState>
            </div>

            <template v-else>
                <section class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                    <Card class="relative overflow-hidden">
                        <div
                            class="absolute right-0 top-0 size-24 translate-x-8 -translate-y-8 rounded-full bg-[#E9EFE8]/70 dark:bg-[#344238]/60"
                        />
                        <div class="relative">
                            <p class="text-xs font-medium text-muted dark:text-[#8A8C84]"
                                >本月累计支出</p
                            >
                            <p
                                class="mt-3 text-2xl font-semibold tracking-[-0.04em] text-[#30352F] tabular-nums sm:text-[28px] dark:text-[#F2F1EB]"
                                >{{ formatMoney(summary.monthTotal, symbol) }}</p
                            >
                            <p
                                class="mt-2 flex items-center gap-1.5 text-xs text-muted dark:text-[#8A8C84]"
                            >
                                <TrendingUp class="size-3.5 text-[#718B75]" />
                                {{ period.label }} · 截至今天
                            </p>
                        </div>
                    </Card>

                    <Card>
                        <p class="text-xs font-medium text-muted dark:text-[#8A8C84]">今日支出</p>
                        <p
                            class="mt-3 text-2xl font-semibold tracking-[-0.04em] text-[#30352F] tabular-nums sm:text-[28px] dark:text-[#F2F1EB]"
                            >{{ formatMoney(summary.todayTotal, symbol) }}</p
                        >
                        <p class="mt-2 text-xs text-muted dark:text-[#8A8C84]"
                            >今天的每一笔都算数</p
                        >
                    </Card>

                    <Card>
                        <p class="text-xs font-medium text-muted dark:text-[#8A8C84]"
                            >本月日均支出</p
                        >
                        <p
                            class="mt-3 text-2xl font-semibold tracking-[-0.04em] text-[#30352F] tabular-nums sm:text-[28px] dark:text-[#F2F1EB]"
                            >{{ formatMoney(summary.dailyAverage, symbol) }}</p
                        >
                        <p class="mt-2 text-xs text-muted dark:text-[#8A8C84]"
                            >按本月已过 {{ summary.elapsedDays }} 天计算</p
                        >
                    </Card>

                    <Card>
                        <p class="text-xs font-medium text-muted dark:text-[#8A8C84]"
                            >本月记账笔数</p
                        >
                        <p
                            class="mt-3 text-2xl font-semibold tracking-[-0.04em] text-[#30352F] tabular-nums sm:text-[28px] dark:text-[#F2F1EB]"
                            >{{ summary.monthCount
                            }}<span class="ml-1 text-sm font-normal text-muted dark:text-[#8A8C84]"
                                >笔</span
                            ></p
                        >
                        <p class="mt-2 text-xs text-muted dark:text-[#8A8C84]"
                            >平均每笔
                            {{
                                summary.monthCount
                                    ? formatMoney(
                                          Math.round(summary.monthTotal / summary.monthCount),
                                          symbol,
                                      )
                                    : formatMoney(0, symbol)
                            }}</p
                        >
                    </Card>
                </section>

                <section class="grid gap-5 xl:grid-cols-[1.55fr_1fr]">
                    <Card>
                        <div class="mb-5 flex items-start justify-between gap-3">
                            <div>
                                <h2
                                    class="text-[15px] font-semibold text-[#383D37] dark:text-[#E7E6DF]"
                                    >消费趋势</h2
                                >
                                <p class="mt-1 text-xs text-muted dark:text-[#8F9189]"
                                    >{{ period.label }}每日消费</p
                                >
                            </div>
                            <span
                                class="rounded-full bg-[#F5F3ED] px-2.5 py-1 text-[10px] font-medium uppercase tracking-[0.12em] text-muted dark:text-[#8E9087] dark:bg-[#30352F]"
                                >{{ currency }}</span
                            >
                        </div>
                        <DailyBarChart :symbol="symbol" :data="dailyTrend" :height="250" />
                    </Card>

                    <Card>
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div>
                                <h2
                                    class="text-[15px] font-semibold text-[#383D37] dark:text-[#E7E6DF]"
                                    >分类占比</h2
                                >
                                <p class="mt-1 text-xs text-muted dark:text-[#8F9189]"
                                    >{{ period.label }}分类分布 · 点击查看明细</p
                                >
                            </div>
                            <Link
                                :href="`/transactions?currency=${currency}&from=${period.start}&to=${period.end}`"
                                class="text-xs text-[#758E79] hover:underline"
                                >查看全部</Link
                            >
                        </div>

                        <div
                            v-if="categoryBreakdown.length"
                            class="grid gap-1 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] xl:grid-cols-1"
                        >
                            <CategoryDonutChart
                                :symbol="symbol"
                                :data="categoryBreakdown"
                                :height="210"
                                @select="selectCategory"
                            />
                            <div
                                class="scrollbar-none max-h-[210px] space-y-1 overflow-y-auto pr-0.5"
                            >
                                <button
                                    v-for="item in categoryBreakdown"
                                    :key="item.category_id ?? item.name"
                                    type="button"
                                    class="flex w-full items-center gap-2.5 rounded-xl px-2 py-2 text-left transition hover:bg-[#F6F4EF] dark:hover:bg-[#30352F]"
                                    @click="viewCategory(item)"
                                >
                                    <span
                                        class="size-2.5 rounded-full"
                                        :style="{ backgroundColor: item.color }"
                                    />
                                    <span
                                        class="min-w-0 flex-1 truncate text-xs text-[#5E625B] dark:text-[#C5C6BF]"
                                        >{{ item.name }}</span
                                    >
                                    <span
                                        class="shrink-0 text-xs font-semibold tabular-nums text-[#3F443E] dark:text-[#E2E1DA]"
                                    >
                                        <span class="sr-only">合计</span>
                                        {{ formatMoney(item.total, symbol) }}
                                    </span>
                                    <span
                                        class="w-12 shrink-0 text-right text-xs font-medium tabular-nums text-[#4F544D] dark:text-[#DADAD3]"
                                        >{{ item.percentage }}%</span
                                    >
                                </button>
                            </div>
                        </div>

                        <EmptyState
                            v-else
                            :icon="ChartNoAxesCombined"
                            title="本月还没有分类数据"
                            description="开始记账后，这里会显示分类占比。"
                        />
                    </Card>
                </section>

                <section class="grid gap-5 xl:grid-cols-[1.55fr_1fr]">
                    <Card padding="none">
                        <div class="flex items-center justify-between px-5 py-5 sm:px-6">
                            <div>
                                <h2
                                    class="text-[15px] font-semibold text-[#383D37] dark:text-[#E7E6DF]"
                                    >最近消费</h2
                                >
                                <p class="mt-1 text-xs text-muted dark:text-[#8F9189]"
                                    >最近记录的几笔消费</p
                                >
                            </div>
                            <Link
                                :href="`/transactions?currency=${currency}`"
                                class="flex items-center gap-1 text-xs font-medium text-[#6B866F] hover:text-[#506B55]"
                            >
                                查看全部
                                <ArrowRight class="size-3.5" />
                            </Link>
                        </div>
                        <div
                            class="divide-y divide-[#F0EEE8] border-t border-[#F0EEE8] dark:divide-[#353A35] dark:border-[#353A35]"
                        >
                            <Link
                                v-for="transaction in recentTransactions"
                                :key="transaction.id"
                                :href="`/transactions/${transaction.id}`"
                                class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-[#FCFBF8] sm:px-6 dark:hover:bg-[#2B302B]"
                            >
                                <CategoryIcon
                                    :icon="transaction.category.icon"
                                    :color="transaction.category.color"
                                    size="sm"
                                />
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-sm font-medium text-[#3F443E] dark:text-[#DADAD3]"
                                        >{{ transaction.project }}</p
                                    >
                                    <p
                                        class="mt-0.5 truncate text-xs text-muted dark:text-[#93958D]"
                                        >{{ transaction.category.name }} ·
                                        {{ formatDate(transaction.occurred_on, 'short') }}</p
                                    >
                                </div>
                                <span
                                    class="whitespace-nowrap text-sm font-semibold tabular-nums text-[#3F443E] dark:text-[#E7E6DF]"
                                    >{{ formatMoney(transaction.amount, symbol) }}</span
                                >
                            </Link>
                        </div>
                    </Card>

                    <Card>
                        <h2 class="text-[15px] font-semibold text-[#383D37] dark:text-[#E7E6DF]"
                            >本月重点</h2
                        >
                        <p class="mt-1 text-xs text-muted dark:text-[#8F9189]"
                            >一些值得留意的小线索</p
                        >

                        <div
                            v-if="topCategory"
                            class="mt-5 rounded-2xl bg-[#F7F6F1] p-4 dark:bg-[#30352F]"
                        >
                            <div class="flex items-center gap-3">
                                <CategoryIcon :icon="topCategory.icon" :color="topCategory.color" />
                                <div class="min-w-0">
                                    <p class="text-xs text-muted dark:text-[#8F9189]"
                                        >支出最多的分类</p
                                    >
                                    <p
                                        class="mt-0.5 truncate text-sm font-semibold text-[#3C413B] dark:text-[#E2E1DA]"
                                        >{{ topCategory.name }}</p
                                    >
                                </div>
                            </div>
                            <div class="mt-4 flex items-end justify-between gap-3">
                                <span
                                    class="text-xl font-semibold tabular-nums text-[#30352F] dark:text-[#F2F1EB]"
                                    >{{ formatMoney(topCategory.total, symbol) }}</span
                                >
                                <span class="text-xs text-muted dark:text-[#8B8D85]"
                                    >{{ topCategory.percentage }}% ·
                                    {{ topCategory.count }} 笔</span
                                >
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div
                                class="rounded-2xl border border-[#EFEDE7] p-3.5 dark:border-[#353A35]"
                            >
                                <p class="text-[11px] text-muted dark:text-[#92948C]"
                                    >有消费的天数</p
                                >
                                <p
                                    class="mt-1.5 text-lg font-semibold tabular-nums text-[#3C413B] dark:text-[#E2E1DA]"
                                    >{{ dailyTrend.filter((item) => item.total > 0).length
                                    }}<span
                                        class="ml-0.5 text-xs font-normal text-muted dark:text-[#92948C]"
                                        >天</span
                                    ></p
                                >
                            </div>
                            <div
                                class="rounded-2xl border border-[#EFEDE7] p-3.5 dark:border-[#353A35]"
                            >
                                <p class="text-[11px] text-muted dark:text-[#92948C]">本周星期</p>
                                <p
                                    class="mt-1.5 text-lg font-semibold text-[#3C413B] dark:text-[#E2E1DA]"
                                    >{{ isoWeekday(new Date().toISOString().slice(0, 10)) }}</p
                                >
                            </div>
                        </div>
                    </Card>
                </section>
            </template>
        </div>
    </AppLayout>
</template>
