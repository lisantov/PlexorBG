import type { LikeMeta } from '@/types/likeable';

export type TaskSort = 'latest' | 'likes';

export type TaskListItem = {
    id: string;
    title: string;
    description: string;
    created_at: string | null;
    comments_count?: number;
} & LikeMeta;

export type TaskDetail = TaskListItem & {
    content: string;
};

export type TaskAdminFields = Pick<
    TaskDetail,
    'id' | 'title' | 'description' | 'content'
> & {
    reference_code: string;
    answer: string;
    status: 'CREATED' | 'APPROVED' | 'REJECTED' | 'ARCHIVED';
};
