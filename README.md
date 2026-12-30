# Assistente de Agendamento

![Testes](https://github.com/eoMafa/assistente-agendamento/actions/workflows/testes.yml/badge.svg)

API em **Laravel** que marca consultas de uma clínica odontológica a partir de uma mensagem escrita em português. O cliente manda "quero marcar amanhã às 9h", uma IA extrai a data e o horário, e o sistema valida, confere se está livre e agenda. Se faltar o dia ou o horário, ou se o horário pedido não puder ser marcado, ele responde e lembra do que já foi dito. Depois de marcar, o cliente recebe a confirmação por e-mail.

> Projeto pessoal de estudo, com foco em **testes automatizados**, **Docker**, **filas** e **integração com IA**.

## Como funciona

```
mensagem do cliente
   → IA extrai data e horário
   → o código valida o formato e se a data existe
   → completa com o que já estava na conversa (se ainda faltar algo, pergunta)
   → confere se o horário já passou
   → confere se a clínica está aberta
   → confere se está livre
   → grava o agendamento
   → a confirmação vai para a fila, que envia o e-mail
```

**A IA só interpreta a frase; quem decide é o código.** A resposta dela é tratada como qualquer dado que vem de fora: é validada antes de ser usada.

| O cliente escreve | Resposta |
|---|---|
| Dia e horário livres | `201`, agendamento criado |
| Só o dia, ou só o horário | `422`, pergunta o que falta e devolve um `conversa_id` |
| Data que não existe ou horário que já passou | `422`, pede outro |
| Fim de semana, almoço ou fora do expediente | `422`, informa os horários de atendimento |
| Horário que se cruza com outra consulta | `409`, pede outro |
| Qualquer mensagem, com a IA indisponível | `503`, pede para tentar mais tarde |

## Regras da agenda

- Atendimento de **segunda a sexta**, das **08:00 às 12:00** e das **13:30 às 18:00**.
- Cada consulta dura **30 minutos**. A última da manhã começa às 11:30, para não invadir o almoço, e a última do dia começa às 18:00.
- Duas consultas não podem se cruzar, mas podem encostar: com uma às 09:00, 09:15 é recusado e 09:30 é aceito.

As mesmas regras valem para marcar e para consultar a disponibilidade.

## Tecnologias

| Camada | Tecnologias |
|---|---|
| Backend | PHP 8.4, **Laravel 13** |
| Banco de dados | **PostgreSQL 16** |
| IA | **Laravel AI SDK** com o Gemini (`gemini-3.1-flash-lite`) |
| Fila | Filas do Laravel (driver `database`), com o worker em um contêiner próprio |
| E-mail | Mailables do Laravel, com o **Mailpit** no ambiente local |
| Testes | **Pest 4** |
| Ambiente | **Docker Compose** |

## Como rodar

Você precisa do **Docker** e de uma [chave da API do Gemini](https://aistudio.google.com/api-keys). A chave só é usada na rota `/api/mensagens`; os testes e as outras rotas funcionam sem ela.

**1. Clone o projeto e crie o `.env`:**

```bash
git clone https://github.com/eoMafa/assistente-agendamento.git
cd assistente-agendamento
cp .env.example .env
```

**2. No `.env`, preencha:**

```env
DB_PASSWORD=escolha-uma-senha
GEMINI_API_KEY=sua-chave
```

**3. Suba os contêineres e prepare o banco:**

```bash
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

A API fica em `http://localhost:8000/api`, e os e-mails enviados aparecem em `http://localhost:8025`. O Mailpit recebe tudo e não entrega a ninguém.

## Endpoints

| Método | Rota | Descrição |
|---|---|---|
| POST | `/api/mensagens` | Agenda a partir de uma mensagem em português |
| POST | `/api/agendamentos` | Agenda com data e horário informados |
| GET | `/api/disponibilidade` | Informa se um horário pode ser marcado |

### Agendar por mensagem

```bash
curl -X POST http://localhost:8000/api/mensagens \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"cliente": "Ana", "email": "ana@example.com", "mensagem": "quero marcar amanhã às 9h"}'
```

O campo `email` é opcional: sem ele, a consulta é marcada, mas a confirmação não é enviada.

Se faltar o horário na mensagem, a resposta é `422`:

```json
{
  "message": "Qual horário você prefere?",
  "conversa_id": "01a2c280-28af-7d99-8e28-c3b04cd632eb"
}
```

O `conversa_id` também vem quando o horário é recusado (ocupado, fora do atendimento ou que já passou). Para continuar, mande só o que faltou ou o que mudou, com o `conversa_id` recebido:

```bash
curl -X POST http://localhost:8000/api/mensagens \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"cliente": "Ana", "email": "ana@example.com", "mensagem": "às 9h", "conversa_id": "01a2c280-28af-7d99-8e28-c3b04cd632eb"}'
```

Se "amanhã" cair em um fim de semana, a resposta é `422` com os horários de atendimento.

### Agendar com data e horário

```bash
curl -X POST http://localhost:8000/api/agendamentos \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"cliente": "Ana", "email": "ana@example.com", "data": "2027-01-15", "horario": "09:00"}'
```

### Consultar um horário

```bash
curl "http://localhost:8000/api/disponibilidade?data=2027-01-15&horario=09:00"
```

```json
{ "disponivel": false }
```

## Testes

Os testes usam um banco separado, para não apagar os dados do banco principal. Crie-o uma vez:

```bash
docker compose exec db createdb -U assistente assistente_teste
```

Depois, rode:

```bash
docker compose exec app php artisan test
```

São **61 testes**. A IA e o envio de e-mails são simulados, então eles não usam a internet nem consomem o limite da API.

## Decisões técnicas

- **Testes no PostgreSQL, não no SQLite.** O PostgreSQL devolve o horário com segundos (`09:00:00`), e isso fazia um horário ocupado aparecer como livre. Os testes em SQLite não mostravam o problema.
- **Duas proteções contra consultas que se cruzam.** O código confere antes e responde `409`. Se dois pedidos chegarem no mesmo instante, quem garante é o banco, com uma restrição de exclusão do PostgreSQL (`EXCLUDE` com `tsrange`), e o segundo também recebe `409`. Um índice `unique` não bastaria, porque 09:00 e 09:15 são horários diferentes.
- **Data de hoje no fuso do Brasil.** A aplicação roda em UTC, e entre 21h e meia-noite já é o dia seguinte. Sem a conversão, "amanhã" seria marcado no dia errado.
- **Resposta da IA com formato definido.** Ela devolve só os campos `data` e `horario`, com `null` quando o cliente não informa.
- **Memória de conversa no código, não na IA.** A API guarda só a data e o horário já entendidos e completa o pedido na mensagem seguinte, inclusive depois de uma recusa: "então às 10h" mantém o dia. A IA lê uma frase por vez, sem receber o histórico. O que o cliente diz por último tem prioridade, para ele poder corrigir, e a conversa é apagada depois do agendamento.
- **Falhas da IA separadas por tipo.** As temporárias (limite atingido, sem conexão) viram `503` e vão para o log. Uma chave inválida continua sendo erro interno, porque tentar de novo não resolve.
- **Confirmação em segundo plano.** O cliente recebe a resposta sem esperar o envio do e-mail, e um servidor de e-mail fora do ar não impede ninguém de marcar. Se falhar, a tarefa é tentada até 3 vezes e depois fica guardada para reenvio.

## Estrutura

```
app/
├── Ai/Agents/InterpretadorDeMensagem.php   # instruções e formato da resposta da IA
├── Http/Controllers/
│   ├── MensagemController.php              # agenda a partir da mensagem
│   └── AgendamentoController.php           # agenda e consulta a disponibilidade
├── Jobs/EnviarConfirmacao.php              # envia a confirmação, executado pela fila
├── Mail/ConfirmacaoDeAgendamento.php       # e-mail de confirmação
├── Models/
│   ├── Agendamento.php
│   └── Conversa.php                        # o que o cliente já informou
└── Services/Agenda.php                     # regras da agenda e marcação de horário
tests/
├── Feature/                                # testes das rotas e das instruções da IA
└── Unit/                                   # testes do horário de atendimento
```

## Próximos passos

- [ ] Confirmar também pelo WhatsApp
- [ ] Aumentar o intervalo entre as tentativas de envio do e-mail

---

Desenvolvido por **Anderson Galvão** · [LinkedIn](https://www.linkedin.com/in/aqgalvaojr/)
