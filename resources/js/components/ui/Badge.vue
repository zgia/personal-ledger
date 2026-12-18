<script setup lang="ts">
import { cn } from '@/lib/utils';

withDefaults(
    defineProps<{
        variant?: 'neutral' | 'sage' | 'amber' | 'danger';
        class?: string;
    }>(),
    { variant: 'neutral' },
);
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-medium',
                {
                    'bg-[#F1EFE9] text-[#777970] dark:bg-[#30352F] dark:text-[#B7B9B1]':
                        variant === 'neutral',
                    'bg-[#E9EFE8] text-[#5E7963] dark:bg-[#344238] dark:text-[#AFC8B3]':
                        variant === 'sage',
                    'bg-[#F5E9DA] text-[#A2713D] dark:bg-[#473C2E] dark:text-[#DFB27E]':
                        variant === 'amber',
                    'bg-[#FBECEA] text-[#B9635C] dark:bg-[#4A3230] dark:text-[#E5A19B]':
                        variant === 'danger',
                },
                $props.class,
            )
        "
    >
        <slot />
    </span>
</template>
