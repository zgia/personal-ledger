<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CalendarDays, Copy, Pencil, ReceiptText, Trash2 } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';
import Dialog from '@/components/ui/Dialog.vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import { formatDate, formatMoney } from '@/lib/utils';
import type { PageProps, TransactionItem } from '@/types';

const props = defineProps<PageProps & { transaction: TransactionItem; canWrite: boolean }>();
const confirmDelete = ref(false);
const deleting = ref(false);

const deleteTransaction = () => {
    deleting.value = true;
    router.delete(`/transactions/${props.transaction.id}`, {
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Head :title="transaction.project" />
    <AppLayout>
        <div class="mx-auto max-w-2xl">
            <Link
                href="/transactions"
                class="mb-5 inline-flex items-center gap-1.5 text-xs font-medium text-muted dark:text-[#83867E] transition hover:text-[#556E5A]"
            >
                <ArrowLeft class="size-3.5" />
                返回账单
            </Link>

            <Card padding="lg">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-center gap-4">
                        <CategoryIcon
                            :icon="transaction.category.icon"
                            :color="transaction.category.color"
                            size="lg"
                        />
                        <div>
                            <p
                                class="text-xs font-medium uppercase tracking-[0.16em] text-muted dark:text-[#9A9C94]"
                                >消费详情</p
                            >
                            <h1
                                class="mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#30352F] dark:text-[#F2F1EB]"
                                >{{ transaction.project }}</h1
                            >
                            <p class="mt-1.5 text-sm text-muted dark:text-[#898A83]">{{
                                transaction.category.name
                            }}</p>
                        </div>
                    </div>
                    <p
                        class="text-3xl font-semibold tracking-[-0.04em] text-[#30352F] tabular-nums dark:text-[#F2F1EB]"
                        >{{
                            formatMoney(transaction.amount, currencySymbols[transaction.currency])
                        }}</p
                    >
                </div>

                <div
                    class="mt-7 grid gap-4 border-t border-[#EFEDE7] pt-6 sm:grid-cols-2 dark:border-[#353A35]"
                >
                    <div class="rounded-2xl bg-[#F7F6F1] p-4 dark:bg-[#30352F]">
                        <p class="flex items-center gap-2 text-xs text-muted dark:text-[#8F9189]">
                            <CalendarDays class="size-3.5" />
                            消费日期
                        </p>
                        <p class="mt-2 text-sm font-medium text-[#414640] dark:text-[#DEDED7]">{{
                            formatDate(transaction.occurred_on, 'long')
                        }}</p>
                    </div>
                    <div class="rounded-2xl bg-[#F7F6F1] p-4 dark:bg-[#30352F]">
                        <p class="flex items-center gap-2 text-xs text-muted dark:text-[#8F9189]">
                            <ReceiptText class="size-3.5" />
                            分类
                        </p>
                        <p class="mt-2 text-sm font-medium text-[#414640] dark:text-[#DEDED7]">{{
                            transaction.category.name
                        }}</p>
                    </div>
                </div>

                <div
                    v-if="transaction.remark"
                    class="mt-5 rounded-2xl border border-[#EFEDE7] p-4 dark:border-[#353A35]"
                >
                    <p class="text-xs text-muted dark:text-[#8F9189]">备注</p>
                    <p
                        class="mt-2 whitespace-pre-wrap text-sm leading-6 text-[#555A53] dark:text-[#C8C9C2]"
                        >{{ transaction.remark }}</p
                    >
                </div>

                <div v-if="canWrite" class="mt-7 flex flex-wrap gap-2">
                    <Link :href="`/transactions/${transaction.id}/edit`">
                        <Button variant="outline">
                            <Pencil class="size-4" />
                            编辑
                        </Button>
                    </Link>
                    <Link :href="`/transactions/create?copy=${transaction.id}`">
                        <Button variant="secondary">
                            <Copy class="size-4" />
                            复制这笔
                        </Button>
                    </Link>
                    <Button variant="danger-ghost" class="ml-auto" @click="confirmDelete = true">
                        <Trash2 class="size-4" />
                        删除
                    </Button>
                </div>
            </Card>
        </div>

        <Dialog
            :open="confirmDelete"
            title="删除这笔消费？"
            :description="`「${transaction.project}」${formatMoney(transaction.amount, currencySymbols[transaction.currency])} 将被删除，之后不会再出现在账单和统计中。`"
            @update:open="confirmDelete = $event"
        >
            <div class="flex justify-end gap-2">
                <Button variant="outline" @click="confirmDelete = false">取消</Button>
                <Button variant="danger" :disabled="deleting" @click="deleteTransaction">
                    {{ deleting ? '正在删除…' : '确认删除' }}
                </Button>
            </div>
        </Dialog>
    </AppLayout>
</template>
