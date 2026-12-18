import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: { sucesso: string | null };
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

export interface Paginado<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

export interface Cliente {
    id: number;
    nome: string;
    telefone: string;
    email: string | null;
    observacoes: string | null;
    agendamentos_count?: number;
}

export interface Servico {
    id: number;
    nome: string;
    duracao_minutos: number;
    preco_centavos: number;
    ativo: boolean;
}

export type StatusAgendamento = 'agendado' | 'concluido' | 'cancelado' | 'faltou';

export interface Agendamento {
    id: number;
    cliente_id: number;
    servico_id: number;
    inicio: string; // "2026-12-18T09:00:00"
    fim: string;
    data: string; // "2026-12-18"
    hora: string; // "09:00"
    hora_fim: string;
    status: StatusAgendamento;
    status_rotulo: string;
    preco_centavos: number;
    observacoes: string | null;
    cliente: Pick<Cliente, 'id' | 'nome' | 'telefone'>;
    servico: Pick<Servico, 'id' | 'nome' | 'duracao_minutos'>;
}

export interface OpcaoStatus {
    valor: StatusAgendamento;
    rotulo: string;
}
