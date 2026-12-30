# ResolveDesk

**A support desk where AI drafts replies from a company's own documents, and a person approves every one.**

Laravel 13 · Vue 3 · Inertia · TypeScript · MariaDB vectors · Redis and Horizon · Google Gemini · MCP

![A ticket with an AI draft and the passage it is based on](docs/images/ticket.png)

## The problem

Support teams answer the same questions again and again, although the answers are already in their help pages. A general chatbot is risky here, because it can invent a refund rule. ResolveDesk drafts replies only from uploaded documents, shows the passages it used, and says so when the documents have no answer.

## How it works

```mermaid
flowchart LR
    A[Customer question] --> B[Sort<br/>priority, category, summary]
    B --> C[Search<br/>closest passages]
    K[(Company documents<br/>as vectors)] --> C
    C --> D[Draft<br/>with sources]
    D --> E[A person edits<br/>and approves]
    E --> F[Email sent]
```

1. **Upload:** documents are split into passages and stored as vectors, which represent their meaning.
2. **Sort:** each new ticket gets a priority, a category and a one-sentence summary.
3. **Search and draft:** the passages closest in meaning are given to the model, which must name the ones it used. A draft without a source is discarded.
4. **Approve:** a team member claims the ticket, edits the draft and sends it.

This is retrieval-augmented generation (RAG). [How it works, step by step](docs/how-it-works.md) follows one ticket through the code.

## Engineering highlights

| Problem                                       | Solution                                                                                | Code                                                       |
| --------------------------------------------- | --------------------------------------------------------------------------------------- | ---------------------------------------------------------- |
| A website sends the same ticket twice         | Idempotency keys, decided by a unique database index                                    | [`ReceiveMessage`](app/Actions/Tickets/ReceiveMessage.php) |
| Two people answer the same ticket             | Row locks (`SELECT … FOR UPDATE`)                                                       | [`ClaimTicket`](app/Actions/Tickets/ClaimTicket.php)       |
| The customer writes while a reply is reviewed | Sending is refused until the new message has been read                                  | [`SendReply`](app/Actions/Tickets/SendReply.php)           |
| A worker stops while sending an email         | The reply is marked for a person to check, because sending again could reach them twice | [`DeliverReply`](app/Jobs/DeliverReply.php)                |
| The AI service fails                          | Retries with growing delays, then the AI credit is returned exactly once                | [`FinishAi`](app/Actions/Tickets/FinishAi.php)             |
| One team must never see another team's data   | Tickets and documents are always loaded through the signed-in user's team               | [`routes/web.php`](routes/web.php)                         |
| An outside AI assistant needs access          | An MCP server that can search and save drafts, but deliberately cannot send             | [`app/Mcp`](app/Mcp)                                       |

## Is the search any good?

`php artisan rag:evaluate` measures it with the real embedding model: 36 questions with a known answer and 8 without one, asked about a fictional handbook.

| Minimum similarity | Right passage found | Right passage ranked first | Unanswerable questions that still got passages |
| ------------------ | ------------------- | -------------------------- | ---------------------------------------------- |
| 0.55 (current)     | 100%                | 75%                        | 8 of 8                                         |
| 0.60               | 97.2%               | 75%                        | 3 of 8                                         |
| 0.65               | 69.4%               | 61.1%                      | 1 of 8                                         |

The handbook has only 12 passages and each search returns up to 6, so "ranked first" is the more meaningful column. The last column shows why the model must also be allowed to answer "the documents do not say".

## Run it locally

You need PHP 8.4+, Composer, Node.js, Docker and a free [Gemini API key](https://aistudio.google.com/api-keys).

```bash
cp .env.example .env         # then set GEMINI_API_KEY
docker compose up -d --wait
composer setup
composer dev                 # web server, queue workers, scheduler and Vite
```

1. Open <http://localhost:8000> and register. The confirmation email appears in the local inbox at <http://localhost:8025>.
2. Upload [`docs/sample-knowledge-base.md`](docs/sample-knowledge-base.md) under **Knowledge base**.
3. Create a ticket such as "My lamp does not turn on" to get a draft, and "Are you hiring developers?" to see it decline.

## Tests

```bash
php artisan test
```

109 tests cover the ticket flow, retries, team isolation, the API and the MCP server. They use a separate database and never call the AI service.

## Known limits

- Search uses meaning only. Exact terms such as product codes would benefit from adding keyword search.
- The evaluation measures the search, not the wording of the drafts.
- Gemini is the only AI provider, with no fallback if it is unavailable.

## About this project

Built with AI assistance (Claude Code and Laravel Boost).
