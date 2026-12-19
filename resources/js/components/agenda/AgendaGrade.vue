<script setup lang="ts">
import { corDoServico, iconeStatus, minutos, paraHora } from '@/lib/agenda';
import { paraData, paraYmd } from '@/lib/formatar';
import { cn } from '@/lib/utils';
import { type Agendamento } from '@/types';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps<{
    dia: string;
    dias: { data: string; aberto: boolean }[];
    agendamentos: Agendamento[];
    expediente: { abertura: string; fechamento: string };
}>();

const emit = defineEmits<{
    novo: [data: string, hora: string];
    abrir: [agendamento: Agendamento];
    irDia: [data: string];
}>();

const PX_POR_MINUTO = 1.8;
const COLUNA_MIN = '7rem';

const abertura = computed(() => minutos(props.expediente.abertura));
const fechamento = computed(() => minutos(props.expediente.fechamento));
const altura = computed(() => (fechamento.value - abertura.value) * PX_POR_MINUTO);
const horas = computed(() => {
    const lista: string[] = [];
    for (let m = abertura.value; m < fechamento.value; m += 60) lista.push(paraHora(m));
    return lista;
});

const semana = computed(() => props.dias.length > 1);
const colunas = computed(() => ({
    gridTemplateColumns: `3.5rem repeat(${props.dias.length}, minmax(${semana.value ? COLUNA_MIN : '0px'}, 1fr))`,
}));
const larguraMinima = computed(() => (semana.value ? `calc(3.5rem + ${props.dias.length} * ${COLUNA_MIN})` : undefined));

// Cancelados liberam o horário e ficam fora da linha do tempo.
const porDia = computed(() => {
    const mapa = new Map<string, Agendamento[]>();
    for (const a of props.agendamentos) {
        if (a.status === 'cancelado') continue;
        mapa.set(a.data, [...(mapa.get(a.data) ?? []), a]);
    }
    return mapa;
});

function posicao(a: Agendamento) {
    const inicio = minutos(a.hora) - abertura.value;
    const fim = minutos(a.hora_fim) - abertura.value;
    return { top: `${inicio * PX_POR_MINUTO}px`, height: `${Math.max(fim - inicio, 15) * PX_POR_MINUTO - 2}px` };
}

/** Quanto espaço o bloco tem: decide o que cabe dentro dele. */
function tamanho(a: Agendamento): 'minimo' | 'medio' | 'cheio' {
    const h = (minutos(a.hora_fim) - minutos(a.hora)) * PX_POR_MINUTO;
    return h < 40 ? 'minimo' : h < 70 ? 'medio' : 'cheio';
}

function estiloBloco(a: Agendamento) {
    const cor = corDoServico(a.servico_id);
    return {
        ...posicao(a),
        borderLeftColor: cor,
        backgroundColor: `color-mix(in srgb, ${cor} 15%, hsl(var(--card)))`,
    };
}

// ---- linha do horário atual
const agora = ref(new Date());
let relogio: number | undefined;
onMounted(() => (relogio = window.setInterval(() => (agora.value = new Date()), 30_000)));
onUnmounted(() => window.clearInterval(relogio));

const hoje = computed(() => paraYmd(agora.value));
const minutoAtual = computed(() => agora.value.getHours() * 60 + agora.value.getMinutes());
const linhaAgora = computed(() =>
    minutoAtual.value >= abertura.value && minutoAtual.value < fechamento.value ? (minutoAtual.value - abertura.value) * PX_POR_MINUTO : null,
);

// ---- em telas estreitas a semana rola para o lado: deixa o dia escolhido à vista
const quadro = ref<HTMLElement | null>(null);
function mostrarDia() {
    const el = quadro.value;
    if (!el || !semana.value) return;
    const coluna = el.querySelector<HTMLElement>(`[data-dia="${props.dia}"]`);
    const horarios = el.querySelector<HTMLElement>('[data-horarios]');
    if (!coluna || !horarios) return;
    el.scrollLeft += coluna.getBoundingClientRect().left - horarios.getBoundingClientRect().right;
}
onMounted(mostrarDia);
watch(() => [props.dia, props.dias.length], mostrarDia, { flush: 'post' });

// ---- clique e destaque em horário livre
const destaque = ref<{ data: string; minuto: number } | null>(null);

function minutoDoClique(evento: MouseEvent) {
    const alvo = evento.currentTarget as HTMLElement;
    const y = evento.clientY - alvo.getBoundingClientRect().top;
    const minuto = abertura.value + Math.floor(y / PX_POR_MINUTO / 15) * 15;
    return Math.min(Math.max(minuto, abertura.value), fechamento.value - 15);
}

function aoMover(evento: MouseEvent, data: string) {
    if (evento.target !== evento.currentTarget) {
        destaque.value = null;
        return;
    }
    destaque.value = { data, minuto: minutoDoClique(evento) };
}

function aoClicar(evento: MouseEvent, data: string) {
    if (evento.target !== evento.currentTarget) return;
    emit('novo', data, paraHora(minutoDoClique(evento)));
}

function nomeDoDia(data: string) {
    return new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' }).format(paraData(data));
}

const rotuloSemana = (data: string) => new Intl.DateTimeFormat('pt-BR', { weekday: 'short' }).format(paraData(data)).replace('.', '');
const numeroDoDia = (data: string) => String(paraData(data).getDate());

function rotuloBloco(a: Agendamento) {
    return `${a.cliente.nome}, ${a.servico.nome}, das ${a.hora} às ${a.hora_fim}, ${a.status_rotulo}`;
}
</script>

<template>
    <div ref="quadro" class="overflow-x-auto rounded-xl border bg-card">
        <div :style="{ minWidth: larguraMinima }">
            <!-- Cabeçalho dos dias (só na semana) -->
            <div v-if="semana" class="grid border-b" :style="colunas">
                <div class="sticky left-0 z-30 bg-card" />
                <div v-for="d in dias" :key="d.data" class="border-l px-1 py-2 text-center" :class="{ 'bg-muted/60': !d.aberto }">
                    <button
                        type="button"
                        class="mx-auto flex min-h-11 w-full max-w-24 flex-col items-center justify-center rounded-md px-2 py-1 text-xs capitalize outline-none transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring"
                        :aria-label="`Ver o dia: ${nomeDoDia(d.data)}${d.aberto ? '' : ' (fechado)'}`"
                        :aria-current="d.data === hoje ? 'date' : undefined"
                        @click="emit('irDia', d.data)"
                    >
                        <span class="text-muted-foreground">{{ rotuloSemana(d.data) }}</span>
                        <span
                            :class="
                                cn(
                                    'mt-0.5 grid size-8 place-items-center rounded-full text-base font-semibold tabular-nums',
                                    d.data === hoje && 'bg-primary text-primary-foreground',
                                )
                            "
                            >{{ numeroDoDia(d.data) }}</span
                        >
                    </button>
                    <div v-if="!d.aberto" class="mt-0.5 text-[11px] font-medium uppercase tracking-wide text-muted-foreground">Fechado</div>
                </div>
            </div>

            <!-- Corpo -->
            <div class="grid" :style="colunas">
                <div data-horarios class="sticky left-0 z-30 select-none bg-card" :style="{ height: `${altura}px` }" aria-hidden="true">
                    <div
                        v-for="(h, i) in horas"
                        :key="h"
                        class="absolute right-2 text-xs tabular-nums text-muted-foreground"
                        :style="{ top: `${i * 60 * PX_POR_MINUTO + 4}px` }"
                    >
                        {{ h }}
                    </div>
                    <div
                        v-if="linhaAgora !== null && dias.some((d) => d.data === hoje)"
                        class="absolute right-1 z-10 -translate-y-1/2 rounded bg-primary px-1 text-[10px] font-semibold tabular-nums text-primary-foreground"
                        :style="{ top: `${linhaAgora}px` }"
                    >
                        {{ paraHora(minutoAtual) }}
                    </div>
                </div>

                <div
                    v-for="d in dias"
                    :key="d.data"
                    :data-dia="d.data"
                    role="group"
                    :aria-label="`${nomeDoDia(d.data)}${d.aberto ? '' : ', fechado'}`"
                    class="relative border-l"
                    :class="[
                        d.aberto
                            ? 'cursor-copy'
                            : 'cursor-not-allowed bg-muted/50 [background-image:repeating-linear-gradient(135deg,transparent_0_7px,hsl(var(--muted-foreground)/0.16)_7px_8px)]',
                        d.aberto && semana && d.data === hoje ? 'bg-primary/[0.04]' : '',
                    ]"
                    :style="{ height: `${altura}px` }"
                    @mousemove="d.aberto && aoMover($event, d.data)"
                    @mouseleave="destaque = null"
                    @click="d.aberto && aoClicar($event, d.data)"
                >
                    <div
                        v-for="(h, i) in horas"
                        :key="h"
                        class="pointer-events-none absolute inset-x-0 border-t border-dashed"
                        :style="{ top: `${i * 60 * PX_POR_MINUTO}px` }"
                    />

                    <p
                        v-if="!semana && !d.aberto"
                        class="pointer-events-none sticky top-24 mx-auto mt-24 w-fit rounded-md border bg-card px-3 py-2 text-sm font-medium text-muted-foreground"
                    >
                        Fechado neste dia
                    </p>

                    <div
                        v-if="destaque && destaque.data === d.data"
                        class="pointer-events-none absolute inset-x-1 z-0 rounded-md border border-dashed border-primary bg-primary/10 px-2 text-xs font-medium tabular-nums text-primary"
                        :style="{ top: `${(destaque.minuto - abertura) * PX_POR_MINUTO}px`, height: `${30 * PX_POR_MINUTO - 2}px` }"
                    >
                        + {{ paraHora(destaque.minuto) }}
                    </div>

                    <button
                        v-for="a in porDia.get(d.data) ?? []"
                        :key="a.id"
                        type="button"
                        :class="
                            cn(
                                'absolute z-10 flex flex-col justify-start overflow-hidden rounded-md border-l-4 text-left text-foreground shadow-sm outline-none transition-shadow hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-1 focus-visible:ring-offset-background',
                                semana ? 'inset-x-0.5 px-1.5 py-1' : 'inset-x-2 px-3 py-1.5',
                                a.status === 'faltou' &&
                                    'outline-dashed outline-1 -outline-offset-1 outline-foreground/40 [background-image:repeating-linear-gradient(135deg,transparent_0_6px,hsl(var(--foreground)/0.09)_6px_7px)]',
                                a.status === 'concluido' && 'bg-clip-padding',
                            )
                        "
                        :style="estiloBloco(a)"
                        :aria-label="rotuloBloco(a)"
                        :title="a.status_rotulo"
                        @click="emit('abrir', a)"
                    >
                        <span class="flex shrink-0 items-start justify-between gap-1">
                            <span class="min-w-0 truncate text-[13px] font-semibold leading-tight">{{ a.cliente.nome }}</span>
                            <component :is="iconeStatus[a.status]" class="mt-px size-3.5 shrink-0" aria-hidden="true" />
                        </span>
                        <span v-if="tamanho(a) !== 'minimo'" class="block shrink-0 truncate text-xs tabular-nums text-muted-foreground"
                            >{{ a.hora }}–{{ a.hora_fim }}</span
                        >
                        <span v-if="tamanho(a) === 'cheio'" class="block shrink-0 truncate text-xs text-muted-foreground">{{ a.servico.nome }}</span>
                    </button>

                    <!-- A linha passa por trás dos blocos, para não riscar o nome do cliente -->
                    <template v-if="linhaAgora !== null && d.data === hoje">
                        <div
                            class="pointer-events-none absolute inset-x-0 z-[5] h-0.5 bg-primary"
                            :style="{ top: `${linhaAgora}px` }"
                            aria-hidden="true"
                        />
                        <span
                            class="pointer-events-none absolute -left-1.5 z-20 size-3 rounded-full bg-primary ring-2 ring-card"
                            :style="{ top: `${linhaAgora - 5}px` }"
                            aria-hidden="true"
                        />
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
