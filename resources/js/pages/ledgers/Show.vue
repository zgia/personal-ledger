<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Crown, Eye, PencilLine, Trash2, UserPlus } from '@lucide/vue';
import CurrencySelect from '@/components/CurrencySelect.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Badge from '@/components/ui/Badge.vue';
import type { PageProps } from '@/types';

interface MemberItem {
    id: number;
    user_id: number;
    name: string;
    username: string;
    role: 'owner' | 'editor' | 'viewer';
}

const props = defineProps<
    PageProps & {
        ledger: { id: number; name: string; user_id: number; default_currency: string };
        members: MemberItem[];
    }
>();

const settings = useForm({ default_currency: props.ledger.default_currency });

const form = useForm({
    username: '',
    role: 'viewer' as 'editor' | 'viewer',
});

function addMember() {
    form.post(`/ledgers/${props.ledger.id}/members`, {
        preserveScroll: true,
        onSuccess: () => form.reset('username'),
    });
}

function removeMember(member: MemberItem) {
    router.delete(`/ledgers/${props.ledger.id}/members/${member.user_id}`, {
        preserveScroll: true,
    });
}

function roleLabel(role: MemberItem['role']) {
    if (role === 'owner') return '所有者';
    return role === 'editor' ? '可记账' : '只读查看';
}
</script>

<template>
    <Head :title="`${ledger.name} · 设置与授权`" />
    <AppLayout>
        <div class="mx-auto max-w-3xl space-y-6">
            <Link
                href="/ledgers"
                class="inline-flex items-center gap-1.5 text-xs font-medium text-muted transition hover:text-[#556E5A]"
            >
                <ArrowLeft class="size-3.5" />
                返回账本管理
            </Link>

            <header>
                <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">Settings</p>
                <h1
                    class="mt-1.5 text-[28px] font-semibold tracking-[-0.04em] text-[#30352F] dark:text-[#F2F1EB]"
                    >{{ ledger.name }}</h1
                >
                <p class="mt-1.5 text-sm text-muted">管理账本的默认货币和成员权限。</p>
            </header>

            <Card>
                <h2 class="text-sm font-semibold text-[#3C413B] dark:text-[#E2E1DA]">默认货币</h2>
                <p class="mt-1.5 text-xs text-muted"
                    >所有成员的新消费使用此货币。已有消费保留原币种，统计按币种分开计算。</p
                >
                <form
                    class="mt-4 flex flex-wrap gap-3"
                    @submit.prevent="
                        settings.patch(`/ledgers/${ledger.id}`, { preserveScroll: true })
                    "
                >
                    <CurrencySelect v-model="settings.default_currency" class="flex-1" />
                    <Button
                        type="submit"
                        :disabled="
                            settings.processing ||
                            settings.default_currency === ledger.default_currency
                        "
                        >保存</Button
                    >
                </form>
                <p v-if="settings.errors.default_currency" class="mt-2 text-xs text-[#C56F68]">{{
                    settings.errors.default_currency
                }}</p>
            </Card>

            <Card>
                <h2 class="text-sm font-semibold text-[#3C413B] dark:text-[#E2E1DA]">添加成员</h2>
                <form
                    class="mt-4 grid gap-3 sm:grid-cols-[1fr_150px_auto]"
                    @submit.prevent="addMember"
                >
                    <Input v-model="form.username" placeholder="对方的用户名" maxlength="80" />
                    <select
                        v-model="form.role"
                        class="h-10 rounded-xl border border-control-line bg-white px-3 text-sm outline-none focus:border-[#718B75] dark:border-[#3C423C] dark:bg-[#272B27] dark:text-[#F2F1EB]"
                    >
                        <option value="viewer">只读查看</option>
                        <option value="editor">参与记账</option>
                    </select>
                    <Button type="submit" :disabled="form.processing || !form.username.trim()">
                        <UserPlus class="size-4" />
                        授权
                    </Button>
                </form>
                <p v-if="form.errors.username" class="mt-2 text-xs text-[#C56F68]">{{
                    form.errors.username
                }}</p>
                <p v-if="form.errors.role" class="mt-2 text-xs text-[#C56F68]">{{
                    form.errors.role
                }}</p>
            </Card>

            <Card padding="none" class="overflow-hidden">
                <div class="border-b border-[#F0EEE8] px-5 py-4 dark:border-[#353A35]">
                    <h2 class="text-sm font-semibold text-[#3C413B] dark:text-[#E2E1DA]"
                        >已有成员</h2
                    >
                </div>
                <div
                    v-for="member in members"
                    :key="member.id"
                    class="flex items-center gap-3 border-b border-[#F2F0EB] px-5 py-4 last:border-b-0 dark:border-[#353A35]"
                >
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E9EFE8] text-xs font-semibold text-[#607A66] dark:bg-[#344238] dark:text-[#B7CFBB]"
                    >
                        {{ member.name.slice(0, 1).toUpperCase() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p
                            class="truncate text-sm font-medium text-[#3C413B] dark:text-[#E2E1DA]"
                            >{{ member.name }}</p
                        >
                        <p class="truncate text-xs text-muted">@{{ member.username }}</p>
                    </div>
                    <Badge
                        :variant="
                            member.role === 'owner'
                                ? 'sage'
                                : member.role === 'editor'
                                  ? 'neutral'
                                  : 'amber'
                        "
                    >
                        <Crown v-if="member.role === 'owner'" class="size-3" />
                        <PencilLine v-else-if="member.role === 'editor'" class="size-3" />
                        <Eye v-else class="size-3" />
                        {{ roleLabel(member.role) }}
                    </Badge>
                    <button
                        v-if="member.role !== 'owner'"
                        type="button"
                        class="inline-flex size-8 items-center justify-center rounded-lg text-[#A1A39B] transition hover:bg-[#FBECEA] hover:text-[#CB7770]"
                        title="移除成员"
                        @click="removeMember(member)"
                    >
                        <Trash2 class="size-3.5" />
                    </button>
                </div>
            </Card>
        </div>
    </AppLayout>
</template>
