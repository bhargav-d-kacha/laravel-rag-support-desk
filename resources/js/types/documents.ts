export type DocumentStatus = 'processing' | 'ready' | 'failed';

export type DocumentSummary = {
    id: number;
    name: string;
    status: DocumentStatus;
    page_count: number;
    created_at: string;
};

export type Source = {
    number: number;
    page: number;
    content: string;
    similarity: number;
};

export type Exchange = {
    id: number;
    question: string;
    answer: string;
    sources: Source[];
};
