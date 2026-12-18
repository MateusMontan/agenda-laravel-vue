# Agenda Exemplo: sistema de agendamento em Laravel + Vue

Sistema de agendamento para barbearias, salões e clínicas, com um profissional atendendo por vez. Projeto de portfólio: o negócio, os clientes e os dados são **fictícios**.

![Painel](docs/prints/painel.png)

## Funcionalidades

- **Agenda do dia em linha do tempo:** navegação por data, clique em um horário livre para marcar e resumo com faturamento previsto e ocupação.
- **Sem conflito de horário:** o sistema recusa qualquer agendamento que se sobreponha a outro e diz quem está no horário. A verificação roda dentro de uma transação com bloqueio de linhas (`lockForUpdate`), para que dois pedidos simultâneos não confirmem o mesmo horário.
- **Regras de expediente:** dias e horário de funcionamento configuráveis. O fim é calculado pela duração do serviço, então um serviço de 1h não pode começar às 18:30 se a barbearia fecha às 19h. Também não aceita horários no passado.
- **Status do atendimento:** agendado, concluído, não compareceu e cancelado. Um cancelado libera o horário, e só pode ser reativado se o horário continuar livre.
- **Painel:** agendamentos do dia, faturamento do mês (atendimentos concluídos), taxa de faltas e gráfico dos próximos 7 dias.
- **Clientes:** cadastro com busca por nome, telefone ou e-mail. O telefone é guardado só com os dígitos.
- **Serviços:** duração e preço. O preço é gravado no agendamento, então mudar a tabela não altera o histórico. Um serviço com histórico é desativado em vez de excluído.
- Login, cadastro, redefinição de senha e tema claro/escuro (do starter kit oficial do Laravel).

| Conflito de horário | Agenda do dia |
|---|---|
| ![Conflito](docs/prints/conflito-de-horario.png) | ![Agenda](docs/prints/agenda.png) |

| Clientes | Serviços |
|---|---|
| ![Clientes](docs/prints/clientes.png) | ![Serviços](docs/prints/servicos.png) |

## Tecnologias

- **Back-end:** PHP 8.4, Laravel 12, Form Requests, API Resources, Enum, Service class (`app/Services/Agenda.php`)
- **Front-end:** Vue 3 + TypeScript, Inertia.js, Tailwind CSS, componentes shadcn-vue
- **Banco:** SQLite para desenvolvimento, MySQL 8 no Docker
- **Testes:** PHPUnit, com 44 testes (regras da agenda, cadastros, painel e autenticação)
- **Docker:** build em 3 estágios (Composer, Node e PHP) e `compose.yaml` com MySQL

## Rodar localmente

Requer PHP 8.2+, Composer e Node 20+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed   # cria o usuário e 3 semanas de agenda de demonstração
npm run build
php artisan serve
```

Acesse http://localhost:8000 e entre com **demo@exemplo.com** / **demo1234** (conta de demonstração criada pelo seeder).

## Rodar com Docker

```bash
docker compose up --build
```

Sobe o app em http://localhost:8000 com MySQL. Na primeira execução, ele cria as tabelas e os dados de demonstração. Para produção, o ideal é servir com Nginx + PHP-FPM no lugar do `artisan serve`.

## Testes

```bash
php artisan test
```

## Onde está a regra de negócio

| Arquivo | O que faz |
|---|---|
| `app/Services/Agenda.php` | agendar, remarcar e mudar status, com as validações de expediente, passado e conflito |
| `app/Models/Agendamento.php` | escopos `ocupando`, `sobrepondo` e `noDia` |
| `app/Http/Requests/*` | validação e normalização dos dados (telefone, preço em centavos) |
| `app/Http/Controllers/DashboardController.php` | indicadores do painel |
| `resources/js/pages/agenda/Index.vue` | linha do tempo do dia e formulários |
| `tests/Feature/AgendaTest.php` | cenários de conflito, expediente, remarcação e status |
| `config/agenda.php` | horário e dias de funcionamento |
