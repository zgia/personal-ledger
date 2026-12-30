<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Merge } from '@lucide/vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Dialog from '@/components/ui/Dialog.vue';
import type { Category } from '@/types';

const props = defineProps<{ categories: Category[] }>();
const open = ref(false);
const form = useForm({
    target_id: null as number | null,
    source_ids: [] as number[],
});
const targets = computed(() => props.categories.filter((category) => category.is_active));
const sources = computed(() =>
    props.categories.filter((category) => category.id !== form.target_id),
);
const selected = computed(() =>
    sources.value.filter((category) => form.source_ids.includes(category.id)),
);
const count = computed(() =>
    selected.value.reduce((sum, category) => sum + (category.transactions_count ?? 0), 0),
);

function openDialog() {
    form.reset();
    form.clearErrors();
    open.value = true;
}

function merge() {
    if (!form.target_id || !selected.value.length || form.processing) return;
    form.post('/categories/merge', {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
        onError: () => form.reset(),
    });
}
</script>

<template>
    <Button variant="outline" size="lg" class="flex-1 sm:flex-none" @click="openDialog">
        <Merge />
        合并分类
    </Button>
    <Dialog
        :open="open"
        title="合并分类"
        description="选中的分类会被移除，消费记录会移入保留的分类。合并后无法撤销。"
        @update:open="!form.processing && (open = $event)"
    >
        <form class="space-y-4 text-sm text-[#414640] dark:text-[#DEDED7]" @submit.prevent="merge">
            <div class="space-y-2">
                <label for="merge-target" class="font-medium">保留的分类</label>
                <select
                    id="merge-target"
                    v-model="form.target_id"
                    class="h-10 w-full rounded-xl border border-control-line bg-white px-3 focus:border-[#718B75] dark:border-[#3C423C] dark:bg-[#272B27]"
                    :disabled="form.processing"
                    required
                    @change="
                        form.source_ids = form.source_ids.filter((id) => id !== form.target_id)
                    "
                >
                    <option disabled :value="null">请选择一个启用中的分类</option>
                    <option v-for="category in targets" :key="category.id" :value="category.id">
                        {{ category.name }}（{{ category.transactions_count ?? 0 }} 笔）
                    </option>
                </select>
            </div>
            <fieldset class="min-w-0" :disabled="form.processing">
                <legend class="mb-2 font-medium">待合并的分类（可多选）</legend>
                <div
                    class="max-h-[32dvh] divide-y divide-[#F2F0EB] overflow-y-auto rounded-xl border border-control-line dark:divide-[#353A35] dark:border-[#3C423C]"
                >
                    <label
                        v-for="category in sources"
                        :key="category.id"
                        class="flex cursor-pointer items-center gap-2.5 px-3 py-2 hover:bg-[#FAF9F6] has-checked:bg-[#E9EFE8] dark:hover:bg-[#30352F] dark:has-checked:bg-[#344238]"
                    >
                        <input
                            v-model="form.source_ids"
                            type="checkbox"
                            :value="category.id"
                            class="size-4 shrink-0 accent-sage-strong"
                        />
                        <CategoryIcon :icon="category.icon" :color="category.color" size="sm" />
                        <span class="min-w-0 flex-1 break-all">{{ category.name }}</span>
                        <Badge v-if="!category.is_active" variant="neutral">已停用</Badge>
                        <span class="shrink-0 text-xs tabular-nums"
                            >{{ category.transactions_count ?? 0 }} 笔</span
                        >
                    </label>
                </div>
            </fieldset>
            <p v-if="form.hasErrors" role="alert" class="text-[#C56F68]">{{
                Object.values(form.errors)[0]
            }}</p>
            <p aria-live="polite"
                >已选 {{ selected.length }} 个分类，将迁移 {{ count }} 笔消费记录。</p
            >
            <div class="flex justify-end gap-2">
                <Button variant="outline" :disabled="form.processing" @click="open = false"
                    >取消</Button
                >
                <Button
                    type="submit"
                    :disabled="!form.target_id || !selected.length || form.processing"
                >
                    {{ form.processing ? '正在合并…' : '确认合并' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
