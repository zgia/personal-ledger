import { onBeforeUnmount, onMounted, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { PageProps } from '@/types';

export function useFlash() {
    const page = usePage<PageProps>();
    const visible = ref(false);
    const message = ref('');
    const type = ref<'success' | 'error'>('success');
    let timeout: ReturnType<typeof setTimeout> | undefined;

    const consume = () => {
        const flash = page.props.flash;
        const next = flash.success ?? flash.error;
        if (!next) return;

        message.value = next;
        type.value = flash.error ? 'error' : 'success';
        visible.value = true;
        clearTimeout(timeout);
        timeout = setTimeout(() => {
            visible.value = false;
        }, 3200);
    };

    onMounted(consume);
    watch(() => [page.props.flash.success, page.props.flash.error], consume);
    const unsubscribe = router.on('success', consume);

    onBeforeUnmount(() => {
        clearTimeout(timeout);
        unsubscribe();
    });

    return { visible, message, type };
}
