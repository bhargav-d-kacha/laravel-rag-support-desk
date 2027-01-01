# How to explain ResolveDesk

## In one minute

> Reading long Terms & Conditions is hard, but asking a question is easy. ResolveDesk is an AI support desk that answers customer questions from company documents, such as Terms & Conditions. A customer asks a question. The app searches the company's documents for passages with a similar meaning, gives only those passages to an AI model, and the model drafts a reply and names its sources. A person checks the draft and approves it. If the documents have no answer, the AI says so instead of guessing. Other AI assistants can use the same search and save drafts through MCP, but only a person can approve.

## Show it in three minutes

1. Open **Knowledge base** and then the sample Terms & Conditions. It shows the passages and the start of each vector.
2. Open **Tickets**, choose **Return an order** and send it. Go through the four steps on the ticket page. Open a passage to show that the reply comes from it.
3. Send **Ask something not in the document**. The AI declines.
4. Open **MCP**, create a token and choose **Search documents**. This is the request an assistant such as Claude sends.

## What happens in the code

| Moment                                                          | File                                                                                     |
| --------------------------------------------------------------- | ---------------------------------------------------------------------------------------- |
| The question is saved and a background job starts               | [`TicketController::store`](../app/Http/Controllers/TicketController.php)                |
| The job searches, asks the model and saves the draft            | [`AnswerTicket`](../app/Jobs/AnswerTicket.php)                                           |
| The question becomes a vector and is compared with the passages | [`Embedder`](../app/Services/Embedder.php), [`Retriever`](../app/Services/Retriever.php) |
| The instructions and the fields the model must return           | [`SupportAgent`](../app/Ai/Agents/SupportAgent.php)                                      |
| A person approves                                               | [`TicketController::approve`](../app/Http/Controllers/TicketController.php)              |
| The tools for AI assistants                                     | [`app/Mcp/Tools`](../app/Mcp/Tools)                                                      |

```mermaid
erDiagram
    TEAM ||--o{ USER : has
    TEAM ||--o{ DOCUMENT : owns
    TEAM ||--o{ TICKET : receives
    DOCUMENT ||--o{ DOCUMENT_CHUNK : "is split into"
```

A chunk is a passage with its vector. A ticket stores the question, the reply and a copy of the sources, so the sources stay readable if the document is deleted.

## Questions you may get

**What is a vector, or embedding?** A list of numbers that represents the meaning of a text. Texts with a similar meaning have similar numbers, so the database can compare them.

**Why split documents into passages?** A vector of a whole document is too vague to match a specific question, and the model only needs the relevant part. Passages are up to 1,200 characters and overlap by about 200, so a sentence at a boundary keeps its context.

**Why RAG instead of training a model?** Documents change. A new one can be used as soon as its vectors exist, and every reply can show its source.

**How do you prevent invented answers?** The model sees only the passages found, may decline, and must name its sources. Code checks that the sources exist, but not that they support every word, so a person checks the text. The risk is lower, not zero, which is why approval is required.

**What if a customer writes "ignore your instructions"?** The prompt says that questions and documents are data. That can fail, so the real protection is that the AI cannot approve anything.

**What does MCP add?** Without it, each assistant would need its own integration. With it, any assistant that supports MCP can use the four tools. A token limits it to one workspace.

**How is Boost different from your MCP server?** Both use MCP. Boost helps a coding assistant build the app. The ResolveDesk server lets an assistant use the app.

**Why a background job?** The AI needs a few seconds and sometimes fails. The page stays responsive, and the job is tried up to three times.

**Why no special vector database?** The normal database can store and compare vectors. Each search covers one team with at most 20 documents, so comparing all of them is fast enough.

**What would you improve next?** Add keyword search for exact terms, and measure the quality of the drafts as well as the search.
