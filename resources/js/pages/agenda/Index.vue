<script setup lang="ts">
import AgendaGrade from '@/components/agenda/AgendaGrade.vue';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { corDoServico, iconeStatus, minutos, paraHora } from '@/lib/agenda';
import { dataLonga, duracao, moeda, paraData, paraYmd, telefone } from '@/lib/formatar';
import { cn } from '@/lib/utils';
import { type Agendamento, type BreadcrumbItem, type Cliente, type OpcaoStatus, type Servico, type StatusAgendamento } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Pencil, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    dia: string;
    visao: 'dia' | 'semana';
    dias: { data: string; aberto: boolean }[];
    agendamentos: Agendamento[];
    clientes: Pick<Cliente, 'id' | 'nome' | 'telefone'>[];
    servicos: Pick<Servico, 'id' | 'nome' | 'duracao_minutos' | 'preco_centavos'>[];
    status: OpcaoStatus[];
    expediente: { abertura: string; fechamento: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Agenda', href: '/agenda' }];

const ehSemana = computed(() => props.visao === 'semana');

// ---- navegação (dia e visão ficam na URL: ?dia=2026-12-18&visao=semana)
function irPara(ymd: string, visao: 'dia' | 'semana' = props.visao) {
    router.get('/agenda', visao === 'semana' ? { dia: ymd, visao } : { dia: ymd }, { preserveScroll: true });
}
function andar(sentido: -1 | 1) {
    const d = paraData(props.dia);
    d.setDate(d.getDate() + sentido * (ehSemana.value ? 7 : 1));
    irPara(paraYmd(d));
}
const hojeYmd = paraYmd(new Date());
const mostrandoHoje = computed(() => props.dias.some((d) => d.data === hojeYmd));

const titulo = computed(() => {
    if (!ehSemana.value) return dataLonga(props.dia);
    const inicio = paraData(props.dias[0].data);
    const fim = paraData(props.dias[props.dias.length - 1].data);
    const mes = (d: Date, formato: 'long' | 'short') => new Intl.DateTimeFormat('pt-BR', { month: formato }).format(d).replace('.', '');
    if (inicio.getMonth() === fim.getMonth()) return `${inicio.getDate()} a ${fim.getDate()} de ${mes(fim, 'long')} de ${fim.getFullYear()}`;
    return `${inicio.getDate()} de ${mes(inicio, 'short')} a ${fim.getDate()} de ${mes(fim, 'short')} de ${fim.getFullYear()}`;
});

const visoes = [
    { valor: 'dia' as const, rotulo: 'Dia' },
    { valor: 'semana' as const, rotulo: 'Semana' },
];

// ---- linha do tempo
const abertura = computed(() => minutos(props.expediente.abertura));
const fechamento = computed(() => minutos(props.expediente.fechamento));

// Cancelados ficam fora da linha do tempo (o horário está livre) e aparecem na lista ao lado.
const naLinha = computed(() => props.agendamentos.filter((a) => a.status !== 'cancelado'));
const cancelados = computed(() => props.agendamentos.filter((a) => a.status === 'cancelado'));

const resumo = computed(() => {
    const ativos = naLinha.value;
    const ocupado = ativos.reduce((t, a) => t + (minutos(a.hora_fim) - minutos(a.hora)), 0);
    const diasAbertos = Math.max(1, props.dias.filter((d) => d.aberto).length);
    return {
        total: ativos.length,
        previsto: ativos.reduce((t, a) => t + a.preco_centavos, 0),
        ocupacao: Math.round((ocupado / ((fechamento.value - abertura.value) * diasAbertos)) * 100),
    };
});

// ---- formulário (novo / editar)
const formAberto = ref(false);
const editando = ref<Agendamento | null>(null);
const form = useForm({ cliente_id: '' as number | '', servico_id: '' as number | '', dia: '', hora: '', observacoes: '', visao: 'dia' as string });

function abrirNovo(hora = '', dia = props.dia) {
    editando.value = null;
    form.clearErrors();
    form.defaults({ cliente_id: '', servico_id: '', dia, hora, observacoes: '', visao: props.visao });
    form.reset();
    formAberto.value = true;
}

function abrirEdicao(a: Agendamento) {
    selecionado.value = null;
    editando.value = a;
    form.clearErrors();
    form.defaults({
        cliente_id: a.cliente_id,
        servico_id: a.servico_id,
        dia: a.data,
        hora: a.hora,
        observacoes: a.observacoes ?? '',
        visao: props.visao,
    });
    form.reset();
    formAberto.value = true;
}

const servicoEscolhido = computed(() => props.servicos.find((s) => s.id === form.servico_id));
const terminaAs = computed(() => {
    if (!servicoEscolhido.value || !form.hora) return null;
    const fim = minutos(form.hora) + servicoEscolhido.value.duracao_minutos;
    return paraHora(fim);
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
        <div class="flex min-w-0 flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex min-w-0 flex-wrap items-center gap-2">
                    <Button
                        variant="outline"
                        size="icon"
                        class="size-11 sm:size-9"
                        :aria-label="ehSemana ? 'Semana anterior' : 'Dia anterior'"
                        @click="andar(-1)"
                        ><ChevronLeft
                    /></Button>
                    <Button
                        variant="outline"
                        size="icon"
                        class="size-11 sm:size-9"
                        :aria-label="ehSemana ? 'Próxima semana' : 'Próximo dia'"
                        @click="andar(1)"
                        ><ChevronRight
                    /></Button>
                    <Button variant="ghost" class="h-11 sm:h-9" :disabled="mostrandoHoje && (ehSemana || dia === hojeYmd)" @click="irPara(hojeYmd)"
                        >Hoje</Button
                    >
                    <h1 class="ml-1 text-lg font-semibold sm:text-xl" aria-live="polite">{{ titulo }}</h1>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div role="group" aria-label="Visão da agenda" class="inline-flex rounded-md border bg-muted p-0.5">
                        <button
                            v-for="v in visoes"
                            :key="v.valor"
                            type="button"
                            :aria-pressed="visao === v.valor"
                            :class="
                                cn(
                                    'inline-flex h-10 min-w-16 items-center justify-center rounded px-3 text-sm font-medium outline-none transition-colors focus-visible:ring-2 focus-visible:ring-ring sm:h-8',
                                    visao === v.valor
                                        ? 'bg-primary text-primary-foreground shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground',
                                )
                            "
                            @click="visao !== v.valor && irPara(dia, v.valor)"
                        >
                            {{ v.rotulo }}
                        </button>
                    </div>
                    <Input
                        type="date"
                        :model-value="dia"
                        class="h-11 w-40 sm:h-9"
                        aria-label="Escolher dia"
                        @update:model-value="(v) => v && irPara(String(v))"
                    />
                    <Button class="h-11 sm:h-9" @click="abrirNovo()"><Plus /> Novo agendamento</Button>
                </div>
            </div>

            <div class="grid min-w-0 gap-4" :class="ehSemana ? '' : 'lg:grid-cols-[1fr_280px]'">
                <section class="min-w-0" :aria-label="ehSemana ? 'Agenda da semana' : 'Agenda do dia'">
                    <AgendaGrade
                        :dia="dia"
                        :dias="dias"
                        :agendamentos="agendamentos"
                        :expediente="expediente"
                        @novo="(data, hora) => abrirNovo(hora, data)"
                        @abrir="(a) => (selecionado = a)"
                        @ir-dia="(data) => irPara(data, 'dia')"
                    />
                </section>

                <aside :class="ehSemana ? 'grid items-start gap-4 md:grid-cols-3' : 'flex flex-col gap-4'">
                    <div class="rounded-xl border bg-card p-4">
                        <h2 class="mb-3 text-sm font-semibold">{{ ehSemana ? 'Resumo da semana' : 'Resumo do dia' }}</h2>
                        <dl class="grid gap-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-muted-foreground">Agendamentos</dt>
                                <dd class="font-medium tabular-nums">{{ resumo.total }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-muted-foreground">Faturamento previsto</dt>
                                <dd class="font-medium tabular-nums">{{ moeda(resumo.previsto) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-muted-foreground">Ocupação da agenda</dt>
                                <dd class="font-medium tabular-nums">{{ resumo.ocupacao }}%</dd>
                            </div>
                        </dl>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-muted" role="presentation">
                            <div class="h-full rounded-full bg-primary" :style="{ width: `${Math.min(100, resumo.ocupacao)}%` }" />
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card p-4">
                        <h2 class="mb-3 text-sm font-semibold">Legenda</h2>
                        <p class="mb-1.5 text-xs font-medium text-muted-foreground">Cor = serviço</p>
                        <ul class="mb-3 grid gap-1.5 text-sm">
                            <li v-for="s in servicos" :key="s.id" class="flex items-center gap-2">
                                <span class="h-3.5 w-1.5 shrink-0 rounded-sm" :style="{ backgroundColor: corDoServico(s.id) }" aria-hidden="true" />
                                <span class="truncate">{{ s.nome }}</span>
                            </li>
                        </ul>
                        <p class="mb-1.5 text-xs font-medium text-muted-foreground">Ícone = situação</p>
                        <ul class="grid gap-1.5 text-sm">
                            <li v-for="s in status" :key="s.valor" class="flex items-center gap-2">
                                <component :is="iconeStatus[s.valor]" class="size-4 shrink-0" aria-hidden="true" />
                                {{ s.rotulo }}
                            </li>
                        </ul>
                        <p class="mt-3 text-xs text-muted-foreground">Clique em um espaço livre da agenda para marcar naquele horário.</p>
                    </div>

                    <div v-if="cancelados.length" class="rounded-xl border bg-card p-4">
                        <h2 class="mb-3 text-sm font-semibold">Cancelados ({{ cancelados.length }})</h2>
                        <ul class="grid gap-1 text-sm">
                            <li v-for="a in cancelados" :key="a.id">
                                <button
                                    type="button"
                                    class="min-h-9 w-full truncate rounded text-left text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
                                    @click="selecionado = a"
                                >
                                    <span class="tabular-nums"
                                        >{{ ehSemana ? `${paraData(a.data).getDate()}/${paraData(a.data).getMonth() + 1} ` : '' }}{{ a.hora }}</span
                                    >
                                    · {{ a.cliente.nome }}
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
                    <DialogTitle class="flex items-center gap-3"
                        >{{ selecionado.cliente.nome }} <StatusBadge :status="selecionado.status" :rotulo="selecionado.status_rotulo"
                    /></DialogTitle>
                    <DialogDescription>{{ dataLonga(selecionado.data) }}, das {{ selecionado.hora }} às {{ selecionado.hora_fim }}</DialogDescription>
                </DialogHeader>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <dt class="text-muted-foreground">Serviço</dt>
                        <dd>{{ selecionado.servico.nome }} ({{ duracao(selecionado.servico.duracao_minutos) }})</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Valor</dt>
                        <dd>{{ moeda(selecionado.preco_centavos) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Telefone</dt>
                        <dd>{{ telefone(selecionado.cliente.telefone) }}</dd>
                    </div>
                    <div v-if="selecionado.observacoes" class="col-span-2">
                        <dt class="text-muted-foreground">Observações</dt>
                        <dd>{{ selecionado.observacoes }}</dd>
                    </div>
                </dl>
                <InputError :message="erroStatus" />
                <DialogFooter class="flex-wrap gap-2 sm:justify-between">
                    <Button variant="ghost" @click="abrirEdicao(selecionado)"><Pencil /> Editar / remarcar</Button>
                    <div class="flex flex-wrap gap-2">
                        <Button v-for="acao in acoes" :key="acao.status" :variant="acao.variante" @click="mudarStatus(selecionado, acao.status)">{{
                            acao.rotulo
                        }}</Button>
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Novo / editar -->
        <Dialog v-model:open="formAberto">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ editando ? 'Remarcar agendamento' : 'Novo agendamento' }}</DialogTitle>
                    <DialogDescription
                        >Atendimento das {{ expediente.abertura }} às {{ expediente.fechamento }}. O sistema não deixa marcar dois clientes no mesmo
                        horário.</DialogDescription
                    >
                </DialogHeader>
                <form id="form-agendamento" class="grid gap-4" @submit.prevent="salvar">
                    <div class="grid gap-2">
                        <Label for="cliente">Cliente</Label>
                        <select
                            id="cliente"
                            v-model="form.cliente_id"
                            class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-sm"
                        >
                            <option value="" disabled>Selecione…</option>
                            <option v-for="c in clientes" :key="c.id" :value="c.id">{{ c.nome }} · {{ telefone(c.telefone) }}</option>
                        </select>
                        <InputError :message="form.errors.cliente_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="servico">Serviço</Label>
                        <select
                            id="servico"
                            v-model="form.servico_id"
                            class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-sm"
                        >
                            <option value="" disabled>Selecione…</option>
                            <option v-for="s in servicos" :key="s.id" :value="s.id">
                                {{ s.nome }} · {{ duracao(s.duracao_minutos) }} · {{ moeda(s.preco_centavos) }}
                            </option>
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
