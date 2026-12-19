import type { StatusAgendamento } from '@/types';
import { Ban, CircleCheck, Clock, UserX, type LucideIcon } from 'lucide-vue-next';

/** "09:30" → 570 */
export function minutos(hhmm: string): number {
    const [h, m] = hhmm.split(':').map(Number);
    return h * 60 + m;
}

/** 570 → "09:30" */
export function paraHora(totalMinutos: number): string {
    return `${String(Math.floor(totalMinutos / 60)).padStart(2, '0')}:${String(totalMinutos % 60).padStart(2, '0')}`;
}

/** Cada serviço ganha sempre a mesma cor (as cores vêm de --chart-1…5, nos dois temas). */
export function corDoServico(servicoId: number): string {
    return `hsl(var(--chart-${(servicoId % 5) + 1}))`;
}

/** Ícone por status: na linha do tempo o status nunca depende só da cor. */
export const iconeStatus: Record<StatusAgendamento, LucideIcon> = {
    agendado: Clock,
    concluido: CircleCheck,
    faltou: UserX,
    cancelado: Ban,
};
