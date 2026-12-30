<script setup lang="ts">
import { computed } from 'vue';
import type { ComposeOption } from 'echarts/core';
import type { PieSeriesOption } from 'echarts/charts';
import type { TooltipComponentOption } from 'echarts/components';
import ChartBase from './ChartBase.vue';
import { escapeHtml, formatMoney } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        data: { name: string; total: number; color: string; percentage: number }[];
        height?: number;
        symbol: string;
        selected?: string;
    }>(),
    {
        height: 250,
        selected: '',
    },
);

const emit = defineEmits<{ select: [name: string] }>();

const option = computed<ComposeOption<PieSeriesOption | TooltipComponentOption>>(() => ({
    tooltip: {
        trigger: 'item',
        formatter: (params: any) => {
            const item = props.data[params.dataIndex];
            return item
                ? `<div style="font-weight:600;margin-bottom:4px">${escapeHtml(item.name)}</div><div>${formatMoney(item.total, props.symbol)} · ${item.percentage}%</div>`
                : '';
        },
    },
    legend: { show: false },
    series: [
        {
            type: 'pie',
            radius: ['58%', '82%'],
            center: ['50%', '50%'],
            avoidLabelOverlap: true,
            itemStyle: {
                borderColor: 'transparent',
                borderWidth: 2,
                borderRadius: 4,
            },
            label: { show: false },
            emphasis: {
                scaleSize: 4,
                label: { show: false },
            },
            data: props.data.map((item) => ({
                name: item.name,
                value: item.total / 100,
                itemStyle: {
                    color: item.color,
                    opacity: props.selected && props.selected !== item.name ? 0.28 : 1,
                },
            })),
        },
    ],
}));
</script>

<template>
    <ChartBase :option="option" :height="height" @chart-click="emit('select', $event.name)" />
</template>
