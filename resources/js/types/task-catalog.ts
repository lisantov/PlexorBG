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
    function_parameters: string;
    sample_input: string | null;
    sample_output: string;
};

export type TaskTestGenerationStatus =
    | 'none'
    | 'pending'
    | 'succeeded'
    | 'failed';

export type TaskAdminFields = Pick<
    TaskDetail,
    'id' | 'title' | 'description' | 'content'
> & {
    function_parameters: string;
    sample_input: string | null;
    reference_code: string;
    answer: string;
    status: 'CREATED' | 'APPROVED' | 'REJECTED' | 'ARCHIVED';
    automated_test_code: string | null;
    test_generation_status: TaskTestGenerationStatus;
    test_generation_error: string | null;
    tests_generated_at: string | null;
};
