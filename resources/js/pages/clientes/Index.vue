<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { telefone } from '@/lib/formatar';
import { type BreadcrumbItem, type Cliente, type Paginado } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    clientes: Paginado<Cliente>;
    busca: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Clientes', href: '/clientes' }];

const termo = ref(props.busca);
const buscar = useDebounceFn((valor: string) => {
    router.get('/clientes', valor ? { busca: valor } : {}, { preserveState: true, replace: true });
}, 300);
watch(termo, buscar);

const aberto = ref(false);
const editando = ref<Cliente | null>(null);
const form = useForm({ nome: '', telefone: '', email: '', observacoes: '' });

function abrir(cliente: Cliente | null = null) {
    editando.value = cliente;
    form.clearErrors();
    form.defaults({
        nome: cliente?.nome ?? '',
        telefone: cliente ? telefone(cliente.telefone) : '',
        email: cliente?.email ?? '',
        observacoes: cliente?.observacoes ?? '',
    });
    form.reset();
    aberto.value = true;
}

function salvar() {
    const opcoes = { preserveScroll: true, onSuccess: () => (aberto.value = false) };
    if (editando.value) form.put(`/clientes/${editando.value.id}`, opcoes);
    else form.post('/clientes', opcoes);
}

const excluindo = ref<Cliente | null>(null);
function excluir() {
    if (!excluindo.value) return;
    router.delete(`/clientes/${excluindo.value.id}`, { preserveScroll: true, onFinish: () => (excluindo.value = null) });
}
</script>

<template>
    <Head title="Clientes" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Clientes</h1>
                    <p class="text-sm text-muted-foreground">{{ clientes.total }} cadastrado(s)</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <Search class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                        <Input v-model="termo" placeholder="Buscar por nome, telefone ou e-mail" class="w-72 pl-8" aria-label="Buscar clientes" />
                    </div>
                    <Button @click="abrir()"><Plus /> Novo cliente</Button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">Nome</th>
                            <th class="px-4 py-3 font-medium">Telefone</th>
                            <th class="px-4 py-3 font-medium">E-mail</th>
                            <th class="px-4 py-3 text-right font-medium">Agendamentos</th>
                            <th class="px-4 py-3"><span class="sr-only">Ações</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in clientes.data" :key="c.id" class="border-b last:border-0 hover:bg-muted/30">
                            <td class="px-4 py-3 font-medium">{{ c.nome }}</td>
                            <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ telefone(c.telefone) }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ c.email ?? '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ c.agendamentos_count }}</td>
                            <td class="whitespace-nowrap px-4 py-2 text-right">
                                <Button variant="ghost" size="icon" :aria-label="`Editar ${c.nome}`" @click="abrir(c)"><Pencil /></Button>
                                <Button variant="ghost" size="icon" :aria-label="`Excluir ${c.nome}`" @click="excluindo = c"><Trash2 class="text-destructive" /></Button>
                            </td>
                        </tr>
                        <tr v-if="clientes.data.length === 0">
                            <td colspan="5" class="px-4 py-10 text-center text-muted-foreground">Nenhum cliente encontrado.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="clientes.last_page > 1" class="flex flex-wrap items-center justify-center gap-1" aria-label="Páginas">
                <template v-for="link in clientes.links" :key="link.label">
                    <Button v-if="link.url" :variant="link.active ? 'default' : 'ghost'" size="sm" as-child>
                        <Link :href="link.url" preserve-scroll><span v-html="link.label" /></Link>
                    </Button>
                    <span v-else class="px-2 text-sm text-muted-foreground" v-html="link.label" />
                </template>
            </nav>
        </div>

        <Dialog v-model:open="aberto">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{ editando ? 'Editar cliente' : 'Novo cliente' }}</DialogTitle>
                    <DialogDescription>O telefone é usado para confirmar os horários pelo WhatsApp.</DialogDescription>
                </DialogHeader>
                <form id="form-cliente" class="grid gap-4" @submit.prevent="salvar">
                    <div class="grid gap-2">
                        <Label for="nome">Nome</Label>
                        <Input id="nome" v-model="form.nome" autocomplete="off" />
                        <InputError :message="form.errors.nome" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="telefone">Telefone (com DDD)</Label>
                        <Input id="telefone" v-model="form.telefone" inputmode="tel" placeholder="(31) 99999-8888" />
                        <InputError :message="form.errors.telefone" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="email">E-mail <span class="font-normal text-muted-foreground">(opcional)</span></Label>
                        <Input id="email" v-model="form.email" type="email" />
                        <InputError :message="form.errors.email" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="observacoes">Observações <span class="font-normal text-muted-foreground">(opcional)</span></Label>
                        <textarea
                            id="observacoes"
                            v-model="form.observacoes"
                            rows="3"
                            class="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        />
                        <InputError :message="form.errors.observacoes" />
                    </div>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="aberto = false">Cancelar</Button>
                    <Button type="submit" form="form-cliente" :disabled="form.processing">Salvar</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog :open="excluindo !== null" @update:open="(v: boolean) => !v && (excluindo = null)">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Excluir {{ excluindo?.nome }}?</DialogTitle>
                    <DialogDescription>
                        Os {{ excluindo?.agendamentos_count }} agendamento(s) deste cliente também serão excluídos. Não dá para desfazer.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="excluindo = null">Cancelar</Button>
                    <Button variant="destructive" @click="excluir">Excluir</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
