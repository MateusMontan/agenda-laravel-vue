<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { dataLonga, duracao, moeda, paraData, paraYmd, telefone } from '@/lib/formatar';
import { type Agendamento, type BreadcrumbItem, type Cliente, type OpcaoStatus, type Servico, type StatusAgendamento } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Pencil, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    dia: string;
    agendamentos: Agendamento[];
    clientes: Pick<Cliente, 'id' | 'nome' | 'telefone'>[];
    servicos: Pick<Servico, 'id' | 'nome' | 'duracao_minutos' | 'preco_centavos'>[];
    status: OpcaoStatus[];
    expediente: { abertura: string; fechamento: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Agenda', href: '/agenda' }];

// ---- navegação entre dias
function irPara(ymd: string) {
    router.get('/agenda', { dia: ymd }, { preserveScroll: true });
}
function somarDias(n: number) {
    const d = paraData(props.dia);
    d.setDate(d.getDate() + n);
    irPara(paraYmd(d));
}
const ehHoje = computed(() => props.dia === paraYmd(new Date()));

// ---- linha do tempo
const PX_POR_MINUTO = 1.6;
const minutos = (hhmm: string) => {
    const [h, m] = hhmm.split(':').map(Number);
    return h * 60 + m;
};
const abertura = computed(() => minutos(props.expediente.abertura));
const fechamento = computed(() => minutos(props.expediente.fechamento));
const altura = computed(() => (fechamento.value - abertura.value) * PX_POR_MINUTO);
const horas = computed(() => {
    const lista: string[] = [];
    for (let m = abertura.value; m < fechamento.value; m += 60) lista.push(`${String(Math.floor(m / 60)).padStart(2, '0')}:00`);
    return lista;
});

function posicao(a: Agendamento) {
    const inicio = minutos(a.hora) - abertura.value;
    const fim = minutos(a.hora_fim) - abertura.value;
    return { top: `${inicio * PX_POR_MINUTO}px`, height: `${Math.max(fim - inicio, 15) * PX_POR_MINUTO - 2}px` };
}

const coresBloco: Record<StatusAgendamento, string> = {
    agendado: 'border-sky-500 bg-sky-50 dark:bg-sky-950/40',
    concluido: 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40',
    faltou: 'border-amber-500 bg-amber-50 dark:bg-amber-950/40',
    cancelado: 'border-neutral-400 bg-neutral-100 opacity-60 dark:bg-neutral-900',
};

// Cancelados ficam fora da linha do tempo (o horário está livre) e aparecem na lista ao lado.
const naLinha = computed(() => props.agendamentos.filter((a) => a.status !== 'cancelado'));
const cancelados = computed(() => props.agendamentos.filter((a) => a.status === 'cancelado'));

const resumo = computed(() => {
    const ativos = naLinha.value;
    const ocupado = ativos.reduce((t, a) => t + (minutos(a.hora_fim) - minutos(a.hora)), 0);
    return {
        total: ativos.length,
        previsto: ativos.reduce((t, a) => t + a.preco_centavos, 0),
        ocupacao: Math.round((ocupado / (fechamento.value - abertura.value)) * 100),
    };
});

function clicarNaLinha(evento: MouseEvent) {
    const alvo = evento.currentTarget as HTMLElement;
    const y = evento.clientY - alvo.getBoundingClientRect().top;
    const minuto = abertura.value + Math.floor(y / PX_POR_MINUTO / 15) * 15;
    abrirNovo(`${String(Math.floor(minuto / 60)).padStart(2, '0')}:${String(minuto % 60).padStart(2, '0')}`);
}

// ---- formulário (novo / editar)
const formAberto = ref(false);
const editando = ref<Agendamento | null>(null);
const form = useForm({ cliente_id: '' as number | '', servico_id: '' as number | '', dia: '', hora: '', observacoes: '' });

function abrirNovo(hora = '') {
    editando.value = null;
    form.clearErrors();
    form.defaults({ cliente_id: '', servico_id: '', dia: props.dia, hora, observacoes: '' });
    form.reset();
    formAberto.value = true;
}

function abrirEdicao(a: Agendamento) {
    selecionado.value = null;
    editando.value = a;
    form.clearErrors();
    form.defaults({ cliente_id: a.cliente_id, servico_id: a.servico_id, dia: a.data, hora: a.hora, observacoes: a.observacoes ?? '' });
    form.reset();
    formAberto.value = true;
}

const servicoEscolhido = computed(() => props.servicos.find((s) => s.id === form.servico_id));
const terminaAs = computed(() => {
    if (!servicoEscolhido.value || !form.hora) return null;
    const fim = minutos(form.hora) + servicoEscolhido.value.duracao_minutos;
    return `${String(Math.floor(fim / 60)).padStart(2, '0')}:${String(fim % 60).padStart(2, '0')}`;
});

function salvar() {
    const opcoes = { preserveScroll: true, onSuccess: () => (formAberto.value = false) };
    if (editando.value) form.put(`/agenda/${editando.value.id}`, opcoes);
    else form.post('/agenda', opcoes);
}

// ---- detalhes e status
const selecionado = ref<Agendamento | null>(null);
const erroStatus = ref('');

function mudarStatus(a: Agendamento, status: StatusAgendamento) {
    erroStatus.value = '';
    router.patch(
        `/agenda/${a.id}/status`,
        { status },
        {
            preserveScroll: true,
            onSuccess: () => (selecionado.value = null),
            onError: (erros) => (erroStatus.value = erros.inicio ?? erros.status ?? 'Não foi possível alterar.'),
        },
    );
}

const acoes = computed(() => {
    const a = selecionado.value;
    if (!a) return [];
    if (a.status === 'agendado') {
        return [
            { status: 'concluido' as const, rotulo: 'Concluir atendimento', variante: 'default' as const },
            { status: 'faltou' as const, rotulo: 'Não compareceu', variante: 'outline' as const },
            { status: 'cancelado' as const, rotulo: 'Cancelar', variante: 'destructive' as const },
        ];
    }
    return [{ status: 'agendado' as const, rotulo: 'Voltar para "Agendado"', variante: 'outline' as const }];
});
</script>

<template>
    <Head title="Agenda" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <Button variant="outline" size="icon" aria-label="Dia anterior" @click="somarDias(-1)"><ChevronLeft /></Button>
                    <Button variant="outline" size="icon" aria-label="Próximo dia" @click="somarDias(1)"><ChevronRight /></Button>
                    <Button variant="ghost" size="sm" :disabled="ehHoje" @click="irPara(paraYmd(new Date()))">Hoje</Button>
                    <h1 class="ml-2 text-xl font-semibold">{{ dataLonga(dia) }}</h1>
                </div>
                <div class="flex items-center gap-2">
                    <Input type="date" :model-value="dia" class="w-40" aria-label="Escolher dia" @update:model-value="(v) => v && irPara(String(v))" />
                    <Button @click="abrirNovo()"><Plus /> Novo agendamento</Button>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-[1fr_280px]">
                <section class="rounded-xl border bg-card p-4">
                    <div class="flex">
                        <div class="w-14 shrink-0 select-none">
                            <div v-for="h in horas" :key="h" class="text-xs tabular-nums text-muted-foreground" :style="{ height: `${60 * PX_POR_MINUTO}px` }">{{ h }}</div>
                        </div>
                        <div
                            class="relative flex-1 cursor-copy border-l"
                            :style="{ height: `${altura}px` }"
                            title="Clique em um horário livre para agendar"
                            @click.self="clicarNaLinha"
                        >
                            <div
                                v-for="(h, i) in horas"
                                :key="h"
                                class="pointer-events-none absolute inset-x-0 border-t border-dashed"
                                :style="{ top: `${i * 60 * PX_POR_MINUTO}px` }"
                            />
                            <button
                                v-for="a in naLinha"
                                :key="a.id"
                                type="button"
                                class="absolute inset-x-2 overflow-hidden rounded-md border-l-4 px-3 py-1 text-left text-sm shadow-sm transition hover:shadow-md"
                                :class="coresBloco[a.status]"
                                :style="posicao(a)"
                                @click="selecionado = a"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate font-medium">{{ a.cliente.nome }}</span>
                                    <span class="shrink-0 text-xs tabular-nums text-muted-foreground">{{ a.hora }}–{{ a.hora_fim }}</span>
                                </div>
                                <div class="truncate text-xs text-muted-foreground">{{ a.servico.nome }}</div>
                            </button>
                        </div>
                    </div>
                </section>

                <aside class="flex flex-col gap-4">
                    <div class="rounded-xl border bg-card p-4">
                        <h2 class="mb-3 text-sm font-semibold">Resumo do dia</h2>
                        <dl class="grid gap-2 text-sm">
                            <div class="flex justify-between"><dt class="text-muted-foreground">Agendamentos</dt><dd class="font-medium tabular-nums">{{ resumo.total }}</dd></div>
                            <div class="flex justify-between"><dt class="text-muted-foreground">Faturamento previsto</dt><dd class="font-medium tabular-nums">{{ moeda(resumo.previsto) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-muted-foreground">Ocupação da agenda</dt><dd class="font-medium tabular-nums">{{ resumo.ocupacao }}%</dd></div>
                        </dl>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full bg-primary" :style="{ width: `${Math.min(100, resumo.ocupacao)}%` }" />
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card p-4">
                        <h2 class="mb-3 text-sm font-semibold">Legenda</h2>
                        <ul class="grid gap-2 text-sm">
                            <li v-for="s in status" :key="s.valor" class="flex items-center gap-2"><span class="size-3 rounded-sm border-l-4" :class="coresBloco[s.valor]" /> {{ s.rotulo }}</li>
                        </ul>
                        <p class="mt-3 text-xs text-muted-foreground">Clique em um espaço livre da agenda para marcar naquele horário.</p>
                    </div>

                    <div v-if="cancelados.length" class="rounded-xl border bg-card p-4">
                        <h2 class="mb-3 text-sm font-semibold">Cancelados ({{ cancelados.length }})</h2>
                        <ul class="grid gap-1 text-sm">
                            <li v-for="a in cancelados" :key="a.id">
                                <button type="button" class="w-full truncate text-left text-muted-foreground hover:text-foreground" @click="selecionado = a">
                                    <span class="tabular-nums">{{ a.hora }}</span> · {{ a.cliente.nome }}
                                </button>
                            </li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>

        <!-- Detalhes do agendamento -->
        <Dialog :open="selecionado !== null" @update:open="(v: boolean) => !v && ((selecionado = null), (erroStatus = ''))">
            <DialogContent v-if="selecionado">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-3">{{ selecionado.cliente.nome }} <StatusBadge :status="selecionado.status" :rotulo="selecionado.status_rotulo" /></DialogTitle>
                    <DialogDescription>{{ dataLonga(selecionado.data) }}, das {{ selecionado.hora }} às {{ selecionado.hora_fim }}</DialogDescription>
                </DialogHeader>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-muted-foreground">Serviço</dt><dd>{{ selecionado.servico.nome }} ({{ duracao(selecionado.servico.duracao_minutos) }})</dd></div>
                    <div><dt class="text-muted-foreground">Valor</dt><dd>{{ moeda(selecionado.preco_centavos) }}</dd></div>
                    <div><dt class="text-muted-foreground">Telefone</dt><dd>{{ telefone(selecionado.cliente.telefone) }}</dd></div>
                    <div v-if="selecionado.observacoes" class="col-span-2"><dt class="text-muted-foreground">Observações</dt><dd>{{ selecionado.observacoes }}</dd></div>
                </dl>
                <InputError :message="erroStatus" />
                <DialogFooter class="flex-wrap gap-2 sm:justify-between">
                    <Button variant="ghost" @click="abrirEdicao(selecionado)"><Pencil /> Editar / remarcar</Button>
                    <div class="flex flex-wrap gap-2">
                        <Button v-for="acao in acoes" :key="acao.status" :variant="acao.variante" @click="mudarStatus(selecionado, acao.status)">{{ acao.rotulo }}</Button>
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Novo / editar -->
        <Dialog v-model:open="formAberto">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ editando ? 'Remarcar agendamento' : 'Novo agendamento' }}</DialogTitle>
                    <DialogDescription>Atendimento das {{ expediente.abertura }} às {{ expediente.fechamento }}. O sistema não deixa marcar dois clientes no mesmo horário.</DialogDescription>
                </DialogHeader>
                <form id="form-agendamento" class="grid gap-4" @submit.prevent="salvar">
                    <div class="grid gap-2">
                        <Label for="cliente">Cliente</Label>
                        <select id="cliente" v-model="form.cliente_id" class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-sm">
                            <option value="" disabled>Selecione…</option>
                            <option v-for="c in clientes" :key="c.id" :value="c.id">{{ c.nome }} · {{ telefone(c.telefone) }}</option>
                        </select>
                        <InputError :message="form.errors.cliente_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="servico">Serviço</Label>
                        <select id="servico" v-model="form.servico_id" class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-sm">
                            <option value="" disabled>Selecione…</option>
                            <option v-for="s in servicos" :key="s.id" :value="s.id">{{ s.nome }} · {{ duracao(s.duracao_minutos) }} · {{ moeda(s.preco_centavos) }}</option>
                        </select>
                        <InputError :message="form.errors.servico_id" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="data">Data</Label>
                            <Input id="data" v-model="form.dia" type="date" />
                            <InputError :message="form.errors.dia" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="hora">Horário</Label>
                            <Input id="hora" v-model="form.hora" type="time" step="900" />
                            <InputError :message="form.errors.hora" />
                        </div>
                    </div>
                    <p v-if="terminaAs" class="-mt-2 text-xs text-muted-foreground">Termina às {{ terminaAs }}.</p>
                    <InputError :message="(form.errors as Record<string, string>).inicio" class="rounded-md bg-destructive/10 px-3 py-2" />
                    <div class="grid gap-2">
                        <Label for="obs">Observações <span class="font-normal text-muted-foreground">(opcional)</span></Label>
                        <Input id="obs" v-model="form.observacoes" />
                    </div>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="formAberto = false">Cancelar</Button>
                    <Button type="submit" form="form-agendamento" :disabled="form.processing">{{ editando ? 'Salvar' : 'Agendar' }}</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
