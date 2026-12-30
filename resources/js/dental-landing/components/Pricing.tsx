import { useState } from 'react';
import { motion } from 'framer-motion';
import { ArrowRight, BadgeCheck, Check, MessageCircle, UserPlus, Rocket, Upload } from 'lucide-react';
import type { LandingPageProps } from './types';

type PeriodId = 'monthly' | 'six' | 'annual';

const PERIODS: { id: PeriodId; months: number; discount: number }[] = [
    { id: 'monthly', months: 1, discount: 0 },
    { id: 'six', months: 6, discount: 0.08 },
    { id: 'annual', months: 12, discount: 0.16 },
];

export function Onboarding({ t }: LandingPageProps) {
    const icons = [UserPlus, Rocket, Upload];
    return (
        <section className="bg-white py-16 sm:py-20" aria-labelledby="dl-onboarding-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <motion.div initial={{ opacity: 0, y: 20 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ duration: 0.45 }} className="mx-auto max-w-2xl text-center">
                    <span className="inline-flex rounded-full bg-emerald-50 px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-100">{t.onboarding.eyebrow}</span>
                    <h2 id="dl-onboarding-title" className="dl-display mt-4 text-3xl font-extrabold text-slate-900 sm:text-4xl">{t.onboarding.title}</h2>
                </motion.div>
                <div className="relative mt-10 grid gap-4 sm:grid-cols-3 sm:gap-5">
                    <div className="pointer-events-none absolute inset-x-16 top-8 hidden border-t-2 border-dashed border-slate-200 sm:block" aria-hidden="true" />
                    {t.onboarding.steps.map((step, i) => {
                        const Icon = icons[i];
                        return (
                            <motion.div key={step.title} initial={{ opacity: 0, y: 20 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ delay: i * 0.1, duration: 0.4 }} className="relative rounded-3xl border border-slate-200 bg-white p-5 text-center shadow-sm sm:p-6">
                                <span className={`relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl text-white shadow-md ${i === 0 ? 'bg-sky-500 shadow-sky-500/30' : i === 1 ? 'bg-rose-500 shadow-rose-500/30' : 'bg-emerald-500 shadow-emerald-500/30'}`}>
                                    <Icon className="h-6 w-6" aria-hidden="true" />
                                </span>
                                <p className="mt-3 text-xs font-extrabold tracking-widest text-slate-400" dir="ltr">0{i + 1}</p>
                                <h3 className="dl-display mt-1 text-lg font-extrabold text-slate-900">{step.title}</h3>
                                <p className="mt-1.5 text-sm leading-relaxed text-slate-600">{step.body}</p>
                            </motion.div>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

export function Pricing(props: LandingPageProps) {
    const { t, trialUrl, whatsappUrl, monthlyPrice, currency, locale } = props;
    const [periodId, setPeriodId] = useState<PeriodId>('annual');
    const period = PERIODS.find((p) => p.id === periodId) ?? PERIODS[2];
    const perMonth = Math.round(monthlyPrice * (1 - period.discount) * 100) / 100;
    const total = Math.round(perMonth * period.months * 100) / 100;
    const fmt = (n: number) => n.toLocaleString(locale === 'ar' ? 'ar-EG' : 'en-US', { maximumFractionDigits: Number.isInteger(n) ? 0 : 2 });

    const labels: Record<PeriodId, string> = { monthly: t.pricing.monthly, six: t.pricing.sixMonths, annual: t.pricing.annual };

    return (
        <section id="pricing" className="scroll-mt-24 bg-slate-50 py-16 sm:py-20" aria-labelledby="dl-pricing-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <motion.div initial={{ opacity: 0, y: 20 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ duration: 0.45 }} className="mx-auto max-w-2xl text-center">
                    <span className="inline-flex rounded-full bg-rose-50 px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-rose-600 ring-1 ring-rose-100">{t.pricing.eyebrow}</span>
                    <h2 id="dl-pricing-title" className="dl-display mt-4 text-3xl font-extrabold text-slate-900 sm:text-4xl">{t.pricing.title}</h2>
                    <p className="mt-3 text-base leading-relaxed text-slate-600">{t.pricing.sub}</p>
                </motion.div>

                <div className="mt-8 flex justify-center" role="radiogroup" aria-label={t.pricing.title}>
                    <div className="inline-flex flex-wrap justify-center gap-1 rounded-full border border-slate-200 bg-white p-1.5 shadow-sm">
                        {PERIODS.map((p) => {
                            const active = p.id === periodId;
                            return (
                                <button
                                    key={p.id}
                                    type="button"
                                    role="radio"
                                    aria-checked={active}
                                    onClick={() => setPeriodId(p.id)}
                                    className={`relative rounded-full px-4 py-2 text-sm font-bold transition ${active ? 'text-white' : 'text-slate-600 hover:text-slate-900'}`}
                                >
                                    {active && <motion.span layoutId="dl-pricing-pill" className="absolute inset-0 rounded-full bg-slate-900" transition={{ type: 'spring', stiffness: 320, damping: 28 }} />}
                                    <span className="relative z-10">{labels[p.id]}</span>
                                    {p.discount > 0 && (
                                        <span className={`relative z-10 ms-1.5 rounded-full px-1.5 py-0.5 text-[10px] font-extrabold ${active ? 'bg-rose-500 text-white' : 'bg-rose-50 text-rose-600'}`}>
                                            {t.pricing.save} {Math.round(p.discount * 100)}%
                                        </span>
                                    )}
                                </button>
                            );
                        })}
                    </div>
                </div>

                <motion.div initial={{ opacity: 0, y: 24 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ duration: 0.45 }} className="mx-auto mt-8 max-w-2xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
                    <div className="h-1.5 bg-gradient-to-r from-rose-500 via-rose-400 to-sky-400" aria-hidden="true" />
                    <div className="p-6 sm:p-8">
                        <div className="flex flex-wrap items-end justify-between gap-4">
                            <div>
                                <p className="flex flex-wrap items-baseline gap-x-1.5">
                                    <span className="dl-display text-5xl font-extrabold tracking-tight text-slate-900" dir="ltr">{currency}{fmt(perMonth)}</span>
                                    <span className="text-base font-semibold text-slate-400">{t.pricing.perMonth}</span>
                                </p>
                                <p className="mt-1 text-sm font-medium text-slate-500">
                                    {t.pricing.billedEvery} <span dir="ltr">{currency}{fmt(total)}</span> / {period.months === 1 ? t.pricing.month : `${period.months} ${t.pricing.months}`}
                                </p>
                            </div>
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200">
                                <BadgeCheck className="h-4 w-4" aria-hidden="true" /> {labels[periodId]}
                            </span>
                        </div>

                        <ul className="mt-6 grid gap-x-6 gap-y-2.5 sm:grid-cols-2">
                            {t.pricing.features.map((feature) => (
                                <li key={feature} className="flex items-start gap-2 text-sm font-medium text-slate-700">
                                    <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><Check className="h-3 w-3" aria-hidden="true" /></span>
                                    {feature}
                                </li>
                            ))}
                        </ul>

                        <a href={trialUrl} className="dl-btn-rose mt-7 inline-flex w-full items-center justify-center gap-2 rounded-full py-3.5 text-base font-bold text-white">
                            {t.pricing.cta}
                            <ArrowRight className="h-4 w-4 rtl:rotate-180" aria-hidden="true" />
                        </a>
                        <p className="mt-2.5 text-center text-xs font-semibold text-slate-400">{t.pricing.note}</p>
                    </div>
                </motion.div>

                <motion.div initial={{ opacity: 0, y: 20 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ duration: 0.45 }} className="dl-dark-banner mx-auto mt-6 flex max-w-2xl flex-col items-center gap-4 rounded-3xl p-6 text-center text-white sm:flex-row sm:text-start">
                    <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-500 shadow-lg shadow-emerald-500/30">
                        <MessageCircle className="h-6 w-6" aria-hidden="true" />
                    </span>
                    <div className="min-w-0 flex-1">
                        <h3 className="dl-display text-lg font-extrabold">{t.pricing.demoTitle}</h3>
                        <p className="mt-1 text-sm leading-relaxed text-slate-300">{t.pricing.demoBody}</p>
                    </div>
                    <a href={whatsappUrl} target="_blank" rel="noopener noreferrer" className="dl-btn-rose inline-flex shrink-0 items-center gap-2 rounded-full px-5 py-2.5 text-sm font-bold text-white">
                        {t.pricing.demoCta}
                        <ArrowRight className="h-4 w-4 rtl:rotate-180" aria-hidden="true" />
                    </a>
                </motion.div>
            </div>
        </section>
    );
}
