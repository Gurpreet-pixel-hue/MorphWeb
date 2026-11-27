import { useState } from 'react';
import { motion } from 'framer-motion';

interface EdgeCard {
    num: string;
    title: string;
    summary: string;
    detail: string;
}

const CARDS: EdgeCard[] = [
    {
        num: 'EDGE 01',
        title: 'Same-Name Disambiguation',
        summary: 'Multiple businesses sharing a name trigger a clear pick-your-listing pause.',
        detail: 'Never merges reviews or addresses from a similarly named branch.',
    },
    {
        num: 'EDGE 02',
        title: 'Sources That Disagree',
        summary: 'Different phone numbers or street addresses are flagged side-by-side.',
        detail: 'Ignores +91/0 formatting noise while surfacing real discrepancies.',
    },
    {
        num: 'EDGE 03',
        title: 'Blocked Social Sites',
        summary: 'Login gates on Instagram, Facebook, or LinkedIn never stall or fabricate.',
        detail: 'Preserves your verified URL and accepts pasted bio text or screenshots.',
    },
];

export default function EdgeCaseMotionCards() {
    const [hovered, setHovered] = useState<number | null>(null);

    return (
        <div className="cq-wrap">
            <div className="grid gap-5 md:grid-cols-3">
                {CARDS.map((card, idx) => {
                    const active = hovered === idx;
                    return (
                        <motion.article
                            key={card.num}
                            initial={{ opacity: 0, y: 18 }}
                            whileInView={{ opacity: 1, y: 0 }}
                            viewport={{ once: true, amount: 0.25 }}
                            transition={{ duration: 0.4, delay: idx * 0.08 }}
                            whileHover={{ y: -4 }}
                            onMouseEnter={() => setHovered(idx)}
                            onMouseLeave={() => setHovered(null)}
                            onFocus={() => setHovered(idx)}
                            onBlur={() => setHovered(null)}
                            tabIndex={0}
                            className="group relative flex flex-col justify-between rounded-md border border-[var(--indigo-rule)] bg-[var(--blush-paper)] p-6 transition-colors hover:border-[var(--indigo-ink)] focus:outline-2 focus:outline-[var(--indigo-ink)]"
                        >
                            <div>
                                <div className="flex items-center justify-between">
                                    <span className="font-mono-meta text-[11px] font-medium uppercase tracking-widest text-[var(--coral-accent)]">
                                        {card.num}
                                    </span>
                                    <span
                                        className={`h-2 w-2 rounded-full transition-colors ${
                                            active ? 'bg-[var(--coral-accent)]' : 'bg-[var(--indigo-rule-strong)]'
                                        }`}
                                    />
                                </div>

                                {/* Mini animated vector schematic */}
                                <div className="my-4 rounded border border-[var(--indigo-rule)] bg-[var(--blush-canvas)] p-3">
                                    {idx === 0 && (
                                        <svg viewBox="0 0 220 68" className="h-14 w-full" aria-hidden="true">
                                            <motion.rect
                                                x="12"
                                                y="12"
                                                width="84"
                                                height="44"
                                                rx="4"
                                                fill="#FFFDFB"
                                                stroke={active ? '#E45A45' : '#1C2340'}
                                                strokeWidth={active ? '1.8' : '1'}
                                                animate={active ? { scale: 1.03 } : { scale: 1 }}
                                            />
                                            <text x="22" y="32" fontSize="8.5" fontWeight="600" fill="#1C2340">Match A</text>
                                            <text x="22" y="45" fontSize="7.5" fill="#464E70">Bandra West</text>

                                            <motion.rect
                                                x="124"
                                                y="12"
                                                width="84"
                                                height="44"
                                                rx="4"
                                                fill="#FFFDFB"
                                                stroke="#1C2340"
                                                strokeOpacity="0.28"
                                                animate={active ? { opacity: 0.45 } : { opacity: 0.95 }}
                                            />
                                            <text x="134" y="32" fontSize="8.5" fontWeight="600" fill="#1C2340">Match B</text>
                                            <text x="134" y="45" fontSize="7.5" fill="#464E70">Andheri</text>
                                        </svg>
                                    )}

                                    {idx === 1 && (
                                        <svg viewBox="0 0 220 68" className="h-14 w-full" aria-hidden="true">
                                            <rect x="8" y="10" width="90" height="20" rx="3" fill="#FFFDFB" stroke="#1C2340" strokeOpacity="0.25" />
                                            <text x="16" y="23" fontSize="8" fontFamily="monospace" fill="#1C2340">...11111</text>

                                            <rect x="8" y="38" width="90" height="20" rx="3" fill="#FFFDFB" stroke="#B3261E" strokeOpacity="0.5" />
                                            <text x="16" y="51" fontSize="8" fontFamily="monospace" fill="#B3261E">...99999</text>

                                            <motion.path
                                                d="M 102 20 L 146 34"
                                                stroke="#245B43"
                                                strokeWidth="1.8"
                                                fill="none"
                                                animate={{ pathLength: active ? 1 : 0.6 }}
                                            />
                                            <rect x="148" y="18" width="62" height="32" rx="4" fill="#EAF3EE" stroke="#245B43" />
                                            <text x="157" y="37" fontSize="8.5" fontWeight="600" fill="#245B43">Verified</text>
                                        </svg>
                                    )}

                                    {idx === 2 && (
                                        <svg viewBox="0 0 220 68" className="h-14 w-full" aria-hidden="true">
                                            <rect x="10" y="14" width="76" height="40" rx="4" fill="#FCF2E3" stroke="#98570F" strokeOpacity="0.55" />
                                            <text x="20" y="32" fontSize="8" fontWeight="600" fill="#98570F">403 Gate</text>
                                            <text x="20" y="44" fontSize="7" fill="#464E70">URL Saved</text>

                                            <motion.path
                                                d="M 90 34 L 128 34"
                                                stroke="#E45A45"
                                                strokeWidth="1.8"
                                                strokeDasharray="3 3"
                                                animate={active ? { x: [0, 3, 0] } : {}}
                                                transition={{ duration: 0.9, repeat: Infinity }}
                                            />
                                            <rect x="132" y="14" width="78" height="40" rx="4" fill="#FFFDFB" stroke="#1C2340" strokeOpacity="0.35" />
                                            <text x="142" y="32" fontSize="8" fontWeight="600" fill="#1C2340">Bio / Shot</text>
                                            <text x="142" y="44" fontSize="7" fill="#464E70">Extracted</text>
                                        </svg>
                                    )}
                                </div>

                                <h3 className="font-display text-lg font-semibold text-[var(--indigo-ink)]">
                                    {card.title}
                                </h3>
                                <p className="mt-2 text-sm leading-relaxed text-[var(--indigo-muted)]">
                                    {card.summary}
                                </p>
                            </div>

                            <p className="mt-4 border-t border-[var(--indigo-rule)] pt-3 text-xs font-medium text-[var(--indigo-ink)]">
                                {card.detail}
                            </p>
                        </motion.article>
                    );
                })}
            </div>
        </div>
    );
}
