import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { ArrowRight, ExternalLink, FileText, Globe, ShieldCheck, Trash2 } from 'lucide-react';
import AppShell from '@/components/AppShell';
import EdgeCaseMotionCards from '@/components/EdgeCaseMotionCards';
import KineticBlueprintHero from '@/components/KineticBlueprintHero';
import ModalDialog from '@/components/ModalDialog';
import { ProjectSummary } from '@/types/morphweb';

interface HomeProps {
    projects: ProjectSummary[];
}

const STATUS_META: Record<string, { label: string; className: string }> = {
    published: {
        label: 'Published',
        className: 'border-[var(--sage-verified)]/30 bg-[var(--sage-tint)] text-[var(--sage-verified)]',
    },
    ready: {
        label: 'Ready to Publish',
        className: 'border-[var(--indigo-rule-strong)] bg-[var(--blush-surface)] text-[var(--indigo-ink)]',
    },
    needs_verification: {
        label: 'Needs Verification',
        className: 'border-[var(--ochre-warn)]/35 bg-[var(--ochre-tint)] text-[var(--ochre-warn)]',
    },
    researching: {
        label: 'Researching',
        className: 'border-[var(--indigo-rule)] bg-[var(--blush-surface)] text-[var(--indigo-muted)]',
    },
    intake: {
        label: 'Draft Intake',
        className: 'border-[var(--indigo-rule)] bg-[var(--blush-surface)] text-[var(--indigo-muted)]',
    },
};

export default function Home({ projects }: HomeProps) {
    const [deleteTarget, setDeleteTarget] = useState<ProjectSummary | null>(null);
    const [deleting, setDeleting] = useState(false);

    const confirmDelete = () => {
        if (!deleteTarget) return;
        setDeleting(true);
        router.delete(`/projects/${deleteTarget.id}`, {
            onFinish: () => {
                setDeleting(false);
                setDeleteTarget(null);
            },
        });
    };

    return (
        <AppShell>
            <Head title="Workspace" />

            {/* Asymmetric Editorial Hero with Drafting Grid & Interactive Vector Blueprint */}
            <section className="mw-drafting-grid border-b border-[var(--indigo-rule)]">
                <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 py-10 sm:px-6 sm:py-14 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:py-20">
                    <motion.div
                        initial={{ opacity: 0, y: 16 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.45, ease: [0.22, 1, 0.36, 1] }}
                        className="lg:col-span-6"
                    >
                        <p className="font-mono-meta text-xs uppercase tracking-widest text-[var(--coral-accent)]">
                            01 / Grounded Business Publishing
                        </p>
                        <h1 className="mw-hero-title mt-4 font-display font-semibold text-[var(--indigo-ink)]">
                            Turn what you already have into a website built on verified facts.
                        </h1>
                        <p className="mt-5 max-w-xl text-base leading-relaxed text-[var(--indigo-muted)]">
                            Share any mix of your business name, city, Google Business listing, social links, PDF brochures, price lists, or photos. MorphWeb extracts every verifiable detail, resolves conflicts before writing copy, and publishes to a fast public URL.
                        </p>

                        <div className="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                            <Link
                                href="/projects/create"
                                className="inline-flex min-h-[46px] items-center justify-center gap-2 rounded bg-[var(--coral-accent)] px-6 py-3 text-sm font-semibold text-white transition-all duration-150 hover:bg-[var(--coral-hover)] active:scale-[0.99]"
                            >
                                Build a Business Website
                                <ArrowRight className="h-4 w-4" aria-hidden="true" />
                            </Link>
                            <a
                                href="#workspace-directory"
                                className="inline-flex min-h-[46px] items-center justify-center gap-2 rounded border border-[var(--indigo-rule-strong)] bg-[var(--blush-paper)] px-5 py-3 text-sm font-medium text-[var(--indigo-ink)] transition-colors hover:border-[var(--indigo-ink)]"
                            >
                                View Saved Projects ({projects.length})
                            </a>
                        </div>

                        <dl className="mt-8 grid grid-cols-3 gap-4 border-t border-[var(--indigo-rule)] pt-5">
                            <div>
                                <dt className="font-mono-meta text-[10px] uppercase tracking-wider text-[var(--indigo-muted)]">
                                    Persistence
                                </dt>
                                <dd className="mt-1 text-sm font-semibold">MySQL Ledger</dd>
                            </div>
                            <div>
                                <dt className="font-mono-meta text-[10px] uppercase tracking-wider text-[var(--indigo-muted)]">
                                    Grounding
                                </dt>
                                <dd className="mt-1 text-sm font-semibold">Zero Hallucination</dd>
                            </div>
                            <div>
                                <dt className="font-mono-meta text-[10px] uppercase tracking-wider text-[var(--indigo-muted)]">
                                    Studio
                                </dt>
                                <dd className="mt-1 text-sm font-semibold">Live Rollback</dd>
                            </div>
                        </dl>
                    </motion.div>

                    <motion.div
                        initial={{ opacity: 0, y: 20 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.5, delay: 0.08, ease: [0.22, 1, 0.36, 1] }}
                        className="lg:col-span-6"
                    >
                        <KineticBlueprintHero />
                    </motion.div>
                </div>
            </section>

            {/* Interactive Edge-Case Safeguards Section */}
            <section className="border-b border-[var(--indigo-rule)] bg-[var(--blush-surface)]/55 py-12 sm:py-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="mb-8 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p className="font-mono-meta text-xs uppercase tracking-widest text-[var(--coral-accent)]">
                                02 / Real-World Edge Handling
                            </p>
                            <h2 className="mw-section-title mt-2 font-display font-semibold text-[var(--indigo-ink)]">
                                Built to pause when sources are messy
                            </h2>
                        </div>
                        <p className="max-w-md text-xs leading-relaxed text-[var(--indigo-muted)]">
                            Hover or focus any safeguard below to preview how MorphWeb protects accuracy before publishing.
                        </p>
                    </div>

                    <EdgeCaseMotionCards />
                </div>
            </section>

            {/* Container-Query Reactive Saved Projects Directory */}
            <section id="workspace-directory" className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-end justify-between gap-4 border-b border-[var(--indigo-rule)] pb-4">
                    <div>
                        <h2 className="mw-section-title font-display font-semibold text-[var(--indigo-ink)]">
                            Saved Websites
                        </h2>
                        <p className="mt-1 text-sm text-[var(--indigo-muted)]">
                            Every source, verified fact, section revision, and visitor inquiry is persisted in MySQL.
                        </p>
                    </div>
                    <Link
                        href="/projects/create"
                        className="min-h-[36px] inline-flex items-center text-sm font-semibold text-[var(--coral-accent)] hover:text-[var(--coral-hover)]"
                    >
                        + Start another business
                    </Link>
                </div>

                {projects.length === 0 ? (
                    <motion.div
                        initial={{ opacity: 0, y: 12 }}
                        whileInView={{ opacity: 1, y: 0 }}
                        viewport={{ once: true }}
                        className="mt-8 rounded-lg border border-dashed border-[var(--indigo-rule-strong)] bg-[var(--blush-paper)] px-6 py-14 text-center"
                    >
                        <Globe className="mx-auto h-8 w-8 text-[var(--indigo-muted)]" aria-hidden="true" />
                        <h3 className="mt-4 font-display text-xl font-semibold">No websites created yet</h3>
                        <p className="mx-auto mt-2 max-w-md text-sm text-[var(--indigo-muted)]">
                            Start by entering a business name, uploading a PDF menu or price list, or pasting a Google Business link.
                        </p>
                        <Link
                            href="/projects/create"
                            className="mt-6 inline-flex min-h-[44px] items-center gap-2 rounded bg-[var(--coral-accent)] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[var(--coral-hover)]"
                        >
                            Create First Website
                            <ArrowRight className="h-4 w-4" aria-hidden="true" />
                        </Link>
                    </motion.div>
                ) : (
                    <div className="mt-6 divide-y divide-[var(--indigo-rule)] rounded-lg border border-[var(--indigo-rule)] bg-[var(--blush-paper)]">
                        {projects.map((project, idx) => {
                            const statusMeta = STATUS_META[project.status] ?? STATUS_META.intake;
                            const nextHref =
                                project.sections_count > 0 && project.status !== 'needs_verification'
                                    ? `/projects/${project.id}/studio`
                                    : `/projects/${project.id}/verify`;

                            return (
                                <motion.div
                                    key={project.id}
                                    initial={{ opacity: 0, y: 8 }}
                                    whileInView={{ opacity: 1, y: 0 }}
                                    viewport={{ once: true }}
                                    transition={{ duration: 0.28, delay: Math.min(idx * 0.04, 0.25) }}
                                    className="cq-wrap p-5 transition-colors hover:bg-[var(--blush-canvas)]/55"
                                >
                                    <div className="cq-project-row">
                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-2.5">
                                                <Link
                                                    href={nextHref}
                                                    className="font-display text-lg font-semibold text-[var(--indigo-ink)] hover:text-[var(--coral-accent)]"
                                                >
                                                    {project.business_name}
                                                </Link>
                                                <span
                                                    className={`rounded border px-2 py-0.5 font-mono-meta text-[11px] font-medium ${statusMeta.className}`}
                                                >
                                                    {statusMeta.label}
                                                </span>
                                                {project.city && (
                                                    <span className="text-xs text-[var(--indigo-muted)]">
                                                        {project.city}
                                                    </span>
                                                )}
                                            </div>

                                            <div className="mt-2 flex flex-wrap items-center gap-x-5 gap-y-1 font-mono-meta text-xs text-[var(--indigo-muted)]">
                                                <span className="inline-flex items-center gap-1">
                                                    <FileText className="h-3.5 w-3.5" aria-hidden="true" />
                                                    {project.sources_count} sources
                                                </span>
                                                <span className="inline-flex items-center gap-1">
                                                    <ShieldCheck className="h-3.5 w-3.5" aria-hidden="true" />
                                                    {project.facts_count} facts
                                                </span>
                                                {project.unresolved_conflicts_count > 0 && (
                                                    <span className="text-[var(--ochre-warn)]">
                                                        {project.unresolved_conflicts_count} conflicts open
                                                    </span>
                                                )}
                                                {project.inquiries_count > 0 && (
                                                    <span>{project.inquiries_count} inquiries</span>
                                                )}
                                                {project.updated_at && <span>Updated {project.updated_at}</span>}
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            <Link
                                                href={`/projects/${project.id}/verify`}
                                                className="inline-flex min-h-[38px] items-center rounded border border-[var(--indigo-rule-strong)] px-3 py-1.5 text-xs font-medium text-[var(--indigo-ink)] hover:border-[var(--indigo-ink)]"
                                            >
                                                Verify Facts
                                            </Link>
                                            {project.sections_count > 0 && (
                                                <Link
                                                    href={`/projects/${project.id}/studio`}
                                                    className="inline-flex min-h-[38px] items-center rounded bg-[var(--indigo-ink)] px-3 py-1.5 text-xs font-medium text-white hover:bg-[#2A3359]"
                                                >
                                                    Open Studio
                                                </Link>
                                            )}
                                            {project.public_url && (
                                                <a
                                                    href={project.public_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex min-h-[38px] items-center gap-1 rounded bg-[var(--coral-accent)] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[var(--coral-hover)]"
                                                >
                                                    Live Site
                                                    <ExternalLink className="h-3 w-3" aria-hidden="true" />
                                                </a>
                                            )}
                                            <button
                                                type="button"
                                                onClick={() => setDeleteTarget(project)}
                                                aria-label={`Delete ${project.business_name}`}
                                                className="inline-flex min-h-[38px] min-w-[38px] items-center justify-center rounded border border-[var(--indigo-rule)] text-[var(--indigo-muted)] hover:border-[var(--crimson-error)] hover:text-[var(--crimson-error)]"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </div>
                                </motion.div>
                            );
                        })}
                    </div>
                )}
            </section>

            {/* Native <dialog> confirmation for destructive delete */}
            <ModalDialog
                open={deleteTarget !== null}
                onClose={() => setDeleteTarget(null)}
                title="Delete this website project?"
                subtitle={
                    deleteTarget
                        ? `This permanently deletes '${deleteTarget.business_name}', its verified facts, uploaded files, and published URL.`
                        : undefined
                }
            >
                <div className="flex justify-end gap-3">
                    <button
                        type="button"
                        autoFocus
                        onClick={() => setDeleteTarget(null)}
                        className="min-h-[40px] rounded border border-[var(--indigo-rule-strong)] px-4 py-2 text-sm font-medium text-[var(--indigo-ink)] hover:border-[var(--indigo-ink)]"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        disabled={deleting}
                        onClick={confirmDelete}
                        className="min-h-[40px] rounded bg-[var(--crimson-error)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-60"
                    >
                        {deleting ? 'Deleting...' : 'Delete Project'}
                    </button>
                </div>
            </ModalDialog>
        </AppShell>
    );
}
