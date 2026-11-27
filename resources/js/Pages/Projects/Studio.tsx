import { FormEvent, useEffect, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import {
    ArrowDown,
    ArrowUp,
    Check,
    ExternalLink,
    Eye,
    EyeOff,
    History,
    Inbox,
    Monitor,
    Palette,
    RefreshCw,
    RotateCcw,
    ShieldCheck,
    Smartphone,
    UploadCloud,
} from 'lucide-react';
import AppShell from '@/components/AppShell';
import ModalDialog from '@/components/ModalDialog';
import SitePreviewFrame from '@/components/SitePreviewFrame';
import { BusinessFact, ProjectFull, SiteSection, SiteTheme } from '@/types/morphweb';

interface StudioProps {
    project: ProjectFull;
    publicUrl: string | null;
}

const REGEN_PRESETS = [
    'Make the tone warmer and clearer without adding new claims',
    'Shorten copy for quick mobile scanning',
    'Highlight location and contact clarity using verified facts only',
];

export default function Studio({ project, publicUrl }: StudioProps) {
    const sections = project.sections ?? [];
    const facts = project.facts ?? [];
    const inquiries = project.inquiries ?? [];

    const [selectedSectionId, setSelectedSectionId] = useState<number | null>(sections[0]?.id ?? null);
    const activeSection: SiteSection | null =
        sections.find((s) => s.id === selectedSectionId) ?? sections[0] ?? null;

    const [viewport, setViewport] = useState<'desktop' | 'mobile'>('desktop');
    const [mobilePane, setMobilePane] = useState<'preview' | 'outline' | 'inspector'>('preview');
    const [leftTab, setLeftTab] = useState<'outline' | 'theme' | 'inquiries'>('outline');
    const [inspectorTab, setInspectorTab] = useState<'edit' | 'regenerate' | 'history'>('edit');

    const [editTitle, setEditTitle] = useState(activeSection?.title ?? '');
    const [editVisible, setEditVisible] = useState(activeSection?.is_visible ?? true);
    const [editContent, setEditContent] = useState<Record<string, any>>(activeSection?.content_json ?? {});

    const [regenInstruction, setRegenInstruction] = useState('');
    const [busy, setBusy] = useState<string | null>(null);

    const [publishOpen, setPublishOpen] = useState(false);
    const [slugInput, setSlugInput] = useState(project.slug ?? '');

    useEffect(() => {
        if (!activeSection) return;
        setEditTitle(activeSection.title);
        setEditVisible(activeSection.is_visible);
        setEditContent(JSON.parse(JSON.stringify(activeSection.content_json || {})));
    }, [activeSection?.id, activeSection?.version]);

    const saveSectionEdits = (e: FormEvent) => {
        e.preventDefault();
        if (!activeSection) return;
        setBusy('save');
        router.patch(
            `/projects/${project.id}/sections/${activeSection.id}`,
            {
                title: editTitle,
                is_visible: editVisible,
                content_json: editContent,
            },
            { onFinish: () => setBusy(null) }
        );
    };

    const handleRegenerate = (e: FormEvent) => {
        e.preventDefault();
        if (!activeSection || !regenInstruction.trim()) return;
        setBusy('regen');
        router.post(
            `/projects/${project.id}/sections/${activeSection.id}/regenerate`,
            { instruction: regenInstruction },
            {
                onSuccess: () => setRegenInstruction(''),
                onFinish: () => setBusy(null),
            }
        );
    };

    const moveSection = (idx: number, direction: -1 | 1) => {
        const targetIdx = idx + direction;
        if (targetIdx < 0 || targetIdx >= sections.length) return;
        const reordered = [...sections];
        const [moved] = reordered.splice(idx, 1);
        reordered.splice(targetIdx, 0, moved);

        router.post(`/projects/${project.id}/sections/reorder`, {
            order: reordered.map((s, i) => ({
                id: s.id,
                sort_order: i + 1,
                is_visible: s.is_visible,
            })),
        });
    };

    const toggleVisibility = (section: SiteSection) => {
        router.post(`/projects/${project.id}/sections/reorder`, {
            order: sections.map((s, i) => ({
                id: s.id,
                sort_order: i + 1,
                is_visible: s.id === section.id ? !s.is_visible : s.is_visible,
            })),
        });
    };

    const updateTheme = (nextTheme: SiteTheme) => {
        router.patch(`/projects/${project.id}/settings`, {
            theme: nextTheme,
            slug: project.slug,
        });
    };

    const handlePublish = (e: FormEvent) => {
        e.preventDefault();
        setBusy('publish');
        router.post(
            `/projects/${project.id}/publish`,
            { slug: slugInput },
            {
                onSuccess: () => setPublishOpen(false),
                onFinish: () => setBusy(null),
            }
        );
    };

    const citedFacts: BusinessFact[] = activeSection
        ? facts.filter((f) => (activeSection.cited_fact_ids ?? []).includes(f.id))
        : [];

    const updateItemField = (idx: number, field: string, value: string) => {
        const items = Array.isArray(editContent.items) ? [...editContent.items] : [];
        items[idx] = { ...(items[idx] || {}), [field]: value };
        setEditContent({ ...editContent, items });
    };

    const addOfferingItem = () => {
        const items = Array.isArray(editContent.items) ? [...editContent.items] : [];
        items.push({ name: '', price: '', description: '' });
        setEditContent({ ...editContent, items });
    };

    const removeOfferingItem = (idx: number) => {
        const items = Array.isArray(editContent.items) ? [...editContent.items] : [];
        items.splice(idx, 1);
        setEditContent({ ...editContent, items });
    };

    return (
        <AppShell
            activeStep="studio"
            projectId={project.id}
            projectName={project.brand_meta?.business_name || project.business_name}
            publicUrl={project.status === 'published' ? publicUrl : null}
        >
            <Head title={`Studio — ${project.business_name || 'Website'}`} />

            {/* Studio Control Bar */}
            <div className="border-b border-[var(--indigo-rule)] bg-[var(--blush-paper)]">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-center gap-2.5">
                        <Link
                            href={`/projects/${project.id}/verify`}
                            className="inline-flex min-h-[36px] items-center rounded border border-[var(--indigo-rule-strong)] px-3 py-1.5 text-xs font-medium hover:border-[var(--indigo-ink)]"
                        >
                            Fact Ledger ({facts.length})
                        </Link>
                        <button
                            type="button"
                            disabled={busy !== null}
                            onClick={() => {
                                setBusy('rebuild');
                                router.post(`/projects/${project.id}/regenerate-all`, {}, { onFinish: () => setBusy(null) });
                            }}
                            className="inline-flex min-h-[36px] items-center gap-1.5 rounded border border-[var(--indigo-rule-strong)] px-3 py-1.5 text-xs font-medium hover:border-[var(--indigo-ink)] disabled:opacity-50"
                        >
                            <RefreshCw className="h-3.5 w-3.5" aria-hidden="true" />
                            {busy === 'rebuild' ? 'Rebuilding...' : 'Rebuild Full Site'}
                        </button>
                        <div className="inline-flex rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] p-0.5">
                            <button
                                type="button"
                                onClick={() => setViewport('desktop')}
                                className={`inline-flex min-h-[32px] items-center gap-1 rounded px-2.5 py-1 text-xs font-medium ${
                                    viewport === 'desktop'
                                        ? 'bg-[var(--indigo-ink)] text-white'
                                        : 'text-[var(--indigo-muted)]'
                                }`}
                            >
                                <Monitor className="h-3.5 w-3.5" aria-hidden="true" />
                                Desktop
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewport('mobile')}
                                className={`inline-flex min-h-[32px] items-center gap-1 rounded px-2.5 py-1 text-xs font-medium ${
                                    viewport === 'mobile'
                                        ? 'bg-[var(--indigo-ink)] text-white'
                                        : 'text-[var(--indigo-muted)]'
                                }`}
                            >
                                <Smartphone className="h-3.5 w-3.5" aria-hidden="true" />
                                Mobile
                            </button>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2.5">
                        {project.status === 'published' && publicUrl ? (
                            <>
                                <a
                                    href={publicUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex min-h-[36px] items-center gap-1.5 rounded border border-[var(--sage-verified)]/40 bg-[var(--sage-tint)] px-3.5 py-1.5 font-mono-meta text-xs font-medium text-[var(--sage-verified)]"
                                >
                                    Live: /sites/{project.slug}
                                    <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                </a>
                                <button
                                    type="button"
                                    onClick={() => router.post(`/projects/${project.id}/unpublish`)}
                                    className="min-h-[36px] rounded border border-[var(--indigo-rule-strong)] px-3 py-1.5 text-xs font-medium text-[var(--indigo-muted)] hover:border-[var(--indigo-ink)]"
                                >
                                    Unpublish
                                </button>
                            </>
                        ) : (
                            <button
                                type="button"
                                onClick={() => setPublishOpen(true)}
                                className="inline-flex min-h-[38px] items-center gap-1.5 rounded bg-[var(--coral-accent)] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[var(--coral-hover)]"
                            >
                                <UploadCloud className="h-3.5 w-3.5" aria-hidden="true" />
                                Publish Public URL
                            </button>
                        )}
                    </div>
                </div>

                {/* Responsive Pane Switcher on Mobile & Tablet (< xl) */}
                <div className="border-t border-[var(--indigo-rule)] bg-[var(--blush-canvas)] px-4 py-2 xl:hidden">
                    <div className="mx-auto grid max-w-md grid-cols-3 gap-1 rounded border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-1 text-xs font-medium">
                        {(
                            [
                                ['outline', 'Sections'],
                                ['preview', 'Preview'],
                                ['inspector', 'Edit Section'],
                            ] as const
                        ).map(([key, label]) => {
                            const active = mobilePane === key;
                            return (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => setMobilePane(key)}
                                    className={`relative min-h-[36px] rounded py-1.5 transition-colors ${
                                        active ? 'text-white' : 'text-[var(--indigo-muted)]'
                                    }`}
                                >
                                    {active && (
                                        <motion.span
                                            layoutId="studio-mobile-pane"
                                            transition={{ type: 'spring', stiffness: 400, damping: 32 }}
                                            className="absolute inset-0 rounded bg-[var(--indigo-ink)]"
                                        />
                                    )}
                                    <span className="relative z-10">{label}</span>
                                </button>
                            );
                        })}
                    </div>
                </div>
            </div>

            {/* Adaptive Studio Workspace: Full-Width Tabbed on Mobile/Tablet, 3-Pane on >=1280px */}
            <div className="mx-auto grid max-w-7xl gap-6 px-4 py-6 sm:px-6 xl:grid-cols-12 xl:px-8">
                {/* Left Rail: Outline / Theme / Inquiries */}
                <aside className={`${mobilePane === 'outline' ? 'block' : 'hidden'} xl:block xl:col-span-3 space-y-4`}>
                    <div className="flex rounded border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-1 text-xs font-medium">
                        <button
                            type="button"
                            onClick={() => setLeftTab('outline')}
                            className={`flex-1 min-h-[34px] rounded py-1.5 ${
                                leftTab === 'outline' ? 'bg-[var(--indigo-ink)] text-white' : 'text-[var(--indigo-muted)]'
                            }`}
                        >
                            Sections
                        </button>
                        <button
                            type="button"
                            onClick={() => setLeftTab('theme')}
                            className={`flex-1 min-h-[34px] rounded py-1.5 inline-flex items-center justify-center gap-1 ${
                                leftTab === 'theme' ? 'bg-[var(--indigo-ink)] text-white' : 'text-[var(--indigo-muted)]'
                            }`}
                        >
                            <Palette className="h-3 w-3" aria-hidden="true" />
                            Theme
                        </button>
                        <button
                            type="button"
                            onClick={() => setLeftTab('inquiries')}
                            className={`flex-1 min-h-[34px] rounded py-1.5 inline-flex items-center justify-center gap-1 ${
                                leftTab === 'inquiries' ? 'bg-[var(--indigo-ink)] text-white' : 'text-[var(--indigo-muted)]'
                            }`}
                        >
                            <Inbox className="h-3 w-3" aria-hidden="true" />
                            ({inquiries.length})
                        </button>
                    </div>

                    {leftTab === 'outline' && (
                        <div className="rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] divide-y divide-[var(--indigo-rule)]">
                            {sections.map((sec, idx) => {
                                const isSel = activeSection?.id === sec.id;
                                return (
                                    <motion.div
                                        key={sec.id}
                                        layout="position"
                                        className={`flex items-center justify-between gap-2 px-3 py-2.5 ${
                                            isSel ? 'bg-[var(--coral-tint)]/55' : ''
                                        }`}
                                    >
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setSelectedSectionId(sec.id);
                                                setMobilePane('inspector');
                                            }}
                                            className="min-w-0 flex-1 text-left"
                                        >
                                            <div className="truncate text-xs font-semibold text-[var(--indigo-ink)]">
                                                {sec.title}
                                            </div>
                                            <div className="font-mono-meta text-[10px] text-[var(--indigo-muted)]">
                                                {sec.section_key} · v{sec.version}
                                            </div>
                                        </button>
                                        <div className="flex items-center gap-1">
                                            <button
                                                type="button"
                                                onClick={() => moveSection(idx, -1)}
                                                disabled={idx === 0}
                                                aria-label={`Move ${sec.title} up`}
                                                className="p-1.5 text-[var(--indigo-muted)] disabled:opacity-30 hover:text-[var(--indigo-ink)]"
                                            >
                                                <ArrowUp className="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => moveSection(idx, 1)}
                                                disabled={idx === sections.length - 1}
                                                aria-label={`Move ${sec.title} down`}
                                                className="p-1.5 text-[var(--indigo-muted)] disabled:opacity-30 hover:text-[var(--indigo-ink)]"
                                            >
                                                <ArrowDown className="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => toggleVisibility(sec)}
                                                aria-label={sec.is_visible ? `Hide ${sec.title}` : `Show ${sec.title}`}
                                                className="p-1.5 text-[var(--indigo-muted)] hover:text-[var(--indigo-ink)]"
                                            >
                                                {sec.is_visible ? (
                                                    <Eye className="h-3.5 w-3.5" />
                                                ) : (
                                                    <EyeOff className="h-3.5 w-3.5 text-[var(--crimson-error)]" />
                                                )}
                                            </button>
                                        </div>
                                    </motion.div>
                                );
                            })}
                        </div>
                    )}

                    {leftTab === 'theme' && (
                        <div className="rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-4 space-y-2.5">
                            <div className="text-xs font-semibold">Public Site Theme</div>
                            {(
                                [
                                    ['atelier-blush', 'Atelier Blush', '#FAF3F0', '#1C2340', '#E45A45'],
                                    ['botanical-linen', 'Botanical Linen', '#F4F2EC', '#1E2D24', '#C2593F'],
                                    ['monograph-ink', 'Monograph Ink', '#141724', '#F7F3EE', '#F06A52'],
                                ] as const
                            ).map(([key, label, c1, c2, c3]) => (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => updateTheme(key)}
                                    className={`w-full min-h-[42px] rounded border p-3 text-left text-xs transition-colors ${
                                        project.theme === key
                                            ? 'border-[var(--coral-accent)] bg-[var(--coral-tint)]/45 font-semibold'
                                            : 'border-[var(--indigo-rule)] bg-[var(--blush-canvas)] hover:border-[var(--indigo-ink)]'
                                    }`}
                                >
                                    <div className="flex items-center justify-between">
                                        <span>{label}</span>
                                        <span className="flex gap-1">
                                            {[c1, c2, c3].map((hex) => (
                                                <span
                                                    key={hex}
                                                    style={{ backgroundColor: hex }}
                                                    className="h-3 w-3 rounded-full border border-black/15"
                                                />
                                            ))}
                                        </span>
                                    </div>
                                </button>
                            ))}
                        </div>
                    )}

                    {leftTab === 'inquiries' && (
                        <div className="rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-4 space-y-3">
                            <div className="text-xs font-semibold">Visitor Inquiries</div>
                            {inquiries.length === 0 ? (
                                <p className="text-xs text-[var(--indigo-muted)]">
                                    No visitor messages yet. Inquiries submitted on your live site appear here.
                                </p>
                            ) : (
                                inquiries.map((inq) => (
                                    <div key={inq.id} className="border-b border-[var(--indigo-rule)] pb-2.5 last:border-b-0 text-xs">
                                        <div className="font-semibold">{inq.visitor_name}</div>
                                        <div className="font-mono-meta text-[11px] text-[var(--indigo-muted)]">
                                            {inq.visitor_contact}
                                        </div>
                                        <p className="mt-1 text-[var(--indigo-ink)]">{inq.message}</p>
                                    </div>
                                ))
                            )}
                        </div>
                    )}
                </aside>

                {/* Center: Live Responsive Preview */}
                <section className={`${mobilePane === 'preview' ? 'block' : 'hidden'} xl:block xl:col-span-5`}>
                    <SitePreviewFrame
                        businessName={project.brand_meta?.business_name || project.business_name || 'Business Website'}
                        theme={project.theme}
                        brandMeta={project.brand_meta || {}}
                        sections={sections}
                        selectedSectionId={activeSection?.id ?? null}
                        onSelectSection={(sec) => {
                            setSelectedSectionId(sec.id);
                            setMobilePane('inspector');
                        }}
                        viewport={viewport}
                    />
                </section>

                {/* Right Rail: Section Editor / AI Regenerate / History & Provenance */}
                <aside className={`${mobilePane === 'inspector' ? 'block' : 'hidden'} xl:block xl:col-span-4`}>
                    {activeSection ? (
                        <div className="rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-5">
                            <div className="border-b border-[var(--indigo-rule)] pb-3">
                                <div className="font-mono-meta text-[11px] uppercase tracking-wider text-[var(--coral-accent)]">
                                    {activeSection.section_key} · v{activeSection.version}
                                </div>
                                <h2 className="mt-0.5 font-display text-lg font-semibold">{activeSection.title}</h2>
                            </div>

                            <div className="mt-3 flex gap-1 rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] p-1 text-xs font-medium">
                                <button
                                    type="button"
                                    onClick={() => setInspectorTab('edit')}
                                    className={`flex-1 min-h-[34px] rounded py-1.5 ${
                                        inspectorTab === 'edit' ? 'bg-[var(--indigo-ink)] text-white' : 'text-[var(--indigo-muted)]'
                                    }`}
                                >
                                    Edit Copy
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setInspectorTab('regenerate')}
                                    className={`flex-1 min-h-[34px] rounded py-1.5 inline-flex items-center justify-center gap-1 ${
                                        inspectorTab === 'regenerate' ? 'bg-[var(--indigo-ink)] text-white' : 'text-[var(--indigo-muted)]'
                                    }`}
                                >
                                    <RefreshCw className="h-3 w-3" aria-hidden="true" />
                                    Regenerate
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setInspectorTab('history')}
                                    className={`flex-1 min-h-[34px] rounded py-1.5 inline-flex items-center justify-center gap-1 ${
                                        inspectorTab === 'history' ? 'bg-[var(--indigo-ink)] text-white' : 'text-[var(--indigo-muted)]'
                                    }`}
                                >
                                    <History className="h-3 w-3" aria-hidden="true" />
                                    Sources
                                </button>
                            </div>

                            {inspectorTab === 'edit' && (
                                <form onSubmit={saveSectionEdits} className="mt-4 space-y-3.5 text-xs">
                                    <div>
                                        <label className="block font-medium mb-1">Section Title</label>
                                        <input
                                            type="text"
                                            value={editTitle}
                                            onChange={(e) => setEditTitle(e.target.value)}
                                            className="mw-input py-1.5 text-xs"
                                        />
                                    </div>

                                    {'eyebrow' in editContent && (
                                        <div>
                                            <label className="block font-medium mb-1">Eyebrow</label>
                                            <input
                                                type="text"
                                                value={editContent.eyebrow ?? ''}
                                                onChange={(e) => setEditContent({ ...editContent, eyebrow: e.target.value })}
                                                className="mw-input py-1.5 text-xs"
                                            />
                                        </div>
                                    )}

                                    {'heading' in editContent && (
                                        <div>
                                            <label className="block font-medium mb-1">Heading</label>
                                            <input
                                                type="text"
                                                value={editContent.heading ?? ''}
                                                onChange={(e) => setEditContent({ ...editContent, heading: e.target.value })}
                                                className="mw-input py-1.5 text-xs"
                                            />
                                        </div>
                                    )}

                                    {('subheading' in editContent || activeSection.section_key === 'hero') && (
                                        <div>
                                            <label className="block font-medium mb-1">Subheading</label>
                                            <textarea
                                                rows={3}
                                                value={editContent.subheading ?? editContent.body ?? ''}
                                                onChange={(e) => setEditContent({ ...editContent, subheading: e.target.value })}
                                                className="mw-input py-1.5 text-xs"
                                            />
                                        </div>
                                    )}

                                    {'lead_statement' in editContent && (
                                        <div>
                                            <label className="block font-medium mb-1">Lead Pull-Quote</label>
                                            <input
                                                type="text"
                                                value={editContent.lead_statement ?? ''}
                                                onChange={(e) => setEditContent({ ...editContent, lead_statement: e.target.value })}
                                                className="mw-input py-1.5 text-xs"
                                            />
                                        </div>
                                    )}

                                    {'body' in editContent && activeSection.section_key !== 'hero' && (
                                        <div>
                                            <label className="block font-medium mb-1">Body Copy</label>
                                            <textarea
                                                rows={4}
                                                value={editContent.body ?? ''}
                                                onChange={(e) => setEditContent({ ...editContent, body: e.target.value })}
                                                className="mw-input py-1.5 text-xs"
                                            />
                                        </div>
                                    )}

                                    {'address' in editContent && (
                                        <div>
                                            <label className="block font-medium mb-1">Address</label>
                                            <input
                                                type="text"
                                                value={editContent.address ?? ''}
                                                onChange={(e) => setEditContent({ ...editContent, address: e.target.value })}
                                                className="mw-input py-1.5 text-xs"
                                            />
                                        </div>
                                    )}

                                    {'hours' in editContent && (
                                        <div>
                                            <label className="block font-medium mb-1">Hours</label>
                                            <textarea
                                                rows={2}
                                                value={editContent.hours ?? ''}
                                                onChange={(e) => setEditContent({ ...editContent, hours: e.target.value })}
                                                className="mw-input py-1.5 text-xs"
                                            />
                                        </div>
                                    )}

                                    {activeSection.section_key === 'contact' && (
                                        <div className="space-y-2.5">
                                            <div>
                                                <label className="block font-medium mb-1">Phone</label>
                                                <input
                                                    type="text"
                                                    value={editContent.phone ?? ''}
                                                    onChange={(e) => setEditContent({ ...editContent, phone: e.target.value })}
                                                    className="mw-input py-1.5 text-xs"
                                                />
                                            </div>
                                            <div>
                                                <label className="block font-medium mb-1">WhatsApp</label>
                                                <input
                                                    type="text"
                                                    value={editContent.whatsapp ?? ''}
                                                    onChange={(e) => setEditContent({ ...editContent, whatsapp: e.target.value })}
                                                    className="mw-input py-1.5 text-xs"
                                                />
                                            </div>
                                            <div>
                                                <label className="block font-medium mb-1">Email</label>
                                                <input
                                                    type="email"
                                                    value={editContent.email ?? ''}
                                                    onChange={(e) => setEditContent({ ...editContent, email: e.target.value })}
                                                    className="mw-input py-1.5 text-xs"
                                                />
                                            </div>
                                        </div>
                                    )}

                                    {activeSection.section_key === 'offerings' && (
                                        <div className="space-y-2">
                                            <div className="flex items-center justify-between">
                                                <span className="font-medium">Items / Services</span>
                                                <button
                                                    type="button"
                                                    onClick={addOfferingItem}
                                                    className="font-semibold text-[var(--coral-accent)]"
                                                >
                                                    + Add row
                                                </button>
                                            </div>
                                            {(editContent.items ?? []).map((item: any, idx: number) => (
                                                <div key={idx} className="rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] p-2.5 space-y-1.5">
                                                    <div className="flex gap-1.5">
                                                        <input
                                                            type="text"
                                                            value={item.name ?? ''}
                                                            onChange={(e) => updateItemField(idx, 'name', e.target.value)}
                                                            placeholder="Item name"
                                                            className="mw-input py-1 text-xs"
                                                        />
                                                        <input
                                                            type="text"
                                                            value={item.price ?? ''}
                                                            onChange={(e) => updateItemField(idx, 'price', e.target.value)}
                                                            placeholder="Price"
                                                            className="mw-input w-24 py-1 text-xs"
                                                        />
                                                    </div>
                                                    <div className="flex items-center justify-between gap-2">
                                                        <input
                                                            type="text"
                                                            value={item.description ?? ''}
                                                            onChange={(e) => updateItemField(idx, 'description', e.target.value)}
                                                            placeholder="Short factual note"
                                                            className="mw-input py-1 text-xs"
                                                        />
                                                        <button
                                                            type="button"
                                                            onClick={() => removeOfferingItem(idx)}
                                                            className="text-[var(--crimson-error)] text-[11px]"
                                                        >
                                                            Remove
                                                        </button>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    {activeSection.section_key === 'faq' && (
                                        <div className="space-y-2">
                                            <div className="flex items-center justify-between">
                                                <span className="font-medium">Questions &amp; Answers</span>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setEditContent({
                                                            ...editContent,
                                                            faqs: [...(editContent.faqs ?? []), { q: '', a: '' }],
                                                        })
                                                    }
                                                    className="font-semibold text-[var(--coral-accent)]"
                                                >
                                                    + Add FAQ
                                                </button>
                                            </div>
                                            {(editContent.faqs ?? []).map((faq: any, idx: number) => (
                                                <div key={idx} className="rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] p-2.5 space-y-1.5">
                                                    <input
                                                        type="text"
                                                        value={faq.q ?? ''}
                                                        onChange={(e) => {
                                                            const faqs = [...(editContent.faqs ?? [])];
                                                            faqs[idx] = { ...faqs[idx], q: e.target.value };
                                                            setEditContent({ ...editContent, faqs });
                                                        }}
                                                        placeholder="Question"
                                                        className="mw-input py-1 text-xs"
                                                    />
                                                    <textarea
                                                        rows={2}
                                                        value={faq.a ?? ''}
                                                        onChange={(e) => {
                                                            const faqs = [...(editContent.faqs ?? [])];
                                                            faqs[idx] = { ...faqs[idx], a: e.target.value };
                                                            setEditContent({ ...editContent, faqs });
                                                        }}
                                                        placeholder="Answer"
                                                        className="mw-input py-1 text-xs"
                                                    />
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    <button
                                        type="submit"
                                        disabled={busy !== null}
                                        className="w-full min-h-[40px] inline-flex items-center justify-center gap-1.5 rounded bg-[var(--indigo-ink)] px-4 py-2 text-xs font-semibold text-white hover:bg-[#2A3359] disabled:opacity-60"
                                    >
                                        <Check className="h-3.5 w-3.5" aria-hidden="true" />
                                        {busy === 'save' ? 'Saving...' : 'Save Manual Edit'}
                                    </button>
                                </form>
                            )}

                            {inspectorTab === 'regenerate' && (
                                <form onSubmit={handleRegenerate} className="mt-4 space-y-3 text-xs">
                                    <p className="text-[var(--indigo-muted)]">
                                        Gemini will rewrite only this section using your instruction while staying strictly grounded in your Verified Fact Ledger.
                                    </p>
                                    <div>
                                        <label htmlFor="regen-instruction" className="block font-medium mb-1">
                                            Regeneration Instruction
                                        </label>
                                        <textarea
                                            id="regen-instruction"
                                            rows={3}
                                            required
                                            value={regenInstruction}
                                            onChange={(e) => setRegenInstruction(e.target.value)}
                                            placeholder="e.g. Make the hero headline more direct and mention our Bandra location..."
                                            className="mw-input py-1.5 text-xs"
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <span className="block font-mono-meta text-[10px] uppercase text-[var(--indigo-muted)]">
                                            Quick Instructions
                                        </span>
                                        {REGEN_PRESETS.map((preset) => (
                                            <button
                                                key={preset}
                                                type="button"
                                                onClick={() => setRegenInstruction(preset)}
                                                className="block w-full rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] px-2.5 py-2 text-left text-[11px] hover:border-[var(--indigo-ink)]"
                                            >
                                                {preset}
                                            </button>
                                        ))}
                                    </div>

                                    <button
                                        type="submit"
                                        disabled={busy !== null || !regenInstruction.trim()}
                                        className="w-full min-h-[40px] inline-flex items-center justify-center gap-1.5 rounded bg-[var(--coral-accent)] px-4 py-2 text-xs font-semibold text-white hover:bg-[var(--coral-hover)] disabled:opacity-50"
                                    >
                                        <RefreshCw className="h-3.5 w-3.5" aria-hidden="true" />
                                        {busy === 'regen' ? 'Regenerating...' : 'Regenerate Section'}
                                    </button>
                                </form>
                            )}

                            {inspectorTab === 'history' && (
                                <div className="mt-4 space-y-5 text-xs">
                                    <div>
                                        <div className="flex items-center gap-1.5 font-semibold text-[var(--sage-verified)]">
                                            <ShieldCheck className="h-3.5 w-3.5" aria-hidden="true" />
                                            Cited Verified Facts
                                        </div>
                                        {citedFacts.length === 0 ? (
                                            <p className="mt-1.5 text-[var(--indigo-muted)]">
                                                Backed by uploaded media or general verified identity.
                                            </p>
                                        ) : (
                                            <ul className="mt-2 space-y-2">
                                                {citedFacts.map((fact) => (
                                                    <li
                                                        key={fact.id}
                                                        className="rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] p-2.5"
                                                    >
                                                        <div className="font-semibold">{fact.label}</div>
                                                        <div className="mt-0.5 text-[var(--indigo-muted)] break-words">
                                                            {fact.display_value}
                                                        </div>
                                                        <div className="mt-1 font-mono-meta text-[10px] text-[var(--indigo-muted)]">
                                                            Source: {fact.source_label}
                                                        </div>
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </div>

                                    <div className="border-t border-[var(--indigo-rule)] pt-4">
                                        <div className="font-semibold">Revision History</div>
                                        <div className="mt-2 space-y-2">
                                            {(activeSection.revisions ?? []).map((rev) => (
                                                <div
                                                    key={rev.id}
                                                    className="flex items-start justify-between gap-2 rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] p-2.5"
                                                >
                                                    <div>
                                                        <div className="font-mono-meta text-[11px] font-semibold">
                                                            v{rev.version} · {rev.change_source.replace('_', ' ')}
                                                        </div>
                                                        {rev.instruction && (
                                                            <div className="mt-0.5 text-[11px] text-[var(--indigo-muted)]">
                                                                {rev.instruction}
                                                            </div>
                                                        )}
                                                    </div>
                                                    {rev.version !== activeSection.version && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                router.post(
                                                                    `/projects/${project.id}/sections/${activeSection.id}/rollback/${rev.id}`
                                                                )
                                                            }
                                                            className="inline-flex items-center gap-1 rounded border border-[var(--indigo-rule-strong)] px-2 py-1 text-[11px] font-medium hover:border-[var(--indigo-ink)]"
                                                        >
                                                            <RotateCcw className="h-3 w-3" aria-hidden="true" />
                                                            Restore
                                                        </button>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            )}
                        </div>
                    ) : (
                        <div className="rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-5 text-sm text-[var(--indigo-muted)]">
                            No sections found. Return to Verify Facts to generate your website.
                        </div>
                    )}
                </aside>
            </div>

            {/* Publish Modal via native <dialog> */}
            <ModalDialog
                open={publishOpen}
                onClose={() => setPublishOpen(false)}
                title="Publish your website"
                subtitle="Choose the public URL slug where visitors can access this website."
            >
                <form onSubmit={handlePublish} className="space-y-4">
                    <div>
                        <label htmlFor="publish-slug" className="block text-sm font-medium">
                            Public URL Slug
                        </label>
                        <span id="slug-hint" className="mt-0.5 mb-1.5 block font-mono-meta text-xs text-[var(--indigo-muted)]">
                            Lowercase letters, numbers, and hyphens only. URL: /sites/{slugInput || 'your-business'}
                        </span>
                        <input
                            id="publish-slug"
                            type="text"
                            required
                            autoFocus
                            pattern="[a-z0-9-]+"
                            value={slugInput}
                            onChange={(e) => setSlugInput(e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, '-'))}
                            aria-describedby="slug-hint"
                            className="mw-input font-mono-meta text-sm"
                        />
                    </div>
                    <div className="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            onClick={() => setPublishOpen(false)}
                            className="min-h-[40px] rounded border border-[var(--indigo-rule-strong)] px-4 py-2 text-sm font-medium"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            disabled={busy === 'publish'}
                            className="min-h-[40px] rounded bg-[var(--coral-accent)] px-5 py-2 text-sm font-semibold text-white hover:bg-[var(--coral-hover)]"
                        >
                            {busy === 'publish' ? 'Publishing...' : 'Publish Live'}
                        </button>
                    </div>
                </form>
            </ModalDialog>
        </AppShell>
    );
}
