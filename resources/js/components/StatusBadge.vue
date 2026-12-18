<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { StatusAgendamento } from '@/types';

defineProps<{ status: StatusAgendamento; rotulo: string }>();

const cores: Record<StatusAgendamento, string> = {
    agendado: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200',
    concluido: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
    cancelado: 'bg-neutral-200 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300',
    faltou: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
};
</script>

<template>
    <span :class="cn('inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', cores[status])">{{ rotulo }}</span>
</template>
