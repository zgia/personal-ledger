<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { BookOpen, Check, ChevronDown, Plus, Settings2 } from '@lucide/vue';
import type { LedgerSummary, PageProps } from '@/types';

const page = usePage<PageProps>();
const open = ref(false);
const creating = ref(false);
const newName = ref('');

const current = computed(() => page.props.currentLedger);
const ledgers = computed(() => page.props.ledgers);

function choose(ledger: LedgerSummary) {
    open.value = false;
    if (ledger.id === current.value?.id) return;

    router.post(`/ledgers/${ledger.id}/switch`, {}, {
        preserveScroll: true,
        onSuccess: () => router.reload({ only: ['ledgers', 'currentLedger'] }),
    });
}

function create() {
    const name = newName.value.trim();
    if (!name) return;

    router.post('/ledgers', { name }, {
        preserveScroll: true,
        onSuccess: () => {
            newName.value = '';
            creating.value = false;
            router.reload({ only: ['ledgers', 'currentLedger'] });
        },
    });
}
</script>

<template>
    <div class="relative">
        <button
            type="button"
            class="flex w-full items-center gap-2 rounded-xl border border-[#EAE8E1] bg-white px-3 py-2.5 text-left transition hover:border-[#C7D4C5] dark:border-[#383D38] dark:bg-[#272B27] dark:hover:border-[#526654]"
            @click="open = !open"
        >
            <BookOpen class="size-4 shrink-0 text-[#718B75]" />
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium text-[#3C413B] dark:text-[#E2E1DA]">{{ current?.name ?? '默认账本' }}</span>
                <span class="block text-[10px] text-muted dark:text-[#9B9C94]">
                    {{ current?.can_write ? '可记账' : '只读查看' }}
                    <template v-if="current && current.owner.id !== page.props.auth.user?.id">
                        · {{ current.owner.name }}
                    </template>
                </span>
            </span>
            <ChevronDown class="size-3.5 shrink-0 text-muted transition" :class="open ? 'rotate-180' : ''" />
        </button>

        <Transition
            enter-active-class="transition duration-150"
            enter-from-class="translate-y-1 opacity-0"
            leave-active-class="transition duration-100"
            leave-to-class="translate-y-1 opacity-0"
        >
            <div v-if="open" class="absolute left-0 right-0 top-full z-40 mt-2 rounded-xl border border-[#EAE8E1] bg-white p-1.5 shadow-[0_12px_32px_rgba(48,53,47,0.14)] dark:border-[#3C423C] dark:bg-[#272B27]">
                <button
                    v-for="ledger in ledgers"
                    :key="ledger.id"
                    type="button"
                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs transition hover:bg-[#F4F2EC] dark:hover:bg-[#30352F]"
                    @click="choose(ledger)"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium">{{ ledger.name }}</span>
                        <span v-if="ledger.owner.id !== page.props.auth.user?.id" class="text-[10px] text-muted dark:text-[#92948C]">
                            {{ ledger.owner.name }} · {{ ledger.can_write ? '可记账' : '只读' }}
                        </span>
                    </span>
                    <Check v-if="ledger.id === current?.id" class="size-3.5 text-[#718B75]" />
                </button>

                <div class="mt-1 border-t border-[#EFEDE7] p-1 pt-1.5 dark:border-[#3C423C]">
                    <form v-if="creating" class="flex gap-1.5" @submit.prevent="create">
                        <input
                            v-model="newName"
                            class="h-8 min-w-0 flex-1 rounded-lg border border-[#D8D6CE] bg-transparent px-2 text-xs outline-none focus:border-[#718B75] dark:border-[#4A504A]"
                            placeholder="账本名称"
                            maxlength="80"
                            autofocus
                        >
                        <button type="submit" class="rounded-lg bg-sage-strong px-2.5 text-xs font-medium text-white">创建</button>
                    </form>
                    <button
                        v-else
                        type="button"
                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-xs text-[#5E7963] hover:bg-[#F4F2EC] dark:text-[#B7CFBB] dark:hover:bg-[#30352F]"
                        @click="creating = true"
                    >
                        <Plus class="size-3.5" />
                        新建账本
                    </button>
                    <a href="/ledgers" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-xs text-muted hover:bg-[#F4F2EC] dark:hover:bg-[#30352F]">
                        <Settings2 class="size-3.5" />
                        管理账本与授权
                    </a>
                </div>
            </div>
        </Transition>
    </div>
</template>
