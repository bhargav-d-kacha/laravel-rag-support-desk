export type TicketStatus = 'open' | 'answered' | 'closed';
export type Priority = 'urgent' | 'high' | 'normal' | 'low';
export type AiStatus =
    | 'pending'
    | 'drafted'
    | 'no_answer'
    | 'failed'
    | 'no_credits';

export type Ticket = {
    id: number;
    customer_name: string;
    customer_email: string;
    subject: string;
    status: TicketStatus;
    priority: Priority;
    category: string | null;
    summary: string | null;
    ai_status: AiStatus;
    due_at: string;
    created_at: string;
    assignee: { id: number; name: string } | null;
};

export type Citation = {
    id: number;
    document: string;
    page: number;
    content: string;
};

export type TicketMessage = {
    id: number;
    from_customer: boolean;
    drafted_by_ai: boolean;
    status: 'received' | 'draft' | 'queued' | 'sending' | 'sent' | 'failed';
    body: string;
    created_at: string;
    author: string | null;
    citations: Citation[];
};
