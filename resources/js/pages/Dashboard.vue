<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { corDoServico } from '@/lib/agenda';
import { moeda, paraData, telefone } from '@/lib/formatar';
import { type Agendamento, type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, CalendarX2, ChartNoAxesColumn, CircleDollarSign, Clock, Phone, UserX, Users } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    indicadores: { hoje: number; semana: number; faturamento_mes_centavos: number; clientes: number; taxa_faltas: number };
    semana: { dia: string; rotulo: string; total: number }[];
    deHoje: Agendamento[];
    agora: string;
    proximoCliente: (Agendamento & { em_minutos: number }) | null;
    receitaPorServico: { id: number; nome: string; atendimentos: number; total_centavos: number; percentual: number }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Painel', href: '/dashboard' }];

const cartoes = computed(() => [
    {
        titulo: 'Agendamentos hoje',
        valor: String(props.indicadores.hoje),
        detalhe: `${props.indicadores.semana} nos próximos 7 dias`,
        icone: CalendarDays,
    },
    {
        titulo: 'Faturamento do mês',
        valor: moeda(props.indicadores.faturamento_mes_centavos),
        detalhe: 'atendimentos concluídos',
        icone: CircleDollarSign,
    },
    { titulo: 'Clientes', valor: String(props.indicadores.clientes), detalhe: 'cadastrados', icone: Users },
    { titulo: 'Faltas no mês', valor: `${props.indicadores.taxa_faltas}%`, detalhe: 'não compareceram', icone: UserX },
]);

const maiorDia = computed(() => Math.max(1, ...props.semana.map((d) => d.total)));

const semanaVazia = computed(() => props.semana.every((d) => d.total === 0));
const hojeYmd = computed(() => props.agora.slice(0, 10));

const mesAtual = computed(() => new Intl.DateTimeFormat('pt-BR', { month: 'long' }).format(paraData(hojeYmd.value)));
const totalMes = computed(() => props.receitaPorServico.reduce((t, s) => t + s.total_centavos, 0));

/** "Hoje, 15:30" / "Amanhã, 09:00" / "Segunda, 21/12 às 09:00" */
const quandoProximo = computed(() => {
    const a = props.proximoCliente;
    if (!a) return '';
    const amanha = new Date(paraData(hojeYmd.value).getTime());
    amanha.setDate(amanha.getDate() + 1);
    if (a.data === hojeYmd.value) return `Hoje, ${a.hora}`;
    if (a.data === `${amanha.getFullYear()}-${String(amanha.getMonth() + 1).padStart(2, '0')}-${String(amanha.getDate()).padStart(2, '0')}`)
        return `Amanhã, ${a.hora}`;
    const dia = new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: '2-digit', month: '2-digit' }).format(paraData(a.data));
    return `${dia.charAt(0).toUpperCase()}${dia.slice(1)} às ${a.hora}`;
});

const faltaPara = computed(() => {
    const min = props.proximoCliente?.em_minutos;
    if (min === undefined) return '';
    if (min < 1) return 'agora';
    if (min < 60) return `em ${min} min`;
    if (min < 24 * 60) return `em ${Math.floor(min / 60)}h${String(min % 60).padStart(2, '0')}`;
    const dias = Math.floor(min / (24 * 60));
    return `em ${dias} ${dias === 1 ? 'dia' : 'dias'}`;
});
</script>

<template>
    <Head title="Painel" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-w-0 flex-1 flex-col gap-4 p-4">
            <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                <div v-for="c in cartoes" :key="c.titulo" class="rounded-xl border bg-card p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-2 text-sm text-muted-foreground">
                        {{ c.titulo }}
                        <component :is="c.icone" class="size-4" />
                    </div>
                    <div class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">{{ c.valor }}</div>
                    <div class="mt-1 text-xs text-muted-foreground">{{ c.detalhe }}</div>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-5 lg:grid-rows-[auto_1fr]">
                <section
                    class="min-w-0 rounded-xl bg-primary p-5 text-primary-foreground dark:border dark:border-primary/40 dark:bg-[hsl(335_50%_20%)] dark:text-foreground lg:col-span-2 lg:col-start-4 lg:row-start-1"
                    aria-labelledby="titulo-proximo"
                >
                    <h2 id="titulo-proximo" class="flex items-center gap-2 text-sm font-medium opacity-90">
                        <Clock class="size-4" aria-hidden="true" /> Próximo cliente
                    </h2>

                    <template v-if="proximoCliente">
                        <p class="mt-3 truncate text-2xl font-semibold tracking-tight">{{ proximoCliente.cliente.nome }}</p>
                        <p class="mt-0.5 truncate text-sm opacity-90">
                            {{ proximoCliente.servico.nome }} · {{ moeda(proximoCliente.preco_centavos) }}
                        </p>
                        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-4 gap-y-3">
                            <div>
                                <p class="text-lg font-semibold tabular-nums">{{ quandoProximo }}</p>
                                <p class="text-sm opacity-90">{{ faltaPara }} · {{ proximoCliente.hora }}–{{ proximoCliente.hora_fim }}</p>
                            </div>
                            <Button variant="secondary" size="sm" class="h-11 sm:h-9" as-child>
                                <Link :href="`/agenda?dia=${proximoCliente.data}`">Ver na agenda <ArrowRight /></Link>
                            </Button>
                        </div>
                        <p class="mt-3 flex items-center gap-1.5 border-t border-white/25 pt-3 text-sm tabular-nums opacity-90">
                            <Phone class="size-3.5" aria-hidden="true" /> {{ telefone(proximoCliente.cliente.telefone) }}
                        </p>
                    </template>
                    <template v-else>
                        <p class="mt-3 text-lg font-semibold">Nenhum atendimento à frente</p>
                        <p class="mt-1 text-sm opacity-90">Quando houver um horário marcado, o próximo cliente aparece aqui.</p>
                        <Button variant="secondary" size="sm" class="mt-4 h-11 sm:h-9" as-child><Link href="/agenda">Abrir agenda</Link></Button>
                    </template>
                </section>

                <section class="min-w-0 rounded-xl border bg-card p-5 lg:col-span-3 lg:col-start-1 lg:row-span-2 lg:row-start-1">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-semibold">Agenda de hoje</h2>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/agenda">Abrir agenda</Link>
                        </Button>
                    </div>

                    <div v-if="deHoje.length === 0" class="flex flex-col items-center gap-3 py-10 text-center">
                        <span class="grid size-12 place-items-center rounded-full bg-accent text-accent-foreground"
                            ><CalendarX2 class="size-6" aria-hidden="true"
                        /></span>
                        <div>
                            <p class="font-medium">Dia livre por aqui</p>
                            <p class="text-sm text-muted-foreground">Nenhum agendamento para hoje.</p>
                        </div>
                        <Button size="sm" as-child><Link href="/agenda">Marcar um horário</Link></Button>
                    </div>

                    <ul v-else class="divide-y">
                        <li
                            v-for="a in deHoje"
                            :key="a.id"
                            class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3 sm:flex-nowrap"
                            :class="{ 'opacity-60': a.status === 'cancelado' }"
                        >
                            <div class="shrink-0 whitespace-nowrap font-mono text-sm tabular-nums sm:w-28">
                                {{ a.hora }}<span class="text-muted-foreground">–{{ a.hora_fim }}</span>
                            </div>
                            <div class="order-last min-w-0 basis-full sm:order-none sm:flex-1 sm:basis-0">
                                <div class="truncate font-medium">
                                    {{ a.cliente.nome }}
                                    <span
                                        v-if="a.id === proximoCliente?.id"
                                        class="ml-2 rounded bg-primary px-1.5 py-0.5 text-[10px] font-semibold uppercase text-primary-foreground"
                                        >próximo</span
                                    >
                                </div>
                                <div class="flex items-center gap-1.5 truncate text-xs text-muted-foreground">
                                    <span
                                        class="h-3 w-1 shrink-0 rounded-sm"
                                        :style="{ backgroundColor: corDoServico(a.servico_id) }"
                                        aria-hidden="true"
                                    />
                                    {{ a.servico.nome }} · {{ telefone(a.cliente.telefone) }}
                                </div>
                            </div>
                            <StatusBadge :status="a.status" :rotulo="a.status_rotulo" class="ml-auto sm:ml-0" />
                        </li>
                    </ul>
                </section>

                <section class="flex min-w-0 flex-col rounded-xl border bg-card p-5 lg:col-span-2 lg:col-start-4 lg:row-start-2">
                    <h2 class="mb-4 font-semibold">Próximos 7 dias</h2>
                    <div class="relative flex min-h-40 flex-1 items-stretch gap-2 sm:gap-3">
                        <Link
                            v-for="d in semana"
                            :key="d.dia"
                            :href="`/agenda?dia=${d.dia}`"
                            class="group flex min-w-0 flex-1 flex-col items-center justify-end gap-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            :title="`${d.total} agendamento(s)`"
                            :aria-label="`${d.rotulo}: ${d.total} agendamento(s)`"
                        >
                            <span class="text-xs font-medium tabular-nums">{{ d.total }}</span>
                            <div class="flex w-full flex-1 items-end">
                                <div
                                    class="w-full rounded-t-md transition-colors"
                                    :class="d.total === 0 ? 'bg-border' : 'bg-primary/80 group-hover:bg-primary'"
                                    :style="{ height: d.total === 0 ? '3px' : `${Math.max(6, (d.total / maiorDia) * 100)}%` }"
                                />
                            </div>
                            <span class="whitespace-nowrap text-xs text-muted-foreground">{{ d.rotulo }}</span>
                        </Link>
                    </div>
                    <p v-if="semanaVazia" class="mt-3 text-center text-sm text-muted-foreground">Nenhum agendamento nos próximos 7 dias.</p>
                </section>
            </div>

            <section class="rounded-xl border bg-card p-5" aria-labelledby="titulo-servicos">
                <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                    <div>
                        <h2 id="titulo-servicos" class="font-semibold">Faturamento por serviço</h2>
                        <p class="text-xs text-muted-foreground">Atendimentos concluídos em {{ mesAtual }}</p>
                    </div>
                    <p v-if="receitaPorServico.length" class="text-sm text-muted-foreground">
                        Total <span class="font-semibold tabular-nums text-foreground">{{ moeda(totalMes) }}</span>
                    </p>
                </div>

                <div v-if="receitaPorServico.length === 0" class="flex flex-col items-center gap-3 py-8 text-center">
                    <span class="grid size-12 place-items-center rounded-full bg-accent text-accent-foreground"
                        ><ChartNoAxesColumn class="size-6" aria-hidden="true"
                    /></span>
                    <div>
                        <p class="font-medium">Nenhum atendimento concluído em {{ mesAtual }}</p>
                        <p class="max-w-sm text-sm text-muted-foreground">
                            O faturamento de cada serviço aparece aqui assim que você marca atendimentos como concluídos na agenda.
                        </p>
                    </div>
                </div>

                <ul v-else class="grid gap-x-10 gap-y-4 md:grid-cols-2">
                    <li v-for="s in receitaPorServico" :key="s.id">
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="flex min-w-0 items-center gap-2 font-medium">
                                <span class="h-3.5 w-1.5 shrink-0 rounded-sm" :style="{ backgroundColor: corDoServico(s.id) }" aria-hidden="true" />
                                <span class="truncate">{{ s.nome }}</span>
                            </span>
                            <span class="shrink-0 font-semibold tabular-nums">{{ moeda(s.total_centavos) }}</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                            <div
                                class="h-full rounded-full"
                                :style="{ width: `${Math.max(2, s.percentual)}%`, backgroundColor: corDoServico(s.id) }"
                            />
                        </div>
                        <p class="mt-1 text-xs tabular-nums text-muted-foreground">
                            {{ s.atendimentos }} {{ s.atendimentos === 1 ? 'atendimento' : 'atendimentos' }} · {{ s.percentual }}% do total
                        </p>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
