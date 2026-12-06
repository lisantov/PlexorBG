export type TaskApplicationStatus = 'CREATED' | 'APPROVED' | 'REJECTED';

export const taskApplicationStatusLabel: Record<
    TaskApplicationStatus,
    string
> = {
    CREATED: 'На рассмотрении',
    APPROVED: 'Одобрена',
    REJECTED: 'Отклонена',
};

export type TaskApplicationListItem = {
    id: string;
    title: string;
    description: string;
    status: TaskApplicationStatus;
    created_at: string | null;
};

export type AdminTaskApplicationListItem = {
    id: string;
    title: string;
    description: string;
    author: string | null;
    created_at: string | null;
    test_generation_status?:
        | 'none'
        | 'pending'
        | 'succeeded'
        | 'failed';
    test_generation_error?: string | null;
};
