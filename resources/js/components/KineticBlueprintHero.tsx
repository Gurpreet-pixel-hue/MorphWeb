import { useEffect, useState } from 'react';
import { AnimatePresence, motion, useReducedMotion } from 'framer-motion';
import { Pause, Play } from 'lucide-react';

interface Stage {
    id: string;
    num: string;
    title: string;
    caption: string;
    metricLabel: string;
    metricValue: string;
}

const STAGES: Stage[] = [
    {
        id: 'ingest',
        num: '01',
        title: 'Ingest Sources',
        caption: 'PDF menus, price lists, Maps links, and shop photos enter the pipeline.',
        metricLabel: 'Inputs Accepted',
        metricValue: 'PDF · CSV · URLs · Photos',
    },
    {
        id: 'verify',
        num: '02',
        title: 'Verify & Resolve',
        caption: 'Same-name matches, phone conflicts, and login-gated socials pause for confirmation.',
        metricLabel: 'Golden Rule',
        metricValue: '0 Invented Facts',
    },
    {
        id: 'compose',
        num: '03',
        title: 'Compose Layout',
        caption: 'Verified facts populate responsive sections with cited source IDs.',
        metricLabel: 'Themes',
        metricValue: '3 Curated Palettes',
    },
    {
        id: 'publish',
        num: '04',
        title: 'Publish Live',
        caption: 'One click ships an SEO-ready URL with LocalBusiness schema and MySQL inbox.',
        metricLabel: 'Output',
        metricValue: '/sites/your-brand',
    },
];

export default function KineticBlueprintHero() {
    const prefersReduced = useReducedMotion();
    const [activeIdx, setActiveIdx] = useState(0);
    const [paused, setPaused] = useState(false);

    useEffect(() => {
        if (paused || prefersReduced) return;
        const timer = window.setInterval(() => {
            setActiveIdx((prev) => (prev + 1) % STAGES.length);
        }, 4200);
        return () => window.clearInterval(timer);
    }, [paused, prefersReduced]);

    const stage = STAGES[activeIdx];

    return (
        <div className="relative overflow-hidden rounded-lg border border-white/15 bg-[var(--indigo-ink)] p-5 text-[#FAF3F0] sm:p-7">
            {/* Subtle architectural coordinate hairlines */}
            <svg
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 h-full w-full opacity-[0.14]"
            >
                <defs>
                    <pattern id="mw-indigo-grid" width="28" height="28" patternUnits="userSpaceOnUse">
                        <path d="M 28 0 L 0 0 0 28" fill="none" stroke="#FAF3F0" strokeWidth="0.6" />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#mw-indigo-grid)" />
            </svg>

            <div className="relative z-10">
                {/* Top bar: Stage indicator + WCAG 2.2.2 Pause/Play control */}
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-white/15 pb-4">
                    <div>
                        <span className="font-mono-meta text-[11px] uppercase tracking-widest text-[#F08878]">
                            Live Architecture Blueprint
                        </span>
                        <div className="mt-0.5 font-display text-lg font-medium text-white">
                            {stage.num} — {stage.title}
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={() => setPaused((p) => !p)}
                        className="inline-flex min-h-[36px] items-center gap-1.5 rounded border border-white/25 bg-white/5 px-3 py-1 font-mono-meta text-[11px] text-[#FAF3F0] transition-colors hover:border-white/50 hover:bg-white/10"
                    >
                        {paused ? (
                            <>
                                <Play className="h-3 w-3" aria-hidden="true" />
                                Play animation
                            </>
                        ) : (
                            <>
                                <Pause className="h-3 w-3" aria-hidden="true" />
                                Pause animation
                            </>
                        )}
                    </button>
                </div>

                {/* Interactive Graphical Motion Vector Canvas */}
                <div className="mt-5 min-h-[210px] rounded border border-white/10 bg-[#141931] p-4 sm:min-h-[230px] sm:p-5">
                    <AnimatePresence mode="wait">
                        {stage.id === 'ingest' && (
                            <motion.div
                                key="ingest"
                                initial={{ opacity: 0, y: 10 }}
                                animate={{ opacity: 1, y: 0 }}
                                exit={{ opacity: 0, y: -8 }}
                                transition={{ duration: 0.35 }}
                                className="flex h-[180px] flex-col justify-between"
                            >
                                <svg viewBox="0 0 360 150" className="h-full w-full" role="img" aria-label="Source files and links converging into the MorphWeb parser">
                                    {/* Left source nodes */}
                                    <motion.g
                                        initial={{ x: -12, opacity: 0 }}
                                        animate={{ x: 0, opacity: 1 }}
                                        transition={{ delay: 0.05 }}
                                    >
                                        <rect x="10" y="14" width="96" height="32" rx="4" fill="#1C2340" stroke="#465284" />
                                        <text x="22" y="34" fill="#FAF3F0" fontSize="10" fontFamily="monospace">MENU.PDF</text>
                                    </motion.g>
                                    <motion.g
                                        initial={{ x: -12, opacity: 0 }}
                                        animate={{ x: 0, opacity: 1 }}
                                        transition={{ delay: 0.15 }}
                                    >
                                        <rect x="10" y="59" width="96" height="32" rx="4" fill="#1C2340" stroke="#465284" />
                                        <text x="22" y="79" fill="#FAF3F0" fontSize="10" fontFamily="monospace">GOOGLE MAPS</text>
                                    </motion.g>
                                    <motion.g
                                        initial={{ x: -12, opacity: 0 }}
                                        animate={{ x: 0, opacity: 1 }}
                                        transition={{ delay: 0.25 }}
                                    >
                                        <rect x="10" y="104" width="96" height="32" rx="4" fill="#1C2340" stroke="#465284" />
                                        <text x="22" y="124" fill="#FAF3F0" fontSize="10" fontFamily="monospace">PHOTOS + IG</text>
                                    </motion.g>

                                    {/* Animated vector connectors */}
                                    <motion.path
                                        d="M 106 30 C 165 30, 175 75, 224 75"
                                        fill="none"
                                        stroke="#E45A45"
                                        strokeWidth="2"
                                        initial={{ pathLength: 0 }}
                                        animate={{ pathLength: 1 }}
                                        transition={{ duration: 0.7, ease: 'easeInOut' }}
                                    />
                                    <motion.path
                                        d="M 106 75 L 224 75"
                                        fill="none"
                                        stroke="#F08878"
                                        strokeWidth="2"
                                        initial={{ pathLength: 0 }}
                                        animate={{ pathLength: 1 }}
                                        transition={{ duration: 0.6, delay: 0.12, ease: 'easeInOut' }}
                                    />
                                    <motion.path
                                        d="M 106 120 C 165 120, 175 75, 224 75"
                                        fill="none"
                                        stroke="#9EA8CE"
                                        strokeWidth="2"
                                        initial={{ pathLength: 0 }}
                                        animate={{ pathLength: 1 }}
                                        transition={{ duration: 0.7, delay: 0.22, ease: 'easeInOut' }}
                                    />

                                    {/* Central extraction block */}
                                    <motion.g
                                        initial={{ scale: 0.92, opacity: 0 }}
                                        animate={{ scale: 1, opacity: 1 }}
                                        transition={{ delay: 0.35 }}
                                    >
                                        <rect x="224" y="42" width="124" height="66" rx="6" fill="#232B4E" stroke="#E45A45" strokeWidth="1.5" />
                                        <text x="240" y="69" fill="#F08878" fontSize="9" fontFamily="monospace">FACT EXTRACTOR</text>
                                        <text x="240" y="88" fill="#FFFFFF" fontSize="11" fontWeight="600">Parsing Sources</text>
                                    </motion.g>
                                </svg>
                            </motion.div>
                        )}

                        {stage.id === 'verify' && (
                            <motion.div
                                key="verify"
                                initial={{ opacity: 0, y: 10 }}
                                animate={{ opacity: 1, y: 0 }}
                                exit={{ opacity: 0, y: -8 }}
                                transition={{ duration: 0.35 }}
                                className="flex h-[180px] flex-col justify-center"
                            >
                                <svg viewBox="0 0 360 150" className="h-full w-full" role="img" aria-label="Conflict resolution merging disagreeing phone numbers into one verified fact">
                                    {/* Two disagreeing sources */}
                                    <motion.g initial={{ y: -8, opacity: 0 }} animate={{ y: 0, opacity: 1 }}>
                                        <rect x="14" y="18" width="136" height="44" rx="4" fill="#1C2340" stroke="#E45A45" />
                                        <text x="24" y="35" fill="#F08878" fontSize="8.5" fontFamily="monospace">PDF MENU</text>
                                        <text x="24" y="51" fill="#FAF3F0" fontSize="10.5" fontFamily="monospace">+91 98200 11111</text>
                                    </motion.g>
                                    <motion.g initial={{ y: 8, opacity: 0 }} animate={{ y: 0, opacity: 1 }} transition={{ delay: 0.1 }}>
                                        <rect x="14" y="88" width="136" height="44" rx="4" fill="#1C2340" stroke="#98570F" />
                                        <text x="24" y="105" fill="#F4C78D" fontSize="8.5" fontFamily="monospace">WEB LISTING</text>
                                        <text x="24" y="121" fill="#FAF3F0" fontSize="10.5" fontFamily="monospace">+91 98200 22222</text>
                                    </motion.g>

                                    <motion.path
                                        d="M 150 40 L 210 75"
                                        stroke="#58B388"
                                        strokeWidth="2.2"
                                        fill="none"
                                        initial={{ pathLength: 0 }}
                                        animate={{ pathLength: 1 }}
                                        transition={{ duration: 0.55, delay: 0.25 }}
                                    />
                                    <motion.path
                                        d="M 150 110 L 210 75"
                                        stroke="#546091"
                                        strokeWidth="1.5"
                                        strokeDasharray="4 4"
                                        fill="none"
                                        initial={{ pathLength: 0 }}
                                        animate={{ pathLength: 1 }}
                                        transition={{ duration: 0.55, delay: 0.25 }}
                                    />

                                    {/* Owner verified node */}
                                    <motion.g
                                        initial={{ scale: 0.9, opacity: 0 }}
                                        animate={{ scale: 1, opacity: 1 }}
                                        transition={{ delay: 0.45 }}
                                    >
                                        <rect x="210" y="42" width="136" height="66" rx="6" fill="#1E3B33" stroke="#58B388" strokeWidth="1.5" />
                                        <text x="224" y="64" fill="#9EE2BF" fontSize="9" fontFamily="monospace">OWNER CONFIRMED</text>
                                        <text x="224" y="84" fill="#FFFFFF" fontSize="11" fontFamily="monospace">+91 98200 11111</text>
                                        <text x="224" y="98" fill="#B6E8CE" fontSize="8.5">Zero invented facts</text>
                                    </motion.g>
                                </svg>
                            </motion.div>
                        )}

                        {stage.id === 'compose' && (
                            <motion.div
                                key="compose"
                                initial={{ opacity: 0, y: 10 }}
                                animate={{ opacity: 1, y: 0 }}
                                exit={{ opacity: 0, y: -8 }}
                                transition={{ duration: 0.35 }}
                                className="grid h-[180px] grid-cols-12 gap-3"
                            >
                                <motion.div
                                    initial={{ opacity: 0, scale: 0.96 }}
                                    animate={{ opacity: 1, scale: 1 }}
                                    transition={{ delay: 0.08 }}
                                    className="col-span-7 flex flex-col justify-between rounded border border-white/15 bg-[#FAF3F0] p-3.5 text-[#1C2340]"
                                >
                                    <div>
                                        <div className="font-mono-meta text-[9px] uppercase tracking-wider text-[#E45A45]">
                                            Bandra West · Cafe
                                        </div>
                                        <div className="mt-1 font-display text-base font-semibold leading-tight">
                                            RoastHouse &amp; Bakery
                                        </div>
                                        <div className="mt-2 h-1.5 w-4/5 rounded bg-[#1C2340]/15" />
                                        <div className="mt-1 h-1.5 w-3/5 rounded bg-[#1C2340]/10" />
                                    </div>
                                    <div className="flex items-center justify-between border-t border-[#1C2340]/15 pt-2">
                                        <span className="rounded bg-[#E45A45] px-2 py-0.5 text-[9px] font-semibold text-white">
                                            Send Inquiry
                                        </span>
                                        <span className="font-mono-meta text-[9px] text-[#464E70]">Fact #1, #4</span>
                                    </div>
                                </motion.div>

                                <div className="col-span-5 flex flex-col gap-2">
                                    {['Hero Banner', 'Menu & Prices', 'Hours & Map'].map((label, i) => (
                                        <motion.div
                                            key={label}
                                            initial={{ x: 12, opacity: 0 }}
                                            animate={{ x: 0, opacity: 1 }}
                                            transition={{ delay: 0.14 + i * 0.1 }}
                                            className="flex flex-1 items-center justify-between rounded border border-white/15 bg-[#1C2340] px-3 text-xs"
                                        >
                                            <span className="font-medium text-white">{label}</span>
                                            <span className="h-2 w-2 rounded-full bg-[#E45A45]" />
                                        </motion.div>
                                    ))}
                                </div>
                            </motion.div>
                        )}

                        {stage.id === 'publish' && (
                            <motion.div
                                key="publish"
                                initial={{ opacity: 0, y: 10 }}
                                animate={{ opacity: 1, y: 0 }}
                                exit={{ opacity: 0, y: -8 }}
                                transition={{ duration: 0.35 }}
                                className="flex h-[180px] flex-col justify-between rounded border border-white/15 bg-[#1C2340] p-4"
                            >
                                <div className="flex items-center justify-between border-b border-white/15 pb-3">
                                    <span className="font-mono-meta text-xs text-[#FAF3F0]">
                                        https://morphweb.app/sites/roasthouse
                                    </span>
                                    <span className="inline-flex items-center gap-1.5 rounded border border-emerald-300/35 bg-emerald-400/15 px-2 py-0.5 font-mono-meta text-[10px] text-emerald-200">
                                        <motion.span
                                            animate={prefersReduced ? {} : { scale: [1, 1.35, 1] }}
                                            transition={{ duration: 1.8, repeat: Infinity }}
                                            className="h-1.5 w-1.5 rounded-full bg-emerald-400"
                                        />
                                        LIVE SSR
                                    </span>
                                </div>
                                <div className="grid grid-cols-3 gap-2.5 text-center">
                                    {[
                                        ['Schema', 'LocalBusiness'],
                                        ['Database', 'MySQL 9'],
                                        ['Inquiries', 'Inbox Ready'],
                                    ].map(([k, v], i) => (
                                        <motion.div
                                            key={k}
                                            initial={{ y: 8, opacity: 0 }}
                                            animate={{ y: 0, opacity: 1 }}
                                            transition={{ delay: 0.12 * i }}
                                            className="rounded border border-white/10 bg-[#141931] p-2.5"
                                        >
                                            <div className="font-mono-meta text-[9px] uppercase text-[#B8BFD8]">{k}</div>
                                            <div className="mt-1 text-xs font-semibold text-white">{v}</div>
                                        </motion.div>
                                    ))}
                                </div>
                            </motion.div>
                        )}
                    </AnimatePresence>
                </div>

                {/* Interactive Stage Selector Tabs */}
                <p className="mt-4 text-xs leading-relaxed text-[#D8DCEB]">{stage.caption}</p>

                <div className="mt-4 grid grid-cols-4 gap-1.5" role="tablist" aria-label="Workflow stages">
                    {STAGES.map((s, idx) => {
                        const active = idx === activeIdx;
                        return (
                            <button
                                key={s.id}
                                type="button"
                                role="tab"
                                aria-selected={active}
                                onClick={() => {
                                    setActiveIdx(idx);
                                    setPaused(true);
                                }}
                                className="relative rounded border border-white/15 px-2 py-2 text-left transition-colors hover:border-white/40"
                            >
                                {active && (
                                    <motion.span
                                        layoutId="blueprint-stage-pill"
                                        transition={{ type: 'spring', stiffness: 380, damping: 32 }}
                                        className="absolute inset-0 rounded bg-[var(--coral-accent)]"
                                    />
                                )}
                                <span className="relative z-10 block font-mono-meta text-[10px] opacity-85">
                                    {s.num}
                                </span>
                                <span className="relative z-10 mt-0.5 block truncate text-[11px] font-semibold">
                                    {s.title}
                                </span>
                            </button>
                        );
                    })}
                </div>

                <div className="mt-4 flex items-center justify-between border-t border-white/15 pt-3 font-mono-meta text-[11px] text-[#B8BFD8]">
                    <span>{stage.metricLabel}</span>
                    <span className="text-white">{stage.metricValue}</span>
                </div>
            </div>
        </div>
    );
}
