import { ReactNode, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, Menu, Plus, X } from 'lucide-react';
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
        <div className="min-h-screen bg-[var(--blush-canvas)] text-[var(--indigo-ink)] flex flex-col">
            {/* Editorial top masthead — Indigo structural bar */}
            <header className="border-b border-[var(--indigo-rule)] bg-[var(--indigo-ink)] text-[#FAF3F0]">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-6">
                        <Link href="/" className="flex items-baseline gap-2.5 group">
                            <span className="inline-block h-2.5 w-2.5 rounded-full bg-[var(--coral-accent)] transition-transform group-hover:scale-110" />
                            <span className="font-display text-xl font-semibold tracking-tight text-[#FAF3F0]">
                                MorphWeb
                            </span>
                            <span className="hidden font-mono-meta text-[11px] uppercase tracking-widest text-[#B8BFD8] sm:inline">
                                Grounded Builder
                            </span>
                        </Link>

                        {projectName && (
                            <span className="hidden border-l border-white/20 pl-5 text-sm text-[#D8DCEB] md:inline truncate max-w-[260px]">
                                {projectName}
                            </span>
                        )}
                    </div>

                    {/* Workflow stepper when inside a project */}
                    {steps.length > 0 && (
                        <nav aria-label="Build workflow" className="hidden items-center gap-1 lg:flex">
                            {steps.map((step, idx) => {
                                const isActive = activeStep === step.key;
                                return (
                                    <div key={step.key} className="flex items-center">
                                        {idx > 0 && <span className="mx-2 h-px w-5 bg-white/20" />}
                                        <Link
                                            href={step.href}
                                            className={`flex items-center gap-2 rounded px-3 py-1.5 text-xs font-medium transition-colors ${
                                                isActive
                                                    ? 'bg-[var(--coral-accent)] text-white'
                                                    : 'text-[#D8DCEB] hover:bg-white/10 hover:text-white'
                                            }`}
                                        >
                                            <span className="font-mono-meta text-[11px] opacity-85">{step.num}</span>
                                            <span>{step.label}</span>
                                        </Link>
                                    </div>
                                );
                            })}
                        </nav>
                    )}

                    <div className="flex items-center gap-3">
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
                                className="hidden rounded border border-white/25 px-3 py-1.5 text-xs font-medium text-[#FAF3F0] transition-colors hover:bg-white/10 sm:inline-block"
                            >
                                View Live Site
                            </a>
                        )}

                        <Link
                            href="/projects/create"
                            className="hidden items-center gap-1.5 rounded bg-[var(--coral-accent)] px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[var(--coral-hover)] sm:inline-flex"
                        >
                            <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                            New Site
                        </Link>

                        <button
                            type="button"
                            onClick={() => setMobileMenuOpen((v) => !v)}
                            aria-label="Toggle navigation menu"
                            aria-expanded={mobileMenuOpen}
                            className="rounded border border-white/25 p-1.5 text-[#FAF3F0] sm:hidden"
                        >
                            {mobileMenuOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                        </button>
                    </div>
                </div>

                {/* Mobile drawer menu */}
                {mobileMenuOpen && (
                    <div className="border-t border-white/15 bg-[#161C34] px-4 py-4 sm:hidden">
                        <div className="flex flex-col gap-2">
                            <Link
                                href="/"
                                onClick={() => setMobileMenuOpen(false)}
                                className="rounded px-3 py-2 text-sm text-[#FAF3F0] hover:bg-white/10"
                            >
                                Workspace Directory
                            </Link>
                            <Link
                                href="/projects/create"
                                onClick={() => setMobileMenuOpen(false)}
                                className="rounded bg-[var(--coral-accent)] px-3 py-2 text-sm font-semibold text-white"
                            >
                                New Website
                            </Link>
                            {steps.map((step) => (
                                <Link
                                    key={step.key}
                                    href={step.href}
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="rounded px-3 py-2 text-sm text-[#D8DCEB] hover:bg-white/10"
                                >
                                    {step.num} — {step.label}
                                </Link>
                            ))}
                            {publicUrl && (
                                <a
                                    href={publicUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="rounded border border-white/20 px-3 py-2 text-sm text-[#FAF3F0]"
                                >
                                    View Live Site
                                </a>
                            )}
                        </div>
                    </div>
                )}
            </header>

            {/* Flash banners */}
            {(flash?.success || flash?.error) && (
                <div className="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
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
                </div>
            )}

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
