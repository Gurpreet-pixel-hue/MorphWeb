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
    { bg: string; surface: string; contrastBg: string; contrastInk: string; ink: string; muted: string; accent: string; rule: string }
> = {
    'atelier-blush': {
        bg: '#FAF3F0',
        surface: '#FFFDFB',
        contrastBg: '#1C2340',
        contrastInk: '#FAF3F0',
        ink: '#1C2340',
        muted: '#464E70',
        accent: '#E45A45',
        rule: 'rgba(28, 35, 64, 0.14)',
    },
    'botanical-linen': {
        bg: '#F4F2EC',
        surface: '#FCFBF8',
        contrastBg: '#1E2D24',
        contrastInk: '#F4F2EC',
        ink: '#1E2D24',
        muted: '#4E5D53',
        accent: '#C2593F',
        rule: 'rgba(30, 45, 36, 0.14)',
    },
    'monograph-ink': {
        bg: '#141724',
        surface: '#1D2133',
        contrastBg: '#F7F3EE',
        contrastInk: '#141724',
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
    const words = businessName.trim().split(/\s+/);
    const initials = ((words[0]?.[0] ?? 'B') + (words[1]?.[0] ?? '')).toUpperCase();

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
                                style={{ backgroundColor: palette.contrastBg, color: palette.contrastInk }}
                                className="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded font-mono-meta text-[10px] font-semibold"
                            >
                                {initials}
                            </span>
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
                                    backgroundColor: section.section_key === 'highlights' ? palette.contrastBg : undefined,
                                    color: section.section_key === 'highlights' ? palette.contrastInk : undefined,
                                }}
                                className="cursor-pointer px-5 py-7 transition-colors hover:bg-black/[0.02] sm:px-6"
                            >
                                <div className="mb-3 flex items-center justify-between">
                                    <span
                                        style={{ color: section.section_key === 'highlights' ? palette.contrastInk : palette.muted }}
                                        className="font-mono-meta text-[10px] uppercase tracking-widest opacity-75"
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
                                    <div className={`grid gap-5 ${viewport === 'desktop' ? 'md:grid-cols-12 md:items-center' : ''}`}>
                                        <div className={viewport === 'desktop' ? 'md:col-span-7' : ''}>
                                            {c.eyebrow && (
                                                <p style={{ color: palette.accent }} className="font-mono-meta text-xs uppercase tracking-wider mb-2">
                                                    {c.eyebrow}
                                                </p>
                                            )}
                                            <h2 className="font-display text-2xl sm:text-3xl font-semibold leading-tight">
                                                {c.heading || businessName}
                                            </h2>
                                            {(c.subheading || c.body) && (
                                                <p style={{ color: palette.muted }} className="mt-3 text-sm leading-relaxed">
                                                    {c.subheading || c.body}
                                                </p>
                                            )}
                                            <div className="mt-4 flex flex-wrap gap-2">
                                                {c.cta_label && (
                                                    <span
                                                        style={{ backgroundColor: palette.accent, color: '#FFFFFF' }}
                                                        className="inline-block rounded px-4 py-2 text-xs font-semibold"
                                                    >
                                                        {c.cta_label}
                                                    </span>
                                                )}
                                                {c.secondary_cta_label && (
                                                    <span
                                                        style={{ borderColor: palette.rule, backgroundColor: palette.surface }}
                                                        className="inline-block rounded border px-3.5 py-2 text-xs font-medium"
                                                    >
                                                        {c.secondary_cta_label}
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                        <div className={viewport === 'desktop' ? 'md:col-span-5' : ''}>
                                            {c.image_url ? (
                                                <img
                                                    src={c.image_url}
                                                    alt={c.heading || businessName}
                                                    className="aspect-[4/3] w-full rounded object-cover"
                                                />
                                            ) : (
                                                <div
                                                    style={{ backgroundColor: palette.contrastBg, color: palette.contrastInk }}
                                                    className="rounded p-4 text-xs"
                                                >
                                                    <div className="font-mono-meta text-[9px] uppercase opacity-70">Verified Profile</div>
                                                    <div className="mt-1 font-display text-xl font-semibold">{initials}</div>
                                                    {Array.isArray(c.quick_facts) && c.quick_facts.length > 0 && (
                                                        <div className="mt-3 space-y-1.5 border-t border-white/15 pt-2.5">
                                                            {c.quick_facts.slice(0, 3).map((qf: any, idx: number) => (
                                                                <div key={idx} className="flex justify-between gap-2 text-[11px]">
                                                                    <span className="opacity-70">{qf.label}</span>
                                                                    <span className="font-medium truncate">{qf.value}</span>
                                                                </div>
                                                            ))}
                                                        </div>
                                                    )}
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                )}

                                {section.section_key === 'highlights' && (
                                    <div className={`grid gap-3 ${viewport === 'desktop' ? 'sm:grid-cols-2' : ''}`}>
                                        {(c.items || []).map((hl: any, idx: number) => (
                                            <div key={idx} style={{ borderColor: palette.accent }} className="border-l-2 pl-3">
                                                <div className="font-mono-meta text-[10px] uppercase opacity-75">{hl.label}</div>
                                                <div className="font-display text-sm font-semibold mt-0.5">{hl.value}</div>
                                            </div>
                                        ))}
                                    </div>
                                )}

                                {section.section_key === 'about' && (
                                    <div className="space-y-2.5">
                                        <h3 className="font-display text-xl font-semibold">{c.heading || section.title}</h3>
                                        {c.lead_statement && (
                                            <p className="font-display text-base font-medium leading-snug">{c.lead_statement}</p>
                                        )}
                                        <p style={{ color: palette.muted }} className="text-sm leading-relaxed whitespace-pre-line">
                                            {c.body}
                                        </p>
                                    </div>
                                )}

                                {section.section_key === 'offerings' && (
                                    <div>
                                        <h3 className="font-display text-xl font-semibold mb-3">{c.heading || section.title}</h3>
                                        <div className={`grid gap-2.5 ${viewport === 'desktop' && (c.items?.length ?? 0) <= 6 ? 'sm:grid-cols-2' : ''}`}>
                                            {(c.items || []).map((item: any, idx: number) => (
                                                <div
                                                    key={idx}
                                                    style={{ borderColor: palette.rule, backgroundColor: palette.surface }}
                                                    className="rounded border p-3"
                                                >
                                                    <div className="flex items-baseline justify-between gap-2">
                                                        <div className="text-sm font-semibold">{item.name}</div>
                                                        {item.price && (
                                                            <div style={{ color: palette.accent }} className="font-mono-meta text-xs font-medium shrink-0">
                                                                {item.price}
                                                            </div>
                                                        )}
                                                    </div>
                                                    {item.description && (
                                                        <div style={{ color: palette.muted }} className="text-xs mt-1">
                                                            {item.description}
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
                                            {c.service_mode && (
                                                <p style={{ color: palette.accent }} className="mt-1 font-mono-meta text-xs">
                                                    {c.service_mode}
                                                </p>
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
