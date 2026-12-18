<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronsUpDown, LogOut, Moon, Sun } from '@lucide/vue';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import LedgerSwitcher from '@/components/LedgerSwitcher.vue';
import { useTheme } from '@/composables/useTheme';
import type { PageProps } from '@/types';

const emit = defineEmits<{ 'ledger-changed': [] }>();
const page = usePage<PageProps>();
const user = computed(() => page.props.auth.user);
const { isDark, toggleTheme } = useTheme();
const open = ref(false);

function onLedgerChanged() {
    open.value = false;
    emit('ledger-changed');
}
</script>

<template>
    <div class="mt-auto border-t border-line pt-3">
        <PopoverRoot v-model:open="open">
            <PopoverTrigger
                aria-label="账户菜单"
                class="flex w-full items-center gap-3 rounded-xl p-2 text-left transition-colors hover:bg-surface-subtle data-[state=open]:bg-surface-subtle"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-sage-soft text-xs font-semibold text-sage-strong"
                >
                    {{ user?.name?.slice(0, 1).toUpperCase() }}
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-ink">{{
                        user?.name
                    }}</span>
                    <span class="block truncate text-[11px] text-muted">@{{ user?.username }}</span>
                </span>
                <ChevronsUpDown class="size-4 shrink-0 text-muted" />
            </PopoverTrigger>
            <PopoverPortal>
                <PopoverContent
                    side="top"
                    align="start"
                    :side-offset="8"
                    :collision-padding="12"
                    aria-label="账户菜单"
                    class="z-50 max-h-(--reka-popover-content-available-height) w-(--reka-popover-trigger-width) overflow-y-auto scrollbar-none rounded-2xl border border-line bg-surface p-1.5 text-sm text-ink shadow-[0_8px_28px_rgba(48,53,47,0.14)]"
                >
                    <LedgerSwitcher @changed="onLedgerChanged" />
                    <button
                        type="button"
                        class="flex h-11 w-full items-center gap-2.5 rounded-lg px-3 hover:bg-surface-subtle"
                        @click="toggleTheme"
                    >
                        <Sun v-if="isDark" class="size-4 text-muted" />
                        <Moon v-else class="size-4 text-muted" />
                        {{ isDark ? '浅色模式' : '深色模式' }}
                    </button>
                    <div class="mx-2 my-1 border-t border-line" />
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        class="flex h-11 w-full items-center gap-2.5 rounded-lg px-3 text-danger hover:bg-danger/10"
                    >
                        <LogOut class="size-4" />
                        退出登录
                    </Link>
                </PopoverContent>
            </PopoverPortal>
        </PopoverRoot>
    </div>
</template>
