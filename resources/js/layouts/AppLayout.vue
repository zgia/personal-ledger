<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    ChartNoAxesCombined,
    LayoutDashboard,
    Menu,
    Plus,
    ReceiptText,
    Tags,
    X,
} from '@lucide/vue';
import AccountMenu from '@/components/AccountMenu.vue';
import type { PageProps } from '@/types';
import FlashToast from '@/components/FlashToast.vue';

const page = usePage<PageProps>();
const mobileOpen = ref(false);

const canWrite = computed(() => page.props.currentLedger?.can_write ?? true);

const navItems = [
    { label: '概览', href: '/dashboard', icon: LayoutDashboard },
    { label: '账单', href: '/transactions', icon: ReceiptText },
    { label: '统计', href: '/statistics', icon: ChartNoAxesCombined },
    { label: '分类', href: '/categories', icon: Tags },
];

const active = (href: string) => {
    const path = page.url.split('?')[0];
    if (href === '/dashboard') return path === '/dashboard' || path === '/';
    return path === href || path.startsWith(`${href}/`);
};

watch(
    () => page.url,
    () => {
        mobileOpen.value = false;
    },
);
</script>

<template>
    <div class="min-h-screen bg-[#FAF9F6] dark:bg-[#1E211E]">
        <aside
            class="fixed inset-y-0 left-0 z-30 hidden w-[236px] flex-col overflow-y-auto border-r border-[#EAE8E1] bg-[#FAF9F6] px-5 pb-5 pt-7 lg:flex dark:border-[#383D38] dark:bg-[#1E211E]"
        >
            <div class="px-2">
                <Link href="/dashboard" class="flex items-center gap-3">
                    <img :src="'/logo.png'" alt="" class="size-9 shrink-0 rounded-xl" />
                    <div>
                        <p
                            class="text-[15px] font-semibold tracking-[-0.02em] text-[#30352F] dark:text-[#F2F1EB]"
                            >个人账本</p
                        >
                        <p
                            class="mt-0.5 text-[10px] uppercase tracking-[0.18em] text-muted dark:text-[#9B9C94]"
                            >记录生活点滴</p
                        >
                    </div>
                </Link>
            </div>

            <div v-if="canWrite" class="mt-7 px-2">
                <Link
                    href="/transactions/create"
                    class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-sage-strong text-sm font-medium text-white transition hover:bg-[#58715C] dark:bg-[#718B75] dark:hover:bg-[#647D68] active:scale-[0.99]"
                >
                    <Plus class="size-4" />
                    记一笔
                </Link>
            </div>

            <nav class="mt-8 flex flex-1 flex-col gap-1">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    class="group flex h-10 items-center gap-3 rounded-xl px-3 text-sm transition-colors"
                    :class="
                        active(item.href)
                            ? 'bg-[#E9EFE8] font-medium text-[#526D57] dark:bg-[#344238] dark:text-[#B7CFBB]'
                            : 'text-muted hover:bg-[#F0EEE8] hover:text-[#30352F] dark:text-[#A5A79F] dark:hover:bg-[#2A2F2A] dark:hover:text-[#F2F1EB]'
                    "
                >
                    <component
                        :is="item.icon"
                        class="size-[17px]"
                        :stroke-width="active(item.href) ? 2.2 : 1.8"
                    />
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <AccountMenu />
        </aside>

        <header
            class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-[#EAE8E1] bg-[#FAF9F6]/95 px-4 backdrop-blur-sm lg:hidden dark:border-[#383D38] dark:bg-[#1E211E]/95"
        >
            <Link href="/dashboard" class="flex items-center gap-2.5">
                <img :src="'/logo.png'" alt="" class="size-8 shrink-0 rounded-lg" />
                <span class="text-sm font-semibold text-[#30352F] dark:text-[#F2F1EB]"
                    >个人账本</span
                >
            </Link>
            <button
                type="button"
                class="flex size-9 items-center justify-center rounded-lg text-[#6D716A] hover:bg-[#EEECE6] dark:text-[#C0C2BA] dark:hover:bg-[#30352F]"
                aria-label="打开菜单"
                @click="mobileOpen = true"
            >
                <Menu class="size-5" />
            </button>
        </header>

        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-150"
            leave-to-class="opacity-0"
        >
            <div v-if="mobileOpen" class="fixed inset-0 z-50 lg:hidden">
                <button
                    class="absolute inset-0 h-full w-full bg-[#30352F]/25"
                    aria-label="关闭菜单"
                    @click="mobileOpen = false"
                />
                <aside
                    class="absolute inset-y-0 right-0 flex w-[280px] flex-col overflow-y-auto bg-[#FAF9F6] p-5 shadow-[-12px_0_40px_rgba(48,53,47,0.12)] dark:bg-[#1E211E]"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold">导航</p>
                        <button
                            type="button"
                            class="flex size-8 items-center justify-center rounded-lg text-[#898A83]"
                            @click="mobileOpen = false"
                        >
                            <X class="size-4" />
                        </button>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <Link
                            v-for="item in navItems"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2.5 rounded-xl px-3 py-3 text-sm"
                            :class="
                                active(item.href)
                                    ? 'bg-[#E9EFE8] font-medium text-[#526D57] dark:bg-[#344238] dark:text-[#B7CFBB]'
                                    : 'bg-white text-[#5F635C] dark:bg-[#272B27] dark:text-[#C5C6BF]'
                            "
                        >
                            <component :is="item.icon" class="size-4" />
                            {{ item.label }}
                        </Link>
                    </div>
                    <Link
                        v-if="canWrite"
                        href="/transactions/create"
                        class="mt-3 flex h-11 items-center justify-center gap-2 rounded-xl bg-sage-strong text-sm font-medium text-white dark:bg-[#718B75]"
                    >
                        <Plus class="size-4" />
                        记一笔
                    </Link>
                    <AccountMenu @ledger-changed="mobileOpen = false" />
                </aside>
            </div>
        </Transition>

        <main class="pb-24 lg:ml-[236px] lg:pb-10">
            <div class="mx-auto w-full max-w-[1360px] px-4 pb-8 pt-6 sm:px-6 lg:px-10 lg:pt-10">
                <slot />
            </div>
        </main>

        <nav
            class="safe-bottom fixed inset-x-0 bottom-0 z-20 border-t border-[#EAE8E1] bg-[#FAF9F6]/95 px-2 pt-1.5 backdrop-blur-sm lg:hidden dark:border-[#383D38] dark:bg-[#1E211E]/95"
            :class="canWrite ? 'grid grid-cols-5' : 'grid grid-cols-4'"
        >
            <Link
                href="/dashboard"
                class="flex flex-col items-center gap-1 rounded-lg py-1.5 text-[10px]"
                :class="
                    active('/dashboard')
                        ? 'text-[#5D7D64] dark:text-[#B2CBB6]'
                        : 'text-muted dark:text-[#91938B]'
                "
            >
                <LayoutDashboard class="size-[18px]" />
                概览
            </Link>
            <Link
                href="/transactions"
                class="flex flex-col items-center gap-1 rounded-lg py-1.5 text-[10px]"
                :class="
                    active('/transactions')
                        ? 'text-[#5D7D64] dark:text-[#B2CBB6]'
                        : 'text-muted dark:text-[#91938B]'
                "
            >
                <ReceiptText class="size-[18px]" />
                账单
            </Link>
            <Link
                v-if="canWrite"
                href="/transactions/create"
                class="-mt-4 flex flex-col items-center"
            >
                <span
                    class="flex size-12 items-center justify-center rounded-2xl bg-sage-strong text-white shadow-[0_6px_20px_rgba(113,139,117,0.32)] dark:bg-[#718B75]"
                >
                    <Plus class="size-5" />
                </span>
                <span class="mt-1 text-[10px] text-[#6D716A] dark:text-[#AEB0A8]">记账</span>
            </Link>
            <Link
                href="/statistics"
                class="flex flex-col items-center gap-1 rounded-lg py-1.5 text-[10px]"
                :class="
                    active('/statistics')
                        ? 'text-[#5D7D64] dark:text-[#B2CBB6]'
                        : 'text-muted dark:text-[#91938B]'
                "
            >
                <ChartNoAxesCombined class="size-[18px]" />
                统计
            </Link>
            <Link
                href="/categories"
                class="flex flex-col items-center gap-1 rounded-lg py-1.5 text-[10px]"
                :class="
                    active('/categories')
                        ? 'text-[#5D7D64] dark:text-[#B2CBB6]'
                        : 'text-muted dark:text-[#91938B]'
                "
            >
                <Tags class="size-[18px]" />
                分类
            </Link>
        </nav>

        <FlashToast />
    </div>
</template>
