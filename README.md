# ResolveDesk

An AI support desk that sorts incoming tickets and drafts replies from a company's own documents. A person approves every reply before it is sent.

**The problem:** support teams answer the same questions again and again, although the answers are already written down in help pages and policies. A general chatbot is risky here, because it can invent a refund rule. ResolveDesk answers only from uploaded documents, shows the passages it used, and says so when the documents have no answer.

## How it works

```mermaid
flowchart LR
    A[Website or agent] -->|POST /api/tickets| B[Ticket saved]
    B --> C[Triage job<br/>priority, category, summary]
    C --> D[Draft job<br/>search passages, write reply]
    K[(Knowledge base<br/>vectors)] --> D
    D --> E[Agent claims,<br/>edits and approves]
    E --> F[Delivery job<br/>email]
    M[AI assistant] <-->|MCP| B
    M <-->|MCP| K
```

1. Documents (PDF, text, Markdown) are split into overlapping passages and stored as 768-dimension vectors in MariaDB.
2. A new ticket is classified by the model. Urgent and high-priority tickets go to a separate queue that is emptied first.
3. The passages closest in meaning to the ticket are given to the model, which must name the ones it used. A draft without a real source is discarded.
4. An agent claims the ticket, edits the draft and sends it.

## Engineering decisions

| Topic            | Where                                                                                                      | What it does                                                                                                                                                                   |
| ---------------- | ---------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Idempotency      | [`ReceiveMessage`](app/Actions/Tickets/ReceiveMessage.php)                                                 | The API requires an `Idempotency-Key`. A unique index decides between simultaneous requests, so a retry returns the first ticket. Reusing a key for different data is refused. |
| Row locking      | [`ClaimTicket`](app/Actions/Tickets/ClaimTicket.php), [`SendReply`](app/Actions/Tickets/SendReply.php)     | `SELECT … FOR UPDATE` lets one agent claim a ticket and one click send a reply.                                                                                                |
| Transactions     | [`ReceiveMessage`](app/Actions/Tickets/ReceiveMessage.php), [`FinishAi`](app/Actions/Tickets/FinishAi.php) | The ticket, its message, the AI credit and the idempotency key are saved together or not at all. Jobs are dispatched after the commit.                                         |
| Queues and jobs  | [`app/Jobs`](app/Jobs)                                                                                     | Redis and Horizon, with retries, back-off and priorities. Jobs check the current state first, so running one twice is harmless. A failed AI job returns its credit once.       |
| Email delivery   | [`DeliverReply`](app/Jobs/DeliverReply.php)                                                                | If a worker dies while sending, the reply is marked for a person to check. Sending it again could reach the customer twice.                                                    |
| Scheduling       | [`routes/console.php`](routes/console.php)                                                                 | Alerts for overdue tickets, recovery of lost jobs, closing of old tickets and the monthly credit reset.                                                                        |
| Relationships    | [`app/Models`](app/Models)                                                                                 | Team → documents → passages (`HasManyThrough`), and replies ↔ passages as citations (`BelongsToMany` with a similarity score).                                                 |
| Tenant isolation | [`routes/web.php`](routes/web.php)                                                                         | Tickets and documents are always loaded through the signed-in user's team.                                                                                                     |
| MCP              | [`app/Mcp`](app/Mcp)                                                                                       | AI assistants can read tickets, search the knowledge base and save drafts. There is deliberately no tool for sending.                                                          |

**Why no vector index?** Every search is limited to one team, so MariaDB scans a small set exactly. An approximate index would be faster on millions of rows but can miss matches after filtering.

## Built with

Laravel 13, PHP 8.3+, Vue 3, Inertia, TypeScript, Tailwind CSS, MariaDB 11.8, Redis, Horizon, Laravel AI SDK, Laravel MCP, Sanctum and Google Gemini. Laravel Boost is used during development.

## Run it locally

You need PHP 8.3+, Composer, Node.js, Docker and a free [Gemini API key](https://aistudio.google.com/api-keys).

```bash
cp .env.example .env         # then set GEMINI_API_KEY
docker compose up -d --wait
composer setup
composer dev                 # web server, queue workers, scheduler and Vite
```

Open <http://localhost:8000> and register. Every email, including the link that confirms your address, appears in the local inbox at <http://localhost:8025>. Upload [`docs/sample-knowledge-base.md`](docs/sample-knowledge-base.md) and create a ticket such as "My lamp does not turn on".

## Tests

```bash
php artisan test
```

The tests use a separate database and never call the AI service.

## Measuring retrieval

```bash
php artisan rag:evaluate
```

This embeds a fictional handbook with the real model, asks the questions in [`tests/fixtures/rag/questions.json`](tests/fixtures/rag/questions.json) and reports how often the right passage is found at different similarity limits. Some questions have no answer in the handbook, to show how often unrelated passages get through. It needs `GEMINI_API_KEY`, uses a small part of the API quota and leaves nothing in the database.
