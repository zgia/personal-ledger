<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, Moon, Sun } from '@lucide/vue';
import { ref } from 'vue';
import { useTheme } from '@/composables/useTheme';
import Input from '@/components/ui/Input.vue';
import Button from '@/components/ui/Button.vue';

const { isDark, toggleTheme } = useTheme();
const showPassword = ref(false);

const form = useForm({
    username: '',
    password: '',
    remember: true,
});

const submit = () => {
    form.post('/login', {
        preserveScroll: true,
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="登录" />
    <div class="relative flex min-h-screen flex-col overflow-hidden bg-[#FAF9F6] dark:bg-[#1E211E]">
        <div
            class="pointer-events-none absolute -left-32 -top-40 size-[520px] rounded-full bg-[#E9EFE8]/70 blur-3xl dark:bg-[#2E3A31]/50"
        />
        <div
            class="pointer-events-none absolute -bottom-56 -right-28 size-[560px] rounded-full bg-[#F4E8D9]/65 blur-3xl dark:bg-[#3C3328]/45"
        />

        <header class="relative z-10 flex items-center justify-between px-5 py-5 sm:px-8">
            <div class="flex items-center gap-2.5">
                <img :src="'/logo.png'" alt="" class="size-9 shrink-0 rounded-xl" />
                <span
                    class="text-[15px] font-semibold tracking-[-0.02em] text-[#30352F] dark:text-[#F2F1EB]"
                    >个人账本</span
                >
            </div>
            <button
                type="button"
                class="flex size-9 items-center justify-center rounded-xl border border-[#EAE8E1] bg-white/70 text-[#70746D] backdrop-blur-sm transition hover:bg-white dark:border-[#3C423C] dark:bg-[#272B27]/80 dark:text-[#C1C3BB] dark:hover:bg-[#30352F]"
                aria-label="切换主题"
                @click="toggleTheme"
            >
                <Sun v-if="isDark" class="size-4" />
                <Moon v-else class="size-4" />
            </button>
        </header>

        <main class="relative z-10 flex flex-1 items-center justify-center px-5 pb-16 pt-6 sm:px-8">
            <div class="w-full max-w-[410px]">
                <div class="mb-8 text-center">
                    <p
                        class="mb-3 text-[11px] font-semibold uppercase tracking-[0.24em] text-muted dark:text-[#7D987F]"
                        >数字有序，生活从容</p
                    >
                    <h1
                        class="text-3xl font-semibold tracking-[-0.04em] text-[#30352F] sm:text-[34px] dark:text-[#F2F1EB]"
                        >欢迎回来</h1
                    >
                    <p class="mt-3 text-sm leading-6 text-muted dark:text-[#85877F]"
                        >登录后继续记录每一笔日常消费。</p
                    >
                </div>

                <div
                    class="rounded-[22px] border border-[#EAE8E1] bg-white/90 p-6 shadow-[0_18px_60px_rgba(48,53,47,0.06)] backdrop-blur-sm sm:p-7 dark:border-[#3C423C] dark:bg-[#272B27]/95 dark:shadow-none"
                >
                    <form class="space-y-5" @submit.prevent="submit">
                        <div class="space-y-2">
                            <label
                                for="username"
                                class="block text-sm font-medium text-[#464B45] dark:text-[#DADAD3]"
                                >用户名</label
                            >
                            <Input
                                id="username"
                                v-model="form.username"
                                name="username"
                                autocomplete="username"
                                placeholder="输入你的用户名"
                                :autofocus="true"
                                :class="
                                    form.errors.username
                                        ? 'border-[#CB7770] focus:border-[#CB7770] focus:ring-[#CB7770]/15'
                                        : ''
                                "
                                class="h-11 bg-[#FCFBF8] dark:bg-[#222622]"
                            />
                            <p v-if="form.errors.username" class="text-xs text-[#C56F68]">{{
                                form.errors.username
                            }}</p>
                        </div>

                        <div class="space-y-2">
                            <label
                                for="password"
                                class="block text-sm font-medium text-[#464B45] dark:text-[#DADAD3]"
                                >密码</label
                            >
                            <div class="relative">
                                <Input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    name="password"
                                    autocomplete="current-password"
                                    placeholder="输入登录密码"
                                    class="h-11 bg-[#FCFBF8] pr-11 dark:bg-[#222622]"
                                    :class="
                                        form.errors.password
                                            ? 'border-[#CB7770] focus:border-[#CB7770] focus:ring-[#CB7770]/15'
                                            : ''
                                    "
                                />
                                <button
                                    type="button"
                                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-[#9B9C94] transition hover:text-[#5A5F58]"
                                    :aria-label="showPassword ? '隐藏密码' : '显示密码'"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="size-4" />
                                    <Eye v-else class="size-4" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="text-xs text-[#C56F68]">{{
                                form.errors.password
                            }}</p>
                        </div>

                        <label
                            class="flex cursor-pointer items-center gap-2.5 text-sm text-muted dark:text-[#B4B6AE]"
                        >
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="size-4 rounded border-[#D8D6CE] accent-[#718B75]"
                            />
                            在这台设备上保持登录
                        </label>

                        <Button
                            type="submit"
                            size="lg"
                            class="h-11 w-full rounded-xl"
                            :disabled="form.processing"
                        >
                            <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                            {{ form.processing ? '正在登录…' : '登录' }}
                        </Button>
                    </form>
                </div>

                <p class="mt-6 text-center text-xs leading-5 text-muted dark:text-[#A1A29B]">
                    暂不开放注册，请联系管理员创建账户。
                </p>
            </div>
        </main>
    </div>
</template>
