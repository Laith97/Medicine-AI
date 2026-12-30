import { useEffect, useRef, useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { AlertTriangle, CalendarCheck, Check, ChevronLeft, ChevronRight, FlaskConical, Mic, Pause, Play, Sparkles } from 'lucide-react';
import { sampleData } from '../dentalLandingTranslations';
import { LabTracker, MiniFdiChart, PaidBadge, StarsRow, Waveform, WhatsAppBubble, money } from './Mockups';
import type { LandingPageProps } from './types';

const STEP_COUNT = 7;

function StepCardBooking(props: LandingPageProps) {
    const c = props.t.journey.cards;
    const [slot, setSlot] = useState('10:00');
    const slots = ['09:00', '10:00', '11:30', '12:00'];
    return (
        <div className="mx-auto max-w-sm">
            <p className="dl-display mb-3 text-center text-sm font-extrabold text-slate-900">{c.bookingTitle}</p>
            <p className="mb-2 text-xs font-bold text-slate-500">{c.chose}: <span className="text-slate-900">{props.locale === 'ar' ? sampleData.appointment.dateAr : sampleData.appointment.dateEn} · <span dir="ltr">{slot}</span></span></p>
            <div className="grid grid-cols-4 gap-2" role="radiogroup" aria-label={c.bookingTitle}>
                {slots.map((s) => (
                    <button key={s} type="button" role="radio" aria-checked={slot === s} onClick={() => setSlot(s)} className={`rounded-xl px-2 py-2.5 text-xs font-extrabold transition ${slot === s ? 'bg-rose-500 text-white shadow-md shadow-rose-500/30' : 'bg-slate-50 text-slate-600 ring-1 ring-slate-200 hover:ring-rose-300'}`} dir="ltr">
                        {s}
                    </button>
                ))}
            </div>
            <div className="mt-3 flex items-center justify-center gap-1.5 rounded-full bg-emerald-500 py-2.5 text-sm font-bold text-white">
                <CalendarCheck className="h-4 w-4" aria-hidden="true" /> {c.bookBtn}
            </div>
        </div>
    );
}

function StepCardDigest(props: LandingPageProps) {
    const c = props.t.journey.cards;
    const stats = [
        { label: c.yesterdayRevenue, value: money(sampleData.money.yesterdayRevenue, props.currency, props.locale) },
        { label: c.treatments, value: String(sampleData.money.yesterdayTreatments) },
        { label: c.noShows, value: String(sampleData.money.yesterdayNoShows) },
    ];
    return (
        <div>
            <p className="dl-display text-base font-extrabold text-slate-900">{c.digestTitle}</p>
            <div className="mt-3 grid grid-cols-3 gap-2">
                {stats.map((s) => (
                    <div key={s.label} className="rounded-xl bg-slate-50 p-2.5 text-center ring-1 ring-slate-100">
                        <p className="dl-display text-base font-extrabold text-slate-900" dir="ltr">{s.value}</p>
                        <p className="text-[10px] font-bold leading-tight text-slate-500">{s.label}</p>
                    </div>
                ))}
            </div>
            <p className="mb-2 mt-4 text-[11px] font-bold uppercase tracking-wide text-slate-400">{c.todaySchedule}</p>
            <div className="flex items-center gap-2 rounded-xl bg-white px-3 py-2.5 ring-1 ring-slate-200">
                <span className="text-xs font-extrabold text-slate-700" dir="ltr">10:00</span>
                <span className="flex-1 truncate text-[13px] font-bold text-slate-800">{props.locale === 'ar' ? sampleData.patient.nameAr : sampleData.patient.nameEn}</span>
                <span className="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700 ring-1 ring-rose-200"><AlertTriangle className="h-3 w-3" aria-hidden="true" /> {c.allergyBadge}</span>
            </div>
        </div>
    );
}

function StepCardSync(props: LandingPageProps) {
    const c = props.t.journey.cards;
    const [inClinic, setInClinic] = useState(false);
    return (
        <div>
            <p className="mb-3 text-sm font-extrabold text-slate-900">{c.syncTitle}</p>
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                    <p className="text-xs font-bold text-slate-500">{props.t.hero.mock.today}</p>
                    <p className="mt-1 text-[13px] font-bold text-slate-800">{c.arrived}</p>
                    <button type="button" onClick={() => setInClinic(true)} className={`mt-2.5 w-full rounded-full py-2 text-xs font-bold transition ${inClinic ? 'bg-emerald-500 text-white' : 'bg-slate-900 text-white hover:bg-slate-800'}`}>
                        {inClinic ? <span className="inline-flex items-center gap-1"><Check className="h-3.5 w-3.5" aria-hidden="true" /> {props.t.hero.mock.inClinic}</span> : c.inClinicBtn}
                    </button>
                </div>
                <div className={`rounded-xl p-3 ring-1 transition ${inClinic ? 'bg-rose-50 ring-rose-200' : 'bg-white ring-slate-200'}`} aria-live="polite">
                    <p className="text-xs font-bold text-slate-500">{props.locale === 'ar' ? sampleData.patient.doctorAr : sampleData.patient.doctorEn}</p>
                    <p className="mt-1 text-[13px] font-bold text-slate-800">{props.locale === 'ar' ? sampleData.patient.nameAr : sampleData.patient.nameEn}</p>
                    {inClinic ? (
                        <motion.span initial={{ scale: 0.8, opacity: 0 }} animate={{ scale: 1, opacity: 1 }} className="mt-2.5 inline-flex items-center gap-1 rounded-full bg-rose-500 px-2.5 py-1 text-[11px] font-bold text-white">
                            <span className="dl-live-dot h-1.5 w-1.5 rounded-full bg-white" aria-hidden="true" /> {props.t.hero.mock.inClinic} · {c.synced}
                        </motion.span>
                    ) : (
                        <span className="mt-2.5 inline-block rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-400">{props.t.hero.mock.confirmed}</span>
                    )}
                </div>
            </div>
        </div>
    );
}

function StepCardVoice(props: LandingPageProps) {
    const c = props.t.journey.cards;
    return (
        <div>
            <div className="mb-3 rounded-xl bg-slate-900 p-3.5 text-white">
                <div className="mb-2 flex items-center gap-2">
                    <span className="flex h-7 w-7 items-center justify-center rounded-full bg-rose-500"><Mic className="h-3.5 w-3.5" aria-hidden="true" /></span>
                    <span className="text-[11px] font-bold text-rose-300">{props.t.hero.mock.listening}</span>
                    <Sparkles className="ms-auto h-3.5 w-3.5 text-cyan-300" aria-hidden="true" />
                </div>
                <Waveform tone="cyan" />
                <p className="mt-2 text-[13px] font-medium leading-relaxed" dir="auto">{props.t.hero.mock.voiceQuote}</p>
            </div>
            <p className="mb-2 text-[11px] font-bold uppercase tracking-wide text-slate-400">{c.chartTitle}</p>
            <MiniFdiChart />
            <div className="mt-3 flex items-center justify-between rounded-xl bg-rose-50 px-3 py-2.5 ring-1 ring-rose-100">
                <span className="text-[13px] font-bold text-slate-800">{c.planAuto}</span>
                <span className="dl-display text-sm font-extrabold text-rose-600" dir="ltr">{money(sampleData.money.planTotal, props.currency, props.locale)}</span>
            </div>
        </div>
    );
}

function StepCardReceipt(props: LandingPageProps) {
    const c = props.t.journey.cards;
    const [paid, setPaid] = useState(false);
    return (
        <div className="mx-auto max-w-sm">
            <p className="mb-3 text-center text-sm font-extrabold text-slate-900">{c.receiptTitle}</p>
            <div className="rounded-2xl bg-white p-4 text-center ring-1 ring-slate-200">
                <p className="dl-display text-3xl font-extrabold text-slate-900" dir="ltr">{money(sampleData.money.planTotal, props.currency, props.locale)}</p>
                <p className="mt-0.5 text-xs font-semibold text-slate-500">{props.t.hero.mock.crown21} · {props.t.hero.mock.rct36}</p>
                {paid ? (
                    <motion.div initial={{ opacity: 0, scale: 0.9 }} animate={{ opacity: 1, scale: 1 }} className="mt-3"><PaidBadge label={props.t.hero.mock.paid} /></motion.div>
                ) : (
                    <button type="button" onClick={() => setPaid(true)} className="dl-btn-rose mt-3 w-full rounded-full py-2.5 text-sm font-bold text-white">{c.collectBtn}</button>
                )}
            </div>
            <AnimatePresence>
                {paid && (
                    <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} className="mt-3">
                        <WhatsAppBubble>{c.receiptSent} · {money(sampleData.money.planTotal, props.currency, props.locale)}</WhatsAppBubble>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}

function StepCardLab(props: LandingPageProps) {
    const c = props.t.journey.cards;
    return (
        <div>
            <p className="mb-1 flex items-center gap-1.5 text-sm font-extrabold text-slate-900"><FlaskConical className="h-4 w-4 text-rose-500" aria-hidden="true" /> {c.labTitle}</p>
            <p className="mb-4 text-xs font-semibold text-slate-500">{props.t.hero.mock.labOrder}</p>
            <LabTracker stages={props.t.hero.mock.labStages} interactive />
            <p className="mt-3 text-center text-xs font-medium text-slate-400">{c.tapHint}</p>
        </div>
    );
}

function StepCardReview(props: LandingPageProps) {
    const c = props.t.journey.cards;
    return (
        <div className="mx-auto max-w-sm space-y-3">
            <WhatsAppBubble tone="outgoing">
                <span className="font-bold">{c.reviewTitle}</span>
                <span className="block">{c.reviewMsg}</span>
                <span className="mt-1.5 inline-flex items-center gap-1 rounded-full bg-slate-900 px-2.5 py-1 text-[11px] font-bold text-white">
                    <span className="font-extrabold" aria-hidden="true">G</span> {c.reviewBtn}
                </span>
            </WhatsAppBubble>
            <motion.div initial={{ opacity: 0, y: 10 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ delay: 0.35 }} className="rounded-2xl bg-white p-3.5 text-center ring-1 ring-slate-200">
                <StarsRow className="h-5 w-5" />
                <p className="mt-1.5 text-xs font-bold text-emerald-600">{c.fiveStars}</p>
            </motion.div>
        </div>
    );
}

const STEP_CARDS: ((props: LandingPageProps) => React.ReactNode)[] = [
    StepCardBooking,
    StepCardDigest,
    StepCardSync,
    StepCardVoice,
    StepCardReceipt,
    StepCardLab,
    StepCardReview,
];

export function Journey(props: LandingPageProps) {
    const { t, locale } = props;
    const [index, setIndex] = useState(3);
    const [playing, setPlaying] = useState(false);
    const timer = useRef<number | null>(null);
    const dirSign = locale === 'ar' ? -1 : 1;

    useEffect(() => {
        if (!playing) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            setPlaying(false);
            return;
        }
        timer.current = window.setInterval(() => setIndex((i) => (i + 1) % STEP_COUNT), 6000);
        return () => {
            if (timer.current) window.clearInterval(timer.current);
        };
    }, [playing]);

    const go = (next: number) => {
        setPlaying(false);
        setIndex(((next % STEP_COUNT) + STEP_COUNT) % STEP_COUNT);
    };
    const step = t.journey.steps[index];
    const Card = STEP_CARDS[index];
    const PrevIcon = locale === 'ar' ? ChevronRight : ChevronLeft;
    const NextIcon = locale === 'ar' ? ChevronLeft : ChevronRight;

    return (
        <section id="story" className="scroll-mt-24 bg-slate-50 py-16 sm:py-20" aria-labelledby="dl-journey-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <motion.div initial={{ opacity: 0, y: 20 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ duration: 0.45 }} className="mx-auto max-w-2xl text-center">
                    <span className="inline-flex rounded-full bg-sky-50 px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-sky-700 ring-1 ring-sky-100">{t.journey.eyebrow}</span>
                    <h2 id="dl-journey-title" className="dl-display mt-4 text-3xl font-extrabold text-slate-900 sm:text-4xl">{t.journey.title}</h2>
                    <p className="mt-3 text-base leading-relaxed text-slate-600">{t.journey.sub}</p>
                </motion.div>

                <div className="mt-10 grid items-start gap-6 lg:grid-cols-[1fr_1.05fr] lg:gap-10">
                    <div>
                        <ol className="space-y-1.5" aria-label={t.journey.title}>
                            {t.journey.steps.map((s, i) => {
                                const active = i === index;
                                return (
                                    <li key={s.title}>
                                        <button
                                            type="button"
                                            onClick={() => go(i)}
                                            aria-current={active ? 'step' : undefined}
                                            className={`flex w-full items-start gap-3 rounded-2xl border p-3.5 text-start transition sm:p-4 ${active ? 'border-rose-200 bg-white shadow-md shadow-rose-500/5 ring-1 ring-rose-100' : 'border-transparent hover:border-slate-200 hover:bg-white/70'}`}
                                        >
                                            <span className={`mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-extrabold ${active ? 'bg-rose-500 text-white' : 'bg-slate-200 text-slate-500'}`}>{i + 1}</span>
                                            <span className="min-w-0">
                                                <span className={`block text-[11px] font-bold uppercase tracking-wide ${active ? 'text-rose-500' : 'text-slate-400'}`}>{s.time}</span>
                                                <span className={`dl-display block text-[15px] font-extrabold ${active ? 'text-slate-900' : 'text-slate-500'}`}>{s.title}</span>
                                                {active && <span className="mt-1 block text-sm leading-relaxed text-slate-600">{s.body}</span>}
                                            </span>
                                        </button>
                                    </li>
                                );
                            })}
                        </ol>
                        <div className="mt-4 flex items-center gap-2">
                            <button type="button" onClick={() => go(index - 1)} aria-label={t.journey.previous} className="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:border-rose-300 hover:text-rose-600">
                                <PrevIcon className="h-4 w-4" aria-hidden="true" /> {t.journey.previous}
                            </button>
                            <button type="button" onClick={() => go(index + 1)} aria-label={t.journey.next} className="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:border-rose-300 hover:text-rose-600">
                                {t.journey.next} <NextIcon className="h-4 w-4" aria-hidden="true" />
                            </button>
                            <button type="button" onClick={() => setPlaying((p) => !p)} aria-pressed={playing} className={`ms-auto inline-flex items-center gap-1.5 rounded-full px-3.5 py-2 text-xs font-bold transition ${playing ? 'bg-slate-900 text-white' : 'bg-rose-50 text-rose-600 ring-1 ring-rose-200 hover:bg-rose-100'}`}>
                                {playing ? <Pause className="h-3.5 w-3.5" aria-hidden="true" /> : <Play className="h-3.5 w-3.5 rtl:scale-x-[-1]" aria-hidden="true" />}
                                {playing ? t.journey.pause : t.journey.autoplay}
                            </button>
                        </div>
                    </div>

                    <div className="relative">
                        <div className="pointer-events-none absolute -inset-2 rounded-[28px] bg-gradient-to-br from-rose-500/15 via-transparent to-sky-400/15 blur-lg" aria-hidden="true" />
                        <div className="relative overflow-hidden rounded-3xl border border-slate-200 bg-white p-5 shadow-xl shadow-slate-900/5 sm:p-6">
                            <div className="mb-4 flex items-center justify-between gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-extrabold text-rose-600 ring-1 ring-rose-100">
                                    {t.journey.stepOf} {index + 1} {locale === 'ar' ? 'من' : 'of'} {STEP_COUNT}
                                </span>
                                <span className="text-[11px] font-bold text-slate-400">{step.time}</span>
                            </div>
                            <div className="mb-4 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow={index + 1} aria-valuemin={1} aria-valuemax={STEP_COUNT} aria-label={`${t.journey.stepOf} ${index + 1}`}>
                                <motion.div key={index} className="h-full bg-gradient-to-r from-rose-500 to-rose-400" initial={{ width: 0 }} animate={{ width: `${((index + 1) / STEP_COUNT) * 100}%` }} transition={{ duration: 0.4 }} />
                            </div>
                            <AnimatePresence mode="wait">
                                <motion.div
                                    key={index}
                                    initial={{ opacity: 0, x: 28 * dirSign }}
                                    animate={{ opacity: 1, x: 0 }}
                                    exit={{ opacity: 0, x: -28 * dirSign }}
                                    transition={{ duration: 0.28 }}
                                >
                                    <h3 className="dl-display mb-1 text-lg font-extrabold text-slate-900">{step.title}</h3>
                                    <p className="mb-4 text-sm leading-relaxed text-slate-600 lg:hidden">{step.body}</p>
                                    <Card {...props} />
                                </motion.div>
                            </AnimatePresence>
                        </div>
                        <p className="mt-3 flex items-center justify-center gap-1.5 text-center text-xs font-semibold text-slate-400">
                            {props.t.hero.mock.clinicName}
                        </p>
                    </div>
                </div>
            </div>
        </section>
    );
}
