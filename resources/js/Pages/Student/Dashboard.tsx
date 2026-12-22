import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { AnnouncementItem, PageProps } from '@/types';
import { useTranslation } from '@/utils/useTranslation';
import CourseTagBadges from '@/Components/CourseTagBadges';
import NotificationBell from '@/Components/Student/NotificationBell';
import AnnouncementDetailModal from '@/Components/Announcements/AnnouncementDetailModal';

interface LessonProgress {
    id: number;
    title: string;
    order: number;
    reading_completed: boolean;
    video_completed: boolean;
    practice_count: number;
    practice_completed: boolean;
    is_completed: boolean;
    is_locked: boolean;
}

interface EnrolledClass {
    id: number;
    name: string;
    course_title: string;
    course_tags?: string[] | null;
    category: string;
    instructor?: {
        id?: number;
        name: string;
        username: string;
    } | null;
    is_enrolled?: boolean;
    enrollment_status: string;
    is_graduated: boolean;
    is_all_lessons_completed: boolean;
    progress_percentage: number;
    completed_lessons: number;
    total_lessons: number;
    final_grade?: number | null;
    exam_attempt?: {
        id: number;
        score: number;
        total_questions: number;
        correct_count: number;
        incorrect_count: number;
        is_completed: boolean;
    } | null;
    lessons: LessonProgress[];
}

interface StudentDashboardProps extends PageProps {
    enrolledClasses: EnrolledClass[];
    announcements?: AnnouncementItem[];
    upcomingClasses?: any[];
    practiceTarget?: number;
    user: {
        name: string;
        username: string;
        email: string;
    };
}

export default function StudentDashboard({
    auth,
    enrolledClasses,
    announcements = [],
    practiceTarget = 10,
    user,
    flash,
    locale = 'en',
}: StudentDashboardProps) {
    const t = useTranslation();
    const [selectedAnnouncement, setSelectedAnnouncement] = useState<AnnouncementItem | null>(null);

    const formatAnnouncementDate = (dateString: string | null | undefined) => {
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
            }).format(parsed);
        } catch {
            return parsed.toLocaleDateString();
        }
    };

    return (
        <div className="min-h-screen bg-stone-100 font-sans text-stone-900">
            <Head title={t('student.meta_title')} />

            {/* Navigation Header */}
            <header className="bg-stone-900 text-stone-100 border-b border-stone-800 sticky top-0 z-40 shadow">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                    <div className="flex items-center gap-3">
                        <Link href="/" className="flex items-center gap-2">
                            <div className="w-8 h-8 rounded-lg bg-amber-500/20 border border-amber-500/40 flex items-center justify-center font-bold text-amber-400">
                                VK
                            </div>
                            <span className="font-bold text-base tracking-wide text-white">
                                {t('student.portal_brand')}
                            </span>
                        </Link>
                        <span className="hidden sm:inline text-xs text-amber-400/90 font-medium pl-2 border-l border-stone-700">
                            {t('student.portal_title')}
                        </span>
                    </div>

                    <div className="flex items-center gap-3 sm:gap-4 text-xs">
                        <NotificationBell />

                        <div className="text-right hidden sm:block">
                            <div className="font-semibold text-stone-200">{user.name}</div>
                            <div className="text-[11px] text-amber-400 font-mono">{t('student.username_display', { username: user.username })}</div>
                        </div>

                        <Link
                            href={route('logout')}
                            method="post"
                            as="button"
                            className="px-3 py-1.5 rounded-lg border border-stone-700 text-stone-300 hover:text-white hover:bg-stone-800 transition"
                        >
                            {t('student.nav_logout')}
                        </Link>
                    </div>
                </div>
            </header>

            <main className="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                {/* Flash Messages */}
                {flash?.success && (
                    <div className="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs flex items-center gap-2 shadow-sm">
                        <span className="w-2 h-2 rounded-full bg-emerald-500"></span>
                        {flash.success}
                    </div>
                )}

                {flash?.error && (
                    <div className="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-xs flex items-center gap-2 shadow-sm">
                        <span className="w-2 h-2 rounded-full bg-red-500"></span>
                        {flash.error}
                    </div>
                )}

                {/* Welcome Card with Buddhist monastery serenity */}
                <div className="relative overflow-hidden bg-gradient-to-r from-stone-900 via-amber-950 to-stone-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl">
                    <div className="relative z-10 max-w-3xl">
                        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30 mb-3">
                            {t('student.welcome_badge', { username: user.username })}
                        </span>
                        <h1 className="text-2xl sm:text-3xl font-bold text-amber-100 tracking-tight leading-tight">
                            {t('student.learning_path_title')}
                        </h1>
                        <p className="text-xs sm:text-sm text-stone-300 mt-2 leading-relaxed">
                            {t('student.learning_path_desc')}
                        </p>
                    </div>
                </div>

                {/* Latest Announcements */}
                <section className="space-y-4">
                    <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                        <div>
                            <h2 className="font-bold text-lg text-stone-900">
                                {t('announcements.dashboard_title')}
                            </h2>
                            <p className="text-xs text-stone-500 mt-0.5">
                                {t('announcements.dashboard_subtitle')}
                            </p>
                        </div>
                        <span className="inline-flex items-center self-start sm:self-auto px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-900 border border-amber-200/80">
                            {t('announcements.dashboard_badge')}
                        </span>
                    </div>

                    {announcements.length === 0 ? (
                        <div className="bg-white rounded-2xl border border-stone-200 p-6 text-center text-xs text-stone-500 shadow-sm">
                            {t('announcements.dashboard_empty')}
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            {announcements.map((item) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => setSelectedAnnouncement(item)}
                                    className="group text-left bg-white rounded-2xl border border-stone-200 p-5 shadow-sm hover:shadow-md hover:border-amber-300 transition flex flex-col justify-between gap-4"
                                >
                                    <div className="space-y-2.5">
                                        <div className="flex items-center gap-1.5 flex-wrap">
                                            {item.is_pinned && (
                                                <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                                    <svg className="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                    </svg>
                                                    {t('announcements.badge_pinned')}
                                                </span>
                                            )}
                                            <span
                                                className={`px-2 py-0.5 rounded-full text-[10px] font-semibold border ${
                                                    item.course_class
                                                        ? 'bg-sky-50 text-sky-800 border-sky-200'
                                                        : 'bg-stone-100 text-stone-600 border-stone-200'
                                                }`}
                                            >
                                                {item.course_class?.name || t('announcements.badge_global')}
                                            </span>
                                        </div>

                                        <h3 className="font-bold text-sm text-stone-900 group-hover:text-amber-700 transition leading-snug line-clamp-2">
                                            {item.title}
                                        </h3>

                                        {item.excerpt && (
                                            <p className="text-xs text-stone-600 leading-relaxed line-clamp-3">
                                                {item.excerpt}
                                            </p>
                                        )}
                                    </div>

                                    <div className="pt-3 border-t border-stone-100 flex items-center justify-between gap-2 text-[11px]">
                                        <span className="text-stone-400">
                                            {formatAnnouncementDate(item.published_at)}
                                        </span>
                                        <span className="font-semibold text-amber-700 group-hover:translate-x-0.5 transition inline-flex items-center gap-1">
                                            {t('announcements.action_read_more')}
                                            <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </span>
                                    </div>
                                </button>
                            ))}
                        </div>
                    )}
                </section>

                {/* Enrolled Classes List */}
                <div className="space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="font-bold text-lg text-stone-900">
                            {t('student.enrolled_classes_title')}
                        </h2>
                        <span className="text-xs text-stone-500 font-medium">
                            {t('student.enrolled_classes_count', { count: enrolledClasses.length.toString() })}
                        </span>
                    </div>

                    {enrolledClasses.length === 0 ? (
                        <div className="bg-white rounded-2xl border border-stone-200 p-12 text-center text-xs text-stone-500 shadow-sm">
                            {t('student.no_classes_enrolled')}
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                            {enrolledClasses.map((cls) => (
                                <div
                                    key={cls.id}
                                    className="bg-white rounded-3xl border border-stone-200 p-6 shadow-sm hover:shadow-md transition space-y-4 flex flex-col justify-between"
                                >
                                    <div className="space-y-4">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="flex items-center gap-1.5 flex-wrap">
                                                {cls.is_enrolled === false ? (
                                                    <span className="text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider bg-sky-100 text-sky-800 border border-sky-300">
                                                        {t('student.status_available')}
                                                    </span>
                                                ) : (
                                                    <span className={`text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider ${
                                                        cls.is_graduated
                                                            ? 'bg-emerald-100 text-emerald-800 border border-emerald-300'
                                                            : cls.is_all_lessons_completed
                                                            ? 'bg-amber-100 text-amber-900 border border-amber-300'
                                                            : 'bg-stone-100 text-stone-700'
                                                    }`}>
                                                        {cls.is_graduated
                                                            ? t('student.status_graduated')
                                                            : cls.is_all_lessons_completed
                                                            ? t('student.status_ready_for_exam')
                                                            : t('student.status_studying')}
                                                    </span>
                                                )}

                                                {cls.final_grade !== null && cls.final_grade !== undefined && (
                                                    <span className="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-900 border border-amber-200">
                                                        {t('student.final_grade_badge', { score: cls.final_grade.toString() })}
                                                    </span>
                                                )}
                                            </div>

                                            <div className="flex items-center gap-2">
                                                {cls.is_graduated && (
                                                    <a
                                                        href={route('student.class.certificate', cls.id)}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white font-semibold text-xs shadow-sm transition transform hover:-translate-y-0.5"
                                                    >
                                                        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                                        </svg>
                                                        {t('student.certificate_btn')}
                                                    </a>
                                                )}

                                                {cls.is_enrolled === false ? (
                                                    <Link
                                                        href={route('student.classes.join', cls.id)}
                                                        method="post"
                                                        as="button"
                                                        className="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-amber-700 hover:bg-amber-800 text-white font-semibold text-xs shadow-sm transition"
                                                    >
                                                        <span>➕</span>
                                                        <span>{t('student.join_class')}</span>
                                                    </Link>
                                                ) : null}

                                                <Link
                                                    href={route('student.classes.show', cls.id)}
                                                    className="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 font-semibold text-xs border border-amber-200 transition"
                                                >
                                                    <span>💬</span>
                                                    <span>{t('student.view_class_detail')}</span>
                                                </Link>
                                            </div>
                                        </div>

                                        <div>
                                            <Link href={route('student.classes.show', cls.id)} className="hover:text-amber-800 transition inline-block">
                                                <h3 className="font-bold text-lg text-stone-900 hover:text-amber-800 transition">
                                                    {cls.name}
                                                </h3>
                                            </Link>
                                            <p className="text-xs text-amber-900/80 font-medium mt-0.5">
                                                {cls.course_title} &bull; <span className="uppercase text-[10px]">{cls.category}</span>
                                            </p>
                                            <CourseTagBadges tags={cls.course_tags} size="xs" className="mt-1.5" />
                                            {cls.instructor && (
                                                <div className="flex items-center gap-1.5 text-[11px] text-stone-600 mt-2 font-medium bg-stone-50 px-2.5 py-1 rounded-lg border border-stone-200/60 w-fit">
                                                    <svg className="w-3.5 h-3.5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.75" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                    </svg>
                                                    <span>{cls.instructor.name}</span>
                                                </div>
                                            )}
                                        </div>

                                        {/* Progress Bar */}
                                        <div>
                                            <div className="flex justify-between text-xs mb-1.5">
                                                <span className="text-stone-500 font-medium">{t('student.progress_label')}</span>
                                                <span className="font-bold text-amber-800">
                                                    {t('student.progress_summary', {
                                                        percentage: cls.progress_percentage.toString(),
                                                        completed: cls.completed_lessons.toString(),
                                                        total: cls.total_lessons.toString(),
                                                    })}
                                                </span>
                                            </div>
                                            <div className="w-full bg-stone-100 rounded-full h-2 overflow-hidden border border-stone-200">
                                                <div
                                                    className="bg-amber-600 h-2 rounded-full transition-all"
                                                    style={{ width: `${cls.progress_percentage}%` }}
                                                ></div>
                                            </div>
                                        </div>

                                        {/* Class Final Exam Callout */}
                                        <div className={`p-4 rounded-2xl border transition text-xs space-y-2.5 ${
                                            cls.is_graduated
                                                ? 'bg-emerald-50/50 border-emerald-200'
                                                : cls.is_all_lessons_completed
                                                ? 'bg-gradient-to-br from-amber-50 to-orange-50 border-amber-300'
                                                : 'bg-stone-50 border-stone-200 opacity-80'
                                        }`}>
                                            <div className="flex items-center justify-between">
                                                <div className="flex items-center gap-2">
                                                    <span className="text-base">📜</span>
                                                    <span className="font-bold text-stone-900">
                                                        {t('student.class_exam_title')}
                                                    </span>
                                                </div>
                                                {cls.is_graduated ? (
                                                    <span className="text-[11px] font-bold text-emerald-700">
                                                        ✓ {cls.final_grade}%
                                                    </span>
                                                ) : !cls.is_all_lessons_completed ? (
                                                    <span className="text-[10px] text-stone-400 font-medium flex items-center gap-1">
                                                        🔒 {t('student.step_locked')}
                                                    </span>
                                                ) : null}
                                            </div>

                                            {cls.is_all_lessons_completed && !cls.is_graduated ? (
                                                <div className="flex items-center justify-between gap-2 pt-1">
                                                    <span className="text-[11px] text-amber-900 font-medium">
                                                        {cls.exam_attempt ? t('student.continue_exam') : t('student.class_exam_desc')}
                                                    </span>
                                                    <Link
                                                        href={route('student.class.exam', cls.id)}
                                                        className="px-3.5 py-1.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white font-semibold text-xs shadow-sm transition shrink-0"
                                                    >
                                                        {cls.exam_attempt ? t('student.continue_exam') : t('student.take_exam_now')}
                                                    </Link>
                                                </div>
                                            ) : cls.is_graduated ? (
                                                <div className="flex items-center justify-between gap-2 pt-1 flex-wrap">
                                                    <span className="text-[11px] text-emerald-800">
                                                        {t('student.class_exam_completed_desc', { course: cls.course_title })}
                                                    </span>
                                                    <div className="flex items-center gap-2 shrink-0">
                                                        <Link
                                                            href={route('student.class.exam', cls.id)}
                                                            className="px-3 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-medium text-[11px] border border-emerald-300 transition"
                                                        >
                                                            {t('student.view_exam_results')}
                                                        </Link>
                                                        <a
                                                            href={route('student.class.certificate', cls.id)}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="px-3 py-1 rounded-lg bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white font-semibold text-[11px] shadow-sm transition flex items-center gap-1.5"
                                                        >
                                                            <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                                            </svg>
                                                            {t('student.certificate_btn')}
                                                        </a>
                                                    </div>
                                                </div>
                                            ) : (
                                                <p className="text-[11px] text-stone-500">
                                                    {t('student.class_exam_locked_msg', {
                                                        completed: cls.completed_lessons.toString(),
                                                        total: cls.total_lessons.toString(),
                                                    })}
                                                </p>
                                            )}
                                        </div>

                                        {/* Lessons Checklist */}
                                        <div className="pt-2 border-t border-stone-100 space-y-2">
                                            <h4 className="text-[11px] font-semibold text-stone-400 uppercase tracking-wider">
                                                {t('student.units_title')}
                                            </h4>
                                            <div className="space-y-1.5">
                                                {cls.lessons.map((lesson) => (
                                                    <div
                                                        key={lesson.id}
                                                        className={`flex items-center justify-between p-2.5 rounded-xl text-xs border transition ${
                                                            lesson.is_locked
                                                                ? 'bg-stone-100/70 border-stone-200/70 opacity-75'
                                                                : 'bg-stone-50 border-stone-100 hover:border-stone-200'
                                                        }`}
                                                    >
                                                        <div className="flex items-center gap-2 truncate">
                                                            {lesson.is_locked ? (
                                                                <svg className="w-3.5 h-3.5 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                                </svg>
                                                            ) : (
                                                                <span className={`w-2 h-2 rounded-full shrink-0 ${lesson.is_completed ? 'bg-emerald-500' : 'bg-amber-400'}`}></span>
                                                            )}
                                                            <span className={`font-medium truncate ${lesson.is_locked ? 'text-stone-400' : 'text-stone-800'}`}>
                                                                {lesson.title}
                                                            </span>
                                                        </div>

                                                        <div className="flex items-center gap-2 shrink-0 text-[11px]">
                                                            {lesson.is_locked ? (
                                                                <span
                                                                    aria-disabled="true"
                                                                    title={t('student.lesson_locked_hint')}
                                                                    className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-stone-200 text-stone-500 font-medium text-[11px] cursor-not-allowed select-none"
                                                                >
                                                                    <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                                    </svg>
                                                                    {t('student.lesson_locked')}
                                                                </span>
                                                            ) : (
                                                                <>
                                                                    {lesson.is_completed ? (
                                                                        <span className="text-emerald-700 font-semibold flex items-center gap-1">
                                                                            <svg className="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                                                                <path fillRule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clipRule="evenodd" />
                                                                            </svg>
                                                                            {t('student.completed_badge')}
                                                                        </span>
                                                                    ) : (
                                                                        <span className="text-stone-500">
                                                                            {t('student.practice_count_badge', {
                                                                                count: lesson.practice_count.toString(),
                                                                                target: practiceTarget.toString(),
                                                                            })}
                                                                        </span>
                                                                    )}

                                                                    <Link
                                                                        href={route('student.lesson', [cls.id, lesson.id])}
                                                                        className="px-2.5 py-1 rounded bg-amber-700 hover:bg-amber-800 text-white font-medium text-[11px] shadow-sm transition"
                                                                    >
                                                                        {t('student.enter_lesson')}
                                                                    </Link>
                                                                </>
                                                            )}
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                {/* Monastery Contact Information */}
                <div className="bg-stone-900 text-stone-300 rounded-3xl p-6 sm:p-8 shadow text-xs space-y-2 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h4 className="font-bold text-base text-amber-200">
                            {t('student.monastery_title')}
                        </h4>
                        <p className="text-xs text-stone-400 mt-1">
                            {t('student.monastery_address')}
                        </p>
                    </div>

                    <a
                        href="https://www.facebook.com/share/1DCWqsCZSY/?mibextid=wwXIfr"
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-medium text-xs shadow transition self-start sm:self-auto"
                    >
                        <svg className="w-4 h-4 fill-current" viewBox="0 0 24 24">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                        </svg>
                        {t('student.monastery_facebook')}
                    </a>
                </div>
            </main>

            <AnnouncementDetailModal
                announcement={selectedAnnouncement}
                show={Boolean(selectedAnnouncement)}
                onClose={() => setSelectedAnnouncement(null)}
                locale={locale}
            />
        </div>
    );
}
