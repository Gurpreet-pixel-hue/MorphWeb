import { ChangeEvent, FormEvent, useRef, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { ArrowRight, Plus, Trash2, Upload } from 'lucide-react';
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
        description: 'Deep editorial night slate, warm cream type, warm coral accent.',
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

    const handleFileSelect = (e: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(e.target.files ?? []);
        if (files.length === 0) return;
        setStagedFiles((prev) => [
            ...prev,
            ...files.map((file) => ({ file, role: guessRole(file) })),
        ]);
        e.target.value = '';
    };

    const updateFileRole = (idx: number, role: FileRole) => {
        setStagedFiles((prev) => prev.map((item, i) => (i === idx ? { ...item, role } : item)));
    };

    const removeFile = (idx: number) => {
        setStagedFiles((prev) => prev.filter((_, i) => i !== idx));
    };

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

            <div className="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
                <div className="border-b border-[var(--indigo-rule)] pb-6">
                    <p className="font-mono-meta text-xs uppercase tracking-widest text-[var(--coral-accent)]">
                        Step 01 / Multi-Source Intake
                    </p>
                    <h1 className="mt-2 font-display text-3xl font-semibold text-[var(--indigo-ink)]">
                        Share whatever you have for your business
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-[var(--indigo-muted)]">
                        Provide any combination below — even just a PDF menu or a name and city. We will inspect your files, read public links, search the web, and confirm every fact with you before building.
                    </p>
                </div>

                {errors && Object.keys(errors).length > 0 && (
                    <div role="alert" className="mt-6 rounded border border-[var(--crimson-error)]/30 bg-[var(--crimson-tint)] p-4 text-sm text-[var(--crimson-error)]">
                        {Object.values(errors)[0]}
                    </div>
                )}

                <form ref={formRef} onSubmit={handleSubmit} noValidate className="mt-8 space-y-8">
                    {/* Block 1: Identity & Location */}
                    <section className="rounded-md border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-6">
                        <h2 className="font-display text-lg font-semibold">1. Business Identity &amp; City</h2>
                        <p className="mt-1 text-xs text-[var(--indigo-muted)]">
                            Optional if you are uploading a brochure or website link that already states your name.
                        </p>

                        <div className="mt-5 grid gap-5 sm:grid-cols-2">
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
                                    Helps separate businesses that share the same name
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

                    {/* Block 2: Links (Google Business, Existing Site, Social Profiles) */}
                    <section className="rounded-md border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-6">
                        <h2 className="font-display text-lg font-semibold">2. Links &amp; Listings</h2>
                        <p className="mt-1 text-xs text-[var(--indigo-muted)]">
                            If a social platform blocks automated reading, we will handle it transparently on the verification step.
                        </p>

                        <div className="mt-5 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label htmlFor="google_business_url" className="block text-sm font-medium">
                                    Google Business / Maps URL
                                </label>
                                <span id="gmb-hint" className="mt-0.5 mb-1.5 block text-xs text-[var(--indigo-muted)]">
                                    Format: https://maps.app.goo.gl/... or Google Maps link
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
                            <div className="flex items-center justify-between">
                                <label className="block text-sm font-medium">Social Media Profiles</label>
                                <button
                                    type="button"
                                    onClick={() => setSocialLinks((prev) => [...prev, ''])}
                                    className="inline-flex items-center gap-1 text-xs font-semibold text-[var(--coral-accent)] hover:text-[var(--coral-hover)]"
                                >
                                    <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                    Add another link
                                </button>
                            </div>
                            <span className="mt-0.5 mb-2 block text-xs text-[var(--indigo-muted)]">
                                Instagram, Facebook, LinkedIn, X, YouTube, or WhatsApp link
                            </span>
                            <div className="space-y-2.5">
                                {socialLinks.map((link, idx) => (
                                    <div key={idx} className="flex items-start gap-2">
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
                                                className="mt-2 rounded border border-[var(--indigo-rule)] p-2 text-[var(--indigo-muted)] hover:text-[var(--crimson-error)]"
                                            >
                                                <Trash2 className="h-4 w-4" aria-hidden="true" />
                                            </button>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    {/* Block 3: Files (PDF, Price List, Photos) */}
                    <section className="rounded-md border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-6">
                        <h2 className="font-display text-lg font-semibold">3. Files: PDFs, Price Lists &amp; Photos</h2>
                        <p className="mt-1 text-xs text-[var(--indigo-muted)]">
                            Accepted formats: PDF, CSV, TXT, JPG, PNG, WebP (up to 15 MB each). Gemini reads menus, brochures, and signage directly.
                        </p>

                        <label
                            htmlFor="file-upload"
                            className="mt-4 flex cursor-pointer flex-col items-center justify-center rounded border border-dashed border-[var(--indigo-rule-strong)] bg-[var(--blush-canvas)] px-6 py-8 text-center transition-colors hover:border-[var(--coral-accent)]"
                        >
                            <Upload className="h-6 w-6 text-[var(--coral-accent)]" aria-hidden="true" />
                            <span className="mt-2 text-sm font-semibold text-[var(--indigo-ink)]">
                                Choose files from your computer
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
                                {stagedFiles.map((item, idx) => (
                                    <div key={idx} className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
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
                                                className="rounded border border-[var(--indigo-rule-strong)] bg-[var(--blush-paper)] px-2.5 py-1.5 text-xs font-medium"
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
                                                className="rounded border border-[var(--indigo-rule)] p-1.5 text-[var(--indigo-muted)] hover:text-[var(--crimson-error)]"
                                            >
                                                <Trash2 className="h-4 w-4" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>

                    {/* Block 4: Owner Notes & Theme */}
                    <section className="rounded-md border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-6">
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
                                        <button
                                            key={t.value}
                                            type="button"
                                            onClick={() => setTheme(t.value)}
                                            className={`rounded border p-4 text-left transition-colors ${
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
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    </section>

                    <div className="flex flex-wrap items-center justify-between gap-4 border-t border-[var(--indigo-rule)] pt-6">
                        <p className="text-xs text-[var(--indigo-muted)]">
                            Next: Read files &amp; links, check for duplicate names or conflicting facts, and review the Verified Fact Ledger.
                        </p>
                        <button
                            type="submit"
                            disabled={submitting}
                            className="inline-flex items-center gap-2 rounded bg-[var(--coral-accent)] px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-[var(--coral-hover)] disabled:opacity-60"
                        >
                            {submitting ? 'Analyzing Sources...' : 'Analyze Sources & Verify Facts'}
                            <ArrowRight className="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>
                </form>
            </div>
        </AppShell>
    );
}
