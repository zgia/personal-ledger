<script setup lang="ts">
import { cn } from '@/lib/utils';

defineProps<{
    placeholder?: string;
    class?: string;
    rows?: number;
    maxlength?: number;
}>();

const model = defineModel<string>();
</script>

<template>
    <textarea
        v-model="model"
        :rows="rows ?? 3"
        :placeholder="placeholder"
        :maxlength="maxlength"
        :class="
            cn(
                'w-full resize-none rounded-xl border border-control-line bg-white px-3.5 py-3 text-sm text-[#30352F] outline-none transition placeholder:text-muted focus:border-[#718B75] focus:ring-2 focus:ring-[#718B75]/15 dark:border-[#3C423C] dark:bg-[#272B27] dark:text-[#F2F1EB] dark:placeholder:text-[#777A73]',
                $props.class,
            )
        "
    />
</template>
