import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import AnnouncementDetailModal from '@/Components/Announcements/AnnouncementDetailModal';
import Modal from '@/Components/Modal';
import { Head, Link, router } from '@inertiajs/react';
import { AnnouncementClassRef, AnnouncementItem, PageProps } from '@/types';
import { useTranslation } from '@/utils/useTranslation';

interface PaginatedAnnouncements {
    data: AnnouncementItem[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

interface AnnouncementStats {
    total: number;
    published: number;
    draft: number;
    pinned: number;
}

interface AnnouncementsIndexProps extends PageProps {
    announcements: PaginatedAnnouncements;
    stats: AnnouncementStats;
    classes: AnnouncementClassRef[];
    filters: {
        search: string;
        status: string;
        class_id: string;
    };
}

function formatDateTime(dateString: string | null | undefined, locale: string): string {
    if (!dateString) {
        return '—';
    }

    const parsed = new Date(dateString);
    if (Number.isNaN(parsed.getTime())) {
        return '—';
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

export default function AnnouncementsIndex({
    auth,
    announcements,
    stats,
    classes,
    filters,
    flash,
    locale = 'en',
}: AnnouncementsIndexProps) {
    const t = useTranslation();

    const [search, setSearch] = useState(filters.search || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || 'all');
    const [classFilter, setClassFilter] = useState(filters.class_id || 'all');
    const [previewItem, setPreviewItem] = useState<AnnouncementItem | null>(null);
    const [itemToDelete, setItemToDelete] = useState<AnnouncementItem | null>(null);
    const [isDeleting, setIsDeleting] = useState(false);
    const [publishingId, setPublishingId] = useState<number | null>(null);

    const applyFilters = (next: { search?: string; status?: string; class_id?: string }) => {
        const query = {
            search: next.search ?? search,
            status: next.status ?? statusFilter,
            class_id: next.class_id ?? classFilter,
        };

        router.get(route('admin.announcements.index'), query, {
            preserveState: true,
            replace: true,
        });
    };

    const handleSearchSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        applyFilters({ search });
    };

    const handleResetFilters = () => {
        setSearch('');
        setStatusFilter('all');
        setClassFilter('all');
        router.get(route('admin.announcements.index'), {}, {
            preserveState: true,
            replace: true,
        });
    };

    const handlePublish = (item: AnnouncementItem) => {
        setPublishingId(item.id);
        router.patch(route('admin.announcements.publish', item.id), {}, {
            preserveScroll: true,
            onFinish: () => setPublishingId(null),
        });
    };

    const handleConfirmDelete = () => {
        if (!itemToDelete) {
            return;
        }

        setIsDeleting(true);
        router.delete(route('admin.announcements.destroy', itemToDelete.id), {
            preserveScroll: true,
            onFinish: () => {
                setIsDeleting(false);
                setItemToDelete(null);
            },
        });
    };

    const hasActiveFilters = search.trim() !== '' || statusFilter !== 'all' || classFilter !== 'all';

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <h2 className="font-semibold text-xl text-gray-800 leading-tight">
                    {t('announcements.page_title')}
                </h2>
            }
        >
            <Head title={t('announcements.page_title')} />

            <div className="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                {/* Flash Messages */}
                {flash?.success && (
                    <div className="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm flex items-center gap-2 shadow-sm">
                        <span className="w-2 h-2 rounded-full bg-emerald-500 shrink-0" />
                        <span>{flash.success}</span>
                    </div>
                )}

                {flash?.error && (
                    <div className="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-sm flex items-center gap-2 shadow-sm">
                        <span className="w-2 h-2 rounded-full bg-red-500 shrink-0" />
                        <span>{flash.error}</span>
                    </div>
                )}

                {/* Hero Banner */}
                <div className="bg-gradient-to-r from-stone-900 via-stone-800 to-amber-950 rounded-2xl p-6 text-white shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div>
                        <div className="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-500/20 text-amber-300 border border-amber-500/30 mb-2">
                            {t('announcements.hero_badge')}
                        </div>
                        <h1 className="text-2xl font-bold text-white tracking-wide">
                            {t('announcements.hero_title')}
                        </h1>
                        <p className="text-xs text-stone-300 mt-1 max-w-xl leading-relaxed">
                            {t('announcements.hero_description')}
                        </p>
                    </div>

                    <div className="flex items-center gap-3 shrink-0">
                        <Link
                            href={route('admin.announcements.create')}
                            className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-semibold text-xs shadow-lg shadow-amber-900/40 transition"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>{t('announcements.create_btn')}</span>
                        </Link>
                    </div>
                </div>

                {/* Stats Cards */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div className="bg-white p-4 rounded-xl border border-stone-200 shadow-sm">
                        <p className="text-xs font-medium text-stone-500">{t('announcements.stat_total')}</p>
                        <p className="text-2xl font-bold text-stone-900 mt-1">{stats.total}</p>
                    </div>
                    <div className="bg-white p-4 rounded-xl border border-stone-200 shadow-sm">
                        <p className="text-xs font-medium text-stone-500">{t('announcements.stat_published')}</p>
                        <p className="text-2xl font-bold text-emerald-700 mt-1">{stats.published}</p>
                    </div>
                    <div className="bg-white p-4 rounded-xl border border-stone-200 shadow-sm">
                        <p className="text-xs font-medium text-stone-500">{t('announcements.stat_draft')}</p>
                        <p className="text-2xl font-bold text-stone-600 mt-1">{stats.draft}</p>
                    </div>
                    <div className="bg-white p-4 rounded-xl border border-stone-200 shadow-sm">
                        <p className="text-xs font-medium text-stone-500">{t('announcements.stat_pinned')}</p>
                        <p className="text-2xl font-bold text-amber-700 mt-1">{stats.pinned}</p>
                    </div>
                </div>

                {/* Filter Bar */}
                <div className="bg-white rounded-2xl border border-stone-200 p-4 shadow-sm">
                    <form onSubmit={handleSearchSubmit} className="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                        <div className="md:col-span-5 relative">
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('announcements.filter_search_placeholder')}
                                className="w-full rounded-xl border-stone-300 text-xs focus:border-amber-500 focus:ring-amber-500 pr-9"
                            />
                            <button
                                type="submit"
                                className="absolute right-2.5 top-1/2 -translate-y-1/2 text-stone-400 hover:text-amber-700 transition"
                                aria-label="Search"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </div>

                        <div className="md:col-span-3">
                            <select
                                value={statusFilter}
                                onChange={(e) => {
                                    const nextStatus = e.target.value;
                                    setStatusFilter(nextStatus);
                                    applyFilters({ status: nextStatus });
                                }}
                                className="w-full rounded-xl border-stone-300 text-xs focus:border-amber-500 focus:ring-amber-500"
                            >
                                <option value="all">{t('announcements.filter_status_all')}</option>
                                <option value="published">{t('announcements.filter_status_published')}</option>
                                <option value="draft">{t('announcements.filter_status_draft')}</option>
                            </select>
                        </div>

                        <div className="md:col-span-3">
                            <select
                                value={classFilter}
                                onChange={(e) => {
                                    const nextClass = e.target.value;
                                    setClassFilter(nextClass);
                                    applyFilters({ class_id: nextClass });
                                }}
                                className="w-full rounded-xl border-stone-300 text-xs focus:border-amber-500 focus:ring-amber-500"
                            >
                                <option value="all">{t('announcements.filter_audience_all')}</option>
                                <option value="global">{t('announcements.filter_audience_global')}</option>
                                {classes.map((cls) => (
                                    <option key={cls.id} value={String(cls.id)}>
                                        {cls.name}
                                        {cls.course?.title ? ` (${cls.course.title})` : ''}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="md:col-span-1 flex justify-end">
                            {hasActiveFilters && (
                                <button
                                    type="button"
                                    onClick={handleResetFilters}
                                    className="px-3 py-2 rounded-xl text-xs font-medium text-stone-600 hover:text-stone-900 hover:bg-stone-100 transition"
                                >
                                    {t('announcements.filter_reset')}
                                </button>
                            )}
                        </div>
                    </form>
                </div>

                {/* Announcements Table */}
                <div className="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
                    {announcements.data.length === 0 ? (
                        <div className="p-12 text-center space-y-3">
                            <div className="w-12 h-12 mx-auto rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center">
                                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.75" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                </svg>
                            </div>
                            <h3 className="text-sm font-bold text-stone-900">
                                {t('announcements.empty_title')}
                            </h3>
                            <p className="text-xs text-stone-500 max-w-md mx-auto">
                                {t('announcements.empty_description')}
                            </p>
                            <Link
                                href={route('admin.announcements.create')}
                                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>{t('announcements.create_btn')}</span>
                            </Link>
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-stone-200 text-xs">
                                    <thead className="bg-stone-50 text-stone-600 font-semibold">
                                        <tr>
                                            <th className="px-5 py-3 text-left">{t('announcements.col_title')}</th>
                                            <th className="px-4 py-3 text-left">{t('announcements.col_audience')}</th>
                                            <th className="px-4 py-3 text-left">{t('announcements.col_status')}</th>
                                            <th className="px-4 py-3 text-left">{t('announcements.col_author')}</th>
                                            <th className="px-4 py-3 text-left">{t('announcements.col_date')}</th>
                                            <th className="px-5 py-3 text-right">{t('announcements.col_actions')}</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-stone-100 bg-white">
                                        {announcements.data.map((item) => (
                                            <tr key={item.id} className="hover:bg-stone-50/70 transition align-top">
                                                <td className="px-5 py-4 max-w-md">
                                                    <div className="space-y-1">
                                                        <div className="flex items-center gap-2 flex-wrap">
                                                            {item.is_pinned && (
                                                                <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                                                    <svg className="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                                    </svg>
                                                                    {t('announcements.badge_pinned')}
                                                                </span>
                                                            )}
                                                            <button
                                                                type="button"
                                                                onClick={() => setPreviewItem(item)}
                                                                className="font-bold text-stone-900 hover:text-amber-700 text-left transition"
                                                            >
                                                                {item.title}
                                                            </button>
                                                        </div>
                                                        {item.excerpt && (
                                                            <p className="text-[11px] text-stone-500 line-clamp-2 leading-relaxed">
                                                                {item.excerpt}
                                                            </p>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-4 whitespace-nowrap">
                                                    {item.course_class ? (
                                                        <span className="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-800 border border-sky-200">
                                                            {item.course_class.name}
                                                        </span>
                                                    ) : (
                                                        <span className="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 border border-stone-200">
                                                            {t('announcements.badge_global')}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-4 whitespace-nowrap">
                                                    <div className="flex flex-col items-start gap-1">
                                                        <span
                                                            className={`inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold ${
                                                                item.status === 'published'
                                                                    ? 'bg-emerald-50 text-emerald-800 border border-emerald-200'
                                                                    : 'bg-stone-100 text-stone-700 border border-stone-200'
                                                            }`}
                                                        >
                                                            <span
                                                                className={`w-1.5 h-1.5 rounded-full ${
                                                                    item.status === 'published' ? 'bg-emerald-500' : 'bg-stone-400'
                                                                }`}
                                                            />
                                                            {item.status === 'published'
                                                                ? t('announcements.status_published')
                                                                : t('announcements.status_draft')}
                                                        </span>
                                                        {item.notified_at ? (
                                                            <span className="text-[10px] font-medium text-emerald-700">
                                                                {t('announcements.badge_notified')}
                                                            </span>
                                                        ) : (
                                                            <span className="text-[10px] font-medium text-stone-400">
                                                                {t('announcements.badge_not_notified')}
                                                            </span>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-4 whitespace-nowrap text-stone-700">
                                                    {item.author?.name || '—'}
                                                </td>
                                                <td className="px-4 py-4 whitespace-nowrap text-stone-500">
                                                    {formatDateTime(item.published_at || item.created_at, locale)}
                                                </td>
                                                <td className="px-5 py-4 whitespace-nowrap text-right">
                                                    <div className="inline-flex items-center gap-1.5 justify-end">
                                                        <button
                                                            type="button"
                                                            onClick={() => setPreviewItem(item)}
                                                            className="px-2.5 py-1.5 rounded-lg border border-stone-200 text-stone-700 hover:bg-stone-100 font-medium transition"
                                                        >
                                                            {t('announcements.action_preview')}
                                                        </button>

                                                        {item.status === 'draft' && item.can_edit && (
                                                            <button
                                                                type="button"
                                                                disabled={publishingId === item.id}
                                                                onClick={() => handlePublish(item)}
                                                                className="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition disabled:opacity-50"
                                                            >
                                                                {t('announcements.action_publish')}
                                                            </button>
                                                        )}

                                                        {item.can_edit && (
                                                            <Link
                                                                href={route('admin.announcements.edit', item.id)}
                                                                className="px-2.5 py-1.5 rounded-lg border border-amber-200 bg-amber-50 text-amber-900 hover:bg-amber-100 font-semibold transition"
                                                            >
                                                                {t('announcements.action_edit')}
                                                            </Link>
                                                        )}

                                                        {item.can_delete && (
                                                            <button
                                                                type="button"
                                                                onClick={() => setItemToDelete(item)}
                                                                className="px-2.5 py-1.5 rounded-lg border border-red-200 text-red-700 hover:bg-red-50 font-medium transition"
                                                            >
                                                                {t('announcements.action_delete')}
                                                            </button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {/* Pagination Footer */}
                            {announcements.last_page > 1 && (
                                <div className="px-5 py-3.5 border-t border-stone-200 bg-stone-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                    <div className="text-stone-500">
                                        {t('announcements.showing_range', {
                                            from: String(announcements.from ?? 0),
                                            to: String(announcements.to ?? 0),
                                            total: String(announcements.total),
                                        })}
                                    </div>
                                    <div className="flex flex-wrap items-center gap-1">
                                        {announcements.links.map((link, idx) => (
                                            <Link
                                                key={`${link.label}-${idx}`}
                                                href={link.url || '#'}
                                                preserveScroll
                                                className={`px-3 py-1.5 rounded-lg border text-xs font-medium transition ${
                                                    link.active
                                                        ? 'bg-amber-600 border-amber-600 text-white'
                                                        : link.url
                                                        ? 'bg-white border-stone-200 text-stone-700 hover:bg-stone-100'
                                                        : 'bg-stone-50 border-stone-200 text-stone-300 pointer-events-none'
                                                }`}
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        ))}
                                    </div>
                                </div>
                            )}
                        </>
                    )}
                </div>
            </div>

            {/* Preview Modal */}
            <AnnouncementDetailModal
                announcement={previewItem}
                show={Boolean(previewItem)}
                onClose={() => setPreviewItem(null)}
                locale={locale}
            />

            {/* Delete Confirmation Modal */}
            <Modal show={Boolean(itemToDelete)} maxWidth="md" onClose={() => !isDeleting && setItemToDelete(null)}>
                <div className="p-6 space-y-4">
                    <h3 className="text-base font-bold text-stone-900">
                        {t('announcements.delete_modal_title')}
                    </h3>
                    <p className="text-xs text-stone-600 leading-relaxed">
                        {t('announcements.delete_modal_message', { title: itemToDelete?.title || '' })}
                    </p>
                    <div className="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            disabled={isDeleting}
                            onClick={() => setItemToDelete(null)}
                            className="px-4 py-2 rounded-xl border border-stone-300 text-xs font-semibold text-stone-700 hover:bg-stone-50 transition disabled:opacity-50"
                        >
                            {t('announcements.action_cancel')}
                        </button>
                        <button
                            type="button"
                            disabled={isDeleting}
                            onClick={handleConfirmDelete}
                            className="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition disabled:opacity-50"
                        >
                            {t('announcements.delete_confirm_btn')}
                        </button>
                    </div>
                </div>
            </Modal>
        </AuthenticatedLayout>
    );
}
