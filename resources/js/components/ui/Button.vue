<script setup lang="ts">
import { cn } from '@/lib/utils';
import { buttonVariants, type ButtonVariants } from './button';

withDefaults(
    defineProps<{
        variant?: ButtonVariants['variant'];
        size?: ButtonVariants['size'];
        type?: 'button' | 'submit' | 'reset';
        disabled?: boolean;
        as?: 'button' | 'a';
        href?: string;
    }>(),
    {
        variant: 'default',
        size: 'default',
        type: 'button',
        as: 'button',
    },
);
</script>

<template>
    <component
        :is="as"
        :href="as === 'a' ? href : undefined"
        :type="as === 'button' ? type : undefined"
        :disabled="as === 'button' ? disabled : undefined"
        :class="cn(buttonVariants({ variant, size }))"
    >
        <slot />
    </component>
</template>
