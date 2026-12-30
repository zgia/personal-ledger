<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { BookOpen, Check, Plus, Settings2, Users } from '@lucide/vue';
import CurrencySelect from '@/components/CurrencySelect.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';
import Badge from '@/components/ui/Badge.vue';
import Input from '@/components/ui/Input.vue';
import type { LedgerSummary, PageProps } from '@/types';

defineProps<
    PageProps & {
        ledgers: LedgerSummary[];
        currentId: number;
    }
>();

const page = usePage<PageProps>();
const createForm = useForm({ name: '', default_currency: 'EUR' });

const roleLabel = (ledger: LedgerSummary) => {
    if (ledger.owner.id === page.props.auth.user?.id) return '我的账本';
    return ledger.role === 'editor' ? '参与记账' : '只读查看';
};

function createLedger() {
    createForm.post('/ledgers', {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
}

function switchLedger(ledger: LedgerSummary) {
    router.post(`/ledgers/${ledger.id}/switch`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="账本管理" />
    <AppLayout>
        <div class="space-y-6">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p
                        class="mb-1.5 flex items-center gap-2 text-xs font-medium text-muted dark:text-[#8B8D85]"
                    >
                        <BookOpen class="size-3.5" />
                        Ledgers
                    </p>
                    <h1
                        class="text-[28px] font-semibold tracking-[-0.04em] text-[#30352F] sm:text-[32px] dark:text-[#F2F1EB]"
                        >账本管理</h1
                    >
                    <p class="mt-1.5 text-sm text-muted dark:text-[#898A83]"
                        >切换常用账本，管理多人共同记账和只读查看权限。</p
                    >
                </div>
            </header>

            <Card>
                <form class="flex flex-col gap-2 sm:flex-row" @submit.prevent="createLedger">
                    <Input
                        v-model="createForm.name"
                        placeholder="新账本名称，例如：家庭账本"
                        maxlength="80"
                        class="min-w-0 flex-1"
                    />
                    <CurrencySelect v-model="createForm.default_currency" />
                    <Button
                        type="submit"
                        :disabled="createForm.processing || !createForm.name.trim()"
                    >
                        <Plus class="size-4" />
                        新建账本
                    </Button>
                </form>
                <p
                    v-if="createForm.errors.name || createForm.errors.default_currency"
                    class="mt-2 text-xs text-[#C56F68]"
                    >{{ createForm.errors.name || createForm.errors.default_currency }}</p
                >
            </Card>

            <div class="grid gap-3">
                <Card v-for="ledger in ledgers" :key="ledger.id" :padding="'sm'" class="p-4 sm:p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-start gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#E9EFE8] text-[#607A66] dark:bg-[#344238] dark:text-[#B7CFBB]"
                            >
                                <BookOpen class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2
                                        class="truncate text-sm font-semibold text-[#3C413B] dark:text-[#E2E1DA]"
                                        >{{ ledger.name }}</h2
                                    >
                                    <Badge>{{ ledger.default_currency }}</Badge>
                                    <Badge v-if="ledger.id === currentId" variant="sage"
                                        ><Check class="size-3" />当前账本</Badge
                                    >
                                    <Badge :variant="ledger.can_write ? 'neutral' : 'amber'">{{
                                        roleLabel(ledger)
                                    }}</Badge>
                                </div>
                                <p class="mt-1 text-xs text-muted dark:text-[#92948C]">
                                    所有者：{{ ledger.owner.name }}（@{{ ledger.owner.username }}）
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <Button
                                v-if="ledger.id !== currentId"
                                size="sm"
                                variant="outline"
                                @click="switchLedger(ledger)"
                            >
                                切换
                            </Button>
                            <Link
                                v-if="ledger.owner.id === page.props.auth.user?.id"
                                :href="`/ledgers/${ledger.id}`"
                            >
                                <Button size="sm" variant="secondary">
                                    <Users class="size-3.5" />
                                    设置与授权
                                </Button>
                            </Link>
                        </div>
                    </div>
                </Card>
            </div>

            <p class="flex items-center gap-2 text-xs text-muted dark:text-[#8F9189]">
                <Settings2 class="size-3.5" />
                只读成员可以查看和导出当前账本，不能新增、修改或删除记录。
            </p>
        </div>
    </AppLayout>
</template>
