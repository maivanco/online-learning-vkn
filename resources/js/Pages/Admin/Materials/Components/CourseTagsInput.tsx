import { KeyboardEvent, useState } from 'react';
import {
    PRESET_COURSE_TAGS,
    getCourseTagClasses,
    getCourseTagLabel,
    isPresetCourseTag,
} from '@/Components/CourseTagBadges';
import { cn } from '@/utils/helper';
import { useTranslation } from '@/utils/useTranslation';

const MAX_COURSE_TAGS = 20;
const MAX_TAG_LENGTH = 50;

interface CourseTagsInputProps {
    value: string[];
    onChange: (tags: string[]) => void;
    suggestedTags?: string[];
    error?: string;
}

function normalizeSingleTag(raw: string): string {
    const clean = raw.trim().replace(/\s+/g, ' ');
    if (!clean) {
        return '';
    }
    const lower = clean.toLowerCase();
    return isPresetCourseTag(lower) ? lower : clean;
}

export default function CourseTagsInput({
    value,
    onChange,
    suggestedTags = [],
    error,
}: CourseTagsInputProps) {
    const t = useTranslation();
    const [inputValue, setInputValue] = useState('');

    const hasTag = (tag: string): boolean => {
        const target = tag.toLowerCase();
        return value.some((existing) => existing.toLowerCase() === target);
    };

    const addTag = (raw: string) => {
        const normalized = normalizeSingleTag(raw);
        if (!normalized) {
            setInputValue('');
            return;
        }
        if (normalized.length > MAX_TAG_LENGTH) {
            return;
        }
        if (hasTag(normalized) || value.length >= MAX_COURSE_TAGS) {
            setInputValue('');
            return;
        }
        onChange([...value, normalized]);
        setInputValue('');
    };

    const removeTag = (tagToRemove: string) => {
        const target = tagToRemove.toLowerCase();
        onChange(value.filter((tag) => tag.toLowerCase() !== target));
    };

    const togglePreset = (preset: string) => {
        if (hasTag(preset)) {
            removeTag(preset);
        } else if (value.length < MAX_COURSE_TAGS) {
            onChange([...value, preset]);
        }
    };

    const handleKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            addTag(inputValue);
        }
    };

    const availableCustomSuggestions = suggestedTags.filter(
        (tag) => !isPresetCourseTag(tag) && !hasTag(tag),
    );

    return (
        <div className="space-y-2">
            <label className="block font-medium text-gray-700">
                {t('materials.tags_label')}
            </label>

            {/* Quick-select preset tags */}
            <div className="flex flex-wrap items-center gap-1.5">
                <span className="text-[11px] text-gray-500 mr-0.5">
                    {t('materials.tags_presets_label')}
                </span>
                {PRESET_COURSE_TAGS.map((preset) => {
                    const isSelected = hasTag(preset);
                    return (
                        <button
                            key={preset}
                            type="button"
                            aria-pressed={isSelected}
                            onClick={() => togglePreset(preset)}
                            className={cn(
                                'px-2 py-0.5 rounded-full text-[11px] font-semibold border transition',
                                isSelected
                                    ? cn(getCourseTagClasses(preset), 'ring-1 ring-offset-1 ring-amber-400')
                                    : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-50 hover:text-gray-900',
                            )}
                        >
                            {isSelected ? '✓ ' : '+ '}
                            {getCourseTagLabel(preset, t)}
                        </button>
                    );
                })}
            </div>

            {/* Existing custom tags from other courses */}
            {availableCustomSuggestions.length > 0 && (
                <div className="flex flex-wrap items-center gap-1.5">
                    <span className="text-[11px] text-gray-500 mr-0.5">
                        {t('materials.tags_existing_label')}
                    </span>
                    {availableCustomSuggestions.map((tag) => (
                        <button
                            key={tag}
                            type="button"
                            onClick={() => addTag(tag)}
                            className="px-2 py-0.5 rounded-full text-[11px] font-medium border border-dashed border-amber-300 bg-amber-50/50 text-amber-800 hover:bg-amber-100 transition"
                        >
                            + {tag}
                        </button>
                    ))}
                </div>
            )}

            {/* Custom tag input */}
            <div className="flex items-center gap-2">
                <input
                    type="text"
                    value={inputValue}
                    maxLength={MAX_TAG_LENGTH}
                    onChange={(e) => setInputValue(e.target.value)}
                    onKeyDown={handleKeyDown}
                    placeholder={t('materials.tags_input_placeholder')}
                    className="flex-1 rounded-lg border-gray-300 text-xs focus:ring-amber-500 focus:border-amber-500"
                />
                <button
                    type="button"
                    onClick={() => addTag(inputValue)}
                    disabled={!inputValue.trim() || value.length >= MAX_COURSE_TAGS}
                    className="px-3 py-2 rounded-lg border border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100 disabled:opacity-50 disabled:cursor-not-allowed text-xs font-semibold transition"
                >
                    {t('materials.tags_add_btn')}
                </button>
            </div>

            {/* Assigned tags */}
            {value.length === 0 ? (
                <p className="text-[11px] text-gray-400 italic">
                    {t('materials.tags_selected_empty')}
                </p>
            ) : (
                <div className="flex flex-wrap items-center gap-1.5 pt-0.5">
                    {value.map((tag) => {
                        const label = getCourseTagLabel(tag, t);
                        return (
                            <span
                                key={tag}
                                className={cn(
                                    'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border',
                                    getCourseTagClasses(tag),
                                )}
                            >
                                <span>{label}</span>
                                <button
                                    type="button"
                                    onClick={() => removeTag(tag)}
                                    aria-label={t('materials.remove_tag', { tag: label })}
                                    className="ml-0.5 rounded-full p-0.5 hover:bg-black/10 transition focus:outline-none focus:ring-1 focus:ring-amber-500"
                                >
                                    <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </span>
                        );
                    })}
                </div>
            )}

            {error && (
                <p className="text-red-600 text-[11px]">{error}</p>
            )}

            <p className="text-gray-400 text-[10px]">{t('materials.tags_help')}</p>
        </div>
    );
}
