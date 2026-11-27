import { ChangeEvent, DragEvent, FormEvent, useRef, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { ArrowRight, Check, Plus, Trash2, Upload } from 'lucide-react';
import AppShell from '@/components/AppShell';
import { useFormValidation } from '@/lib/useFormValidation';
import { SiteTheme } from '@/types/morphweb';

type FileRole = 'price_list' | 'document' | 'logo' | 'hero' | 'gallery';

interface StagedFile {
    file: File;
    role: FileRole;
}

const THEMES: { value: SiteTheme; name: string; description: string; swatches: [string, string, string] }[] = [
    {
        value: 'atelier-blush',
        name: 'Atelier Blush',
        description: 'Warm blush paper, deep indigo typography, coral accents.',
        swatches: ['#FAF3F0', '#1C2340', '#E45A45'],
    },
    {
        value: 'botanical-linen',
        name: 'Botanical Linen',
        description: 'Stone linen canvas, forest charcoal ink, terracotta highlight.',
        swatches: ['#F4F2EC', '#1E2D24', '#C2593F'],
    },
    {
        value: 'monograph-ink',
        name: 'Monograph Ink',
        description: 'Deep editorial night slate, warm cream type, coral accent.',
        swatches: ['#141724', '#F7F3EE', '#F06A52'],
    },
];

export default function Create() {
    const formRef = useRef<HTMLFormElement>(null);
    useFormValidation(formRef);

    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    const [businessName, setBusinessName] = useState('');
    const [city, setCity] = useState('');
    const [googleBusinessUrl, setGoogleBusinessUrl] = useState('');
    const [websiteUrl, setWebsiteUrl] = useState('');
    const [socialLinks, setSocialLinks] = useState<string[]>(['']);
    const [ownerNotes, setOwnerNotes] = useState('');
    const [theme, setTheme] = useState<SiteTheme>('atelier-blush');
    const [stagedFiles, setStagedFiles] = useState<StagedFile[]>([]);
    const [dragActive, setDragActive] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    const guessRole = (file: File): FileRole => {
        const lower = file.name.toLowerCase();
        if (lower.includes('logo')) return 'logo';
        if (lower.includes('menu') || lower.includes('price') || lower.includes('rate') || lower.endsWith('.csv')) {
            return 'price_list';
        }
        if (file.type === 'application/pdf' || lower.endsWith('.pdf')) return 'document';
        if (lower.includes('hero') || lower.includes('storefront') || lower.includes('cover')) return 'hero';
        return 'gallery';
    };

    const appendFiles = (files: File[]) => {
        if (files.length === 0) return;
        setStagedFiles((prev) => [...prev, ...files.map((file) => ({ file, role: guessRole(file) }))]);
    };

    const handleFileSelect = (e: ChangeEvent<HTMLInputElement>) => {
        appendFiles(Array.from(e.target.files ?? []));
        e.target.value = '';
    };

    const handleDrop = (e: DragEvent<HTMLLabelElement>) => {
        e.preventDefault();
        setDragActive(false);
        appendFiles(Array.from(e.dataTransfer.files ?? []));
    };

    const updateFileRole = (idx: number, role: FileRole) => {
        setStagedFiles((prev) => prev.map((item, i) => (i === idx ? { ...item, role } : item)));
    };

    const removeFile = (idx: number) => {
        setStagedFiles((prev) => prev.filter((_, i) => i !== idx));
    };

    // Live signal readiness metrics for interactive SVG ring
    const signals = [
        { label: 'Name & City', ready: businessName.trim() !== '' || city.trim() !== '' },
        { label: 'Maps / Website', ready: googleBusinessUrl.trim() !== '' || websiteUrl.trim() !== '' },
        { label: 'Social Links', ready: socialLinks.some((s) => s.trim() !== '') },
        { label: 'Files / Photos', ready: stagedFiles.length > 0 },
        { label: 'Owner Notes', ready: ownerNotes.trim() !== '' },
    ];
    const readyCount = signals.filter((s) => s.ready).length;
    const ringCircumference = 2 * Math.PI * 26;
    const ringProgress = ringCircumference * (1 - readyCount / signals.length);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (formRef.current && !formRef.current.checkValidity()) {
            formRef.current.reportValidity();
            return;
        }

        const fd = new FormData();
        fd.append('business_name', businessName);
        fd.append('city', city);
        fd.append('google_business_url', googleBusinessUrl);
        fd.append('website_url', websiteUrl);
        fd.append('owner_notes', ownerNotes);
        fd.append('theme', theme);

        socialLinks
            .map((s) => s.trim())
            .filter(Boolean)
            .forEach((link, idx) => {
                fd.append(`social_links[${idx}]`, link);
            });

        stagedFiles.forEach((item, idx) => {
            fd.append(`files[${idx}]`, item.file);
            fd.append(`file_roles[${idx}]`, item.role);
        });

        setSubmitting(true);
        router.post('/projects', fd, {
            forceFormData: true,
            onFinish: () => setSubmitting(false),
        });
    };

    return (
        <AppShell activeStep="intake">
            <Head title="New Website Intake" />

            <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
                <div className="border-b border-[var(--indigo-rule)] pb-6">
                    <p className="font-mono-meta text-xs uppercase tracking-widest text-[var(--coral-accent)]">
                        Step 01 / Multi-Source Intake
                    </p>
                    <h1 className="mw-section-title mt-2 font-display font-semibold text-[var(--indigo-ink)]">
                        Share whatever you have for your business
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-[var(--indigo-muted)]">
                        Provide any combination below — even a single PDF menu or a name and city. We inspect your files, read public links, search the web, and verify every fact with you first.
                    </p>
                </div>

                {errors && Object.keys(errors).length > 0 && (
                    <div role="alert" className="mt-6 rounded border border-[var(--crimson-error)]/30 bg-[var(--crimson-tint)] p-4 text-sm text-[var(--crimson-error)]">
                        {Object.values(errors)[0]}
                    </div>
                )}

                <div className="mt-8 grid gap-8 lg:grid-cols-12">
                    <form ref={formRef} onSubmit={handleSubmit} noValidate className="space-y-7 lg:col-span-8">
                        {/* Block 1: Identity & Location */}
                        <section className="cq-wrap rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-5 sm:p-6">
                            <h2 className="font-display text-lg font-semibold">1. Business Identity &amp; City</h2>
                            <p className="mt-1 text-xs text-[var(--indigo-muted)]">
                                Optional if you are uploading a brochure or website link that already states your name.
                            </p>

                            <div className="cq-split mt-5">
                                <div>
                                    <label htmlFor="business_name" className="block text-sm font-medium">
                                        Business Name
                                    </label>
                                    <span id="business-name-hint" className="mt-0.5 mb-1.5 block text-xs text-[var(--indigo-muted)]">
                                        Example: Blue Tokai Coffee Roasters
                                    </span>
                                    <input
                                        id="business_name"
                                        type="text"
                                        value={businessName}
                                        onChange={(e) => setBusinessName(e.target.value)}
                                        maxLength={180}
                                        placeholder="e.g. Bombay RoastHouse"
                                        aria-describedby="business-name-hint"
                                        className="mw-input"
                                    />
                                </div>

                                <div>
                                    <label htmlFor="city" className="block text-sm font-medium">
                                        City / Neighborhood
                                    </label>
                                    <span id="city-hint" className="mt-0.5 mb-1.5 block text-xs text-[var(--indigo-muted)]">
                                        Separates businesses that share the same name
                                    </span>
                                    <input
                                        id="city"
                                        type="text"
                                        value={city}
                                        onChange={(e) => setCity(e.target.value)}
                                        maxLength={120}
                                        placeholder="e.g. Bandra West, Mumbai"
                                        aria-describedby="city-hint"
                                        className="mw-input"
                                    />
                                </div>
                            </div>
                        </section>

                        {/* Block 2: Links */}
                        <section className="cq-wrap rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-5 sm:p-6">
                            <h2 className="font-display text-lg font-semibold">2. Links &amp; Listings</h2>
                            <p className="mt-1 text-xs text-[var(--indigo-muted)]">
                                If a social platform blocks automated reading, we handle it transparently on the verification desk.
                            </p>

                            <div className="cq-split mt-5">
                                <div>
                                    <label htmlFor="google_business_url" className="block text-sm font-medium">
                                        Google Business / Maps URL
                                    </label>
                                    <span id="gmb-hint" className="mt-0.5 mb-1.5 block text-xs text-[var(--indigo-muted)]">
                                        Format: https://maps.app.goo.gl/... or Maps link
                                    </span>
                                    <input
                                        id="google_business_url"
                                        type="url"
                                        value={googleBusinessUrl}
                                        onChange={(e) => setGoogleBusinessUrl(e.target.value)}
                                        placeholder="https://maps.google.com/..."
                                        aria-describedby="gmb-hint"
                                        data-error="gmb-error"
                                        className="mw-input"
                                    />
                                    <div id="gmb-error" className="mw-error-msg">
                                        Enter a valid URL starting with https:// or http://.
                                    </div>
                                </div>

                                <div>
                                    <label htmlFor="website_url" className="block text-sm font-medium">
                                        Existing Website or Linktree (Optional)
                                    </label>
                                    <span id="web-hint" className="mt-0.5 mb-1.5 block text-xs text-[var(--indigo-muted)]">
                                        Format: https://yourbusiness.com
                                    </span>
                                    <input
                                        id="website_url"
                                        type="url"
                                        value={websiteUrl}
                                        onChange={(e) => setWebsiteUrl(e.target.value)}
                                        placeholder="https://..."
                                        aria-describedby="web-hint"
                                        data-error="web-error"
                                        className="mw-input"
                                    />
                                    <div id="web-error" className="mw-error-msg">
                                        Enter a valid URL starting with https:// or http://.
                                    </div>
                                </div>
                            </div>

                            <div className="mt-5">
                                <div className="flex items-center justify-between gap-2">
                                    <label className="block text-sm font-medium">Social Media Profiles</label>
                                    <button
                                        type="button"
                                        onClick={() => setSocialLinks((prev) => [...prev, ''])}
                                        className="inline-flex min-h-[34px] items-center gap-1 text-xs font-semibold text-[var(--coral-accent)] hover:text-[var(--coral-hover)]"
                                    >
                                        <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                        Add link
                                    </button>
                                </div>
                                <span className="mt-0.5 mb-2 block text-xs text-[var(--indigo-muted)]">
                                    Instagram, Facebook, LinkedIn, X, YouTube, or WhatsApp URL
                                </span>
                                <div className="space-y-2.5">
                                    <AnimatePresence initial={false}>
                                        {socialLinks.map((link, idx) => (
                                            <motion.div
                                                key={idx}
                                                initial={{ opacity: 0, y: -6 }}
                                                animate={{ opacity: 1, y: 0 }}
                                                exit={{ opacity: 0, height: 0 }}
                                                className="flex items-start gap-2"
                                            >
                                                <div className="flex-1">
                                                    <input
                                                        type="url"
                                                        value={link}
                                                        onChange={(e) =>
                                                            setSocialLinks((prev) =>
                                                                prev.map((item, i) => (i === idx ? e.target.value : item))
                                                            )
                                                        }
                                                        placeholder="https://www.instagram.com/yourhandle"
                                                        aria-label={`Social profile URL ${idx + 1}`}
                                                        data-error={`social-error-${idx}`}
                                                        className="mw-input"
                                                    />
                                                    <div id={`social-error-${idx}`} className="mw-error-msg">
                                                        Enter a valid social URL starting with https://.
                                                    </div>
                                                </div>
                                                {socialLinks.length > 1 && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setSocialLinks((prev) => prev.filter((_, i) => i !== idx))
                                                        }
                                                        aria-label={`Remove social link ${idx + 1}`}
                                                        className="flex min-h-[42px] min-w-[42px] items-center justify-center rounded border border-[var(--indigo-rule)] text-[var(--indigo-muted)] hover:text-[var(--crimson-error)]"
                                                    >
                                                        <Trash2 className="h-4 w-4" aria-hidden="true" />
                                                    </button>
                                                )}
                                            </motion.div>
                                        ))}
                                    </AnimatePresence>
                                </div>
                            </div>
                        </section>

                        {/* Block 3: Interactive Drag-and-Drop File Uploader */}
                        <section className="rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-5 sm:p-6">
                            <h2 className="font-display text-lg font-semibold">3. Files: PDFs, Price Lists &amp; Photos</h2>
                            <p className="mt-1 text-xs text-[var(--indigo-muted)]">
                                Accepted formats: PDF, CSV, TXT, JPG, PNG, WebP (up to 15 MB each). Gemini reads menus, brochures, and shop signage directly.
                            </p>

                            <label
                                htmlFor="file-upload"
                                onDragOver={(e) => {
                                    e.preventDefault();
                                    setDragActive(true);
                                }}
                                onDragLeave={() => setDragActive(false)}
                                onDrop={handleDrop}
                                className={`mt-4 flex cursor-pointer flex-col items-center justify-center rounded-md border border-dashed px-6 py-9 text-center transition-all ${
                                    dragActive
                                        ? 'scale-[1.01] border-[var(--coral-accent)] bg-[var(--coral-tint)]/55'
                                        : 'border-[var(--indigo-rule-strong)] bg-[var(--blush-canvas)] hover:border-[var(--coral-accent)]'
                                }`}
                            >
                                <motion.div
                                    animate={dragActive ? { y: -4 } : { y: 0 }}
                                    transition={{ type: 'spring', stiffness: 320, damping: 20 }}
                                >
                                    <Upload className="h-6 w-6 text-[var(--coral-accent)]" aria-hidden="true" />
                                </motion.div>
                                <span className="mt-2.5 text-sm font-semibold text-[var(--indigo-ink)]">
                                    Drop files here or browse from device
                                </span>
                                <span className="mt-1 text-xs text-[var(--indigo-muted)]">
                                    Select multiple PDFs, price-list images, logo, or shop photos at once
                                </span>
                                <input
                                    id="file-upload"
                                    type="file"
                                    multiple
                                    accept=".pdf,.csv,.txt,.jpg,.jpeg,.png,.webp"
                                    onChange={handleFileSelect}
                                    className="sr-only"
                                />
                            </label>

                            {stagedFiles.length > 0 && (
                                <div className="mt-4 divide-y divide-[var(--indigo-rule)] rounded border border-[var(--indigo-rule)]">
                                    <AnimatePresence initial={false}>
                                        {stagedFiles.map((item, idx) => (
                                            <motion.div
                                                key={`${item.file.name}-${idx}`}
                                                initial={{ opacity: 0, y: 8 }}
                                                animate={{ opacity: 1, y: 0 }}
                                                exit={{ opacity: 0, height: 0 }}
                                                className="flex flex-col gap-3 px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <div className="min-w-0 flex-1">
                                                    <div className="truncate font-medium">{item.file.name}</div>
                                                    <div className="font-mono-meta text-xs text-[var(--indigo-muted)]">
                                                        {(item.file.size / 1024).toFixed(1)} KB
                                                    </div>
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <select
                                                        aria-label={`Role for ${item.file.name}`}
                                                        value={item.role}
                                                        onChange={(e) => updateFileRole(idx, e.target.value as FileRole)}
                                                        className="min-h-[38px] flex-1 rounded border border-[var(--indigo-rule-strong)] bg-[var(--blush-paper)] px-2.5 py-1.5 text-xs font-medium sm:flex-none"
                                                    >
                                                        <option value="price_list">Price List / Menu</option>
                                                        <option value="document">Brochure / PDF</option>
                                                        <option value="hero">Hero Banner Photo</option>
                                                        <option value="gallery">Gallery Photo</option>
                                                        <option value="logo">Business Logo</option>
                                                    </select>
                                                    <button
                                                        type="button"
                                                        onClick={() => removeFile(idx)}
                                                        aria-label={`Remove ${item.file.name}`}
                                                        className="flex min-h-[38px] min-w-[38px] items-center justify-center rounded border border-[var(--indigo-rule)] text-[var(--indigo-muted)] hover:text-[var(--crimson-error)]"
                                                    >
                                                        <Trash2 className="h-4 w-4" aria-hidden="true" />
                                                    </button>
                                                </div>
                                            </motion.div>
                                        ))}
                                    </AnimatePresence>
                                </div>
                            )}
                        </section>

                        {/* Block 4: Owner Notes & Theme */}
                        <section className="rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-5 sm:p-6">
                            <h2 className="font-display text-lg font-semibold">4. Additional Context &amp; Visual Theme</h2>

                            <div className="mt-4">
                                <label htmlFor="owner_notes" className="block text-sm font-medium">
                                    Owner Notes (Optional)
                                </label>
                                <span id="notes-hint" className="mt-0.5 mb-1.5 block text-xs text-[var(--indigo-muted)]">
                                    Any verified details not in your files (e.g., phone number, timings, or services)
                                </span>
                                <textarea
                                    id="owner_notes"
                                    rows={3}
                                    value={ownerNotes}
                                    onChange={(e) => setOwnerNotes(e.target.value)}
                                    placeholder="e.g. Open Tue–Sun 9 AM – 8 PM. Call +91 98200 11223 for appointments."
                                    aria-describedby="notes-hint"
                                    className="mw-input"
                                />
                            </div>

                            <div className="mt-6">
                                <span className="block text-sm font-medium">Starting Website Theme</span>
                                <div className="mt-3 grid gap-3 sm:grid-cols-3">
                                    {THEMES.map((t) => {
                                        const active = theme === t.value;
                                        return (
                                            <motion.button
                                                key={t.value}
                                                type="button"
                                                whileTap={{ scale: 0.99 }}
                                                onClick={() => setTheme(t.value)}
                                                className={`rounded-md border p-4 text-left transition-colors ${
                                                    active
                                                        ? 'border-[var(--coral-accent)] bg-[var(--coral-tint)]/45'
                                                        : 'border-[var(--indigo-rule)] bg-[var(--blush-canvas)] hover:border-[var(--indigo-ink)]'
                                                }`}
                                            >
                                                <div className="flex items-center gap-1.5">
                                                    {t.swatches.map((hex) => (
                                                        <span
                                                            key={hex}
                                                            style={{ backgroundColor: hex }}
                                                            className="h-3.5 w-3.5 rounded-full border border-black/15"
                                                        />
                                                    ))}
                                                </div>
                                                <div className="mt-2.5 text-sm font-semibold">{t.name}</div>
                                                <div className="mt-1 text-xs text-[var(--indigo-muted)]">{t.description}</div>
                                            </motion.button>
                                        );
                                    })}
                                </div>
                            </div>
                        </section>

                        <div className="flex flex-col gap-4 border-t border-[var(--indigo-rule)] pt-6 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-xs text-[var(--indigo-muted)]">
                                Next: Inspect sources, check for duplicate names or conflicting numbers, and review your Fact Ledger.
                            </p>
                            <button
                                type="submit"
                                disabled={submitting}
                                className="inline-flex min-h-[46px] items-center justify-center gap-2 rounded bg-[var(--coral-accent)] px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-[var(--coral-hover)] disabled:opacity-60"
                            >
                                {submitting ? 'Analyzing Sources...' : 'Analyze Sources & Verify Facts'}
                                <ArrowRight className="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                    </form>

                    {/* Sticky Live Input Readiness Ring & Pipeline Monitor */}
                    <aside className="lg:col-span-4">
                        <div className="sticky top-20 space-y-5">
                            <div className="rounded-lg bg-[var(--indigo-ink)] p-6 text-[#FAF3F0]">
                                <div className="flex items-center justify-between gap-4 border-b border-white/15 pb-5">
                                    <div>
                                        <div className="font-mono-meta text-[11px] uppercase tracking-widest text-[#F08878]">
                                            Source Telemetry
                                        </div>
                                        <h2 className="mt-1 font-display text-xl font-medium text-white">
                                            {readyCount} of {signals.length} signal types
                                        </h2>
                                        <p className="mt-1 text-xs text-[#B8BFD8]">
                                            Any single signal works; more sources improve accuracy.
                                        </p>
                                    </div>

                                    {/* Animated Circular SVG Gauge */}
                                    <svg width="68" height="68" viewBox="0 0 68 68" className="shrink-0" aria-hidden="true">
                                        <circle
                                            cx="34"
                                            cy="34"
                                            r="26"
                                            fill="none"
                                            stroke="rgba(255,255,255,0.14)"
                                            strokeWidth="5"
                                        />
                                        <motion.circle
                                            cx="34"
                                            cy="34"
                                            r="26"
                                            fill="none"
                                            stroke="#E45A45"
                                            strokeWidth="5"
                                            strokeLinecap="round"
                                            strokeDasharray={ringCircumference}
                                            animate={{ strokeDashoffset: ringProgress }}
                                            transition={{ type: 'spring', stiffness: 180, damping: 22 }}
                                            transform="rotate(-90 34 34)"
                                        />
                                        <text
                                            x="34"
                                            y="38"
                                            textAnchor="middle"
                                            fill="#FFFFFF"
                                            fontSize="12"
                                            fontFamily="monospace"
                                            fontWeight="600"
                                        >
                                            {Math.round((readyCount / signals.length) * 100)}%
                                        </text>
                                    </svg>
                                </div>

                                <ul className="mt-4 space-y-2.5 text-xs">
                                    {signals.map((sig) => (
                                        <li key={sig.label} className="flex items-center justify-between">
                                            <span className={sig.ready ? 'text-white font-medium' : 'text-[#9FA8C7]'}>
                                                {sig.label}
                                            </span>
                                            <span
                                                className={`inline-flex h-5 w-5 items-center justify-center rounded-full border ${
                                                    sig.ready
                                                        ? 'border-emerald-400/50 bg-emerald-400/15 text-emerald-300'
                                                        : 'border-white/15 text-transparent'
                                                }`}
                                            >
                                                <Check className="h-3 w-3" aria-hidden="true" />
                                            </span>
                                        </li>
                                    ))}
                                </ul>

                                <AnimatePresence>
                                    {submitting && (
                                        <motion.div
                                            initial={{ opacity: 0, y: 8 }}
                                            animate={{ opacity: 1, y: 0 }}
                                            exit={{ opacity: 0 }}
                                            className="mt-5 rounded border border-[#E45A45]/50 bg-[#141931] p-4"
                                        >
                                            <div className="font-mono-meta text-[11px] uppercase tracking-wider text-[#F08878]">
                                                Pipeline Running
                                            </div>
                                            <p className="mt-1 text-xs text-[#D8DCEB]">
                                                Reading uploaded files, scraping links, searching the web for disambiguation, and checking for conflicts...
                                            </p>
                                            <div className="mt-3 h-1.5 w-full overflow-hidden rounded bg-white/10">
                                                <motion.div
                                                    className="h-full w-1/2 rounded bg-[var(--coral-accent)]"
                                                    animate={{ x: ['-100%', '220%'] }}
                                                    transition={{ duration: 1.25, repeat: Infinity, ease: 'easeInOut' }}
                                                />
                                            </div>
                                        </motion.div>
                                    )}
                                </AnimatePresence>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </AppShell>
    );
}
