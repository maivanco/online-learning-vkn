import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import RichTextEditor from '@/Components/RichTextEditor';
import { Head, Link, useForm } from '@inertiajs/react';
import { AnnouncementClassRef, AnnouncementItem, PageProps } from '@/types';
import { useTranslation } from '@/utils/useTranslation';

interface AnnouncementFormProps extends PageProps {
    announcement: AnnouncementItem | null;
    classes: AnnouncementClassRef[];
}

interface AnnouncementFormState {
    title: string;
    content: string;
    status: 'draft' | 'published';
    is_pinned: boolean;
    class_id: string;
}

function formatNotifiedDate(dateString: string | null | undefined, locale: string): string {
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

export default function AnnouncementCreate({
    auth,
    announcement,
    classes,
    locale = 'en',
}: AnnouncementFormProps) {
    const t = useTranslation();
    const isEditing = Boolean(announcement);

    const { data, setData, post, put, processing, errors, transform } = useForm<AnnouncementFormState>({
        title: announcement?.title || '',
        content: announcement?.content || '',
        status: announcement?.status || 'draft',
        is_pinned: Boolean(announcement?.is_pinned),
        class_id: announcement?.class_id ? String(announcement.class_id) : '',
    });

    const submitWithStatus = (targetStatus: 'draft' | 'published') => {
        transform((formData) => ({
            ...formData,
            status: targetStatus,
            class_id: formData.class_id === '' ? null : Number(formData.class_id),
        }));

        if (isEditing && announcement) {
            put(route('admin.announcements.update', announcement.id));
            return;
        }

        post(route('admin.announcements.store'));
    };

    const handleFormSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        submitWithStatus(isEditing ? data.status : 'published');
    };

    const pageTitle = isEditing
        ? t('announcements.edit_page_title')
        : t('announcements.create_page_title');

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex items-center justify-between gap-4">
                    <h2 className="font-semibold text-xl text-gray-800 leading-tight">{pageTitle}</h2>
                    <Link
                        href={route('admin.announcements.index')}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-stone-300 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-50 transition"
                    >
                        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>{t('announcements.back_to_list')}</span>
                    </Link>
                </div>
            }
        >
            <Head title={pageTitle} />

            <div className="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                {/* Notification Status Banner */}
                {announcement?.notified_at ? (
                    <div className="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl text-xs flex items-start gap-2.5 shadow-sm">
                        <svg className="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>
                            {t('announcements.already_notified_notice', {
                                date: formatNotifiedDate(announcement.notified_at, locale),
                            })}
                        </span>
                    </div>
                ) : (
                    <div className="bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-xs flex items-start gap-2.5 shadow-sm">
                        <svg className="w-4 h-4 text-amber-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span>{t('announcements.first_publish_notice')}</span>
                    </div>
                )}

                <form
                    onSubmit={handleFormSubmit}
                    className="bg-white rounded-2xl border border-stone-200 shadow-sm p-6 sm:p-8 space-y-6"
                >
                    <div className="space-y-1 border-b border-stone-100 pb-4">
                        <h1 className="text-lg font-bold text-stone-900">{pageTitle}</h1>
                        <p className="text-xs text-stone-500">
                            {isEditing
                                ? t('announcements.form_edit_subtitle')
                                : t('announcements.form_create_subtitle')}
                        </p>
                    </div>

                    {/* Title */}
                    <div className="space-y-1.5">
                        <InputLabel htmlFor="announcement-title" value={t('announcements.field_title')} />
                        <input
                            id="announcement-title"
                            type="text"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder={t('announcements.field_title_placeholder')}
                            className="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                            required
                        />
                        <InputError message={errors.title} />
                    </div>

                    {/* Rich Text Content */}
                    <div className="space-y-1.5">
                        <InputLabel htmlFor="announcement-content" value={t('announcements.field_content')} />
                        <RichTextEditor
                            id="announcement-content"
                            value={data.content}
                            onChange={(html) => setData('content', html)}
                            placeholder={t('announcements.field_content_placeholder')}
                            minHeight="260px"
                            error={errors.content}
                        />
                    </div>

                    {/* Audience & Pin Settings */}
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
                        <div className="space-y-1.5">
                            <InputLabel htmlFor="announcement-class-id" value={t('announcements.field_audience')} />
                            <select
                                id="announcement-class-id"
                                value={data.class_id}
                                onChange={(e) => setData('class_id', e.target.value)}
                                className="w-full rounded-xl border-stone-300 text-xs focus:border-amber-500 focus:ring-amber-500"
                            >
                                <option value="">{t('announcements.field_audience_global')}</option>
                                {classes.map((cls) => (
                                    <option key={cls.id} value={String(cls.id)}>
                                        {cls.name}
                                        {cls.course?.title ? ` (${cls.course.title})` : ''}
                                    </option>
                                ))}
                            </select>
                            <p className="text-[11px] text-stone-500 leading-relaxed">
                                {data.class_id === ''
                                    ? t('announcements.field_audience_help')
                                    : t('announcements.field_audience_class_help')}
                            </p>
                            <InputError message={errors.class_id} />
                        </div>

                        <div className="space-y-2 md:pt-6">
                            <label className="flex items-start gap-3 p-3.5 rounded-xl border border-stone-200 bg-stone-50/70 cursor-pointer hover:border-amber-300 transition">
                                <input
                                    type="checkbox"
                                    checked={data.is_pinned}
                                    onChange={(e) => setData('is_pinned', e.target.checked)}
                                    className="mt-0.5 rounded border-stone-300 text-amber-600 focus:ring-amber-500"
                                />
                                <div className="space-y-0.5">
                                    <div className="text-xs font-semibold text-stone-900">
                                        {t('announcements.field_pinned')}
                                    </div>
                                    <p className="text-[11px] text-stone-500 leading-snug">
                                        {t('announcements.field_pinned_help')}
                                    </p>
                                </div>
                            </label>
                            <InputError message={errors.is_pinned} />
                        </div>
                    </div>

                    {/* Actions */}
                    <div className="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-stone-100">
                        <Link
                            href={route('admin.announcements.index')}
                            className="inline-flex justify-center px-4 py-2.5 rounded-xl border border-stone-300 text-xs font-semibold text-stone-700 hover:bg-stone-50 transition"
                        >
                            {t('announcements.action_cancel')}
                        </Link>

                        <div className="flex flex-wrap items-center justify-end gap-2.5">
                            {isEditing && announcement?.status === 'published' ? (
                                <>
                                    <button
                                        type="button"
                                        disabled={processing}
                                        onClick={() => submitWithStatus('draft')}
                                        className="px-4 py-2.5 rounded-xl border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 text-xs font-semibold transition disabled:opacity-50"
                                    >
                                        {t('announcements.action_unpublish_draft')}
                                    </button>
                                    <button
                                        type="button"
                                        disabled={processing}
                                        onClick={() => submitWithStatus('published')}
                                        className="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition disabled:opacity-50"
                                    >
                                        {t('announcements.action_save_changes')}
                                    </button>
                                </>
                            ) : (
                                <>
                                    <button
                                        type="button"
                                        disabled={processing}
                                        onClick={() => submitWithStatus('draft')}
                                        className="px-4 py-2.5 rounded-xl border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 text-xs font-semibold transition disabled:opacity-50"
                                    >
                                        {t('announcements.action_save_draft')}
                                    </button>
                                    <button
                                        type="button"
                                        disabled={processing}
                                        onClick={() => submitWithStatus('published')}
                                        className="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition disabled:opacity-50"
                                    >
                                        {t('announcements.action_publish_now')}
                                    </button>
                                </>
                            )}
                        </div>
                    </div>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
