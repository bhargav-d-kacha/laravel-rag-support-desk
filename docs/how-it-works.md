# How ResolveDesk works, step by step

This follows one ticket through the code: a customer writes "My lamp does not turn on". For a summary, see the [README](../README.md).

![Open tickets, sorted by the time they are due](images/dashboard.png)

## 1. Documents become searchable

Code: [`DocumentController`](../app/Http/Controllers/DocumentController.php), [`TextChunker`](../app/Services/TextChunker.php), [`EmbedDocument`](../app/Jobs/EmbedDocument.php)

- The text of a PDF, text or Markdown file is split into passages of up to 1,200 characters. They overlap by about 200 characters, so a sentence at a boundary keeps its context.
- A passage never crosses a page, so it can be cited by page number.
- A background job asks Gemini for a vector of 768 numbers for each passage. If the job is retried, it continues with the passages that are still missing.

## 2. The ticket is saved

Code: [`ReceiveMessage`](../app/Actions/Tickets/ReceiveMessage.php)

- Tickets come from the web form or from `POST /api/tickets`.
- The ticket, its message, the AI credit it uses and the idempotency key are saved in one transaction: all of them or none.
- If a website repeats a request with the same `Idempotency-Key`, it gets the first ticket back. The same key with different data is refused.
- The background job starts only after the transaction is complete. Otherwise a fast worker could look for a ticket that does not exist yet.

## 3. The ticket is sorted

Code: [`TriageTicket`](../app/Jobs/TriageTicket.php), [`TicketClassifier`](../app/Ai/Agents/TicketClassifier.php)

- The model returns structured data: a priority, a category and a summary.
- The priority sets the deadline: urgent 1 hour, high 4 hours, normal 24 hours, low 72 hours.
- Urgent and high-priority drafts go to a separate queue that is emptied first.

## 4. The right passages are found

Code: [`Retriever`](../app/Services/Retriever.php)

- The question becomes a vector too, and the database returns the passages with the most similar vectors.
- It is searched twice, alone and together with the ticket's subject, because a short message can mean little without it. The best 6 results are kept.
- Only the documents of the ticket's own team are searched.

## 5. A draft is written

Code: [`DraftReply`](../app/Jobs/DraftReply.php), [`ReplyWriter`](../app/Ai/Agents/ReplyWriter.php), [`FinishAi`](../app/Actions/Tickets/FinishAi.php)

- The model may use only the passages it is given, and must list the ones it used. They are saved as citations.
- No draft is offered if no passage was similar enough, the model says it cannot answer, or it names no source.
- The prompt tells the model to treat tickets and documents as data and to ignore instructions inside them. The main protection is step 6: the AI cannot send anything.

## 6. A person approves it

Code: [`ClaimTicket`](../app/Actions/Tickets/ClaimTicket.php), [`SendReply`](../app/Actions/Tickets/SendReply.php)

- One person claims the ticket. A row lock decides if two people click at the same moment.
- Sending is refused if the ticket was already answered, or if the customer has written again since the page was read.

## 7. The email is delivered once

Code: [`DeliverReply`](../app/Jobs/DeliverReply.php)

- A reply moves from "queued" to "sending" to "sent". Only the worker that makes the first change may send it.
- If that worker stops halfway, nobody knows whether the email left. The reply is then marked for a person to check instead of being sent again.

## Work that runs on a schedule

Code: [`routes/console.php`](../routes/console.php)

| How often       | What happens                                                   |
| --------------- | -------------------------------------------------------------- |
| Every minute    | The team is alerted once about each overdue ticket             |
| Every 5 minutes | Tickets and replies whose background job was lost are released |
| Every hour      | Tickets answered more than 7 days ago are closed               |
| Every day       | Old idempotency keys are deleted                               |
| Every month     | AI credits are reset                                           |

## Data model

```mermaid
erDiagram
    TEAM ||--o{ USER : has
    TEAM ||--o{ DOCUMENT : owns
    TEAM ||--o{ TICKET : receives
    DOCUMENT ||--o{ PASSAGE : "is split into"
    TICKET ||--o{ MESSAGE : contains
    MESSAGE }o--o{ PASSAGE : cites
```

Passages are stored in `document_chunks`, messages in `ticket_messages` and the links between them in `citations`.

## Design choices

**Why RAG instead of training a model?** Policies change. A new document can be used as soon as it is processed, and every draft can show its source.

**Why store vectors in MariaDB?** It already holds the other data, so there is no second database to run or keep in step, and one query can search and limit results to a team.

**Why no vector index?** Each search covers one team with at most 20 documents, so an exact scan is practical. An approximate index would be faster on millions of rows, but can miss matches after filtering by team.

**Why does a person approve every reply?** A wrong promise about a refund costs more than a few seconds of checking.
