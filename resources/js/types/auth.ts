export type User = {
    id: string;
    login: string;
    email: string;
    avatar?: string;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User | null;
    isAdmin: boolean;
    isModerator: boolean;
    canModerateTrainerApplications: boolean;
};
