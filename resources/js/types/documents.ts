export type DocumentStatus = 'processing' | 'ready' | 'failed';

export type DocumentSummary = {
    id: number;
    name: string;
    status: DocumentStatus;
    page_count: number;
    created_at: string;
};

export type Passage = {
    id: number;
    page: number;
    content: string;
    vector: number[] | null;
};
