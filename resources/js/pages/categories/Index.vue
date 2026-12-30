<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Check,
    GripVertical,
    LoaderCircle,
    Pencil,
    Plus,
    Tags,
    Trash2,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';
import Badge from '@/components/ui/Badge.vue';
import Dialog from '@/components/ui/Dialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MergeCategories from '@/components/MergeCategories.vue';
import { useCategoryIcon, categoryColors } from '@/composables/useCategoryIcon';
import type { Category, PageProps } from '@/types';

const props = defineProps<
    PageProps & {
        categories: Category[];
        iconOptions: string[];
        colorOptions: string[];
        canWrite: boolean;
    }
>();

const editorOpen = ref(false);
const editingCategory = ref<Category | null>(null);
const deleteTarget = ref<Category | null>(null);
const deleting = ref(false);
const reordering = ref(false);

const form = useForm({
    name: '',
    icon: 'Ellipsis',
    color: categoryColors[0],
});

const sortedCategories = computed(() => [...props.categories].sort((a, b) => a.sort - b.sort));
const activeCount = computed(
    () => props.categories.filter((category) => category.is_active).length,
);
const usedCount = computed(
    () => props.categories.filter((category) => (category.transactions_count ?? 0) > 0).length,
);

const colorOptions = computed(() =>
    Array.from(new Set([...props.colorOptions, ...categoryColors])),
);

function openCreate() {
    editingCategory.value = null;
    form.reset();
    form.clearErrors();
    form.name = '';
    form.icon = 'Ellipsis';
    form.color = categoryColors[0];
    editorOpen.value = true;
}

function openEdit(category: Category) {
    editingCategory.value = category;
    form.clearErrors();
    form.name = category.name;
    form.icon = category.icon;
    form.color = category.color;
    editorOpen.value = true;
}

function saveCategory() {
    if (editingCategory.value) {
        form.put(`/categories/${editingCategory.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                editorOpen.value = false;
                editingCategory.value = null;
            },
        });
    } else {
        form.post('/categories', {
            preserveScroll: true,
            onSuccess: () => {
                editorOpen.value = false;
                form.reset();
            },
        });
    }
}

function toggleCategory(category: Category) {
    router.post(`/categories/${category.id}/toggle`, {}, { preserveScroll: true });
}

function askDelete(category: Category) {
    deleteTarget.value = category;
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/categories/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

function moveCategory(index: number, direction: -1 | 1) {
    const targetIndex = index + direction;
    if (targetIndex < 0 || targetIndex >= sortedCategories.value.length) return;

    const reordered = [...sortedCategories.value];
    [reordered[index], reordered[targetIndex]] = [reordered[targetIndex], reordered[index]];

    reordering.value = true;
    router.post(
        '/categories/reorder',
        {
            ids: reordered.map((category) => category.id),
        },
        {
            preserveScroll: true,
            onFinish: () => {
                reordering.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="分类管理" />
    <AppLayout>
        <div class="space-y-6">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1
                        class="flex items-center gap-2 text-[28px] font-semibold tracking-[-0.04em] text-[#30352F] sm:text-[32px] dark:text-[#F2F1EB]"
                    >
                        <Tags />
                        分类管理
                    </h1>
                    <p class="mt-1.5 text-sm text-muted dark:text-[#898A83]"
                        >整理你的消费分类，让每一笔都能归到合适的位置。</p
                    >
                </div>
                <div v-if="canWrite" class="flex shrink-0 gap-2">
                    <MergeCategories
                        v-if="categories.length > 1 && activeCount > 0"
                        :categories="sortedCategories"
                    />
                    <Button size="lg" class="flex-1 sm:flex-none" @click="openCreate">
                        <Plus class="size-4" />
                        新增分类
                    </Button>
                </div>
            </header>

            <div class="grid grid-cols-3 gap-3">
                <Card padding="sm" class="sm:p-4">
                    <p class="text-[11px] text-muted dark:text-[#92948C]">分类总数</p>
                    <p
                        class="mt-1.5 text-xl font-semibold tabular-nums text-[#3C413B] dark:text-[#E2E1DA]"
                        >{{ categories.length }}</p
                    >
                </Card>
                <Card padding="sm" class="sm:p-4">
                    <p class="text-[11px] text-muted dark:text-[#92948C]">启用中</p>
                    <p
                        class="mt-1.5 text-xl font-semibold tabular-nums text-[#3C413B] dark:text-[#E2E1DA]"
                        >{{ activeCount }}</p
                    >
                </Card>
                <Card padding="sm" class="sm:p-4">
                    <p class="text-[11px] text-muted dark:text-[#92948C]">已有记录</p>
                    <p
                        class="mt-1.5 text-xl font-semibold tabular-nums text-[#3C413B] dark:text-[#E2E1DA]"
                        >{{ usedCount }}</p
                    >
                </Card>
            </div>

            <EmptyState
                v-if="categories.length === 0"
                :icon="Tags"
                title="还没有分类"
                description="新增第一个分类，开始整理你的消费。"
            >
                <template #action>
                    <Button v-if="canWrite" @click="openCreate"
                        ><Plus class="size-4" />新增分类</Button
                    >
                </template>
            </EmptyState>

            <div v-else class="space-y-2">
                <p class="px-1 text-xs text-muted dark:text-[#92948C]"
                    >排序会同步影响记账和筛选中的显示顺序。</p
                >
                <Card padding="none" class="overflow-hidden">
                    <div
                        v-for="(category, index) in sortedCategories"
                        :key="category.id"
                        class="group flex items-center gap-3 border-b border-[#F2F0EB] px-4 py-3.5 last:border-b-0 sm:px-5 dark:border-[#353A35]"
                        :class="!category.is_active ? 'bg-[#FAF9F6]/60 dark:bg-[#232723]/50' : ''"
                    >
                        <span
                            class="hidden cursor-default text-[#C1C3BB] sm:block"
                            title="使用上下按钮调整排序"
                        >
                            <GripVertical class="size-4" />
                        </span>
                        <CategoryIcon
                            :icon="category.icon"
                            :color="category.color"
                            :muted="!category.is_active"
                        />
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p
                                    class="truncate text-sm font-medium"
                                    :class="
                                        category.is_active
                                            ? 'text-[#414640] dark:text-[#DEDED7]'
                                            : 'text-[#969890]'
                                    "
                                    >{{ category.name }}</p
                                >
                                <Badge v-if="!category.is_active" variant="neutral">已停用</Badge>
                                <Badge v-if="(category.transactions_count ?? 0) > 0" variant="sage">
                                    {{ category.transactions_count }} 笔记录
                                </Badge>
                            </div>
                            <p class="mt-1 text-[11px] text-muted dark:text-[#989A92]">
                                {{
                                    category.is_active
                                        ? '可用于新增记账'
                                        : '历史记录仍保留，不能用于新增'
                                }}
                            </p>
                        </div>

                        <div v-if="canWrite" class="flex items-center gap-1">
                            <button
                                type="button"
                                class="hidden size-8 items-center justify-center rounded-lg text-[#A0A29A] transition hover:bg-[#F0EEE8] hover:text-[#5A5F58] disabled:opacity-30 sm:inline-flex dark:hover:bg-[#30352F]"
                                :disabled="index === 0 || reordering"
                                aria-label="上移"
                                @click="moveCategory(index, -1)"
                            >
                                <ArrowUp class="size-3.5" />
                            </button>
                            <button
                                type="button"
                                class="hidden size-8 items-center justify-center rounded-lg text-[#A0A29A] transition hover:bg-[#F0EEE8] hover:text-[#5A5F58] disabled:opacity-30 sm:inline-flex dark:hover:bg-[#30352F]"
                                :disabled="index === sortedCategories.length - 1 || reordering"
                                aria-label="下移"
                                @click="moveCategory(index, 1)"
                            >
                                <ArrowDown class="size-3.5" />
                            </button>

                            <button
                                type="button"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:ring-2 focus-visible:ring-[#718B75]/30"
                                :class="
                                    category.is_active
                                        ? 'bg-[#718B75]'
                                        : 'bg-[#D8D6CE] dark:bg-[#454A44]'
                                "
                                :aria-label="category.is_active ? '停用分类' : '启用分类'"
                                :aria-checked="category.is_active"
                                role="switch"
                                @click="toggleCategory(category)"
                            >
                                <span
                                    class="block size-4 rounded-full bg-white shadow-sm transition-transform"
                                    :class="
                                        category.is_active ? 'translate-x-5' : 'translate-x-0.5'
                                    "
                                />
                            </button>

                            <button
                                type="button"
                                class="inline-flex size-8 items-center justify-center rounded-lg text-[#8F9189] transition hover:bg-[#F0EEE8] hover:text-[#526D57] dark:hover:bg-[#30352F]"
                                aria-label="编辑分类"
                                @click="openEdit(category)"
                            >
                                <Pencil class="size-3.5" />
                            </button>
                            <button
                                type="button"
                                class="inline-flex size-8 items-center justify-center rounded-lg text-[#A1A39B] transition hover:bg-[#FBECEA] hover:text-[#CB7770] dark:hover:bg-[#3D2B29]"
                                title="删除分类"
                                @click="askDelete(category)"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>
                    </div>
                </Card>
            </div>
        </div>

        <Dialog
            :open="editorOpen"
            :title="editingCategory ? '编辑分类' : '新增分类'"
            :description="
                editingCategory ? '修改分类的名称、图标和颜色。' : '添加一个新的消费分类。'
            "
            size="md"
            @update:open="editorOpen = $event"
        >
            <form class="space-y-5" @submit.prevent="saveCategory">
                <div class="space-y-2">
                    <label
                        for="category-name"
                        class="block text-sm font-medium text-[#464B45] dark:text-[#DADAD3]"
                        >分类名称</label
                    >
                    <input
                        id="category-name"
                        v-model="form.name"
                        type="text"
                        maxlength="30"
                        placeholder="例如：咖啡"
                        class="h-10 w-full rounded-xl border border-control-line bg-white px-3.5 text-sm text-[#30352F] outline-none transition placeholder:text-muted focus:border-[#718B75] focus:ring-2 focus:ring-[#718B75]/15 dark:border-[#3C423C] dark:bg-[#272B27] dark:text-[#F2F1EB]"
                        :class="form.errors.name ? 'border-[#CB7770]' : ''"
                    />
                    <p v-if="form.errors.name" class="text-xs text-[#C56F68]">{{
                        form.errors.name
                    }}</p>
                </div>

                <div class="space-y-2.5">
                    <label class="block text-sm font-medium text-[#464B45] dark:text-[#DADAD3]"
                        >图标</label
                    >
                    <div class="grid grid-cols-6 gap-1.5 sm:grid-cols-9">
                        <button
                            v-for="iconName in iconOptions"
                            :key="iconName"
                            type="button"
                            class="flex aspect-square items-center justify-center rounded-xl border transition"
                            :class="
                                form.icon === iconName
                                    ? 'border-[#718B75] bg-[#E9EFE8] text-[#5E7A63] dark:bg-[#344238] dark:text-[#B7CFBB]'
                                    : 'border-[#EAE8E1] text-[#85877F] hover:bg-[#F5F4EF] dark:border-[#3C423C] dark:hover:bg-[#30352F]'
                            "
                            :title="iconName"
                            @click="form.icon = iconName"
                        >
                            <component :is="useCategoryIcon(iconName)" class="size-[18px]" />
                        </button>
                    </div>
                    <p v-if="form.errors.icon" class="text-xs text-[#C56F68]">{{
                        form.errors.icon
                    }}</p>
                </div>

                <div class="space-y-2.5">
                    <label class="block text-sm font-medium text-[#464B45] dark:text-[#DADAD3]"
                        >颜色</label
                    >
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="color in colorOptions"
                            :key="color"
                            type="button"
                            class="flex size-8 items-center justify-center rounded-full border-2 transition"
                            :class="
                                form.color.toUpperCase() === color.toUpperCase()
                                    ? 'border-[#30352F] scale-110 dark:border-white'
                                    : 'border-transparent hover:scale-105'
                            "
                            :style="{ backgroundColor: color }"
                            :aria-label="`选择颜色 ${color}`"
                            @click="form.color = color"
                        >
                            <Check
                                v-if="form.color.toUpperCase() === color.toUpperCase()"
                                class="size-3.5 text-white"
                            />
                        </button>
                    </div>
                    <p v-if="form.errors.color" class="text-xs text-[#C56F68]">{{
                        form.errors.color
                    }}</p>
                </div>

                <div class="flex items-center gap-3 rounded-xl bg-[#F7F6F1] p-3 dark:bg-[#30352F]">
                    <CategoryIcon :icon="form.icon" :color="form.color" />
                    <div>
                        <p class="text-xs text-muted dark:text-[#92948C]">预览</p>
                        <p class="mt-0.5 text-sm font-medium text-[#414640] dark:text-[#DEDED7]">{{
                            form.name || '分类名称'
                        }}</p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <Button type="button" variant="outline" @click="editorOpen = false"
                        >取消</Button
                    >
                    <Button type="submit" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                        {{ editingCategory ? '保存修改' : '添加分类' }}
                    </Button>
                </div>
            </form>
        </Dialog>

        <Dialog
            :open="Boolean(deleteTarget)"
            title="删除这个分类？"
            :description="
                deleteTarget ? `「${deleteTarget.name}」分类将被删除，历史消费记录仍会保留。` : ''
            "
            @update:open="deleteTarget = $event ? deleteTarget : null"
        >
            <div class="flex justify-end gap-2">
                <Button variant="outline" @click="deleteTarget = null">取消</Button>
                <Button variant="danger" :disabled="deleting" @click="confirmDelete">
                    {{ deleting ? '正在删除…' : '确认删除' }}
                </Button>
            </div>
        </Dialog>
    </AppLayout>
</template>
