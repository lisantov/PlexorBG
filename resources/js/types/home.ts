export type HomeNewsCard = {
    id: string;
    title: string;
    image_url: string | null;
    created_at: string | null;
};

export type HomeTopTask = {
    id: string;
    title: string;
    description: string;
    likes_count: number;
};

export type TopTaskPeriod = 'day' | 'week' | 'month';

export type HomeStats = {
    users: string;
    tasks: string;
    solutions: string;
    discussions: string;
};
