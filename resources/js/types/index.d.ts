export interface User {
    id: number;
    name: string;
    email: string;
    username?: string;
    role?: 'admin' | 'teacher' | 'student';
    phone?: string;
    status?: string;
    avatar?: string;
    email_verified_at?: string;
}

export interface AnnouncementAuthor {
    id: number;
    name: string;
    username?: string | null;
    role?: string | null;
}

export interface AnnouncementClassRef {
    id: number;
    name: string;
    course?: {
        id: number;
        title: string;
    } | null;
}

export interface AnnouncementItem {
    id: number;
    title: string;
    slug?: string;
    excerpt?: string;
    content: string;
    status?: 'draft' | 'published';
    is_pinned: boolean;
    class_id?: number | null;
    published_at: string | null;
    notified_at?: string | null;
    created_at?: string | null;
    author?: AnnouncementAuthor | null;
    course_class?: AnnouncementClassRef | null;
    can_edit?: boolean;
    can_delete?: boolean;
}

export interface StudentNotificationPayload {
    announcement_id: number;
    title: string;
    excerpt: string;
    content: string;
    is_pinned: boolean;
    author_name?: string | null;
    class_id?: number | null;
    class_name?: string | null;
    published_at?: string | null;
}

export interface StudentNotificationItem {
    id: string;
    read_at: string | null;
    created_at: string | null;
    data: StudentNotificationPayload;
}

export interface StudentNotificationsProp {
    unread_count: number;
    items: StudentNotificationItem[];
}

export type PageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: User;
    };
    flash?: {
        success?: string;
        error?: string;
        import_errors?: string[];
    };
    locale?: string;
    studentNotifications?: StudentNotificationsProp | null;
    translations?: Record<string, any>;
};

export interface ClassCommentUser {
    id: number;
    name: string;
    username?: string;
    role?: 'admin' | 'teacher' | 'student';
    avatar?: string;
}

export interface ClassCommentItem {
    id: number;
    class_id: number;
    user_id: number;
    parent_id: number | null;
    reply_to_user_id: number | null;
    content: string;
    created_at: string;
    updated_at: string;
    user: ClassCommentUser;
    reply_to_user?: ClassCommentUser | null;
    replies?: ClassCommentItem[];
}

