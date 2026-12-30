<script setup lang="ts">
import {
    DialogRoot,
    DialogPortal,
    DialogOverlay,
    DialogContent,
    DialogTitle,
    DialogDescription,
} from 'reka-ui';

withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        size?: 'sm' | 'md';
    }>(),
    {
        size: 'sm',
    },
);

const emit = defineEmits<{ 'update:open': [value: boolean] }>();
</script>

<template>
    <DialogRoot :open="open" @update:open="emit('update:open', $event)">
        <DialogPortal>
            <DialogOverlay
                class="fixed inset-0 z-50 bg-[#30352F]/30 backdrop-blur-[2px] data-[state=open]:animate-in data-[state=closed]:animate-out"
            />
            <DialogContent
                class="fixed left-1/2 top-1/2 z-50 max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-2xl border border-[#EAE8E1] bg-white p-6 shadow-[0_24px_80px_rgba(48,53,47,0.16)] outline-none dark:border-[#3C423C] dark:bg-[#272B27]"
                :class="size === 'md' ? 'max-w-lg' : 'max-w-md'"
            >
                <div class="space-y-1.5">
                    <DialogTitle
                        class="text-base font-semibold text-[#30352F] dark:text-[#F2F1EB]"
                        >{{ title }}</DialogTitle
                    >
                    <DialogDescription
                        v-if="description"
                        class="text-sm leading-6 text-muted dark:text-[#898A83]"
                        >{{ description }}</DialogDescription
                    >
                </div>
                <div class="mt-5">
                    <slot />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
