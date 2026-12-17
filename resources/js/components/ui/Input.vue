<script setup lang="ts">
import { ref } from 'vue';
import { cn } from '@/lib/utils';

withDefaults(defineProps<{
    modelValue?: string | number;
    type?: string;
    placeholder?: string;
    class?: string;
    required?: boolean;
    disabled?: boolean;
    min?: string | number;
    max?: string | number;
    step?: string | number;
    autocomplete?: string;
    name?: string;
    id?: string;
    autofocus?: boolean;
}>(), {
    type: 'text',
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const model = defineModel<string | number | undefined>();
const inputRef = ref<HTMLInputElement | null>(null);

defineExpose({
    focus: () => inputRef.value?.focus(),
});
</script>

<template>
    <input
        ref="inputRef"
        v-model="model"
        :type="type"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :min="min"
        :max="max"
        :step="step"
        :autocomplete="autocomplete"
        :name="name"
        :id="id"
        :autofocus="autofocus"
        :class="cn(
            'h-10 w-full rounded-xl border border-control-line bg-white px-3.5 text-sm text-[#30352F] outline-none transition placeholder:text-muted focus:border-[#718B75] focus:ring-2 focus:ring-[#718B75]/15 disabled:cursor-not-allowed disabled:opacity-55 dark:border-[#3C423C] dark:bg-[#272B27] dark:text-[#F2F1EB] dark:placeholder:text-[#777A73]',
            $props.class,
        )"
    >
</template>
