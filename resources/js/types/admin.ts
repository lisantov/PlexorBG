import type { AdminTrainerApplicationListItem } from '@/types/trainer-application';

export type AdminTab = 'news' | 'trainers' | 'applications';

export type AdminNewsStatus = 'PUBLISHED' | 'DRAFT' | 'HIDDEN' | 'ARCHIVED';

export type AdminNewsListItem = {
    id: string;
    title: string;
    author: string | null;
    status: AdminNewsStatus;
    created_at: string | null;
};

export type AdminNewsStatusFilter = AdminNewsStatus | 'all';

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

export type { AdminTrainerApplicationListItem };
