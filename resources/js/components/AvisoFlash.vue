<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const page = usePage<SharedData>();
const visivel = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => page.props.flash?.sucesso,
    (mensagem) => {
        if (!mensagem) return;
        visivel.value = true;
        clearTimeout(timer);
        timer = setTimeout(() => (visivel.value = false), 4000);
    },
    { immediate: true },
);
</script>

<template>
    <Transition
        enter-active-class="transition duration-200"
        enter-from-class="translate-y-2 opacity-0"
        leave-active-class="transition duration-200"
        leave-to-class="translate-y-2 opacity-0"
    >
        <div
            v-if="visivel && page.props.flash?.sucesso"
            role="status"
            class="fixed bottom-6 right-6 z-[60] flex max-w-sm items-start gap-2 rounded-lg border bg-background px-4 py-3 text-sm shadow-lg"
        >
            <CheckCircle2 class="mt-0.5 size-4 shrink-0 text-emerald-600" />
            <span>{{ page.props.flash.sucesso }}</span>
        </div>
    </Transition>
</template>
