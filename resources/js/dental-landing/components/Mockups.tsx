import { useState } from 'react';
import { motion } from 'framer-motion';
import { Check, MessageCircle, Star } from 'lucide-react';
import { sampleData, type LandingDict } from '../dentalLandingTranslations';

export function Waveform({ bars = 28, tone = 'rose' }: { bars?: number; tone?: 'rose' | 'cyan' }) {
    const heights = [0.5, 0.8, 0.45, 0.95, 0.6, 1, 0.55, 0.85, 0.4, 0.75, 0.65, 0.9, 0.5, 1, 0.6, 0.8, 0.45, 0.95, 0.55, 0.7, 0.85, 0.5, 0.65, 0.9, 0.45, 0.75, 0.6, 0.8];
    return (
        <div className="flex h-8 items-center gap-[3px]" aria-hidden="true" dir="ltr">
            {heights.slice(0, bars).map((h, i) => (
                <span
                    key={i}
                    className={`dl-wave-bar w-[3px] flex-1 rounded-full ${tone === 'rose' ? 'bg-gradient-to-t from-rose-600 to-rose-400' : 'bg-gradient-to-t from-sky-500 to-cyan-300'}`}
                    style={{ height: `${h * 100}%`, animationDelay: `${i * 70}ms`, animationDuration: `${1100 + (i % 5) * 140}ms` }}
                />
            ))}
        </div>
    );
}

export function MiniFdiChart({ highlighted = sampleData.highlightedTeeth, compact = false }: { highlighted?: number[]; compact?: boolean }) {
    const renderRow = (teeth: number[]) => (
        <div className="grid gap-0.5 sm:gap-1" dir="ltr" style={{ gridTemplateColumns: `repeat(${teeth.length}, minmax(0, 1fr))` }}>
            {teeth.map((n, idx) => {
                const active = highlighted.includes(n);
                return (
                    <motion.span
                        key={n}
                        initial={{ scale: 0.7, opacity: 0.4 }}
                        animate={{ scale: active ? 1.06 : 1, opacity: 1 }}
                        transition={{ delay: active ? 0.25 + idx * 0.03 : 0, type: 'spring', stiffness: 260, damping: 18 }}
                        className={`flex aspect-square w-full items-center justify-center rounded-md text-[9px] font-bold sm:rounded-lg sm:text-[11px] ${
                            active ? 'bg-rose-500 text-white shadow-md shadow-rose-500/40 ring-2 ring-rose-200' : 'border border-slate-200 bg-white text-slate-600'
                        } ${compact ? 'text-[8px]' : ''}`}
                    >
                        {n}
                    </motion.span>
                );
            })}
        </div>
    );
    return (
        <div className="space-y-1.5">
            {renderRow(sampleData.fdiUpper)}
            <div className="mx-auto h-px w-4/5 bg-slate-200" aria-hidden="true" />
            {renderRow(sampleData.fdiLower)}
        </div>
    );
}

function ToothShape({ tone }: { tone: 'before' | 'after' }) {
    return (
        <svg viewBox="0 0 120 110" className="h-full w-full" role="img" aria-label={tone}>
            <path
                d="M25 18c-6 0-12 5-13 13-1 9 4 16 6 25 2 10 3 28 6 38 2 5 8 5 10 0 3-8 4-22 6-31 1-4 3-6 6-6s5 2 6 6c2 9 3 23 6 31 2 5 8 5 10 0 3-10 4-28 6-38 2-9 7-16 6-25-1-8-7-13-13-13-11 0-14 4-21 4s-10-4-21-4Z"
                fill={tone === 'after' ? '#ffffff' : '#e8dcc8'}
                stroke={tone === 'after' ? '#cbd5e1' : '#d6c7ab'}
                strokeWidth="3"
            />
            {tone === 'before' && <path d="M38 44c4 5 12 6 18 3" stroke="#b59a6a" strokeWidth="4" fill="none" strokeLinecap="round" />}
        </svg>
    );
}

export function BeforeAfterMini({ beforeLabel, afterLabel, hint }: { beforeLabel: string; afterLabel: string; hint: string }) {
    const [pct, setPct] = useState(55);
    return (
        <div>
            <div className="relative h-36 select-none overflow-hidden rounded-xl border border-slate-200 bg-slate-50 sm:h-44" dir="ltr">
                <div className="absolute inset-0 bg-[#f3ead9] p-4">
                    <ToothShape tone="before" />
                </div>
                <div className="absolute inset-0 bg-white p-4" style={{ clipPath: `inset(0 0 0 ${pct}%)` }}>
                    <ToothShape tone="after" />
                </div>
                <span className="absolute start-2 top-2 rounded-full bg-slate-900/70 px-2 py-0.5 text-[10px] font-bold text-white">{beforeLabel}</span>
                <span className="absolute end-2 top-2 rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white">{afterLabel}</span>
                <div className="pointer-events-none absolute inset-y-0 w-0.5 bg-rose-500 shadow" style={{ left: `${pct}%` }} aria-hidden="true" />
                <input
                    type="range"
                    min={8}
                    max={92}
                    value={pct}
                    onChange={(e) => setPct(Number(e.target.value))}
                    className="dl-ba-range absolute inset-0 h-full w-full cursor-ew-resize opacity-0"
                    aria-label={hint}
                />
            </div>
            <p className="mt-1.5 text-center text-[11px] font-medium text-slate-400">{hint}</p>
        </div>
    );
}

export function WhatsAppBubble({ children, tone = 'incoming' }: { children: React.ReactNode; tone?: 'incoming' | 'outgoing' }) {
    return (
        <div className={`flex ${tone === 'outgoing' ? 'justify-end' : 'justify-start'}`}>
            <div className={`max-w-[92%] rounded-2xl px-3.5 py-2.5 text-[13px] leading-relaxed shadow-sm ${tone === 'outgoing' ? 'rounded-ee-sm bg-emerald-50 text-emerald-950 ring-1 ring-emerald-100' : 'rounded-es-sm bg-white text-slate-800 ring-1 ring-slate-200'}`}>
                <div className="mb-1 flex items-center gap-1.5 text-emerald-600">
                    <MessageCircle className="h-3.5 w-3.5" aria-hidden="true" />
                    <span className="text-[11px] font-bold">WhatsApp</span>
                </div>
                {children}
            </div>
        </div>
    );
}

export function LabTracker({ stages, interactive = false }: { stages: string[]; interactive?: boolean }) {
    const [stage, setStage] = useState(2);
    const activeIndex = interactive ? stage : 2;
    return (
        <div>
            <ol className="relative flex items-start">
                {stages.map((label, i) => {
                    const done = i < activeIndex;
                    const current = i === activeIndex;
                    const content = (
                        <>
                            <span
                                className={`relative z-10 flex h-7 w-7 items-center justify-center rounded-full text-[11px] font-bold ring-4 ring-white transition ${
                                    done ? 'bg-emerald-500 text-white' : current ? 'bg-rose-500 text-white shadow-md shadow-rose-500/40' : 'bg-slate-200 text-slate-500'
                                }`}
                            >
                                {done ? <Check className="h-3.5 w-3.5" aria-hidden="true" /> : i + 1}
                            </span>
                            <span className={`mt-1.5 text-center text-[10px] font-bold leading-tight sm:text-[11px] ${current ? 'text-rose-600' : done ? 'text-emerald-600' : 'text-slate-400'}`}>{label}</span>
                        </>
                    );
                    return (
                        <li key={label} className="relative flex flex-1 flex-col items-center">
                            {i < stages.length - 1 && (
                                <span className={`absolute start-1/2 top-3.5 h-0.5 w-full ${i < activeIndex ? 'bg-emerald-400' : 'bg-slate-200'}`} aria-hidden="true" />
                            )}
                            {interactive ? (
                                <button type="button" onClick={() => setStage(i)} className="flex flex-col items-center" aria-pressed={current} aria-label={label}>
                                    {content}
                                </button>
                            ) : (
                                content
                            )}
                        </li>
                    );
                })}
            </ol>
        </div>
    );
}

export function StarsRow({ className = 'h-4 w-4' }: { className?: string }) {
    return (
        <span className="inline-flex gap-0.5 text-amber-400" role="img" aria-label="5 stars" dir="ltr">
            {[0, 1, 2, 3, 4].map((i) => (
                <motion.span key={i} initial={{ scale: 0, rotate: -30 }} whileInView={{ scale: 1, rotate: 0 }} viewport={{ once: true }} transition={{ delay: i * 0.09, type: 'spring', stiffness: 300, damping: 16 }}>
                    <Star className={`${className} fill-amber-400`} aria-hidden="true" />
                </motion.span>
            ))}
        </span>
    );
}

export function PaidBadge({ label }: { label: string }) {
    return (
        <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">
            <Check className="h-3.5 w-3.5" aria-hidden="true" /> {label}
        </span>
    );
}

export function money(amount: number, currency: string, locale: string) {
    return `${currency}${amount.toLocaleString(locale === 'ar' ? 'ar-EG' : 'en-US')}`;
}

export type MockDict = LandingDict['hero']['mock'];
