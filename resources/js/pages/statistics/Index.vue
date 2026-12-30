<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ChartNoAxesCombined, ChevronRight, Clock3 } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Badge from '@/components/ui/Badge.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import DailyBarChart from '@/components/charts/DailyBarChart.vue';
import MonthlyBarChart from '@/components/charts/MonthlyBarChart.vue';
import CategoryDonutChart from '@/components/charts/CategoryDonutChart.vue';
import { formatMoney } from '@/lib/utils';
import type { PageProps } from '@/types';

interface StatsProps extends PageProps {
    range: { preset: string; from: string; to: string; label: string };
    summary: {
        total: number;
        count: number;
        averagePerDay: number;
        averagePerTransaction: number;
        days: number;
    };
    comparison: { current: number; previous: number };
    dailyTrend: { date: string; total: number; count: number }[];
    monthlyTrend: { month: string; total: number; count: number }[];
    categoryBreakdown: {
        category_id: number;
        name: string;
        icon: string;
        color: string;
        total: number;
        count: number;
        percentage: number;
    }[];
    projectBreakdown: { project: string; total: number; count: number }[];
    hasData: boolean;
    hasAnyTransactions: boolean;
    canWrite: boolean;
}

const props = defineProps<StatsProps>();

const preset = ref(props.range.preset);
const customFrom = ref(props.range.from);
const customTo = ref(props.range.to);
const selectedCategory = ref<string>('');
const projectSort = ref<'amount' | 'count'>('amount');
const projectSortDirection = ref<'desc' | 'asc'>('desc');

const presets = [
    { value: 'this_month', label: '本月' },
    { value: 'last_month', label: '上月' },
    { value: 'this_year', label: '今年' },
    { value: 'last_year', label: '去年' },
    { value: 'all', label: '全部时间' },
    { value: 'custom', label: '自定义' },
];

const comparisonDelta = computed(() => {
    if (props.comparison.previous === 0) return null;
    return (
        Math.round(
            ((props.comparison.current - props.comparison.previous) / props.comparison.previous) *
                1000,
        ) / 10
    );
});

const sortedProjects = computed(() => {
    return [...props.projectBreakdown].sort((a, b) => {
        const left = projectSort.value === 'amount' ? a.total : a.count;
        const right = projectSort.value === 'amount' ? b.total : b.count;
        return projectSortDirection.value === 'desc' ? right - left : left - right;
    });
});

const monthlyChartData = computed(() =>
    props.monthlyTrend.map((item) => ({
        month: item.month,
        total: item.total,
        count: item.count,
    })),
);

const maxDailyTotal = computed(() => Math.max(1, ...props.dailyTrend.map((item) => item.total)));

function applyPreset(value: string) {
    preset.value = value;
    selectedCategory.value = '';

    if (value === 'custom') return;

    router.get(
        '/statistics',
        { preset: value },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function applyCustomRange() {
    if (!customFrom.value || !customTo.value) return;
    router.get(
        '/statistics',
        {
            preset: 'custom',
            from: customFrom.value,
            to: customTo.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function toggleProjectSort(field: 'amount' | 'count') {
    if (projectSort.value === field) {
        projectSortDirection.value = projectSortDirection.value === 'desc' ? 'asc' : 'desc';
    } else {
        projectSort.value = field;
        projectSortDirection.value = 'desc';
    }
}

function viewTransactions(params: Record<string, string>) {
    const query = new URLSearchParams({
        from: props.range.from,
        to: props.range.to,
        ...params,
    });
    router.get(`/transactions?${query.toString()}`);
}

function viewCategory(categoryName: string) {
    const category = props.categoryBreakdown.find((item) => item.name === categoryName);
    if (!category) return;
    selectedCategory.value = category.name;
    viewTransactions({ category_id: String(category.category_id) });
}

watch(
    () => props.range,
    (range) => {
        preset.value = range.preset;
        customFrom.value = range.from;
        customTo.value = range.to;
        selectedCategory.value = '';
        if (range.preset === 'custom') {
            customFrom.value = range.from;
            customTo.value = range.to;
        }
    },
    { deep: true },
);
</script>

<template>
    <Head title="统计分析" />
    <AppLayout>
        <div class="space-y-6 sm:space-y-7">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1
                        class="flex items-center gap-2 text-[28px] font-semibold tracking-[-0.04em] text-[#30352F] sm:text-[32px] dark:text-[#F2F1EB]"
                    >
                        <ChartNoAxesCombined />
                        统计分析
                    </h1>
                    <p class="mt-1.5 text-sm text-muted dark:text-[#898A83]"
                        >从日、月、年、项目和类目，重新认识自己的消费。</p
                    >
                </div>
                <Badge variant="sage" class="w-fit px-3 py-1.5 text-xs">
                    <Clock3 class="size-3" />
                    {{ range.label }}
                </Badge>
            </header>

            <Card padding="sm" class="sm:p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="item in presets"
                        :key="item.value"
                        type="button"
                        class="rounded-lg px-3 py-2 text-xs font-medium transition"
                        :class="
                            preset === item.value
                                ? 'bg-[#E9EFE8] text-[#526D57] dark:bg-[#344238] dark:text-[#B7CFBB]'
                                : 'text-muted hover:bg-[#F2F0EA] hover:text-[#4F544D] dark:text-[#85877F] dark:hover:bg-[#30352F]'
                        "
                        @click="applyPreset(item.value)"
                    >
                        {{ item.label }}
                    </button>
                </div>
                <div
                    v-if="preset === 'custom'"
                    class="mt-3 grid gap-3 border-t border-[#EFEDE7] pt-3 sm:grid-cols-[1fr_1fr_auto] dark:border-[#353A35]"
                >
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-medium text-muted dark:text-[#90928A]"
                            >开始日期</label
                        >
                        <Input v-model="customFrom" type="date" class="h-9 text-xs" />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-medium text-muted dark:text-[#90928A]"
                            >结束日期</label
                        >
                        <Input v-model="customTo" type="date" class="h-9 text-xs" />
                    </div>
                    <Button size="sm" class="self-end sm:mb-0" @click="applyCustomRange"
                        >应用时间范围</Button
                    >
                </div>
            </Card>

            <div v-if="!hasAnyTransactions">
                <EmptyState
                    :icon="ChartNoAxesCombined"
                    title="还没有可以分析的数据"
                    description="先记下几笔消费，统计图表就会从你的真实记录里生长出来。"
                >
                    <template #action>
                        <a v-if="canWrite" href="/transactions/create"><Button>记一笔</Button></a>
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
                                >{{ range.label }}消费总额</p
                            >
                            <p
                                class="mt-3 text-2xl font-semibold tracking-[-0.04em] text-[#30352F] tabular-nums sm:text-[28px] dark:text-[#F2F1EB]"
                                >{{ formatMoney(summary.total) }}</p
                            >
                            <p class="mt-2 text-xs text-muted dark:text-[#8A8C84]"
                                >共 {{ summary.count }} 笔消费</p
                            >
                        </div>
                    </Card>

                    <Card>
                        <p class="text-xs font-medium text-muted dark:text-[#8A8C84]">日均消费</p>
                        <p
                            class="mt-3 text-2xl font-semibold tracking-[-0.04em] text-[#30352F] tabular-nums sm:text-[28px] dark:text-[#F2F1EB]"
                            >{{ formatMoney(summary.averagePerDay) }}</p
                        >
                        <p class="mt-2 text-xs text-muted dark:text-[#8A8C84]"
                            >按 {{ summary.days }} 天计算</p
                        >
                    </Card>

                    <Card>
                        <p class="text-xs font-medium text-muted dark:text-[#8A8C84]">平均每笔</p>
                        <p
                            class="mt-3 text-2xl font-semibold tracking-[-0.04em] text-[#30352F] tabular-nums sm:text-[28px] dark:text-[#F2F1EB]"
                            >{{ formatMoney(summary.averagePerTransaction) }}</p
                        >
                        <p class="mt-2 text-xs text-muted dark:text-[#8A8C84]">单笔消费的平均值</p>
                    </Card>

                    <Card>
                        <p class="text-xs font-medium text-muted dark:text-[#8A8C84]">较上一周期</p>
                        <div class="mt-3 flex items-center gap-2">
                            <template v-if="comparisonDelta !== null">
                                <ArrowUp v-if="comparisonDelta > 0" class="size-5 text-[#CB7770]" />
                                <ArrowDown
                                    v-else-if="comparisonDelta < 0"
                                    class="size-5 text-[#718B75]"
                                />
                                <span
                                    class="text-2xl font-semibold tracking-[-0.04em] tabular-nums sm:text-[28px]"
                                    >{{ Math.abs(comparisonDelta) }}%</span
                                >
                            </template>
                            <span
                                v-else
                                class="text-2xl font-semibold tracking-[-0.04em] text-[#30352F] sm:text-[28px] dark:text-[#F2F1EB]"
                                >—</span
                            >
                        </div>
                        <p class="mt-2 text-xs text-muted dark:text-[#8A8C84]"
                            >上一周期 {{ formatMoney(comparison.previous) }}</p
                        >
                    </Card>
                </section>

                <section
                    v-if="!hasData"
                    class="rounded-2xl border border-dashed border-[#E2DFD7] bg-white px-6 py-12 text-center dark:border-[#3C423C] dark:bg-[#272B27]"
                >
                    <p class="text-sm font-medium text-[#555A53] dark:text-[#D2D3CC]"
                        >这个时间范围内没有消费记录</p
                    >
                    <p class="mt-1.5 text-xs text-muted dark:text-[#92948C]"
                        >换一个时间范围看看，或者回到账单页记一笔。</p
                    >
                </section>

                <template v-else>
                    <section class="grid gap-5 xl:grid-cols-[1.55fr_1fr]">
                        <Card>
                            <div class="mb-5 flex items-start justify-between">
                                <div>
                                    <h2
                                        class="text-[15px] font-semibold text-[#383D37] dark:text-[#E7E6DF]"
                                        >每日消费趋势</h2
                                    >
                                    <p class="mt-1 text-xs text-muted dark:text-[#8F9189]"
                                        >{{ range.label }} · 每日消费金额</p
                                    >
                                </div>
                                <span
                                    class="rounded-full bg-[#F5F3ED] px-2.5 py-1 text-[10px] font-medium uppercase tracking-[0.12em] text-muted dark:text-[#8E9087] dark:bg-[#30352F]"
                                    >EUR</span
                                >
                            </div>
                            <DailyBarChart
                                :data="dailyTrend"
                                :height="260"
                                :x-mode="dailyTrend.length > 60 ? 'date' : 'day'"
                            />
                            <div
                                class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-[#F0EEE8] pt-4 text-xs text-muted dark:text-[#8B8D85] dark:border-[#353A35]"
                            >
                                <span
                                    >最高单日：<span
                                        class="font-semibold text-[#535851] dark:text-[#D2D3CC]"
                                        >{{ formatMoney(maxDailyTotal) }}</span
                                    ></span
                                >
                                <span
                                    >有消费天数：<span
                                        class="font-semibold text-[#535851] dark:text-[#D2D3CC]"
                                        >{{
                                            dailyTrend.filter((item) => item.total > 0).length
                                        }}
                                        天</span
                                    ></span
                                >
                            </div>
                        </Card>

                        <Card>
                            <div class="mb-5">
                                <h2
                                    class="text-[15px] font-semibold text-[#383D37] dark:text-[#E7E6DF]"
                                    >类目占比</h2
                                >
                                <p class="mt-1 text-xs text-muted dark:text-[#8F9189]"
                                    >点击类目查看对应消费记录</p
                                >
                            </div>
                            <div v-if="categoryBreakdown.length" class="space-y-4">
                                <CategoryDonutChart :data="categoryBreakdown" :height="220" />
                                <div class="space-y-1">
                                    <button
                                        v-for="item in categoryBreakdown"
                                        :key="item.category_id"
                                        type="button"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-2 py-2 text-left transition hover:bg-[#F6F4EF] dark:hover:bg-[#30352F]"
                                        @click="viewCategory(item.name)"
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
                                            {{ formatMoney(item.total) }}
                                        </span>
                                        <span
                                            class="w-12 shrink-0 text-right text-xs font-medium tabular-nums text-[#4F544D] dark:text-[#DADAD3]"
                                            >{{ item.percentage }}%</span
                                        >
                                        <ChevronRight class="size-3.5 text-[#B0B2AA]" />
                                    </button>
                                </div>
                            </div>
                            <p
                                v-else
                                class="py-12 text-center text-sm text-muted dark:text-[#92948C]"
                                >暂无分类数据</p
                            >
                        </Card>
                    </section>

                    <section class="grid gap-5 xl:grid-cols-2">
                        <Card padding="none">
                            <div class="flex items-center justify-between gap-3 px-5 py-5 sm:px-6">
                                <div>
                                    <h2
                                        class="text-[15px] font-semibold text-[#383D37] dark:text-[#E7E6DF]"
                                        >项目消费排行</h2
                                    >
                                    <p class="mt-1 text-xs text-muted dark:text-[#8F9189]"
                                        >点击项目查看对应消费记录</p
                                    >
                                </div>
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        class="flex items-center gap-1 rounded-lg px-2 py-1.5 text-[10px] transition"
                                        :class="
                                            projectSort === 'amount'
                                                ? 'bg-[#E9EFE8] text-[#526D57] dark:bg-[#344238] dark:text-[#B7CFBB]'
                                                : 'text-muted dark:text-[#92948C]'
                                        "
                                        @click="toggleProjectSort('amount')"
                                    >
                                        金额
                                        <ArrowDown
                                            v-if="
                                                projectSort === 'amount' &&
                                                projectSortDirection === 'desc'
                                            "
                                            class="size-3"
                                        />
                                        <ArrowUp
                                            v-else-if="projectSort === 'amount'"
                                            class="size-3"
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        class="flex items-center gap-1 rounded-lg px-2 py-1.5 text-[10px] transition"
                                        :class="
                                            projectSort === 'count'
                                                ? 'bg-[#E9EFE8] text-[#526D57] dark:bg-[#344238] dark:text-[#B7CFBB]'
                                                : 'text-muted dark:text-[#92948C]'
                                        "
                                        @click="toggleProjectSort('count')"
                                    >
                                        笔数
                                        <ArrowDown
                                            v-if="
                                                projectSort === 'count' &&
                                                projectSortDirection === 'desc'
                                            "
                                            class="size-3"
                                        />
                                        <ArrowUp
                                            v-else-if="projectSort === 'count'"
                                            class="size-3"
                                        />
                                    </button>
                                </div>
                            </div>
                            <div
                                v-if="sortedProjects.length"
                                class="divide-y divide-[#F2F0EB] border-t border-[#F2F0EB] dark:divide-[#343934] dark:border-[#343934]"
                            >
                                <button
                                    v-for="(item, index) in sortedProjects"
                                    :key="item.project"
                                    type="button"
                                    class="flex w-full items-center gap-3 px-5 py-3.5 text-left transition hover:bg-[#FCFBF8] sm:px-6 dark:hover:bg-[#2B302B]"
                                    @click="viewTransactions({ search: item.project })"
                                >
                                    <span
                                        class="flex size-6 shrink-0 items-center justify-center rounded-lg text-[10px] font-semibold tabular-nums"
                                        :class="
                                            index < 3
                                                ? 'bg-[#E9EFE8] text-[#5E7963] dark:bg-[#344238] dark:text-[#AFC8B3]'
                                                : 'bg-[#F4F2EC] text-muted dark:text-[#898A83] dark:bg-[#30352F]'
                                        "
                                        >{{ index + 1 }}</span
                                    >
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="truncate text-sm font-medium text-[#414640] dark:text-[#DEDED7]"
                                            >{{ item.project }}</p
                                        >
                                        <p class="mt-0.5 text-[11px] text-muted dark:text-[#95978F]"
                                            >{{ item.count }} 笔 ·
                                            {{
                                                Math.round((item.total / summary.total) * 1000) /
                                                10
                                            }}%</p
                                        >
                                    </div>
                                    <span
                                        class="whitespace-nowrap text-sm font-semibold tabular-nums text-[#3F443E] dark:text-[#E2E1DA]"
                                        >{{ formatMoney(item.total) }}</span
                                    >
                                    <ChevronRight class="size-3.5 shrink-0 text-[#B0B2AA]" />
                                </button>
                            </div>
                            <p
                                v-else
                                class="px-6 py-12 text-center text-sm text-muted dark:text-[#92948C]"
                                >暂无项目数据</p
                            >
                        </Card>

                        <div class="space-y-5">
                            <Card>
                                <div class="mb-5 flex items-start justify-between">
                                    <div>
                                        <h2
                                            class="text-[15px] font-semibold text-[#383D37] dark:text-[#E7E6DF]"
                                            >月度消费趋势</h2
                                        >
                                        <p class="mt-1 text-xs text-muted dark:text-[#8F9189]"
                                            >按月份汇总的消费金额</p
                                        >
                                    </div>
                                </div>
                                <MonthlyBarChart
                                    v-if="monthlyChartData.length"
                                    :data="monthlyChartData"
                                    :height="230"
                                />
                                <p
                                    v-else
                                    class="py-12 text-center text-sm text-muted dark:text-[#92948C]"
                                    >暂无月度数据</p
                                >
                            </Card>

                            <Card>
                                <h2
                                    class="text-[15px] font-semibold text-[#383D37] dark:text-[#E7E6DF]"
                                    >消费结构</h2
                                >
                                <p class="mt-1 text-xs text-muted dark:text-[#8F9189]"
                                    >金额与笔数的快速印象</p
                                >
                                <div class="mt-5 grid grid-cols-2 gap-3">
                                    <div class="rounded-2xl bg-[#F7F6F1] p-4 dark:bg-[#30352F]">
                                        <p class="text-[11px] text-muted dark:text-[#92948C]"
                                            >消费总额</p
                                        >
                                        <p
                                            class="mt-1.5 text-lg font-semibold tabular-nums text-[#3C413B] dark:text-[#E2E1DA]"
                                            >{{ formatMoney(summary.total) }}</p
                                        >
                                    </div>
                                    <div class="rounded-2xl bg-[#F7F6F1] p-4 dark:bg-[#30352F]">
                                        <p class="text-[11px] text-muted dark:text-[#92948C]"
                                            >记账笔数</p
                                        >
                                        <p
                                            class="mt-1.5 text-lg font-semibold tabular-nums text-[#3C413B] dark:text-[#E2E1DA]"
                                            >{{ summary.count }} 笔</p
                                        >
                                    </div>
                                    <div class="rounded-2xl bg-[#F7F6F1] p-4 dark:bg-[#30352F]">
                                        <p class="text-[11px] text-muted dark:text-[#92948C]"
                                            >日均消费</p
                                        >
                                        <p
                                            class="mt-1.5 text-lg font-semibold tabular-nums text-[#3C413B] dark:text-[#E2E1DA]"
                                            >{{ formatMoney(summary.averagePerDay) }}</p
                                        >
                                    </div>
                                    <div class="rounded-2xl bg-[#F7F6F1] p-4 dark:bg-[#30352F]">
                                        <p class="text-[11px] text-muted dark:text-[#92948C]"
                                            >消费类目</p
                                        >
                                        <p
                                            class="mt-1.5 text-lg font-semibold tabular-nums text-[#3C413B] dark:text-[#E2E1DA]"
                                            >{{ categoryBreakdown.length }} 个</p
                                        >
                                    </div>
                                </div>
                            </Card>
                        </div>
                    </section>
                </template>
            </template>
        </div>
    </AppLayout>
</template>
