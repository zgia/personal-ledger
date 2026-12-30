<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import TransactionForm from '@/components/TransactionForm.vue';
import { formatAmountInput } from '@/lib/utils';
import type { Category, PageProps, TransactionItem } from '@/types';

defineProps<
    PageProps & {
        transaction: TransactionItem;
        categories: Category[];
        projectSuggestions: {
            project: string;
            category_id: number | null;
            count: number;
            last_occurred_on: string | null;
        }[];
    }
>();
</script>

<template>
    <Head title="编辑消费" />
    <AppLayout>
        <div class="mx-auto max-w-3xl">
            <header class="mb-6">
                <Link
                    :href="`/transactions/${transaction.id}`"
                    class="mb-4 inline-flex items-center gap-1.5 text-xs font-medium text-muted dark:text-[#83867E] transition hover:text-[#556E5A]"
                >
                    <ArrowLeft class="size-3.5" />
                    返回消费详情
                </Link>
                <p
                    class="text-xs font-medium uppercase tracking-[0.18em] text-muted dark:text-[#8EA090]"
                    >Edit entry</p
                >
                <h1
                    class="mt-1.5 text-[28px] font-semibold tracking-[-0.04em] text-[#30352F] dark:text-[#F2F1EB]"
                    >编辑消费</h1
                >
                <p class="mt-1.5 text-sm text-muted dark:text-[#898A83]"
                    >修改这笔消费的日期、金额或分类。</p
                >
            </header>

            <TransactionForm
                :currency="transaction.currency"
                :categories="categories"
                :project-suggestions="projectSuggestions"
                :initial="{
                    occurred_on: transaction.occurred_on,
                    project: transaction.project,
                    amount: formatAmountInput(transaction.amount),
                    category_id: transaction.category_id,
                    remark: transaction.remark ?? '',
                }"
                :action="`/transactions/${transaction.id}`"
                method="put"
                submit-label="保存修改"
                :cancel-href="`/transactions/${transaction.id}`"
            />
        </div>
    </AppLayout>
</template>
