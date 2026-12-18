<script setup lang="ts">
import { computed } from 'vue';
import { useCategoryIcon } from '@/composables/useCategoryIcon';

const props = withDefaults(
    defineProps<{
        icon: string;
        color?: string;
        size?: 'sm' | 'md' | 'lg';
        muted?: boolean;
    }>(),
    {
        color: '#718B75',
        size: 'md',
        muted: false,
    },
);

const Icon = computed(() => useCategoryIcon(props.icon));
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center rounded-xl"
        :class="{
            'size-8': size === 'sm',
            'size-10': size === 'md',
            'size-12': size === 'lg',
            'opacity-55 grayscale': muted,
        }"
        :style="{ backgroundColor: `${color}18`, color }"
    >
        <component
            :is="Icon"
            :class="{
                'size-4': size === 'sm',
                'size-[18px]': size === 'md',
                'size-5': size === 'lg',
            }"
        />
    </span>
</template>
