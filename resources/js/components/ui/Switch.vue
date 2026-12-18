<script setup lang="ts">
import { SwitchRoot, SwitchThumb } from 'reka-ui';

const model = defineModel<boolean>({ default: false });
</script>

<template>
    <SwitchRoot
        v-model="model"
        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent bg-[#D8D6CE] outline-none transition-colors focus-visible:ring-2 focus-visible:ring-[#718B75]/30 data-[state=checked]:bg-[#718B75] dark:bg-[#454A44]"
    >
        <SwitchThumb
            class="block size-4 translate-x-0.5 rounded-full bg-white shadow-sm transition-transform data-[state=checked]:translate-x-5"
        />
    </SwitchRoot>
</template>
