<script setup lang="ts">
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        for?: string;
        class?: string;
    }>(),
    {},
);
</script>

<template>
    <label
        :for="props.for"
        :class="cn('block text-sm font-medium text-[#3F443E] dark:text-[#DADAD3]', props.class)"
    >
        <slot />
    </label>
</template>
