<script setup lang="ts">
import { cn } from '@/lib/utils';

withDefaults(
    defineProps<{
        class?: string;
        padding?: 'none' | 'sm' | 'md' | 'lg';
    }>(),
    {
        padding: 'md',
    },
);
</script>

<template>
    <div
        :class="
            cn(
                'rounded-2xl border border-[#EAE8E1] bg-white dark:border-[#3C423C] dark:bg-[#272B27]',
                {
                    'p-0': padding === 'none',
                    'p-4': padding === 'sm',
                    'p-5 sm:p-6': padding === 'md',
                    'p-6 sm:p-8': padding === 'lg',
                },
                $props.class,
            )
        "
    >
        <slot />
    </div>
</template>
