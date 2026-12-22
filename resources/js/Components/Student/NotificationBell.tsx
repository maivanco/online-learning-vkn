import { useEffect, useRef, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import AnnouncementDetailModal from '@/Components/Announcements/AnnouncementDetailModal';
import { AnnouncementItem, PageProps, StudentNotificationItem } from '@/types';
import { useTranslation } from '@/utils/useTranslation';

function formatRelativeTime(dateString: string | null | undefined, locale: string, justNowLabel: string): string {
    if (!dateString) {
        return '';
    }

    const parsed = new Date(dateString);
    if (Number.isNaN(parsed.getTime())) {
        return '';
    }

    const diffSeconds = Math.floor((Date.now() - parsed.getTime()) / 1000);
    if (diffSeconds < 60) {
        return justNowLabel;
    }

    try {
        return new Intl.DateTimeFormat(locale === 'vi' ? 'vi-VN' : 'en-US', {
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(parsed);
    } catch {
        return parsed.toLocaleDateString();
    }
}

export default function NotificationBell() {
    const t = useTranslation();
    const { props } = usePage<PageProps>();
    const studentNotifications = props.studentNotifications;
    const locale = props.locale || 'en';

    const [isOpen, setIsOpen] = useState(false);
    const [selectedAnnouncement, setSelectedAnnouncement] = useState<AnnouncementItem | null>(null);
    const containerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const handleClickOutside = (event: MouseEvent) => {
            if (containerRef.current && !containerRef.current.contains(event.target as Node)) {
                setIsOpen(false);
            }
        };

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setIsOpen(false);
            }
        };

        document.addEventListener('mousedown', handleClickOutside);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [isOpen]);

    if (!studentNotifications) {
        return null;
    }

    const { unread_count: unreadCount, items } = studentNotifications;
    const badgeText = unreadCount > 99 ? '99+' : String(unreadCount);

    const handleMarkAsRead = (notificationId: string) => {
        router.post(
            route('student.notifications.read', notificationId),
            {},
            {
                preserveScroll: true,
                only: ['studentNotifications'],
            },
        );
    };

    const handleMarkAllAsRead = () => {
        if (unreadCount === 0) {
            return;
        }

        router.post(
            route('student.notifications.read-all'),
            {},
            {
                preserveScroll: true,
                only: ['studentNotifications'],
            },
        );
    };

    const handleOpenNotification = (item: StudentNotificationItem) => {
        setIsOpen(false);
        setSelectedAnnouncement({
            id: item.data.announcement_id,
            title: item.data.title,
            excerpt: item.data.excerpt,
            content: item.data.content,
            is_pinned: Boolean(item.data.is_pinned),
            published_at: item.data.published_at || item.created_at,
            author: item.data.author_name
                ? {
                    id: 0,
                    name: item.data.author_name,
                }
                : null,
            course_class: item.data.class_name
                ? {
                    id: item.data.class_id || 0,
                    name: item.data.class_name,
                }
                : null,
        });

        if (!item.read_at) {
            handleMarkAsRead(item.id);
        }
    };

    return (
        <>
            <div ref={containerRef} className="relative">
                <button
                    type="button"
                    onClick={() => setIsOpen((prev) => !prev)}
                    className="relative inline-flex items-center justify-center w-9 h-9 rounded-lg border border-stone-700 text-stone-200 hover:text-white hover:bg-stone-800 transition focus:outline-none focus:ring-2 focus:ring-amber-500/50"
                    aria-label={t('announcements.bell_aria_label')}
                    aria-expanded={isOpen}
                    aria-haspopup="true"
                >
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            strokeWidth="2"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                        />
                    </svg>

                    {unreadCount > 0 && (
                        <span className="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-amber-500 text-stone-950 text-[10px] font-bold leading-none flex items-center justify-center shadow ring-2 ring-stone-900">
                            {badgeText}
                        </span>
                    )}
                </button>

                {isOpen && (
                    <div className="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white text-stone-900 border border-stone-200 shadow-2xl overflow-hidden z-50">
                        <div className="px-4 py-3 border-b border-stone-100 bg-stone-50 flex items-center justify-between gap-2">
                            <div className="flex items-center gap-2 min-w-0">
                                <span className="font-bold text-sm text-stone-900">
                                    {t('announcements.bell_title')}
                                </span>
                                {unreadCount > 0 && (
                                    <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                                        {t('announcements.bell_unread_count', { count: String(unreadCount) })}
                                    </span>
                                )}
                            </div>

                            {unreadCount > 0 && (
                                <button
                                    type="button"
                                    onClick={handleMarkAllAsRead}
                                    className="text-[11px] font-semibold text-amber-700 hover:text-amber-800 hover:underline shrink-0"
                                >
                                    {t('announcements.bell_mark_all_read')}
                                </button>
                            )}
                        </div>

                        <div className="max-h-96 overflow-y-auto divide-y divide-stone-100">
                            {items.length === 0 ? (
                                <div className="px-5 py-10 text-center space-y-1.5">
                                    <div className="w-10 h-10 mx-auto rounded-full bg-stone-100 flex items-center justify-center text-stone-400">
                                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.75" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                    </div>
                                    <p className="text-xs font-semibold text-stone-700">
                                        {t('announcements.bell_empty')}
                                    </p>
                                    <p className="text-[11px] text-stone-500">
                                        {t('announcements.bell_empty_desc')}
                                    </p>
                                </div>
                            ) : (
                                items.map((item) => {
                                    const isUnread = !item.read_at;
                                    const timeLabel = formatRelativeTime(
                                        item.data.published_at || item.created_at,
                                        locale,
                                        t('announcements.bell_just_now'),
                                    );

                                    return (
                                        <div
                                            key={item.id}
                                            className={`px-4 py-3 transition ${
                                                isUnread
                                                    ? 'bg-amber-50/50 hover:bg-amber-50'
                                                    : 'bg-white hover:bg-stone-50'
                                            }`}
                                        >
                                            <div className="flex items-start gap-2.5">
                                                <span
                                                    className={`mt-1.5 w-2 h-2 rounded-full shrink-0 ${
                                                        isUnread ? 'bg-amber-500' : 'bg-stone-200'
                                                    }`}
                                                />
                                                <div className="min-w-0 flex-1 space-y-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => handleOpenNotification(item)}
                                                        className="text-left w-full group space-y-1"
                                                    >
                                                        <div className="flex items-center gap-1.5 flex-wrap">
                                                            {item.data.is_pinned && (
                                                                <span className="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-900">
                                                                    {t('announcements.badge_pinned')}
                                                                </span>
                                                            )}
                                                            {item.data.class_name && (
                                                                <span className="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-sky-50 text-sky-800 border border-sky-200">
                                                                    {item.data.class_name}
                                                                </span>
                                                            )}
                                                        </div>
                                                        <p className={`text-xs leading-snug group-hover:text-amber-700 transition ${
                                                            isUnread ? 'font-bold text-stone-900' : 'font-semibold text-stone-700'
                                                        }`}>
                                                            {item.data.title}
                                                        </p>
                                                        {item.data.excerpt && (
                                                            <p className="text-[11px] text-stone-500 line-clamp-2 leading-relaxed">
                                                                {item.data.excerpt}
                                                            </p>
                                                        )}
                                                    </button>

                                                    <div className="flex items-center justify-between gap-2 pt-0.5">
                                                        <span className="text-[10px] text-stone-400">
                                                            {timeLabel}
                                                        </span>
                                                        {isUnread && (
                                                            <button
                                                                type="button"
                                                                onClick={() => handleMarkAsRead(item.id)}
                                                                className="text-[10px] font-semibold text-amber-700 hover:text-amber-800 hover:underline"
                                                            >
                                                                {t('announcements.bell_mark_read')}
                                                            </button>
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })
                            )}
                        </div>
                    </div>
                )}
            </div>

            <AnnouncementDetailModal
                announcement={selectedAnnouncement}
                show={Boolean(selectedAnnouncement)}
                onClose={() => setSelectedAnnouncement(null)}
                locale={locale}
            />
        </>
    );
}
