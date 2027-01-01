<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import * as echarts from 'echarts/core';
import { BarChart, PieChart } from 'echarts/charts';
import { GridComponent, TooltipComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';
import type { ComposeOption } from 'echarts/core';
import type { BarSeriesOption, PieSeriesOption } from 'echarts/charts';
import type { GridComponentOption, TooltipComponentOption } from 'echarts/components';
import { useTheme } from '@/composables/useTheme';

echarts.use([BarChart, PieChart, GridComponent, TooltipComponent, CanvasRenderer]);

type LedgerChartOption = ComposeOption<
    BarSeriesOption | PieSeriesOption | GridComponentOption | TooltipComponentOption
>;

const props = withDefaults(
    defineProps<{
        option: LedgerChartOption;
        height?: number | string;
    }>(),
    {
        height: 280,
    },
);

const emit = defineEmits<{ 'chart-click': [payload: any] }>();

const container = ref<HTMLDivElement | null>(null);
let chart: ReturnType<typeof echarts.init> | null = null;
let observer: ResizeObserver | null = null;
const { isDark } = useTheme();

function render() {
    if (!container.value) return;
    if (!chart) {
        chart = echarts.init(container.value);
        chart.on('click', (params) => emit('chart-click', params));
    }
    const textColor = isDark.value ? '#A5A79F' : '#71746D';
    const lineColor = isDark.value ? '#3C423C' : '#EAE8E1';
    const base = {
        textStyle: {
            color: textColor,
            fontFamily:
                'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
        },
        grid: {
            left: 10,
            right: 14,
            top: 20,
            bottom: 8,
            containLabel: true,
        },
        tooltip: {
            trigger: 'axis',
            backgroundColor: isDark.value ? '#353A35' : '#FFFFFF',
            borderColor: lineColor,
            borderWidth: 1,
            padding: [10, 12],
            textStyle: { color: isDark.value ? '#F2F1EB' : '#30352F', fontSize: 12 },
            extraCssText: 'border-radius: 12px; box-shadow: 0 12px 36px rgba(48,53,47,0.12);',
        },
    };

    chart.setOption(
        {
            ...base,
            ...props.option,
            textStyle: { ...base.textStyle, ...(props.option.textStyle ?? {}) },
            grid: { ...base.grid, ...(props.option.grid ?? {}) },
            tooltip: { ...(base.tooltip as object), ...((props.option.tooltip as object) ?? {}) },
        } as LedgerChartOption,
        true,
    );
}

function resize() {
    chart?.resize();
}

onMounted(() => {
    render();
    if (container.value) {
        observer = new ResizeObserver(resize);
        observer.observe(container.value);
    }
});

watch(() => props.option, render, { deep: true });
watch(isDark, render);

onBeforeUnmount(() => {
    observer?.disconnect();
    chart?.dispose();
    chart = null;
});
</script>

<template>
    <!-- 让网格决定图表宽度，避免画布的旧宽度撑住网格列。 -->
    <div
        ref="container"
        class="w-full [contain:inline-size]"
        :style="{ height: typeof height === 'number' ? `${height}px` : height }"
    />
</template>
