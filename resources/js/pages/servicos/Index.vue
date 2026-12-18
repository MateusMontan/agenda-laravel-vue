<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { duracao, moeda } from '@/lib/formatar';
import { type BreadcrumbItem, type Servico } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Clock, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    servicos: (Servico & { agendamentos_count: number })[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Serviços', href: '/servicos' }];

const aberto = ref(false);
const editando = ref<Servico | null>(null);
const form = useForm({ nome: '', duracao_minutos: 30, preco: '', ativo: true as boolean });

function abrir(servico: Servico | null = null) {
    editando.value = servico;
    form.clearErrors();
    form.defaults({
        nome: servico?.nome ?? '',
        duracao_minutos: servico?.duracao_minutos ?? 30,
        preco: servico ? (servico.preco_centavos / 100).toFixed(2) : '',
        ativo: servico?.ativo ?? true,
    });
    form.reset();
    aberto.value = true;
}

function salvar() {
    const opcoes = { preserveScroll: true, onSuccess: () => (aberto.value = false) };
    form.transform((dados) => ({ ...dados, preco: String(dados.preco).replace(',', '.') }));
    if (editando.value) form.put(`/servicos/${editando.value.id}`, opcoes);
    else form.post('/servicos', opcoes);
}

function excluir(servico: Servico) {
    if (confirm(`Excluir o serviço "${servico.nome}"?`)) {
        router.delete(`/servicos/${servico.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Serviços" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Serviços</h1>
                    <p class="text-sm text-muted-foreground">A duração define quanto tempo cada agendamento ocupa na agenda.</p>
                </div>
                <Button @click="abrir()"><Plus /> Novo serviço</Button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div v-for="s in servicos" :key="s.id" class="flex flex-col rounded-xl border bg-card p-5" :class="{ 'opacity-60': !s.ativo }">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-semibold">{{ s.nome }}</h2>
                            <p class="mt-1 flex items-center gap-1 text-sm text-muted-foreground"><Clock class="size-3.5" /> {{ duracao(s.duracao_minutos) }}</p>
                        </div>
                        <div class="text-lg font-semibold tabular-nums">{{ moeda(s.preco_centavos) }}</div>
                    </div>
                    <div class="mt-4 flex items-center justify-between border-t pt-3 text-sm text-muted-foreground">
                        <span>
                            {{ s.agendamentos_count }} agendamento(s)
                            <span v-if="!s.ativo" class="ml-1 rounded bg-muted px-1.5 py-0.5 text-xs">inativo</span>
                        </span>
                        <span>
                            <Button variant="ghost" size="icon" :aria-label="`Editar ${s.nome}`" @click="abrir(s)"><Pencil /></Button>
                            <Button variant="ghost" size="icon" :aria-label="`Excluir ${s.nome}`" @click="excluir(s)"><Trash2 class="text-destructive" /></Button>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <Dialog v-model:open="aberto">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ editando ? 'Editar serviço' : 'Novo serviço' }}</DialogTitle>
                    <DialogDescription>Mudar o preço não altera agendamentos já feitos.</DialogDescription>
                </DialogHeader>
                <form id="form-servico" class="grid gap-4" @submit.prevent="salvar">
                    <div class="grid gap-2">
                        <Label for="nome">Nome</Label>
                        <Input id="nome" v-model="form.nome" />
                        <InputError :message="form.errors.nome" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="duracao">Duração (min)</Label>
                            <Input id="duracao" v-model.number="form.duracao_minutos" type="number" min="5" step="5" />
                            <InputError :message="form.errors.duracao_minutos" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="preco">Preço (R$)</Label>
                            <Input id="preco" v-model="form.preco" inputmode="decimal" placeholder="40,00" />
                            <InputError :message="form.errors.preco" />
                        </div>
                    </div>
                    <Label class="flex items-center gap-2 font-normal">
                        <Checkbox :checked="form.ativo" @update:checked="(v: boolean) => (form.ativo = v)" />
                        Disponível para novos agendamentos
                    </Label>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="aberto = false">Cancelar</Button>
                    <Button type="submit" form="form-servico" :disabled="form.processing">Salvar</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
