<script setup lang="ts">
import { Check, CircleAlert } from '@lucide/vue';
import { useFlash } from '@/composables/useFlash';

const { visible, message, type } = useFlash();
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="translate-y-2 opacity-0"
    >
        <div
            v-if="visible"
            class="fixed left-1/2 top-5 z-[60] flex -translate-x-1/2 items-center gap-2.5 rounded-full border px-4 py-2.5 text-sm font-medium shadow-[0_8px_30px_rgba(48,53,47,0.12)]"
            :class="
                type === 'success'
                    ? 'border-[#DDE8DC] bg-[#F7FBF7] text-[#526D57] dark:border-[#46604A] dark:bg-[#2E3D31] dark:text-[#B8D3BC]'
                    : 'border-[#F0D6D3] bg-[#FFF8F7] text-[#B45E57] dark:border-[#60413E] dark:bg-[#3D2B29] dark:text-[#E8ACA6]'
            "
        >
            <Check v-if="type === 'success'" class="size-4" />
            <CircleAlert v-else class="size-4" />
            {{ message }}
        </div>
    </Transition>
</template>
