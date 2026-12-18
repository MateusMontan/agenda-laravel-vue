<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { moeda, telefone } from '@/lib/formatar';
import { type Agendamento, type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, CircleDollarSign, UserX, Users } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    indicadores: { hoje: number; semana: number; faturamento_mes_centavos: number; clientes: number; taxa_faltas: number };
    semana: { dia: string; rotulo: string; total: number }[];
    deHoje: Agendamento[];
    agora: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Painel', href: '/dashboard' }];

const cartoes = computed(() => [
    { titulo: 'Agendamentos hoje', valor: String(props.indicadores.hoje), detalhe: `${props.indicadores.semana} nos próximos 7 dias`, icone: CalendarDays },
    { titulo: 'Faturamento do mês', valor: moeda(props.indicadores.faturamento_mes_centavos), detalhe: 'atendimentos concluídos', icone: CircleDollarSign },
    { titulo: 'Clientes', valor: String(props.indicadores.clientes), detalhe: 'cadastrados', icone: Users },
    { titulo: 'Faltas no mês', valor: `${props.indicadores.taxa_faltas}%`, detalhe: 'não compareceram', icone: UserX },
]);

const maiorDia = computed(() => Math.max(1, ...props.semana.map((d) => d.total)));

const proximo = computed(() => props.deHoje.find((a) => a.status === 'agendado' && a.fim > props.agora)?.id);
</script>

<template>
    <Head title="Painel" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div v-for="c in cartoes" :key="c.titulo" class="rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between text-sm text-muted-foreground">
                        {{ c.titulo }}
                        <component :is="c.icone" class="size-4" />
                    </div>
                    <div class="mt-2 text-3xl font-semibold tracking-tight">{{ c.valor }}</div>
                    <div class="mt-1 text-xs text-muted-foreground">{{ c.detalhe }}</div>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-5">
                <section class="rounded-xl border bg-card p-5 lg:col-span-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-semibold">Agenda de hoje</h2>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/agenda">Abrir agenda</Link>
                        </Button>
                    </div>

                    <p v-if="deHoje.length === 0" class="py-10 text-center text-sm text-muted-foreground">Nenhum agendamento para hoje.</p>

                    <ul v-else class="divide-y">
                        <li
                            v-for="a in deHoje"
                            :key="a.id"
                            class="flex items-center gap-4 py-3"
                            :class="{ 'opacity-50': a.status === 'cancelado' }"
                        >
                            <div class="w-28 shrink-0 whitespace-nowrap font-mono text-sm tabular-nums">
                                {{ a.hora }}<span class="text-muted-foreground">–{{ a.hora_fim }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-medium">
                                    {{ a.cliente.nome }}
                                    <span v-if="a.id === proximo" class="ml-2 rounded bg-primary px-1.5 py-0.5 text-[10px] font-semibold uppercase text-primary-foreground">próximo</span>
                                </div>
                                <div class="truncate text-xs text-muted-foreground">{{ a.servico.nome }} · {{ telefone(a.cliente.telefone) }}</div>
                            </div>
                            <StatusBadge :status="a.status" :rotulo="a.status_rotulo" />
                        </li>
                    </ul>
                </section>

                <section class="rounded-xl border bg-card p-5 lg:col-span-2">
                    <h2 class="mb-4 font-semibold">Próximos 7 dias</h2>
                    <div class="flex h-56 items-end gap-3">
                        <Link
                            v-for="d in semana"
                            :key="d.dia"
                            :href="`/agenda?dia=${d.dia}`"
                            class="group flex h-full flex-1 flex-col items-center justify-end gap-2"
                            :title="`${d.total} agendamento(s)`"
                        >
                            <span class="text-xs font-medium tabular-nums">{{ d.total }}</span>
                            <div class="flex w-full flex-1 items-end">
                                <div
                                    class="w-full rounded-t-md bg-primary/80 transition group-hover:bg-primary"
                                    :style="{ height: `${Math.max(3, (d.total / maiorDia) * 100)}%` }"
                                />
                            </div>
                            <span class="whitespace-nowrap text-xs text-muted-foreground">{{ d.rotulo }}</span>
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
