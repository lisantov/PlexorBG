import type { AdminTrainerApplicationListItem } from '@/types/trainer-application';

export type AdminTab = 'news' | 'trainers' | 'applications' | 'users';

export type AdminNewsStatus = 'PUBLISHED' | 'DRAFT' | 'HIDDEN' | 'ARCHIVED';

export type AdminNewsListItem = {
    id: string;
    title: string;
    author: string | null;
    status: AdminNewsStatus;
    created_at: string | null;
};

export type AdminNewsStatusFilter = AdminNewsStatus | 'all';

export type AdminNewsSort = 'latest' | 'likes';

export type AdminTrainerStatus =
    | 'CREATED'
    | 'APPROVED'
    | 'REJECTED'
    | 'ARCHIVED';

export type AdminTrainerListItem = {
    id: string;
    title: string;
    description: string;
    status: AdminTrainerStatus;
    created_at: string | null;
};

export type AdminTrainerStatusFilter = AdminTrainerStatus | 'all';

export type AdminUserListItem = {
    id: string;
    login: string;
    email: string;
    role: string | null;
    is_blocked: boolean;
    created_at: string | null;
};

export type AdminUserRoleFilter = 'all' | 'Admin' | 'User' | 'Moderator';

export type AdminUserBlockedFilter = 'all' | 'active' | 'blocked';

export type AdminUserSort = 'latest' | 'login';

export type { AdminTrainerApplicationListItem };