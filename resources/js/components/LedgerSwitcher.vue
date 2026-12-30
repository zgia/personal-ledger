<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { BookOpen, Check, ChevronDown, Plus, Settings2 } from '@lucide/vue';
import CurrencySelect from '@/components/CurrencySelect.vue';
import type { LedgerSummary, PageProps } from '@/types';

const emit = defineEmits<{ changed: [] }>();
const page = usePage<PageProps>();
const open = ref(false);
const creating = ref(false);
const newName = ref('');
const currency = ref('EUR');

const current = computed(() => page.props.currentLedger);
const ledgers = computed(() => page.props.ledgers);

function choose(ledger: LedgerSummary) {
    open.value = false;
    if (ledger.id === current.value?.id) return;

    router.post(
        `/ledgers/${ledger.id}/switch`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => emit('changed'),
        },
    );
}

function create() {
    const name = newName.value.trim();
    if (!name) return;

    router.post(
        '/ledgers',
        { name, default_currency: currency.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                newName.value = '';
                currency.value = 'EUR';
                creating.value = false;
                emit('changed');
            },
        },
    );
}
</script>

<template>
    <div>
        <button
            type="button"
            class="flex min-h-11 w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left hover:bg-surface-subtle"
            :aria-expanded="open"
            @click="open = !open"
        >
            <BookOpen class="size-4 shrink-0 text-muted" />
            <span class="min-w-0 flex-1">
                账本
                <span class="block truncate text-xs text-muted">
                    {{ current?.name ?? '默认账本'
                    }}{{ current && !current.can_write ? ' · 只读' : '' }}
                </span>
            </span>
            <ChevronDown
                class="size-3.5 shrink-0 text-muted transition"
                :class="open ? 'rotate-180' : ''"
            />
        </button>

        <div v-if="open" class="mb-1 rounded-lg bg-surface-subtle p-1">
            <button
                v-for="ledger in ledgers"
                :key="ledger.id"
                type="button"
                class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs transition hover:bg-surface"
                @click="choose(ledger)"
            >
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium"
                        >{{ ledger.name }} · {{ ledger.default_currency }}</span
                    >
                    <span
                        v-if="ledger.owner.id !== page.props.auth.user?.id"
                        class="block truncate text-[10px] text-muted"
                    >
                        {{ ledger.owner.name }} · {{ ledger.can_write ? '可记账' : '只读' }}
                    </span>
                </span>
                <Check v-if="ledger.id === current?.id" class="size-3.5 text-[#718B75]" />
            </button>

            <div class="mt-1 border-t border-line p-1 pt-1.5">
                <form v-if="creating" class="grid gap-1.5" @submit.prevent="create">
                    <input
                        v-model="newName"
                        class="h-8 min-w-0 flex-1 rounded-lg border border-[#D8D6CE] bg-transparent px-2 text-xs outline-none focus:border-[#718B75] dark:border-[#4A504A]"
                        aria-label="账本名称"
                        placeholder="账本名称"
                        maxlength="80"
                        autofocus
                    />
                    <CurrencySelect v-model="currency" class="h-8 text-xs" />
                    <button
                        type="submit"
                        class="rounded-lg bg-sage-strong px-2.5 text-xs font-medium text-white"
                        >创建</button
                    >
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
                <a
                    href="/ledgers"
                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-xs text-muted hover:bg-surface"
                >
                    <Settings2 class="size-3.5" />
                    管理账本与授权
                </a>
            </div>
        </div>
    </div>
</template>
