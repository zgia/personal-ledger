<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';

const currency = defineModel<string>({ required: true });
defineProps<{ currencies?: string[]; allowAll?: boolean }>();
const page = usePage<PageProps>();
const names = new Intl.DisplayNames('zh-CN', { type: 'currency' });
</script>

<template>
    <select
        v-model="currency"
        :aria-label="currencies ? '筛选币种' : '默认货币'"
        class="h-10 min-w-0 rounded-xl border border-control-line bg-white px-3 text-sm outline-none focus:border-[#718B75] dark:border-[#3C423C] dark:bg-[#272B27] dark:text-[#F2F1EB]"
    >
        <option v-if="allowAll" value="">全部币种</option>
        <option
            v-for="code in currencies ?? Object.keys(page.props.currencySymbols)"
            :key="code"
            :value="code"
        >
            {{ code }} · {{ names.of(code) }}
        </option>
    </select>
</template>
