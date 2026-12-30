<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import TransactionForm from '@/components/TransactionForm.vue';
import type { Category, PageProps, TransactionItem } from '@/types';

defineProps<
    PageProps & {
        categories: Category[];
        projectSuggestions: {
            project: string;
            category_id: number | null;
            count: number;
            last_occurred_on: string | null;
        }[];
        initial: { project: string; category_id: number; amount: string; remark: string } | null;
        today: string;
        lastTransaction: Partial<TransactionItem> | null;
    }
>();
</script>

<template>
    <Head title="记一笔" />
    <AppLayout>
        <div class="mx-auto max-w-3xl">
            <header class="mb-6">
                <Link
                    href="/transactions"
                    class="mb-4 inline-flex items-center gap-1.5 text-xs font-medium text-muted dark:text-[#83867E] transition hover:text-[#556E5A]"
                >
                    <ArrowLeft class="size-3.5" />
                    返回账单
                </Link>
                <h1
                    class="mt-1.5 text-[28px] font-semibold tracking-[-0.04em] text-[#30352F] dark:text-[#F2F1EB]"
                    >记一笔消费</h1
                >
                <p class="mt-1.5 text-sm text-muted dark:text-[#898A83]"
                    >先记录，再慢慢整理。几秒钟就能完成。</p
                >
            </header>

            <TransactionForm
                :key="currentLedger?.id"
                :currency="currentLedger!.default_currency"
                :categories="categories"
                :project-suggestions="projectSuggestions"
                :initial="initial"
                :last-transaction="lastTransaction"
                action="/transactions"
                method="post"
                submit-label="保存这笔消费"
                cancel-href="/transactions"
            />
        </div>
    </AppLayout>
</template>
