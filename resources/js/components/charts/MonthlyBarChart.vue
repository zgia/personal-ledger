<script setup lang="ts">
import { computed } from 'vue';
import type { ComposeOption } from 'echarts/core';
import type { BarSeriesOption } from 'echarts/charts';
import type { GridComponentOption, TooltipComponentOption } from 'echarts/components';
import ChartBase from './ChartBase.vue';
import { formatMoney } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        data: { month: string; total: number; count: number }[];
        height?: number;
    }>(),
    {
        height: 260,
    },
);

const spansYears = computed(
    () => props.data[0]?.month.slice(0, 4) !== props.data.at(-1)?.month.slice(0, 4),
);

const option = computed<
    ComposeOption<BarSeriesOption | GridComponentOption | TooltipComponentOption>
>(() => ({
    grid: { left: 8, right: 8, top: 18, bottom: 4, containLabel: true },
    tooltip: {
        trigger: 'axis',
        axisPointer: { type: 'shadow', shadowStyle: { color: 'rgba(113,139,117,0.08)' } },
        formatter: (params: any) => {
            const first = params?.[0];
            if (!first) return '';
            const item = props.data[first.dataIndex];
            if (!item) return '';
            const [year, month] = item.month.split('-');
            return `<div style="font-weight:600;margin-bottom:4px">${year}年${Number(month)}月</div><div>${formatMoney(item.total)} · ${item.count} 笔</div>`;
        },
    },
    xAxis: {
        type: 'category',
        data: props.data.map((item) =>
            spansYears.value ? item.month : `${Number(item.month.slice(5, 7))}月`,
        ),
        axisLine: { show: false },
        axisTick: { show: false },
        axisLabel: { fontSize: 11 },
    },
    yAxis: {
        type: 'value',
        splitLine: { lineStyle: { type: 'dashed' } },
        axisLine: { show: false },
        axisTick: { show: false },
        axisLabel: {
            fontSize: 11,
            formatter: (value: number) =>
                value >= 1000
                    ? `€${(value / 1000).toFixed(value % 1000 === 0 ? 0 : 1)}k`
                    : `€${value}`,
        },
    },
    series: [
        {
            type: 'bar',
            data: props.data.map((item) => item.total / 100),
            barMaxWidth: 24,
            itemStyle: { color: '#718B75', borderRadius: [5, 5, 2, 2] },
            emphasis: { itemStyle: { color: '#5F7C65' } },
        },
    ],
}));
</script>

<template>
    <ChartBase :option="option" :height="height" />
</template>
