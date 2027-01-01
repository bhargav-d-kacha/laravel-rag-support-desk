export type TicketStatus =
    | 'working'
    | 'drafted'
    | 'no_answer'
    | 'failed'
    | 'answered';
export type Priority = 'urgent' | 'high' | 'normal' | 'low';

export type Source = {
    number: number;
    document: string;
    page: number;
    content: string;
    similarity: number;
    used: boolean;
};

export type Ticket = {
    id: number;
    customer_name: string;
    question: string;
    status: TicketStatus;
    priority: Priority | null;
    category: string | null;
    summary: string | null;
    reply: string | null;
    sources: Source[] | null;
    created_at: string;
};

export type TicketSummary = Pick<
    Ticket,
    | 'id'
    | 'customer_name'
    | 'question'
    | 'summary'
    | 'status'
    | 'priority'
    | 'created_at'
>;
