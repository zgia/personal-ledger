<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Check, Copy, LoaderCircle, Sparkles, Tag, X } from '@lucide/vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Textarea from '@/components/ui/Textarea.vue';
import Button from '@/components/ui/Button.vue';
import Badge from '@/components/ui/Badge.vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import { formatAmountInput, formatMoney, todayIso } from '@/lib/utils';
import type { PageProps, Category, TransactionItem } from '@/types';

interface ProjectSuggestion {
    project: string;
    category_id: number | null;
    count: number;
    last_occurred_on: string | null;
}

interface FormInitial {
    occurred_on?: string;
    project?: string;
    amount?: string;
    category_id?: number | null;
    remark?: string;
}

const props = withDefaults(
    defineProps<{
        categories: Category[];
        projectSuggestions?: ProjectSuggestion[];
        initial?: FormInitial | null;
        lastTransaction?: Partial<TransactionItem> | null;
        currency: string;
        action: string;
        method?: 'post' | 'put' | 'patch';
        submitLabel?: string;
        cancelHref?: string;
    }>(),
    {
        projectSuggestions: () => [],
        initial: null,
        lastTransaction: null,
        method: 'post',
        submitLabel: '保存这笔消费',
        cancelHref: '/transactions',
    },
);

const page = usePage<PageProps>();
const form = useForm({
    occurred_on: props.initial?.occurred_on ?? todayIso(),
    project: props.initial?.project ?? '',
    amount: props.initial?.amount ?? '',
    category_id: props.initial?.category_id ?? (null as number | null),
    remark: props.initial?.remark ?? '',
});

const projectFocused = ref(false);
const categoryTouched = ref(Boolean(props.initial?.category_id));
const recommendedCategoryId = ref<number | null>(null);
const amountInput = ref<HTMLInputElement | null>(null);
const projectInput = ref<HTMLInputElement | null>(null);
const copiedNotice = ref(false);

const activeCategories = computed(() => props.categories.filter((category) => category.is_active));
const availableCategories = computed(() => {
    const current = props.categories.find((category) => category.id === form.category_id);
    if (current && !current.is_active) {
        return [current, ...activeCategories.value];
    }

    return activeCategories.value;
});

const filteredSuggestions = computed(() => {
    const query = form.project.trim().toLowerCase();
    if (!query) {
        return props.projectSuggestions.slice(0, 8);
    }

    return props.projectSuggestions
        .filter((item) => item.project.toLowerCase().includes(query))
        .slice(0, 8);
});

const showSuggestions = computed(
    () =>
        projectFocused.value &&
        filteredSuggestions.value.length > 0 &&
        !filteredSuggestions.value.some(
            (item) => item.project === form.project && props.projectSuggestions.length <= 1,
        ),
);

function chooseSuggestion(suggestion: ProjectSuggestion) {
    form.project = suggestion.project;
    projectFocused.value = false;

    if (suggestion.category_id) {
        const category = props.categories.find((item) => item.id === suggestion.category_id);
        if (category && category.is_active) {
            recommendedCategoryId.value = category.id;
            if (!categoryTouched.value || form.category_id === null) {
                form.category_id = category.id;
            }
        }
    }
}

function chooseCategory(category: Category) {
    if (!category.is_active && category.id !== form.category_id) return;
    form.category_id = category.id;
    categoryTouched.value = true;
}

function handleProjectBlur() {
    globalThis.setTimeout(() => {
        projectFocused.value = false;
        recommendFromExactProject();
    }, 140);
}

function recommendFromExactProject() {
    if (categoryTouched.value || !form.project.trim()) return;

    const match = props.projectSuggestions.find(
        (item) => item.project.toLowerCase() === form.project.trim().toLowerCase(),
    );

    if (match?.category_id) {
        const category = props.categories.find(
            (item) => item.id === match.category_id && item.is_active,
        );
        if (category) {
            form.category_id = category.id;
            recommendedCategoryId.value = category.id;
        }
    }
}

function copyLast() {
    if (!props.lastTransaction) return;

    form.project = props.lastTransaction.project ?? '';
    form.amount =
        props.lastTransaction.amount !== undefined &&
        props.lastTransaction.currency === props.currency
            ? formatAmountInput(props.lastTransaction.amount)
            : '';
    form.category_id = props.lastTransaction.category_id ?? null;
    form.remark = props.lastTransaction.remark ?? '';
    form.occurred_on = todayIso();
    categoryTouched.value = true;
    recommendedCategoryId.value = null;
    copiedNotice.value = true;
    globalThis.setTimeout(() => {
        copiedNotice.value = false;
    }, 2500);
    nextTick(() => amountInput.value?.focus());
}

function clearProject() {
    form.project = '';
    nextTick(() => projectInput.value?.focus());
}

function submit() {
    form.transform((data) => ({
        ...data,
        expected_currency: props.currency,
        amount: String(data.amount).trim(),
    }));

    if (props.method === 'post') {
        form.post(props.action, { preserveScroll: true });
    } else {
        form.put(props.action, { preserveScroll: true });
    }
}

watch(
    () => form.project,
    (value, oldValue) => {
        if (value !== oldValue && !categoryTouched.value) {
            form.category_id = null;
            recommendedCategoryId.value = null;
        }
    },
);

onMounted(() => {
    if (form.category_id) {
        categoryTouched.value = true;
    }
});
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <div
            v-if="lastTransaction && !initial"
            class="flex flex-col gap-3 rounded-2xl border border-[#E2EBDD] bg-[#F1F5EF] px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-[#3B4B3F] dark:bg-[#2D382F]"
        >
            <div class="flex items-center gap-3">
                <span
                    class="flex size-9 items-center justify-center rounded-xl bg-white/75 text-[#6A856F] dark:bg-[#39483C] dark:text-[#B5CDB9]"
                >
                    <Copy class="size-4" />
                </span>
                <div>
                    <p class="text-sm font-medium text-[#445D48] dark:text-[#C4D8C7]"
                        >想快速记一笔相似消费？</p
                    >
                    <p class="mt-0.5 text-xs text-muted dark:text-[#9FB2A2]">
                        上次：{{ lastTransaction.project }} ·
                        {{
                            formatMoney(
                                lastTransaction.amount ?? 0,
                                page.props.currencySymbols[lastTransaction.currency!],
                            )
                        }}
                    </p>
                </div>
            </div>
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="shrink-0 bg-white/70 dark:bg-[#30352F]"
                @click="copyLast"
            >
                <Copy class="size-3.5" />
                {{ copiedNotice ? '已填入' : '复制上一笔' }}
            </Button>
        </div>

        <Card>
            <div class="mb-5 flex items-center gap-2">
                <span
                    class="flex size-7 items-center justify-center rounded-lg bg-[#EEF2EC] text-[#6C866F] dark:bg-[#344238] dark:text-[#B1C8B5]"
                >
                    <Tag class="size-3.5" />
                </span>
                <h2 class="text-sm font-semibold text-[#3C413B] dark:text-[#E2E1DA]">消费信息</h2>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="space-y-2">
                    <label
                        for="occurred_on"
                        class="block text-sm font-medium text-[#464B45] dark:text-[#DADAD3]"
                        >日期</label
                    >
                    <Input
                        id="occurred_on"
                        v-model="form.occurred_on"
                        type="date"
                        :class="form.errors.occurred_on ? 'border-[#CB7770]' : ''"
                    />
                    <p v-if="form.errors.occurred_on" class="text-xs text-[#C56F68]">{{
                        form.errors.occurred_on
                    }}</p>
                </div>

                <div class="space-y-2">
                    <label
                        for="amount"
                        class="block text-sm font-medium text-[#464B45] dark:text-[#DADAD3]"
                        >金额
                        <span class="ml-1 font-normal text-muted dark:text-[#9B9C94]">{{
                            currency
                        }}</span></label
                    >
                    <div class="relative">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex w-14 items-center justify-center text-sm font-medium text-muted dark:text-[#8E9088]"
                            >{{ page.props.currencySymbols[currency] }}</span
                        >
                        <Input
                            id="amount"
                            ref="amountInput"
                            v-model="form.amount"
                            type="text"
                            inputmode="decimal"
                            placeholder="0.00"
                            autocomplete="off"
                            class="pl-14 text-lg font-semibold tabular-nums"
                            :class="form.errors.amount ? 'border-[#CB7770]' : ''"
                        />
                    </div>
                    <p v-if="form.errors.amount" class="text-xs text-[#C56F68]">{{
                        form.errors.amount
                    }}</p>
                    <p v-else class="text-xs text-muted dark:text-[#9B9C94]">最多保留两位小数。</p>
                </div>
            </div>

            <div class="mt-5 space-y-2">
                <div class="flex items-center justify-between">
                    <label
                        for="project"
                        class="block text-sm font-medium text-[#464B45] dark:text-[#DADAD3]"
                        >项目</label
                    >
                    <span v-if="form.project" class="text-[11px] text-muted dark:text-[#9B9C94]"
                        >输入时会从历史记录中联想</span
                    >
                </div>
                <div class="relative">
                    <Input
                        id="project"
                        ref="projectInput"
                        v-model="form.project"
                        autocomplete="off"
                        placeholder="例如：AH超市、OVpay、咖啡"
                        class="pr-10"
                        :class="form.errors.project ? 'border-[#CB7770]' : ''"
                        @focus="projectFocused = true"
                        @blur="handleProjectBlur"
                    />
                    <button
                        v-if="form.project"
                        type="button"
                        class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-[#A0A29A] hover:text-[#555A54]"
                        aria-label="清空项目"
                        @mousedown.prevent
                        @click="clearProject"
                    >
                        <X class="size-4" />
                    </button>

                    <Transition
                        enter-active-class="transition duration-150 ease-out"
                        enter-from-class="translate-y-1 opacity-0"
                        enter-to-class="translate-y-0 opacity-100"
                        leave-active-class="transition duration-100 ease-in"
                        leave-from-class="translate-y-0 opacity-100"
                        leave-to-class="translate-y-1 opacity-0"
                    >
                        <div
                            v-if="showSuggestions"
                            class="absolute inset-x-0 top-[calc(100%+6px)] z-30 overflow-hidden rounded-xl border border-[#E8E5DE] bg-white p-1.5 shadow-[0_16px_46px_rgba(48,53,47,0.12)] dark:border-[#3C423C] dark:bg-[#2B302B]"
                        >
                            <p
                                class="px-2.5 pb-1.5 pt-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-muted dark:text-[#A0A29A]"
                                >历史项目</p
                            >
                            <button
                                v-for="suggestion in filteredSuggestions"
                                :key="suggestion.project"
                                type="button"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left transition hover:bg-[#F4F3EE] dark:hover:bg-[#353B35]"
                                @mousedown.prevent
                                @click="chooseSuggestion(suggestion)"
                            >
                                <span
                                    class="min-w-0 flex-1 truncate text-sm text-[#464B45] dark:text-[#DADAD3]"
                                    >{{ suggestion.project }}</span
                                >
                                <span class="shrink-0 text-[11px] text-muted dark:text-[#9B9C94]"
                                    >使用 {{ suggestion.count }} 次</span
                                >
                                <Check
                                    v-if="suggestion.project === form.project"
                                    class="size-3.5 text-[#718B75]"
                                />
                            </button>
                        </div>
                    </Transition>
                </div>
                <p v-if="form.errors.project" class="text-xs text-[#C56F68]">{{
                    form.errors.project
                }}</p>
            </div>
        </Card>

        <Card>
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-[#3C413B] dark:text-[#E2E1DA]"
                        >选择类目</h2
                    >
                    <p class="mt-1 text-xs text-muted dark:text-[#92948C]"
                        >选择项目后会自动推荐最近使用的类目，你仍然可以随时修改。</p
                    >
                </div>
                <Badge
                    v-if="recommendedCategoryId && form.category_id === recommendedCategoryId"
                    variant="sage"
                    class="shrink-0"
                >
                    <Sparkles class="size-3" />
                    自动推荐
                </Badge>
            </div>

            <div
                v-if="availableCategories.length"
                class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5"
            >
                <button
                    v-for="category in availableCategories"
                    :key="category.id"
                    type="button"
                    class="flex items-center gap-2.5 rounded-xl border px-3 py-2.5 text-left transition disabled:cursor-not-allowed"
                    :class="
                        form.category_id === category.id
                            ? 'border-[#718B75] bg-[#F2F6F1] shadow-[0_0_0_2px_rgba(113,139,117,0.10)] dark:border-[#7FA185] dark:bg-[#303C32]'
                            : 'border-[#EAE8E1] bg-white hover:border-[#C7D4C5] hover:bg-[#FAFAF7] dark:border-[#3C423C] dark:bg-[#272B27] dark:hover:bg-[#2E332E]'
                    "
                    :disabled="!category.is_active && category.id !== form.category_id"
                    @click="chooseCategory(category)"
                >
                    <CategoryIcon
                        :icon="category.icon"
                        :color="category.color"
                        size="sm"
                        :muted="!category.is_active"
                    />
                    <span
                        class="min-w-0 flex-1 truncate text-sm"
                        :class="
                            form.category_id === category.id
                                ? 'font-medium text-[#4D6952] dark:text-[#C0D5C3]'
                                : 'text-[#5F635C] dark:text-[#C5C6BF]'
                        "
                    >
                        {{ category.name }}
                    </span>
                    <span v-if="!category.is_active" class="shrink-0 text-[10px] text-[#A0A29A]"
                        >已停用</span
                    >
                    <Check
                        v-if="form.category_id === category.id"
                        class="size-3.5 text-[#718B75]"
                    />
                </button>
            </div>

            <div
                v-else
                class="rounded-xl border border-dashed border-[#E2DFD7] px-4 py-6 text-center text-sm text-muted dark:text-[#8E9088] dark:border-[#3C423C]"
            >
                没有可用类目，请先到
                <a
                    href="/categories"
                    class="font-medium text-[#6B866F] underline underline-offset-2"
                    >分类管理</a
                >
                添加或启用类目。
            </div>

            <p v-if="form.errors.category_id" class="mt-2 text-xs text-[#C56F68]">{{
                form.errors.category_id
            }}</p>
        </Card>

        <Card>
            <div class="space-y-2">
                <label
                    for="remark"
                    class="block text-sm font-medium text-[#464B45] dark:text-[#DADAD3]"
                    >备注
                    <span class="ml-1 font-normal text-muted dark:text-[#9B9C94]">可选</span></label
                >
                <Textarea
                    id="remark"
                    v-model="form.remark"
                    placeholder="记下一点补充信息，例如：和朋友一起吃午饭"
                    :maxlength="2000"
                    :rows="3"
                />
                <p v-if="form.errors.remark" class="text-xs text-[#C56F68]">{{
                    form.errors.remark
                }}</p>
            </div>
        </Card>

        <div
            class="sticky bottom-20 z-10 flex items-center justify-end gap-2 rounded-2xl border border-[#EAE8E1]/80 bg-[#FAF9F6]/90 p-2.5 backdrop-blur-md lg:bottom-4 dark:border-[#3C423C]/80 dark:bg-[#1E211E]/90"
        >
            <a
                :href="cancelHref"
                class="inline-flex h-10 items-center justify-center rounded-xl px-4 text-sm font-medium text-muted dark:text-[#777A73] transition hover:bg-[#EEECE6] hover:text-[#30352F] dark:hover:bg-[#30352F] dark:hover:text-[#F2F1EB]"
            >
                取消
            </a>
            <Button
                type="submit"
                size="lg"
                :disabled="form.processing || (!activeCategories.length && !form.category_id)"
            >
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                {{ form.processing ? '正在保存…' : submitLabel }}
            </Button>
        </div>
    </form>
</template>
