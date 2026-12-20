import { cn } from '@/utils/helper';

export interface RichTextContentProps {
    content: string;
    size?: 'xs' | 'sm';
    className?: string;
}

const HTML_TAG_PATTERN = /<\/?[a-z][\s\S]*?>/i;

export default function RichTextContent({
    content,
    size = 'xs',
    className,
}: RichTextContentProps) {
    if (!content || content.trim() === '') {
        return null;
    }

    if (!HTML_TAG_PATTERN.test(content)) {
        return (
            <div
                className={cn(
                    'whitespace-pre-line break-words text-stone-700',
                    size === 'sm' ? 'text-sm leading-[1.8]' : 'text-xs leading-[1.8]',
                    className,
                )}
            >
                {content}
            </div>
        );
    }

    return (
        <div
            className={cn(
                'prose prose-stone prose-sm max-w-none break-words text-stone-700',
                'prose-headings:font-serif prose-headings:text-stone-900 prose-headings:mt-4 prose-headings:mb-2 prose-headings:leading-relaxed',
                'prose-ul:my-2 prose-ol:my-2 prose-li:my-1 prose-li:text-inherit',
                'prose-blockquote:my-2 prose-blockquote:border-amber-400 prose-blockquote:text-stone-700 prose-blockquote:leading-[1.8]',
                'prose-pre:my-2 prose-pre:text-xs prose-code:text-xs',
                'prose-a:text-amber-700 prose-a:underline hover:prose-a:text-amber-800',
                'prose-img:rounded-xl prose-img:my-2 prose-img:max-w-full',
                'prose-p:my-2 prose-p:text-inherit',
                size === 'sm'
                    ? 'text-sm leading-[1.8] prose-p:text-sm prose-p:leading-[1.8] prose-h2:text-base prose-h2:font-bold prose-h2:mt-5 prose-h2:mb-2.5 prose-h2:leading-relaxed prose-h3:text-sm prose-h3:font-bold prose-h3:mt-4 prose-h3:mb-2 prose-h3:leading-relaxed prose-h4:text-sm prose-h4:font-semibold prose-h4:mt-3.5 prose-h4:mb-1.5 prose-h4:leading-relaxed prose-li:text-sm prose-li:leading-[1.8]'
                    : 'text-xs leading-[1.8] prose-p:text-xs prose-p:leading-[1.8] prose-h2:text-sm prose-h2:font-bold prose-h2:mt-4 prose-h2:mb-2 prose-h2:leading-relaxed prose-h3:text-xs prose-h3:font-bold prose-h3:mt-3.5 prose-h3:mb-1.5 prose-h3:leading-relaxed prose-h4:text-xs prose-h4:font-semibold prose-h4:mt-3 prose-h4:mb-1.5 prose-h4:leading-relaxed prose-li:text-xs prose-li:leading-[1.8]',
                '[&>*:first-child]:mt-0 [&>*:last-child]:mb-0',
                className,
            )}
            dangerouslySetInnerHTML={{ __html: content }}
        />
    );
}
