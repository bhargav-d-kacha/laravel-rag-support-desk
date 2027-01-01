# ResolveDesk

**AI support desk that answers customer questions from company documents. AI drafts the reply, and a support team member approves it.**

[Live demo](https://resolvedesk-taupe.vercel.app/) (no account needed) · Laravel 13 · Vue 3 · Inertia · TypeScript · Laravel AI SDK · Laravel MCP · Google Gemini

![A ticket: question, passages found, AI draft, approval](docs/images/ticket.png)

## The problem

**Reading long Terms & Conditions is hard. Asking a question is easy.** So customers ask, and support teams answer the same questions again and again. A general chatbot is risky here, because it can invent a refund rule. ResolveDesk drafts replies only from uploaded documents, shows its sources, and says so when the documents have no answer.

## The flow

```mermaid
flowchart LR
    Q[1. Customer<br/>question] --> S[2. Search<br/>closest passages]
    D[(Documents<br/>as vectors)] --> S
    S --> A[3. AI draft<br/>with sources]
    A --> H[4. A person<br/>approves]
```

| Step    | What happens                                                                                                         | Code                                                                                          |
| ------- | -------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------- |
| Prepare | A document is split into passages. Each becomes a vector of 768 numbers that represents its meaning.                 | [`TextChunker`](app/Services/TextChunker.php), [`EmbedDocument`](app/Jobs/EmbedDocument.php)  |
| Search  | The question becomes a vector too. The database returns up to 6 passages with a similar meaning.                     | [`Retriever`](app/Services/Retriever.php)                                                     |
| Draft   | The model gets the question and those passages. It returns a category, a priority, a reply and the passages it used. | [`AnswerTicket`](app/Jobs/AnswerTicket.php), [`SupportAgent`](app/Ai/Agents/SupportAgent.php) |
| Approve | A person checks the draft against its sources, edits it and approves it. The demo does not send emails.              | [`TicketController`](app/Http/Controllers/TicketController.php)                               |

To read the code, start with [`AnswerTicket`](app/Jobs/AnswerTicket.php): it contains the whole AI flow.

## RAG, AI, MCP and Boost

- **RAG** (retrieval-augmented generation): search first, then write from what was found. Steps 2 and 3 above.
- **Laravel AI SDK:** creates the vectors and runs the agent that writes the draft.
- **MCP** (Model Context Protocol): ResolveDesk is an MCP server with four tools, so an assistant such as Claude can search the documents, read tickets and save drafts. It cannot approve them. See [`app/Mcp`](app/Mcp), or try it on the MCP page of the demo.
- **Laravel Boost:** an MCP server for developers, used while building this project. It gives the coding assistant the database schema, logs and matching documentation. It is not part of the running app.

## Design decisions

- **A draft needs a real source.** If the model names no passage, or one that does not exist, the draft is discarded.
- **Teams are separate.** Each visitor gets a private workspace, and every ticket, document and search is limited to it.
- **An approval is final.** The status is checked and changed in one statement, so a double click or a late AI result cannot overwrite it.
- **AI failures are visible.** The ticket says so and can be tried again.

## Is the search any good?

`php artisan rag:evaluate` measures it with the real embedding model: 36 questions with a known answer and 8 without one, about a fictional handbook of 12 passages.

| Minimum similarity | Right passage found | Right passage ranked first | Unanswerable questions that still got passages |
| ------------------ | ------------------- | -------------------------- | ---------------------------------------------- |
| 0.55 (current)     | 97.2%               | 75%                        | 8 of 8                                         |
| 0.60               | 94.4%               | 75%                        | 2 of 8                                         |
| 0.65               | 61.1%               | 55.6%                      | 1 of 8                                         |

The last column shows why the model must also be allowed to say that the documents have no answer.

## Run it locally

You need PHP 8.4+, Composer, Node.js, Docker and a free [Gemini API key](https://aistudio.google.com/api-keys).

```bash
cp .env.example .env         # then set GEMINI_API_KEY
docker compose up -d --wait
composer setup
composer dev
```

Open <http://localhost:8000> and choose **Try the demo**. Run the tests with `php artisan test`; they never call the AI service.

## Known limits

- Search compares meaning only. Exact terms such as product codes would benefit from adding keyword search.
- The evaluation measures the search, not the wording of the drafts.

## About this project

Built with AI assistance (Claude Code and Laravel Boost). [How to explain it](docs/how-it-works.md).
