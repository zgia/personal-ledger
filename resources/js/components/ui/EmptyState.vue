<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    icon: Component;
    title: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-[#E2DFD7] bg-[#FAF9F6]/60 px-6 py-14 text-center dark:border-[#3C423C] dark:bg-[#232723]"
    >
        <div
            class="mb-4 flex size-12 items-center justify-center rounded-2xl bg-[#EEF2EC] text-[#718B75] dark:bg-[#344238]"
        >
            <component :is="icon" class="size-5" />
        </div>
        <p class="text-sm font-medium text-[#3F443E] dark:text-[#DADAD3]">{{ title }}</p>
        <p
            v-if="description"
            class="mt-1.5 max-w-sm text-sm leading-6 text-muted dark:text-[#898A83]"
            >{{ description }}</p
        >
        <div v-if="$slots.action" class="mt-5"><slot name="action" /></div>
    </div>
</template>
