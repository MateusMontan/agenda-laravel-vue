<script setup lang="ts">
import { CalendarCheck } from 'lucide-vue-next';
</script>

<template>
    <div class="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
        <CalendarCheck class="size-5" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate font-semibold leading-none">Agenda Exemplo</span>
        <span class="truncate text-xs text-muted-foreground">Barbearia de demonstração</span>
    </div>
</template>
