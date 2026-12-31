import { useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { AlertTriangle, ArrowRight, Box, CalendarDays, Check, CreditCard, Droplet, FlaskConical, MessageCircle, Mic, Sparkles, Users } from 'lucide-react';
import { sampleData } from '../dentalLandingTranslations';
import { BeforeAfterMini, LabTracker, MiniFdiChart, PaidBadge, Waveform, money } from './Mockups';
import type { LandingPageProps } from './types';

type TabId = 'patients' | 'appointments' | 'chart' | 'payments';

function PatientsPanel(props: LandingPageProps) {
    const { t, locale } = props;
    const m = t.hero.mock;
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div>
                <div className="mb-3 flex items-center gap-3">
                    <span className="flex h-11 w-11 items-center justify-center rounded-full bg-rose-500 text-sm font-extrabold text-white">{sampleData.patient.initials}</span>
                    <div className="min-w-0">
                        <p className="dl-display truncate text-base font-extrabold text-slate-900">{locale === 'ar' ? sampleData.patient.nameAr : sampleData.patient.nameEn}</p>
                        <p className="text-xs text-slate-500">{m.patientMeta}</p>
                    </div>
                </div>
                <div className="flex flex-wrap gap-1.5">
                    <span className="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 ring-1 ring-rose-200">
                        <AlertTriangle className="h-3 w-3" aria-hidden="true" /> {m.allergy}
                    </span>
                    <span className="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-sky-700 ring-1 ring-sky-200">
                        <Droplet className="h-3 w-3" aria-hidden="true" /> {m.blood}
                    </span>
                </div>
                <div className="mt-3 rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100">
                    <p className="text-[11px] font-bold uppercase tracking-wide text-slate-400">{m.historyTitle}</p>
                    <p className="mt-0.5 text-[13px] font-medium text-slate-700">{m.historyBody}</p>
                </div>
                <span className="mt-3 inline-flex items-center gap-1.5 rounded-full bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white">
                    {m.viewFile} <ArrowRight className="h-3.5 w-3.5 rtl:rotate-180" aria-hidden="true" />
                </span>
            </div>
            <BeforeAfterMini beforeLabel={m.before} afterLabel={m.after} hint={t.bento.chips.sliderHint} />
        </div>
    );
}

function AppointmentsPanel(props: LandingPageProps) {
    const { t, locale } = props;
    const m = t.hero.mock;
    const rows = [
        { time: '09:00', nameKey: 'other1' as const, status: m.completed, tone: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
        { time: '10:00', nameKey: 'main' as const, status: m.inClinic, tone: 'bg-rose-50 text-rose-700 ring-rose-200' },
        { time: '11:30', nameKey: 'other2' as const, status: m.confirmed, tone: 'bg-sky-50 text-sky-700 ring-sky-200' },
    ];
    const names: Record<string, string> = locale === 'ar'
        ? { main: sampleData.patient.nameAr, other1: 'ليان حداد', other2: 'عمر ناصر', sara: sampleData.patient.doctorAr }
        : { main: sampleData.patient.nameEn, other1: 'Layan Haddad', other2: 'Omar Nasser', sara: sampleData.patient.doctorEn };
    return (
        <div>
            <div className="mb-3 flex items-center justify-between">
                <p className="dl-display text-sm font-extrabold text-slate-900">{m.today}</p>
                <span className="text-xs font-bold text-slate-500">
                    {locale === 'ar' ? sampleData.patient.doctorAr : sampleData.patient.doctorEn}
                </span>
            </div>
            <ul className="space-y-2">
                {rows.map((row) => (
                    <motion.li key={row.time} layout initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} className="flex items-center gap-3 rounded-xl bg-white p-2.5 ring-1 ring-slate-200">
                        <span className="w-11 shrink-0 text-center text-xs font-extrabold text-slate-700" dir="ltr">{row.time}</span>
                        <span className="min-w-0 flex-1">
                            <span className="block truncate text-[13px] font-bold text-slate-800">{names[row.nameKey]}</span>
                        </span>
                        <span className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold ring-1 ${row.tone}`}>{row.status}</span>
                        <span className={`hidden shrink-0 items-center gap-1 rounded-full px-2 py-1 text-[11px] font-bold sm:inline-flex ${row.status === m.confirmed ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-400'}`}>
                            <MessageCircle className="h-3 w-3" aria-hidden="true" /> {row.status === m.confirmed ? t.hero.mock.remind : m.sent}
                        </span>
                    </motion.li>
                ))}
            </ul>
        </div>
    );
}

function ChartPanel(props: LandingPageProps) {
    const { t, currency } = props;
    const m = t.hero.mock;
    return (
        <div className="grid gap-4 lg:grid-cols-[1.25fr_1fr]">
            <div className="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-100 flex flex-col justify-between gap-3">
                <MiniFdiChart />
                <a
                    href="#demo-3d"
                    className="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-sky-600"
                >
                    <Box className="h-3.5 w-3.5 text-sky-300" aria-hidden="true" />
                    {t.hero.try3dCta}
                    <ArrowRight className="h-3.5 w-3.5 rtl:rotate-180" aria-hidden="true" />
                </a>
            </div>
            <div>
                <div className="rounded-xl bg-slate-900 p-3 text-white">
                    <div className="mb-2 flex items-center gap-2">
                        <span className="flex h-7 w-7 items-center justify-center rounded-full bg-rose-500">
                            <Mic className="h-3.5 w-3.5" aria-hidden="true" />
                        </span>
                        <span className="text-[11px] font-bold text-rose-300">{m.listening}</span>
                        <Sparkles className="ms-auto h-3.5 w-3.5 text-cyan-300" aria-hidden="true" />
                    </div>
                    <Waveform tone="cyan" />
                    <p className="mt-2 text-[13px] font-medium leading-relaxed text-slate-100" dir="auto">{m.voiceQuote}</p>
                </div>
                <div className="mt-3 rounded-xl bg-white p-3 ring-1 ring-slate-200">
                    <p className="mb-2 text-[11px] font-bold uppercase tracking-wide text-slate-400">{m.planTitle}</p>
                    <div className="flex items-center justify-between text-[13px] font-semibold text-slate-700">
                        <span>{m.crown21}</span>
                        <span dir="ltr">{money(sampleData.money.crownPrice, currency, props.locale)}</span>
                    </div>
                    <div className="mt-1 flex items-center justify-between text-[13px] font-semibold text-slate-700">
                        <span>{m.rct36}</span>
                        <span dir="ltr">{money(sampleData.money.rctPrice, currency, props.locale)}</span>
                    </div>
                    <div className="mt-2 flex items-center justify-between border-t border-dashed border-slate-200 pt-2 text-sm font-extrabold text-slate-900">
                        <span>{m.total}</span>
                        <span dir="ltr">{money(sampleData.money.planTotal, currency, props.locale)}</span>
                    </div>
                </div>
            </div>
        </div>
    );
}

function PaymentsPanel(props: LandingPageProps) {
    const { t, currency } = props;
    const m = t.hero.mock;
    const pct = Math.round((sampleData.money.installmentPaid / sampleData.money.installmentTotal) * 100);
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div className="rounded-xl bg-slate-50 p-3.5 ring-1 ring-slate-100">
                <div className="flex items-start justify-between gap-2">
                    <div>
                        <p className="text-[11px] font-bold uppercase tracking-wide text-slate-400">{m.paid}</p>
                        <p className="dl-display text-2xl font-extrabold text-slate-900" dir="ltr">{money(sampleData.money.paidAmount, currency, props.locale)}</p>
                    </div>
                    <PaidBadge label={m.planTitle.split('—')[0].trim()} />
                </div>
                <div className="mt-3">
                    <div className="mb-1 flex justify-between text-[11px] font-bold text-slate-500">
                        <span>{m.installment}</span>
                        <span dir="ltr">{money(sampleData.money.installmentPaid, currency, props.locale)} / {money(sampleData.money.installmentTotal, currency, props.locale)}</span>
                    </div>
                    <div className="h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow={pct} aria-valuemin={0} aria-valuemax={100}>
                        <motion.div className="h-full rounded-full bg-gradient-to-r from-rose-500 to-rose-400" initial={{ width: 0 }} animate={{ width: `${pct}%` }} transition={{ duration: 0.7 }} />
                    </div>
                </div>
                <p className="mt-3 flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                    <Check className="h-3.5 w-3.5" aria-hidden="true" /> {m.receiptMsg}
                </p>
            </div>
            <div className="rounded-xl bg-white p-3.5 ring-1 ring-slate-200">
                <p className="mb-3 flex items-center gap-1.5 text-[13px] font-extrabold text-slate-800">
                    <FlaskConical className="h-4 w-4 text-rose-500" aria-hidden="true" /> {m.labOrder}
                </p>
                <LabTracker stages={m.labStages} />
            </div>
        </div>
    );
}

export function Hero(props: LandingPageProps) {
    const { t, trialUrl, whatsappUrl } = props;
    const [tab, setTab] = useState<TabId>('chart');
    const tabs: { id: TabId; label: string; icon: typeof Users }[] = [
        { id: 'patients', label: t.hero.tabs.patients, icon: Users },
        { id: 'appointments', label: t.hero.tabs.appointments, icon: CalendarDays },
        { id: 'chart', label: t.hero.tabs.chart, icon: Mic },
        { id: 'payments', label: t.hero.tabs.payments, icon: CreditCard },
    ];
    const panels: Record<TabId, React.ReactNode> = {
        patients: <PatientsPanel {...props} />,
        appointments: <AppointmentsPanel {...props} />,
        chart: <ChartPanel {...props} />,
        payments: <PaymentsPanel {...props} />,
    };

    return (
        <section className="dl-hero-glows relative overflow-hidden" aria-labelledby="dl-hero-title">
            <div className="dl-dot-grid pointer-events-none absolute inset-0" aria-hidden="true" />
            <div className="relative mx-auto max-w-6xl px-4 pb-16 pt-12 sm:px-6 sm:pb-20 sm:pt-16">
                <motion.div initial={{ opacity: 0, y: 24 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.55 }} className="mx-auto max-w-3xl text-center">
                    <span className="inline-flex items-center gap-2 rounded-full border border-cyan-300 bg-cyan-50 px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-sky-700">
                        <span className="dl-live-dot h-1.5 w-1.5 rounded-full bg-sky-500" aria-hidden="true" />
                        {t.hero.badge}
                    </span>
                    <h1 id="dl-hero-title" className="dl-display mt-5 text-[2.1rem] font-extrabold leading-[1.12] text-slate-900 sm:text-5xl lg:text-[3.4rem]">
                        {t.hero.titleA} {t.hero.titleB} <span className="dl-gradient-text">{t.hero.titleC}</span>
                    </h1>
                    <p className="mx-auto mt-4 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">{t.hero.sub}</p>
                    <div className="mt-7 flex flex-wrap items-center justify-center gap-3">
                        <a href={trialUrl} className="dl-btn-rose inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm font-bold text-white sm:text-base">
                            {t.hero.primaryCta}
                            <ArrowRight className="h-4 w-4 rtl:rotate-180" aria-hidden="true" />
                        </a>
                        <a href={whatsappUrl} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-2 rounded-full border border-slate-300 bg-white/90 px-6 py-3 text-sm font-bold text-slate-800 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 sm:text-base">
                            <MessageCircle className="h-4 w-4 text-emerald-600" aria-hidden="true" />
                            {t.hero.secondaryCta}
                        </a>
                    </div>
                    <p className="mt-3 text-xs font-semibold text-slate-500">{t.hero.primaryNote}</p>
                    <ul className="mt-4 flex flex-wrap items-center justify-center gap-x-5 gap-y-1.5 text-xs font-semibold text-slate-500">
                        {t.hero.trust.map((item) => (
                            <li key={item} className="inline-flex items-center gap-1.5">
                                <Check className="h-3.5 w-3.5 text-emerald-500" aria-hidden="true" /> {item}
                            </li>
                        ))}
                    </ul>
                </motion.div>

                <motion.div initial={{ opacity: 0, y: 32 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.6, delay: 0.15 }} className="relative mx-auto mt-10 max-w-4xl">
                    <div className="pointer-events-none absolute -inset-3 rounded-[28px] bg-gradient-to-br from-rose-500/20 via-sky-400/15 to-transparent blur-xl" aria-hidden="true" />
                    <div className="relative overflow-hidden rounded-2xl bg-white shadow-2xl shadow-slate-900/15 ring-1 ring-slate-200">
                        <div className="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-2.5" dir="ltr">
                            <span className="h-2.5 w-2.5 rounded-full bg-rose-400" aria-hidden="true" />
                            <span className="h-2.5 w-2.5 rounded-full bg-amber-400" aria-hidden="true" />
                            <span className="h-2.5 w-2.5 rounded-full bg-emerald-400" aria-hidden="true" />
                            <span className="ms-3 truncate font-mono text-[11px] text-slate-400">medcuraai.com/dental-clinic</span>
                            <span className="ms-auto inline-flex shrink-0 items-center gap-1.5 text-[11px] font-bold text-emerald-600">
                                <span className="dl-live-dot h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true" /> {t.hero.mock.live}
                            </span>
                        </div>
                        <div className="border-b border-slate-100 px-3 py-2 sm:px-4" role="tablist" aria-label={t.hero.mock.clinicName}>
                            <div className="grid grid-cols-2 gap-1.5 sm:flex sm:gap-1">
                                {tabs.map(({ id, label, icon: Icon }) => {
                                    const active = tab === id;
                                    return (
                                        <button
                                            key={id}
                                            id={`dl-hero-tab-${id}`}
                                            type="button"
                                            role="tab"
                                            aria-selected={active}
                                            aria-controls="dl-hero-panel"
                                            onClick={() => setTab(id)}
                                            className={`relative inline-flex items-center justify-center gap-1.5 rounded-full px-3 py-2 text-xs font-bold transition sm:justify-start sm:px-3.5 sm:text-[13px] ${active ? 'text-white' : 'bg-slate-50 text-slate-500 hover:bg-slate-100 hover:text-slate-800 sm:bg-transparent'}`}
                                        >
                                            {active && <motion.span layoutId="dl-hero-tab-pill" className="absolute inset-0 rounded-full bg-gradient-to-r from-rose-500 to-rose-600 shadow-md shadow-rose-500/30" transition={{ type: 'spring', stiffness: 320, damping: 28 }} />}
                                            <Icon className="relative z-10 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                            <span className="relative z-10">{label}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                        <div className="min-h-[300px] p-4 sm:p-5">
                            <AnimatePresence mode="wait">
                                <motion.div key={tab} id="dl-hero-panel" role="tabpanel" aria-labelledby={`dl-hero-tab-${tab}`} initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -8 }} transition={{ duration: 0.22 }}>
                                    {panels[tab]}
                                </motion.div>
                            </AnimatePresence>
                        </div>
                    </div>
                </motion.div>
            </div>
        </section>
    );
}
