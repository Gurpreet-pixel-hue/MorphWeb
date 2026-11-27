import { motion } from 'framer-motion';
import { SiteSection, SiteTheme } from '@/types/morphweb';

interface SitePreviewFrameProps {
    businessName: string;
    theme: SiteTheme;
    brandMeta: Record<string, any>;
    sections: SiteSection[];
    selectedSectionId: number | null;
    onSelectSection: (section: SiteSection) => void;
    viewport: 'desktop' | 'mobile';
}

const THEME_STYLES: Record<
    SiteTheme,
    { bg: string; surface: string; ink: string; muted: string; accent: string; rule: string }
> = {
    'atelier-blush': {
        bg: '#FAF3F0',
        surface: '#FFFDFB',
        ink: '#1C2340',
        muted: '#464E70',
        accent: '#E45A45',
        rule: 'rgba(28, 35, 64, 0.14)',
    },
    'botanical-linen': {
        bg: '#F4F2EC',
        surface: '#FCFBF8',
        ink: '#1E2D24',
        muted: '#4E5D53',
        accent: '#C2593F',
        rule: 'rgba(30, 45, 36, 0.14)',
    },
    'monograph-ink': {
        bg: '#141724',
        surface: '#1D2133',
        ink: '#F7F3EE',
        muted: '#B6BCD1',
        accent: '#F06A52',
        rule: 'rgba(247, 243, 238, 0.14)',
    },
};

export default function SitePreviewFrame({
    businessName,
    theme,
    brandMeta,
    sections,
    selectedSectionId,
    onSelectSection,
    viewport,
}: SitePreviewFrameProps) {
    const palette = THEME_STYLES[theme] ?? THEME_STYLES['atelier-blush'];
    const visibleSections = sections.filter((s) => s.is_visible);

    return (
        <div className="flex justify-center">
            <motion.div
                layout
                transition={{ type: 'spring', stiffness: 320, damping: 32 }}
                style={{
                    backgroundColor: palette.bg,
                    color: palette.ink,
                    borderColor: palette.rule,
                }}
                className={`border overflow-hidden shadow-sm ${
                    viewport === 'mobile' ? 'w-full max-w-[390px] rounded-2xl' : 'w-full rounded-lg'
                }`}
            >
                {/* Preview browser top bar */}
                <div
                    style={{ borderColor: palette.rule, backgroundColor: palette.surface }}
                    className="flex items-center justify-between border-b px-4 py-3 sm:px-5"
                >
                    <div className="flex min-w-0 items-center gap-2.5">
                        {brandMeta?.logo_url ? (
                            <img
                                src={brandMeta.logo_url}
                                alt={`${businessName} logo`}
                                className="h-7 w-7 shrink-0 rounded object-cover"
                            />
                        ) : (
                            <span
                                style={{ backgroundColor: palette.accent }}
                                className="inline-block h-2.5 w-2.5 shrink-0 rounded-full"
                            />
                        )}
                        <span className="truncate font-display text-sm font-semibold">{businessName}</span>
                    </div>
                    <span style={{ color: palette.muted }} className="shrink-0 font-mono-meta text-[11px]">
                        {viewport}
                    </span>
                </div>

                {/* Sections */}
                <div className="divide-y" style={{ borderColor: palette.rule }}>
                    {visibleSections.map((section) => {
                        const c = section.content_json || {};
                        const isSelected = section.id === selectedSectionId;

                        return (
                            <motion.div
                                key={section.id}
                                layout="position"
                                onClick={() => onSelectSection(section)}
                                role="button"
                                tabIndex={0}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter' || e.key === ' ') {
                                        e.preventDefault();
                                        onSelectSection(section);
                                    }
                                }}
                                style={{
                                    borderColor: palette.rule,
                                    outline: isSelected ? `2px solid ${palette.accent}` : 'none',
                                    outlineOffset: '-2px',
                                }}
                                className="cursor-pointer px-5 py-7 transition-colors hover:bg-black/[0.02] sm:px-6"
                            >
                                <div className="mb-3 flex items-center justify-between">
                                    <span
                                        style={{ color: palette.muted }}
                                        className="font-mono-meta text-[10px] uppercase tracking-widest"
                                    >
                                        {section.section_key} · v{section.version}
                                    </span>
                                    {isSelected && (
                                        <span
                                            style={{ color: palette.accent }}
                                            className="font-mono-meta text-[10px] font-semibold uppercase"
                                        >
                                            Selected
                                        </span>
                                    )}
                                </div>

                                {section.section_key === 'hero' && (
                                    <div className={`grid gap-5 ${c.image_url && viewport === 'desktop' ? 'md:grid-cols-12 md:items-center' : ''}`}>
                                        <div className={c.image_url && viewport === 'desktop' ? 'md:col-span-7' : ''}>
                                            {c.eyebrow && (
                                                <p style={{ color: palette.accent }} className="font-mono-meta text-xs uppercase tracking-wider mb-2">
                                                    {c.eyebrow}
                                                </p>
                                            )}
                                            <h2 className="font-display text-2xl sm:text-3xl font-semibold leading-tight">
                                                {c.heading || businessName}
                                            </h2>
                                            {c.subheading && (
                                                <p style={{ color: palette.muted }} className="mt-3 text-sm sm:text-base leading-relaxed">
                                                    {c.subheading}
                                                </p>
                                            )}
                                            {c.cta_label && (
                                                <span
                                                    style={{ backgroundColor: palette.accent, color: '#FFFFFF' }}
                                                    className="mt-5 inline-block rounded px-4 py-2 text-xs font-semibold"
                                                >
                                                    {c.cta_label}
                                                </span>
                                            )}
                                        </div>
                                        {c.image_url && (
                                            <div className={viewport === 'desktop' ? 'md:col-span-5' : ''}>
                                                <img
                                                    src={c.image_url}
                                                    alt={c.heading || businessName}
                                                    className="aspect-[4/3] w-full rounded object-cover"
                                                />
                                            </div>
                                        )}
                                    </div>
                                )}

                                {section.section_key === 'about' && (
                                    <div className="max-w-2xl">
                                        <h3 className="font-display text-xl font-semibold">{c.heading || section.title}</h3>
                                        <p style={{ color: palette.muted }} className="mt-2.5 text-sm leading-relaxed whitespace-pre-line">
                                            {c.body}
                                        </p>
                                    </div>
                                )}

                                {section.section_key === 'offerings' && (
                                    <div>
                                        <h3 className="font-display text-xl font-semibold mb-4">{c.heading || section.title}</h3>
                                        <div className="divide-y border-y" style={{ borderColor: palette.rule }}>
                                            {(c.items || []).map((item: any, idx: number) => (
                                                <div
                                                    key={idx}
                                                    style={{ borderColor: palette.rule }}
                                                    className="flex items-baseline justify-between gap-4 py-3"
                                                >
                                                    <div>
                                                        <div className="text-sm font-semibold">{item.name}</div>
                                                        {item.description && (
                                                            <div style={{ color: palette.muted }} className="text-xs mt-0.5">
                                                                {item.description}
                                                            </div>
                                                        )}
                                                    </div>
                                                    {item.price && (
                                                        <div className="font-mono-meta text-xs font-medium shrink-0">
                                                            {item.price}
                                                        </div>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                {section.section_key === 'gallery' && (
                                    <div>
                                        <h3 className="font-display text-xl font-semibold mb-4">{c.heading || section.title}</h3>
                                        <div className={`grid gap-3 ${viewport === 'mobile' ? 'grid-cols-1' : 'grid-cols-2 sm:grid-cols-3'}`}>
                                            {(c.photos || []).map((photo: any, idx: number) => (
                                                <figure key={idx} className="overflow-hidden rounded">
                                                    <img
                                                        src={photo.url}
                                                        alt={photo.caption || 'Business photo'}
                                                        className="aspect-[4/3] w-full object-cover"
                                                    />
                                                    {photo.caption && (
                                                        <figcaption style={{ color: palette.muted }} className="mt-1 text-[11px] truncate">
                                                            {photo.caption}
                                                        </figcaption>
                                                    )}
                                                </figure>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                {section.section_key === 'hours_location' && (
                                    <div className={`grid gap-4 ${viewport === 'desktop' ? 'sm:grid-cols-2' : ''}`}>
                                        <div>
                                            <h3 className="font-display text-xl font-semibold">{c.heading || section.title}</h3>
                                            {c.address && (
                                                <p style={{ color: palette.muted }} className="mt-2 text-sm">
                                                    {c.address}
                                                </p>
                                            )}
                                            {c.maps_url && (
                                                <span style={{ color: palette.accent }} className="mt-2 inline-block text-xs font-semibold underline">
                                                    Open in Google Maps
                                                </span>
                                            )}
                                        </div>
                                        {c.hours && (
                                            <div style={{ backgroundColor: palette.surface, borderColor: palette.rule }} className="rounded border p-4">
                                                <div className="font-mono-meta text-[11px] uppercase tracking-wider mb-1" style={{ color: palette.muted }}>
                                                    Hours
                                                </div>
                                                <div className="text-sm whitespace-pre-line">{c.hours}</div>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {section.section_key === 'contact' && (
                                    <div className={`grid gap-5 ${viewport === 'desktop' ? 'sm:grid-cols-2' : ''}`}>
                                        <div>
                                            <h3 className="font-display text-xl font-semibold">{c.heading || section.title}</h3>
                                            <dl className="mt-3 space-y-1.5 text-sm">
                                                {c.phone && (
                                                    <div>
                                                        <span style={{ color: palette.muted }}>Phone: </span>
                                                        <span className="font-mono-meta text-xs">{c.phone}</span>
                                                    </div>
                                                )}
                                                {c.whatsapp && (
                                                    <div>
                                                        <span style={{ color: palette.muted }}>WhatsApp: </span>
                                                        <span className="font-mono-meta text-xs">{c.whatsapp}</span>
                                                    </div>
                                                )}
                                                {c.email && (
                                                    <div>
                                                        <span style={{ color: palette.muted }}>Email: </span>
                                                        <span className="font-mono-meta text-xs">{c.email}</span>
                                                    </div>
                                                )}
                                            </dl>
                                        </div>
                                        <div style={{ backgroundColor: palette.surface, borderColor: palette.rule }} className="rounded border p-4 text-xs">
                                            <div className="font-semibold">Public Inquiry Form</div>
                                            <p style={{ color: palette.muted }} className="mt-1">
                                                Visitors can send inquiries directly on the published site; submissions save to MySQL.
                                            </p>
                                        </div>
                                    </div>
                                )}

                                {section.section_key === 'faq' && (
                                    <div>
                                        <h3 className="font-display text-xl font-semibold mb-3">{c.heading || section.title}</h3>
                                        <div className="space-y-3">
                                            {(c.faqs || []).map((faq: any, idx: number) => (
                                                <div key={idx} style={{ borderColor: palette.rule }} className="border-b pb-2.5">
                                                    <div className="text-sm font-semibold">{faq.q}</div>
                                                    <div style={{ color: palette.muted }} className="text-xs mt-1">{faq.a}</div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </motion.div>
                        );
                    })}
                </div>
            </motion.div>
        </div>
    );
}
