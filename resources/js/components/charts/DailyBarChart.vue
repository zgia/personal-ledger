<script setup lang="ts">
import { computed } from 'vue';
import type { ComposeOption } from 'echarts/core';
import type { BarSeriesOption } from 'echarts/charts';
import type { GridComponentOption, TooltipComponentOption } from 'echarts/components';
import ChartBase from './ChartBase.vue';
import { formatMoney, parseDate } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        data: { date: string; total: number; count?: number }[];
        height?: number;
        symbol: string;
        xMode?: 'day' | 'date';
    }>(),
    {
        height: 260,
        xMode: 'day',
    },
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
            const date = parseDate(item.date)?.toLocaleDateString('zh-CN', {
                month: 'long',
                day: 'numeric',
                weekday: 'short',
            });
            return `<div style="font-weight:600;margin-bottom:4px">${date}</div><div>${formatMoney(item.total, props.symbol)}${item.count !== undefined ? ` · ${item.count} 笔` : ''}</div>`;
        },
    },
    xAxis: {
        type: 'category',
        data: props.data.map((item) =>
            props.xMode === 'date' ? item.date.slice(5) : String(Number(item.date.slice(8, 10))),
        ),
        axisLine: { show: false },
        axisTick: { show: false },
        axisLabel: {
            interval: props.data.length > 34 ? Math.ceil(props.data.length / 16) : 0,
            fontSize: 11,
        },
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
                    ? `${props.symbol}${(value / 1000).toFixed(value % 1000 === 0 ? 0 : 1)}k`
                    : `${props.symbol}${value}`,
        },
    },
    series: [
        {
            type: 'bar',
            data: props.data.map((item) => item.total / 100),
            barMaxWidth: 18,
            itemStyle: {
                color: '#718B75',
                borderRadius: [5, 5, 2, 2],
            },
            emphasis: {
                itemStyle: { color: '#5F7C65' },
            },
        },
    ],
}));
</script>

<template>
    <ChartBase :option="option" :height="height" />
</template>
