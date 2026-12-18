const moedaBR = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

export function moeda(centavos: number): string {
    return moedaBR.format(centavos / 100);
}

/** "31999998888" → "(31) 99999-8888" */
export function telefone(digitos: string): string {
    const m = digitos.match(/^(\d{2})(\d{4,5})(\d{4})$/);
    return m ? `(${m[1]}) ${m[2]}-${m[3]}` : digitos;
}

/** "2026-12-18" → Date local (sem fuso deslocando o dia) */
export function paraData(ymd: string): Date {
    const [a, m, d] = ymd.split('-').map(Number);
    return new Date(a, m - 1, d);
}

export function paraYmd(data: Date): string {
    const p = (n: number) => String(n).padStart(2, '0');
    return `${data.getFullYear()}-${p(data.getMonth() + 1)}-${p(data.getDate())}`;
}

export function dataLonga(ymd: string): string {
    const texto = new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' }).format(paraData(ymd));
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

export function duracao(minutos: number): string {
    if (minutos < 60) return `${minutos} min`;
    const h = Math.floor(minutos / 60);
    const m = minutos % 60;
    return m ? `${h}h${String(m).padStart(2, '0')}` : `${h}h`;
}
