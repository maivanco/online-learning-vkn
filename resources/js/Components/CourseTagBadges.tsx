import { cn } from '@/utils/helper';
import { useTranslation } from '@/utils/useTranslation';

export const PRESET_COURSE_TAGS = ['required', 'optional', 'beginner', 'advanced'] as const;

export type PresetCourseTag = (typeof PRESET_COURSE_TAGS)[number];

type TranslateFn = (key: string, replacements?: Record<string, string>) => string;

export function isPresetCourseTag(tag: string): tag is PresetCourseTag {
    return (PRESET_COURSE_TAGS as readonly string[]).includes(tag.toLowerCase());
}

export function getCourseTagLabel(tag: string, t: TranslateFn): string {
    const normalized = tag.toLowerCase();
    if (isPresetCourseTag(normalized)) {
        return t(`materials.tag_preset_${normalized}`);
    }
    return tag;
}

export function getCourseTagClasses(tag: string): string {
    switch (tag.toLowerCase()) {
        case 'required':
            return 'bg-rose-50 text-rose-700 border-rose-200';
        case 'optional':
            return 'bg-sky-50 text-sky-700 border-sky-200';
        case 'beginner':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        case 'advanced':
            return 'bg-violet-50 text-violet-700 border-violet-200';
        default:
            return 'bg-amber-50 text-amber-800 border-amber-200';
    }
}

interface CourseTagBadgesProps {
    tags?: string[] | null;
    size?: 'xs' | 'sm';
    className?: string;
}

export default function CourseTagBadges({ tags, size = 'xs', className }: CourseTagBadgesProps) {
    const t = useTranslation();

    if (!tags || tags.length === 0) {
        return null;
    }

    const sizeClasses = size === 'sm' ? 'text-[10px] px-2 py-0.5' : 'text-[10px] px-1.5 py-0.5';

    return (
        <div className={cn('flex flex-wrap items-center gap-1', className)}>
            {tags.map((tag) => (
                <span
                    key={tag}
                    className={cn(
                        'inline-flex items-center rounded-full border font-semibold leading-tight',
                        sizeClasses,
                        getCourseTagClasses(tag),
                    )}
                >
                    {getCourseTagLabel(tag, t)}
                </span>
            ))}
        </div>
    );
}
