import { ChangeEvent, FormEvent, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import {
    AlertTriangle,
    ArrowRight,
    CheckCircle2,
    ExternalLink,
    FileText,
    Globe,
    HelpCircle,
    Lock,
    Plus,
    Trash2,
} from 'lucide-react';
import AppShell from '@/components/AppShell';
import {
    BusinessFact,
    BusinessSource,
    DisambiguationCandidate,
    FactConflict,
    ProjectFull,
    VerificationQuestion,
} from '@/types/morphweb';

interface VerifyProps {
    project: ProjectFull;
    factLabels: Record<string, string>;
}

export default function Verify({ project, factLabels }: VerifyProps) {
    const sources = project.sources ?? [];
    const candidates = project.candidates ?? [];
    const facts = project.facts ?? [];
    const conflicts = project.conflicts ?? [];
    const questions = project.questions ?? [];

    const hasMultipleUnselected = candidates.length > 1 && !candidates.some((c) => c.is_selected);
    const unresolvedConflicts = conflicts.filter((c) => c.status === 'unresolved');
    const blockedSources = sources.filter((s) => s.scrape_status === 'blocked_by_platform');
    const pendingQuestions = questions.filter((q) => q.status === 'pending');

    const [busyId, setBusyId] = useState<string | null>(null);
    const [bioDrafts, setBioDrafts] = useState<Record<number, string>>({});
    const [conflictCustom, setConflictCustom] = useState<Record<number, string>>({});
    const [questionDrafts, setQuestionDrafts] = useState<Record<number, string>>({});

    const [factKey, setFactKey] = useState('phone');
    const [factValue, setFactValue] = useState('');

    const totalBlockers =
        (hasMultipleUnselected ? 1 : 0) +
        unresolvedConflicts.length +
        blockedSources.length +
        pendingQuestions.length;

    const selectCandidate = (mode: 'select' | 'none', candidateId?: number) => {
        setBusyId(`cand-${candidateId ?? 'none'}`);
        router.post(
            `/projects/${project.id}/disambiguate`,
            { mode, candidate_id: candidateId ?? null },
            { onFinish: () => setBusyId(null) }
        );
    };

    const submitBlockedFallback = (
        source: BusinessSource,
        mode: 'paste_bio' | 'upload_screenshot' | 'keep_link_only',
        file?: File
    ) => {
        setBusyId(`src-${source.id}`);
        const fd = new FormData();
        fd.append('mode', mode);
        if (mode === 'paste_bio') {
            fd.append('bio_text', bioDrafts[source.id] ?? '');
        }
        if (mode === 'upload_screenshot' && file) {
            fd.append('screenshot', file);
        }
        router.post(`/projects/${project.id}/sources/${source.id}/fallback`, fd, {
            forceFormData: true,
            onFinish: () => setBusyId(null),
        });
    };

    const resolveConflict = (
        conflict: FactConflict,
        mode: 'pick' | 'keep_both' | 'custom',
        chosenValue: string,
        secondaryValue?: string
    ) => {
        if (!chosenValue.trim()) return;
        setBusyId(`conf-${conflict.id}`);
        router.post(
            `/projects/${project.id}/conflicts/${conflict.id}/resolve`,
            {
                resolution_mode: mode,
                chosen_value: chosenValue,
                secondary_value: secondaryValue ?? null,
            },
            { onFinish: () => setBusyId(null) }
        );
    };

    const submitQuestion = (q: VerificationQuestion, action: 'answer' | 'omit') => {
        const answerText = questionDrafts[q.id] ?? '';
        if (action === 'answer' && !answerText.trim()) return;
        setBusyId(`q-${q.id}`);
        router.post(
            `/projects/${project.id}/questions/${q.id}/answer`,
            { action, answer_text: answerText },
            { onFinish: () => setBusyId(null) }
        );
    };

    const handleUpsertFact = (e: FormEvent) => {
        e.preventDefault();
        if (!factValue.trim()) return;
        setBusyId('upsert-fact');
        router.post(
            `/projects/${project.id}/facts`,
            { fact_key: factKey, display_value: factValue },
            {
                onSuccess: () => setFactValue(''),
                onFinish: () => setBusyId(null),
            }
        );
    };

    const generateSite = (omitPending = false) => {
        setBusyId('generate');
        router.post(
            `/projects/${project.id}/generate`,
            { omit_pending: omitPending },
            { onFinish: () => setBusyId(null) }
        );
    };

    const canGenerateStrictly = totalBlockers === 0;
    const canGenerateWithOmit = !hasMultipleUnselected && unresolvedConflicts.length === 0;

    return (
        <AppShell
            activeStep="verify"
            projectId={project.id}
            projectName={project.business_name || 'Verify Business Facts'}
            publicUrl={project.status === 'published' && project.slug ? `/sites/${project.slug}` : null}
        >
            <Head title={`Verify Facts — ${project.business_name || 'Business'}`} />

            <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
                {/* Header & Responsive Action Bar */}
                <div className="flex flex-col gap-5 border-b border-[var(--indigo-rule)] pb-6 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p className="font-mono-meta text-xs uppercase tracking-widest text-[var(--coral-accent)]">
                            Step 02 / Fact Verification Desk
                        </p>
                        <h1 className="mw-section-title mt-2 font-display font-semibold">
                            Confirm what is true before we write your site
                        </h1>
                        <p className="mt-1.5 text-sm text-[var(--indigo-muted)]">
                            Every section generated in Step 03 pulls strictly from this Verified Fact Ledger.
                        </p>
                    </div>

                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        {(project.sections?.length ?? 0) > 0 && (
                            <Link
                                href={`/projects/${project.id}/studio`}
                                className="inline-flex min-h-[42px] items-center justify-center rounded border border-[var(--indigo-rule-strong)] bg-[var(--blush-paper)] px-4 py-2 text-xs font-semibold text-[var(--indigo-ink)] hover:border-[var(--indigo-ink)]"
                            >
                                Back to Studio
                            </Link>
                        )}
                        <button
                            type="button"
                            disabled={!canGenerateWithOmit || busyId === 'generate'}
                            onClick={() => generateSite(!canGenerateStrictly)}
                            className="inline-flex min-h-[44px] items-center justify-center gap-2 rounded bg-[var(--coral-accent)] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[var(--coral-hover)] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {busyId === 'generate'
                                ? 'Building Website...'
                                : canGenerateStrictly
                                ? 'Generate Website'
                                : 'Generate Website (Omit Unanswered)'}
                            <ArrowRight className="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>

                {/* Animated Verification Readiness Strip */}
                <div className="mt-6 rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-4">
                    <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span className="font-semibold text-[var(--indigo-ink)]">
                            {totalBlockers === 0
                                ? 'All verification checks cleared'
                                : `${totalBlockers} open item${totalBlockers === 1 ? '' : 's'} remaining`}
                        </span>
                        <span className="font-mono-meta text-[11px] text-[var(--indigo-muted)]">
                            {facts.filter((f) => f.verification_status === 'verified').length} verified facts · {sources.length} sources
                        </span>
                    </div>
                    <div className="mt-2.5 h-1.5 w-full overflow-hidden rounded bg-[var(--blush-surface)]">
                        <motion.div
                            className="h-full rounded bg-[var(--sage-verified)]"
                            initial={false}
                            animate={{
                                width: totalBlockers === 0 ? '100%' : `${Math.max(18, 100 - totalBlockers * 16)}%`,
                            }}
                            transition={{ type: 'spring', stiffness: 200, damping: 24 }}
                        />
                    </div>
                </div>

                {/* Edge Case 1: Same-Name Disambiguation */}
                <AnimatePresence>
                    {candidates.length > 0 && (
                        <motion.section
                            initial={{ opacity: 0, y: 12 }}
                            animate={{ opacity: 1, y: 0 }}
                            className="mt-8 rounded-lg border border-[var(--indigo-rule-strong)] bg-[var(--blush-paper)] p-5 sm:p-6"
                        >
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <span className="font-mono-meta text-xs uppercase tracking-wider text-[var(--ochre-warn)]">
                                        Edge Case 01 / Business Disambiguation
                                    </span>
                                    <h2 className="mt-1 font-display text-xl font-semibold">
                                        {hasMultipleUnselected
                                            ? `We found ${candidates.length} matching businesses — which one is yours?`
                                            : 'Confirmed Business Match'}
                                    </h2>
                                </div>
                                <button
                                    type="button"
                                    disabled={busyId !== null}
                                    onClick={() => selectCandidate('none')}
                                    className="min-h-[38px] self-start rounded border border-[var(--indigo-rule-strong)] px-3 py-1.5 text-xs font-medium text-[var(--indigo-muted)] hover:border-[var(--indigo-ink)] hover:text-[var(--indigo-ink)] sm:self-auto"
                                >
                                    None of these — use only my files
                                </button>
                            </div>

                            <div className="mt-4 grid gap-3 md:grid-cols-2">
                                {candidates.map((cand: DisambiguationCandidate) => (
                                    <motion.div
                                        key={cand.id}
                                        layout
                                        className={`rounded border p-4 transition-colors ${
                                            cand.is_selected
                                                ? 'border-[var(--sage-verified)] bg-[var(--sage-tint)]/55'
                                                : 'border-[var(--indigo-rule)] bg-[var(--blush-canvas)]'
                                        }`}
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <div className="font-semibold text-[var(--indigo-ink)]">{cand.name}</div>
                                                {cand.category && (
                                                    <div className="font-mono-meta text-[11px] text-[var(--indigo-muted)]">
                                                        {cand.category}
                                                    </div>
                                                )}
                                            </div>
                                            <span className="font-mono-meta text-[11px] text-[var(--indigo-muted)] shrink-0">
                                                {Math.round(cand.confidence * 100)}% match
                                            </span>
                                        </div>
                                        {cand.address && (
                                            <p className="mt-2 text-xs text-[var(--indigo-ink)]">{cand.address}</p>
                                        )}
                                        {cand.phone_snippet && (
                                            <p className="mt-1 font-mono-meta text-xs text-[var(--indigo-muted)]">
                                                {cand.phone_snippet}
                                            </p>
                                        )}
                                        {cand.summary && (
                                            <p className="mt-2 text-xs text-[var(--indigo-muted)]">{cand.summary}</p>
                                        )}
                                        <div className="mt-3 flex items-center justify-between gap-2">
                                            {cand.source_url ? (
                                                <a
                                                    href={cand.source_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex items-center gap-1 text-xs text-[var(--indigo-muted)] underline hover:text-[var(--indigo-ink)]"
                                                >
                                                    Source
                                                    <ExternalLink className="h-3 w-3" aria-hidden="true" />
                                                </a>
                                            ) : (
                                                <span />
                                            )}
                                            <button
                                                type="button"
                                                disabled={busyId !== null}
                                                onClick={() => selectCandidate('select', cand.id)}
                                                className={`min-h-[38px] rounded px-3.5 py-1.5 text-xs font-semibold ${
                                                    cand.is_selected
                                                        ? 'bg-[var(--sage-verified)] text-white'
                                                        : 'bg-[var(--indigo-ink)] text-white hover:bg-[#2A3359]'
                                                }`}
                                            >
                                                {cand.is_selected ? 'Confirmed' : 'This is my business'}
                                            </button>
                                        </div>
                                    </motion.div>
                                ))}
                            </div>
                        </motion.section>
                    )}
                </AnimatePresence>

                {/* Edge Case 3: Blocked Social Sites */}
                <AnimatePresence>
                    {blockedSources.length > 0 && (
                        <motion.section
                            initial={{ opacity: 0, y: 12 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={{ opacity: 0, height: 0 }}
                            className="mt-8 rounded-lg border border-[var(--ochre-warn)]/40 bg-[var(--ochre-tint)]/55 p-5 sm:p-6"
                        >
                            <div className="flex items-start gap-3">
                                <Lock className="mt-1 h-5 w-5 shrink-0 text-[var(--ochre-warn)]" aria-hidden="true" />
                                <div className="min-w-0 flex-1">
                                    <span className="font-mono-meta text-xs uppercase tracking-wider text-[var(--ochre-warn)]">
                                        Edge Case 03 / Blocked Social Scraping
                                    </span>
                                    <h2 className="mt-1 font-display text-xl font-semibold">
                                        Some social links blocked automated reading
                                    </h2>
                                    <p className="mt-1 text-xs text-[var(--indigo-muted)]">
                                        We never guess private profile details. Paste the bio/about text, upload a screenshot, or keep the verified link only.
                                    </p>

                                    <div className="mt-4 space-y-4">
                                        {blockedSources.map((src) => (
                                            <div
                                                key={src.id}
                                                className="rounded border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-4"
                                            >
                                                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                                    <div className="min-w-0">
                                                        <div className="text-sm font-semibold">{src.label}</div>
                                                        {src.url && (
                                                            <div className="font-mono-meta text-xs text-[var(--indigo-muted)] break-all">
                                                                {src.url}
                                                            </div>
                                                        )}
                                                    </div>
                                                    <button
                                                        type="button"
                                                        disabled={busyId !== null}
                                                        onClick={() => submitBlockedFallback(src, 'keep_link_only')}
                                                        className="min-h-[38px] self-start rounded border border-[var(--indigo-rule-strong)] px-3 py-1.5 text-xs font-medium hover:border-[var(--indigo-ink)] sm:self-auto shrink-0"
                                                    >
                                                        Keep as Link Only
                                                    </button>
                                                </div>
                                                {src.scrape_note && (
                                                    <p className="mt-2 text-xs text-[var(--ochre-warn)]">{src.scrape_note}</p>
                                                )}

                                                <div className="mt-3 grid gap-3 md:grid-cols-12">
                                                    <div className="md:col-span-8">
                                                        <textarea
                                                            rows={2}
                                                            value={bioDrafts[src.id] ?? ''}
                                                            onChange={(e) =>
                                                                setBioDrafts((prev) => ({
                                                                    ...prev,
                                                                    [src.id]: e.target.value,
                                                                }))
                                                            }
                                                            placeholder="Paste bio, phone number, address, or hours from this profile..."
                                                            aria-label={`Paste bio for ${src.label}`}
                                                            className="mw-input text-xs"
                                                        />
                                                    </div>
                                                    <div className="flex flex-col gap-2 md:col-span-4">
                                                        <button
                                                            type="button"
                                                            disabled={busyId !== null || !(bioDrafts[src.id] ?? '').trim()}
                                                            onClick={() => submitBlockedFallback(src, 'paste_bio')}
                                                            className="min-h-[38px] rounded bg-[var(--indigo-ink)] px-3 py-2 text-xs font-semibold text-white disabled:opacity-50"
                                                        >
                                                            Extract Pasted Text
                                                        </button>
                                                        <label className="flex min-h-[38px] cursor-pointer items-center justify-center rounded border border-[var(--indigo-rule-strong)] px-3 py-1.5 text-center text-xs font-medium hover:border-[var(--indigo-ink)]">
                                                            Upload Screenshot
                                                            <input
                                                                type="file"
                                                                accept="image/*"
                                                                className="sr-only"
                                                                onChange={(e: ChangeEvent<HTMLInputElement>) => {
                                                                    const file = e.target.files?.[0];
                                                                    if (file) {
                                                                        submitBlockedFallback(src, 'upload_screenshot', file);
                                                                    }
                                                                }}
                                                            />
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </motion.section>
                    )}
                </AnimatePresence>

                {/* Edge Case 2: Sources That Disagree */}
                <AnimatePresence>
                    {unresolvedConflicts.length > 0 && (
                        <motion.section
                            initial={{ opacity: 0, y: 12 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={{ opacity: 0, height: 0 }}
                            className="mt-8 rounded-lg border border-[var(--crimson-error)]/35 bg-[var(--crimson-tint)]/60 p-5 sm:p-6"
                        >
                            <div className="flex items-start gap-3">
                                <AlertTriangle className="mt-1 h-5 w-5 shrink-0 text-[var(--crimson-error)]" aria-hidden="true" />
                                <div className="min-w-0 flex-1">
                                    <span className="font-mono-meta text-xs uppercase tracking-wider text-[var(--crimson-error)]">
                                        Edge Case 02 / Sources Disagree
                                    </span>
                                    <h2 className="mt-1 font-display text-xl font-semibold">
                                        Conflicting facts need your confirmation
                                    </h2>
                                    <p className="mt-1 text-xs text-[var(--indigo-muted)]">
                                        Different sources reported different values. Pick the accurate one, keep both, or enter a custom value.
                                    </p>

                                    <div className="mt-4 space-y-4">
                                        {unresolvedConflicts.map((conflict) => (
                                            <motion.div
                                                key={conflict.id}
                                                layout
                                                className="rounded border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-4 sm:p-5"
                                            >
                                                <div className="text-sm font-semibold">
                                                    Conflict on: <span className="text-[var(--coral-accent)]">{conflict.label}</span>
                                                </div>
                                                <div className="mt-3 grid gap-3 sm:grid-cols-2">
                                                    {conflict.candidates_json.map((cand, idx) => (
                                                        <div
                                                            key={idx}
                                                            className="flex flex-col justify-between rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] p-3.5"
                                                        >
                                                            <div>
                                                                <div className="font-mono-meta text-[11px] text-[var(--indigo-muted)]">
                                                                    {cand.source_label}
                                                                </div>
                                                                <div className="mt-1 text-sm font-semibold break-words">
                                                                    {cand.display_value}
                                                                </div>
                                                            </div>
                                                            <button
                                                                type="button"
                                                                disabled={busyId !== null}
                                                                onClick={() => resolveConflict(conflict, 'pick', cand.display_value)}
                                                                className="mt-3 min-h-[38px] rounded bg-[var(--indigo-ink)] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#2A3359]"
                                                            >
                                                                Use This Value
                                                            </button>
                                                        </div>
                                                    ))}
                                                </div>

                                                <div className="mt-3 flex flex-col gap-2 border-t border-[var(--indigo-rule)] pt-3 sm:flex-row sm:flex-wrap sm:items-center">
                                                    {conflict.candidates_json.length >= 2 && (
                                                        <button
                                                            type="button"
                                                            disabled={busyId !== null}
                                                            onClick={() =>
                                                                resolveConflict(
                                                                    conflict,
                                                                    'keep_both',
                                                                    conflict.candidates_json[0].display_value,
                                                                    conflict.candidates_json[1].display_value
                                                                )
                                                            }
                                                            className="min-h-[38px] rounded border border-[var(--indigo-rule-strong)] px-3 py-1.5 text-xs font-medium hover:border-[var(--indigo-ink)]"
                                                        >
                                                            Keep Both (Primary + Secondary)
                                                        </button>
                                                    )}
                                                    <div className="flex flex-1 gap-2 min-w-[220px]">
                                                        <input
                                                            type="text"
                                                            value={conflictCustom[conflict.id] ?? ''}
                                                            onChange={(e) =>
                                                                setConflictCustom((prev) => ({
                                                                    ...prev,
                                                                    [conflict.id]: e.target.value,
                                                                }))
                                                            }
                                                            placeholder="Or enter a different verified value..."
                                                            aria-label={`Custom verified value for ${conflict.label}`}
                                                            className="mw-input flex-1 py-1.5 text-xs"
                                                        />
                                                        <button
                                                            type="button"
                                                            disabled={busyId !== null || !(conflictCustom[conflict.id] ?? '').trim()}
                                                            onClick={() =>
                                                                resolveConflict(conflict, 'custom', conflictCustom[conflict.id] ?? '')
                                                            }
                                                            className="min-h-[38px] shrink-0 rounded bg-[var(--coral-accent)] px-3 py-1.5 text-xs font-semibold text-white disabled:opacity-50"
                                                        >
                                                            Save Custom
                                                        </button>
                                                    </div>
                                                </div>
                                            </motion.div>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </motion.section>
                    )}
                </AnimatePresence>

                {/* Golden Rule: Pending Questions for Missing Facts */}
                <AnimatePresence>
                    {pendingQuestions.length > 0 && (
                        <motion.section
                            initial={{ opacity: 0, y: 12 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={{ opacity: 0, height: 0 }}
                            className="mt-8 rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-5 sm:p-6"
                        >
                            <div className="flex items-start gap-3">
                                <HelpCircle className="mt-1 h-5 w-5 shrink-0 text-[var(--coral-accent)]" aria-hidden="true" />
                                <div className="min-w-0 flex-1">
                                    <span className="font-mono-meta text-xs uppercase tracking-wider text-[var(--coral-accent)]">
                                        Golden Rule / Missing Details
                                    </span>
                                    <h2 className="mt-1 font-display text-xl font-semibold">
                                        Answer what you want included, or omit what is not ready
                                    </h2>
                                    <p className="mt-1 text-xs text-[var(--indigo-muted)]">
                                        We never fill blank spots with made-up hours, addresses, or descriptions.
                                    </p>

                                    <div className="mt-4 space-y-3">
                                        {pendingQuestions.map((q) => (
                                            <motion.div
                                                key={q.id}
                                                layout
                                                className="rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] p-4"
                                            >
                                                <div className="text-sm font-semibold">{q.question}</div>
                                                {q.reason && (
                                                    <div className="mt-0.5 text-xs text-[var(--indigo-muted)]">{q.reason}</div>
                                                )}
                                                <div className="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                                                    <input
                                                        type="text"
                                                        value={questionDrafts[q.id] ?? ''}
                                                        onChange={(e) =>
                                                            setQuestionDrafts((prev) => ({
                                                                ...prev,
                                                                [q.id]: e.target.value,
                                                            }))
                                                        }
                                                        placeholder={q.suggested_placeholder || 'Enter verified detail...'}
                                                        aria-label={q.question}
                                                        className="mw-input flex-1 py-1.5 text-xs"
                                                    />
                                                    <div className="flex gap-2">
                                                        <button
                                                            type="button"
                                                            disabled={busyId !== null || !(questionDrafts[q.id] ?? '').trim()}
                                                            onClick={() => submitQuestion(q, 'answer')}
                                                            className="min-h-[40px] flex-1 rounded bg-[var(--indigo-ink)] px-3.5 py-2 text-xs font-semibold text-white disabled:opacity-50 sm:flex-none"
                                                        >
                                                            Save Fact
                                                        </button>
                                                        <button
                                                            type="button"
                                                            disabled={busyId !== null}
                                                            onClick={() => submitQuestion(q, 'omit')}
                                                            className="min-h-[40px] flex-1 rounded border border-[var(--indigo-rule-strong)] px-3.5 py-2 text-xs font-medium text-[var(--indigo-muted)] hover:border-[var(--indigo-ink)] hover:text-[var(--indigo-ink)] sm:flex-none"
                                                        >
                                                            Omit
                                                        </button>
                                                    </div>
                                                </div>
                                            </motion.div>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </motion.section>
                    )}
                </AnimatePresence>

                {/* Verified Fact Ledger + Source Ingestion Log */}
                <div className="mt-8 grid gap-8 lg:grid-cols-12">
                    <section className="rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-5 sm:p-6 lg:col-span-8">
                        <div className="flex items-center justify-between border-b border-[var(--indigo-rule)] pb-3">
                            <div>
                                <h2 className="font-display text-xl font-semibold">Verified Fact Ledger</h2>
                                <p className="text-xs text-[var(--indigo-muted)]">
                                    Every fact below is backed by a recorded source.
                                </p>
                            </div>
                            <span className="font-mono-meta text-xs text-[var(--sage-verified)]">
                                {facts.filter((f) => f.verification_status === 'verified').length} verified
                            </span>
                        </div>

                        {facts.length === 0 ? (
                            <p className="py-6 text-sm text-[var(--indigo-muted)]">
                                No facts recorded yet. Answer a question above or add a verified fact below.
                            </p>
                        ) : (
                            <div className="divide-y divide-[var(--indigo-rule)]">
                                {facts.map((fact: BusinessFact) => (
                                    <div key={fact.id} className="flex items-start justify-between gap-4 py-3.5">
                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="text-xs font-semibold uppercase tracking-wide text-[var(--indigo-muted)]">
                                                    {fact.label}
                                                </span>
                                                <span
                                                    className={`rounded px-1.5 py-0.5 font-mono-meta text-[10px] ${
                                                        fact.verification_status === 'verified'
                                                            ? 'bg-[var(--sage-tint)] text-[var(--sage-verified)]'
                                                            : 'bg-[var(--crimson-tint)] text-[var(--crimson-error)]'
                                                    }`}
                                                >
                                                    {fact.verification_status}
                                                </span>
                                            </div>
                                            <div className="mt-1 text-sm text-[var(--indigo-ink)] break-words">
                                                {fact.display_value}
                                            </div>
                                            <div className="mt-1 font-mono-meta text-[11px] text-[var(--indigo-muted)]">
                                                Source: {fact.source_label}
                                                {fact.source_url && (
                                                    <>
                                                        {' · '}
                                                        <a
                                                            href={fact.source_url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="underline"
                                                        >
                                                            open link
                                                        </a>
                                                    </>
                                                )}
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => router.delete(`/projects/${project.id}/facts/${fact.id}`)}
                                            aria-label={`Remove ${fact.label}`}
                                            className="flex min-h-[36px] min-w-[36px] items-center justify-center rounded border border-[var(--indigo-rule)] text-[var(--indigo-muted)] hover:text-[var(--crimson-error)]"
                                        >
                                            <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        )}

                        <form onSubmit={handleUpsertFact} className="mt-5 border-t border-[var(--indigo-rule)] pt-4">
                            <div className="text-xs font-semibold text-[var(--indigo-ink)]">Add or update a verified fact</div>
                            <div className="mt-2 flex flex-col gap-2 sm:flex-row">
                                <select
                                    value={factKey}
                                    onChange={(e) => setFactKey(e.target.value)}
                                    aria-label="Fact field"
                                    className="min-h-[40px] rounded border border-[var(--indigo-rule-strong)] bg-[var(--blush-canvas)] px-3 py-2 text-xs font-medium"
                                >
                                    {Object.entries(factLabels).map(([k, label]) => (
                                        <option key={k} value={k}>
                                            {label}
                                        </option>
                                    ))}
                                </select>
                                <input
                                    type="text"
                                    value={factValue}
                                    onChange={(e) => setFactValue(e.target.value)}
                                    placeholder="Enter exact verified value..."
                                    aria-label="Verified fact value"
                                    className="mw-input flex-1 py-1.5 text-xs"
                                />
                                <button
                                    type="submit"
                                    disabled={busyId !== null || !factValue.trim()}
                                    className="inline-flex min-h-[40px] items-center justify-center gap-1 rounded bg-[var(--indigo-ink)] px-4 py-2 text-xs font-semibold text-white disabled:opacity-50"
                                >
                                    <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                    Save
                                </button>
                            </div>
                        </form>
                    </section>

                    <aside className="space-y-4 lg:col-span-4">
                        <div className="rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-5">
                            <h3 className="font-display text-lg font-semibold">Inspected Sources ({sources.length})</h3>
                            <div className="mt-4 space-y-3">
                                {sources.map((src) => (
                                    <div key={src.id} className="border-b border-[var(--indigo-rule)] pb-3 last:border-b-0 last:pb-0">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="flex items-center gap-1.5 text-xs font-semibold">
                                                {src.type === 'uploaded_file' ? (
                                                    <FileText className="h-3.5 w-3.5 text-[var(--coral-accent)]" aria-hidden="true" />
                                                ) : (
                                                    <Globe className="h-3.5 w-3.5 text-[var(--indigo-muted)]" aria-hidden="true" />
                                                )}
                                                <span className="break-words">{src.label}</span>
                                            </div>
                                            <span className="font-mono-meta text-[10px] uppercase text-[var(--indigo-muted)] shrink-0">
                                                {src.scrape_status.replace(/_/g, ' ')}
                                            </span>
                                        </div>
                                        {src.scrape_note && (
                                            <p className="mt-1 text-[11px] text-[var(--indigo-muted)]">{src.scrape_note}</p>
                                        )}
                                        {src.public_url && src.mime_type?.startsWith('image/') && (
                                            <img
                                                src={src.public_url}
                                                alt={src.original_filename || 'Uploaded asset'}
                                                className="mt-2 aspect-[16/10] w-full rounded object-cover"
                                            />
                                        )}
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="rounded-lg bg-[var(--indigo-ink)] p-5 text-[#FAF3F0]">
                            <div className="flex items-center gap-2 text-xs font-semibold">
                                <CheckCircle2 className="h-4 w-4 text-[#F08878]" aria-hidden="true" />
                                Ready to Generate?
                            </div>
                            <p className="mt-2 text-xs leading-relaxed text-[#D8DCEB]">
                                {canGenerateStrictly
                                    ? 'All open questions and conflicts are resolved. Generate your multi-section website now.'
                                    : canGenerateWithOmit
                                    ? 'You can generate now (unanswered fields will be omitted) or fill in remaining questions first.'
                                    : 'Resolve the business selection and source conflicts above before generating.'}
                            </p>
                        </div>
                    </aside>
                </div>
            </div>
        </AppShell>
    );
}
