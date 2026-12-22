import Modal from '@/Components/Modal';
import RichTextContent from '@/Components/RichTextContent';
import { AnnouncementItem } from '@/types';
import { useTranslation } from '@/utils/useTranslation';

interface AnnouncementDetailModalProps {
    announcement: AnnouncementItem | null;
    show: boolean;
    onClose: () => void;
    locale?: string;
}

function formatAnnouncementDate(dateString: string | null | undefined, locale: string): string {
    if (!dateString) {
        return '';
    }

    const parsed = new Date(dateString);
    if (Number.isNaN(parsed.getTime())) {
        return '';
    }

    try {
        return new Intl.DateTimeFormat(locale === 'vi' ? 'vi-VN' : 'en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(parsed);
    } catch {
        return parsed.toLocaleDateString();
    }
}

export default function AnnouncementDetailModal({
    announcement,
    show,
    onClose,
    locale = 'en',
}: AnnouncementDetailModalProps) {
    const t = useTranslation();

    const audienceLabel = announcement?.course_class?.name
        ? announcement.course_class.name
        : t('announcements.badge_global');
    const authorLabel = announcement?.author?.name || t('announcements.detail_unknown_author');
    const dateLabel = formatAnnouncementDate(
        announcement?.published_at || announcement?.created_at,
        locale,
    );

    return (
        <Modal show={show && Boolean(announcement)} maxWidth="xl" onClose={onClose}>
            {announcement && (
                <div className="bg-white">
                    {/* Header */}
                    <div className="px-6 py-5 border-b border-stone-200 bg-gradient-to-r from-amber-50/80 via-white to-stone-50 flex items-start justify-between gap-4">
                        <div className="space-y-2 min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                {announcement.is_pinned && (
                                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                        <svg className="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                        {t('announcements.badge_pinned')}
                                    </span>
                                )}
                                <span
                                    className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border ${
                                        announcement.course_class
                                            ? 'bg-sky-50 text-sky-800 border-sky-200'
                                            : 'bg-stone-100 text-stone-700 border-stone-200'
                                    }`}
                                >
                                    {audienceLabel}
                                </span>
                                {announcement.status === 'draft' && (
                                    <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-stone-200 text-stone-700">
                                        {t('announcements.status_draft')}
                                    </span>
                                )}
                            </div>

                            <h2 className="text-lg sm:text-xl font-bold text-stone-900 leading-snug break-words">
                                {announcement.title}
                            </h2>

                            <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-stone-500">
                                <span>
                                    <span className="font-medium text-stone-600">{t('announcements.detail_author')}:</span>{' '}
                                    {authorLabel}
                                </span>
                                {dateLabel && (
                                    <span>
                                        <span className="font-medium text-stone-600">{t('announcements.detail_date')}:</span>{' '}
                                        {dateLabel}
                                    </span>
                                )}
                            </div>
                        </div>

                        <button
                            type="button"
                            onClick={onClose}
                            className="shrink-0 p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition"
                            aria-label={t('announcements.action_close')}
                        >
                            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {/* Body */}
                    <div className="px-6 py-6 max-h-[65vh] overflow-y-auto">
                        <RichTextContent content={announcement.content} size="sm" />
                    </div>

                    {/* Footer */}
                    <div className="px-6 py-3.5 border-t border-stone-200 bg-stone-50 flex justify-end">
                        <button
                            type="button"
                            onClick={onClose}
                            className="px-4 py-2 rounded-xl text-xs font-semibold bg-stone-900 hover:bg-stone-800 text-white transition"
                        >
                            {t('announcements.action_close')}
                        </button>
                    </div>
                </div>
            )}
        </Modal>
    );
}
