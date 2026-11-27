import { ReactNode, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { AlertCircle, CheckCircle2, ExternalLink, Menu, Plus, X } from 'lucide-react';
import { SharedPageProps } from '@/types/morphweb';

interface AppShellProps {
    activeStep?: 'intake' | 'verify' | 'studio';
    projectId?: number;
    projectName?: string | null;
    publicUrl?: string | null;
    children: ReactNode;
}

export default function AppShell({
    activeStep,
    projectId,
    projectName,
    publicUrl,
    children,
}: AppShellProps) {
    const { flash, geminiConfigured } = usePage<SharedPageProps & Record<string, any>>().props;
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    const steps = projectId
        ? [
              { key: 'intake', num: '01', label: 'Intake', href: '/projects/create' },
              { key: 'verify', num: '02', label: 'Verify Facts', href: `/projects/${projectId}/verify` },
              { key: 'studio', num: '03', label: 'Studio & Publish', href: `/projects/${projectId}/studio` },
          ]
        : [];

    return (
        <div className="min-h-[100dvh] bg-[var(--blush-canvas)] text-[var(--indigo-ink)] flex flex-col">
            {/* Sticky Editorial Masthead — Indigo Structural Bar */}
            <header className="sticky top-0 z-30 border-b border-white/10 bg-[var(--indigo-ink)] text-[#FAF3F0]">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                    <div className="flex min-w-0 items-center gap-4">
                        <Link href="/" className="flex shrink-0 items-center gap-2.5 group">
                            <span className="inline-block h-2.5 w-2.5 rounded-full bg-[var(--coral-accent)] transition-transform duration-200 group-hover:scale-125" />
                            <span className="font-display text-xl font-semibold tracking-tight text-[#FAF3F0]">
                                MorphWeb
                            </span>
                            <span className="hidden font-mono-meta text-[10px] uppercase tracking-widest text-[#B8BFD8] xl:inline">
                                Grounded Studio
                            </span>
                        </Link>

                        {projectName && (
                            <span className="hidden truncate border-l border-white/20 pl-4 text-sm text-[#D8DCEB] md:inline max-w-[210px] lg:max-w-[260px]">
                                {projectName}
                            </span>
                        )}
                    </div>

                    {/* Desktop Animated Workflow Stepper */}
                    {steps.length > 0 && (
                        <nav aria-label="Build workflow" className="hidden items-center gap-1 lg:flex">
                            {steps.map((step, idx) => {
                                const isActive = activeStep === step.key;
                                return (
                                    <div key={step.key} className="flex items-center">
                                        {idx > 0 && <span className="mx-1.5 h-px w-4 bg-white/20" />}
                                        <Link
                                            href={step.href}
                                            className={`relative flex items-center gap-2 rounded px-3 py-1.5 text-xs font-medium transition-colors ${
                                                isActive ? 'text-white' : 'text-[#D8DCEB] hover:text-white'
                                            }`}
                                        >
                                            {isActive && (
                                                <motion.span
                                                    layoutId="active-step-pill"
                                                    transition={{ type: 'spring', stiffness: 420, damping: 32 }}
                                                    className="absolute inset-0 rounded bg-[var(--coral-accent)]"
                                                />
                                            )}
                                            <span className="relative z-10 font-mono-meta text-[11px] opacity-85">
                                                {step.num}
                                            </span>
                                            <span className="relative z-10">{step.label}</span>
                                        </Link>
                                    </div>
                                );
                            })}
                        </nav>
                    )}

                    <div className="flex shrink-0 items-center gap-2.5">
                        <span
                            className={`hidden items-center gap-1.5 rounded border px-2.5 py-1 font-mono-meta text-[11px] sm:inline-flex ${
                                geminiConfigured
                                    ? 'border-emerald-300/30 bg-emerald-400/10 text-emerald-200'
                                    : 'border-amber-300/30 bg-amber-400/10 text-amber-200'
                            }`}
                        >
                            <span
                                className={`h-1.5 w-1.5 rounded-full ${
                                    geminiConfigured ? 'bg-emerald-400' : 'bg-amber-400'
                                }`}
                            />
                            {geminiConfigured ? 'Gemini Ready' : 'Key Needed'}
                        </span>

                        {publicUrl && (
                            <a
                                href={publicUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="hidden items-center gap-1 rounded border border-white/25 px-3 py-1.5 text-xs font-medium text-[#FAF3F0] transition-colors hover:bg-white/10 sm:inline-flex"
                            >
                                Live Site
                                <ExternalLink className="h-3 w-3" aria-hidden="true" />
                            </a>
                        )}

                        <Link
                            href="/projects/create"
                            className="hidden min-h-[36px] items-center gap-1.5 rounded bg-[var(--coral-accent)] px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[var(--coral-hover)] sm:inline-flex"
                        >
                            <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                            New Site
                        </Link>

                        <button
                            type="button"
                            onClick={() => setMobileMenuOpen((v) => !v)}
                            aria-label="Toggle navigation menu"
                            aria-expanded={mobileMenuOpen}
                            className="flex min-h-[40px] min-w-[40px] items-center justify-center rounded border border-white/25 text-[#FAF3F0] sm:hidden"
                        >
                            {mobileMenuOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                        </button>
                    </div>
                </div>

                {/* Mobile & Tablet Horizontal Step Bar when inside a project */}
                {steps.length > 0 && (
                    <nav
                        aria-label="Mobile workflow steps"
                        className="flex items-center gap-1.5 overflow-x-auto border-t border-white/10 bg-[#171D36] px-4 py-2 lg:hidden"
                    >
                        {steps.map((step) => {
                            const isActive = activeStep === step.key;
                            return (
                                <Link
                                    key={step.key}
                                    href={step.href}
                                    className={`shrink-0 rounded px-3 py-1.5 text-xs font-medium transition-colors ${
                                        isActive
                                            ? 'bg-[var(--coral-accent)] text-white'
                                            : 'border border-white/15 text-[#D8DCEB]'
                                    }`}
                                >
                                    <span className="font-mono-meta mr-1.5 text-[10px] opacity-80">{step.num}</span>
                                    {step.label}
                                </Link>
                            );
                        })}
                    </nav>
                )}

                {/* Animated Mobile Navigation Drawer */}
                <AnimatePresence>
                    {mobileMenuOpen && (
                        <motion.div
                            initial={{ opacity: 0, height: 0 }}
                            animate={{ opacity: 1, height: 'auto' }}
                            exit={{ opacity: 0, height: 0 }}
                            transition={{ duration: 0.22, ease: [0.22, 1, 0.36, 1] }}
                            className="overflow-hidden border-t border-white/15 bg-[#161C34] sm:hidden"
                        >
                            <div className="flex flex-col gap-1.5 px-4 py-4">
                                <Link
                                    href="/"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="flex min-h-[44px] items-center rounded px-3 text-sm text-[#FAF3F0] hover:bg-white/10"
                                >
                                    Workspace Directory
                                </Link>
                                <Link
                                    href="/projects/create"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="flex min-h-[44px] items-center rounded bg-[var(--coral-accent)] px-3 text-sm font-semibold text-white"
                                >
                                    New Website
                                </Link>
                                {publicUrl && (
                                    <a
                                        href={publicUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="flex min-h-[44px] items-center justify-between rounded border border-white/20 px-3 text-sm text-[#FAF3F0]"
                                    >
                                        <span>View Live Site</span>
                                        <ExternalLink className="h-4 w-4" aria-hidden="true" />
                                    </a>
                                )}
                            </div>
                        </motion.div>
                    )}
                </AnimatePresence>

                {/* Compositor Scroll Progress Indicator */}
                <div className="h-[2px] w-full bg-white/10">
                    <div className="mw-scroll-progress h-full w-full bg-[var(--coral-accent)]" />
                </div>
            </header>

            {/* Flash Banners */}
            <AnimatePresence>
                {(flash?.success || flash?.error) && (
                    <motion.div
                        initial={{ opacity: 0, y: -8 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: -8 }}
                        className="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 lg:px-8"
                    >
                        {flash.success && (
                            <div
                                role="status"
                                className="flex items-start gap-2.5 rounded border border-[var(--sage-verified)]/30 bg-[var(--sage-tint)] px-4 py-3 text-sm text-[var(--sage-verified)]"
                            >
                                <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                                <span>{flash.success}</span>
                            </div>
                        )}
                        {flash.error && (
                            <div
                                role="alert"
                                className="flex items-start gap-2.5 rounded border border-[var(--crimson-error)]/30 bg-[var(--crimson-tint)] px-4 py-3 text-sm text-[var(--crimson-error)]"
                            >
                                <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                                <span>{flash.error}</span>
                            </div>
                        )}
                    </motion.div>
                )}
            </AnimatePresence>

            <main className="flex-1">{children}</main>

            <footer className="border-t border-[var(--indigo-rule)] bg-[var(--blush-surface)] py-5">
                <div className="mx-auto flex max-w-7xl flex-col gap-2 px-4 text-xs text-[var(--indigo-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <span>MorphWeb — Grounded AI Website Builder (Laravel + MySQL + Gemini)</span>
                    <span className="font-mono-meta">Golden Rule: Never invent facts. Ask before publishing.</span>
                </div>
            </footer>
        </div>
    );
}
