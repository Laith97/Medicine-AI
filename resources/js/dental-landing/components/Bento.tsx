import { motion } from 'framer-motion';
import { AlertTriangle, Box, CalendarDays, Check, CreditCard, FileImage, FlaskConical, Lock, MessageCircle, ShieldCheck } from 'lucide-react';
import { BeforeAfterMini, LabTracker } from './Mockups';
import type { LandingPageProps } from './types';

const fadeUp = {
    hidden: { opacity: 0, y: 24 },
    show: (i: number) => ({ opacity: 1, y: 0, transition: { delay: i * 0.08, duration: 0.45 } }),
};

function CardShell({ children, index, className = '' }: { children: React.ReactNode; index: number; className?: string }) {
    return (
        <motion.article variants={fadeUp} custom={index} initial="hidden" whileInView="show" viewport={{ once: true, margin: '-60px' }} className={`rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-lg hover:shadow-slate-900/5 sm:p-6 ${className}`}>
            {children}
        </motion.article>
    );
}

export function Bento(props: LandingPageProps) {
    const { t } = props;
    const [files, appointments, payments, privacy] = t.bento.items;
    const chips = t.bento.chips;

    return (
        <section id="features" className="scroll-mt-24 bg-white py-16 sm:py-20" aria-labelledby="dl-features-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <motion.div initial={{ opacity: 0, y: 20 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ duration: 0.45 }} className="mx-auto max-w-2xl text-center">
                    <span className="inline-flex rounded-full bg-rose-50 px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-rose-600 ring-1 ring-rose-100">{t.bento.eyebrow}</span>
                    <h2 id="dl-features-title" className="dl-display mt-4 text-3xl font-extrabold text-slate-900 sm:text-4xl">{t.bento.title}</h2>
                    <p className="mt-3 text-base leading-relaxed text-slate-600">{t.bento.sub}</p>
                </motion.div>

                <div className="mt-10 grid gap-4 sm:grid-cols-2 sm:gap-5">
                    <CardShell index={0}>
                        <div className="flex items-start gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600"><FileImage className="h-5 w-5" aria-hidden="true" /></span>
                            <div>
                                <h3 className="dl-display text-lg font-extrabold text-slate-900">{files.title}</h3>
                                <p className="mt-1 text-sm leading-relaxed text-slate-600">{files.body}</p>
                            </div>
                        </div>
                        <div className="mt-4 flex flex-wrap gap-1.5">
                            <span className="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-sky-700 ring-1 ring-sky-200"><FileImage className="h-3 w-3" aria-hidden="true" /> {chips.xray}</span>
                            <span className="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-bold text-indigo-700 ring-1 ring-indigo-200"><Box className="h-3 w-3" aria-hidden="true" /> {chips.scan3d}</span>
                            <span className="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 ring-1 ring-rose-200"><AlertTriangle className="h-3 w-3" aria-hidden="true" /> {chips.allergy}</span>
                        </div>
                        <div className="mt-4">
                            <BeforeAfterMini beforeLabel={t.hero.mock.before} afterLabel={t.hero.mock.after} hint={chips.sliderHint} />
                        </div>
                    </CardShell>

                    <CardShell index={1}>
                        <div className="flex items-start gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600"><CalendarDays className="h-5 w-5" aria-hidden="true" /></span>
                            <div>
                                <h3 className="dl-display text-lg font-extrabold text-slate-900">{appointments.title}</h3>
                                <p className="mt-1 text-sm leading-relaxed text-slate-600">{appointments.body}</p>
                            </div>
                        </div>
                        <ul className="mt-4 space-y-2">
                            {[
                                { time: '10:00', name: props.locale === 'ar' ? 'أحمد خالد' : 'Ahmad Khaled', status: chips.statusInClinic, tone: 'bg-rose-50 text-rose-700 ring-rose-200' },
                                { time: '11:00', name: props.locale === 'ar' ? 'ليان حداد' : 'Layan Haddad', status: chips.statusConfirmed, tone: 'bg-sky-50 text-sky-700 ring-sky-200' },
                            ].map((row) => (
                                <li key={row.time} className="flex items-center gap-2.5 rounded-xl bg-slate-50 px-3 py-2.5 ring-1 ring-slate-100">
                                    <span className="text-xs font-extrabold text-slate-700" dir="ltr">{row.time}</span>
                                    <span className="min-w-0 flex-1 truncate text-[13px] font-bold text-slate-800">{row.name}</span>
                                    <span className={`rounded-full px-2 py-0.5 text-[11px] font-bold ring-1 ${row.tone}`}>{row.status}</span>
                                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-2 py-1 text-[11px] font-bold text-white"><MessageCircle className="h-3 w-3" aria-hidden="true" /> WhatsApp</span>
                                </li>
                            ))}
                        </ul>
                        <div className="mt-3 flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                            <Check className="h-3.5 w-3.5" aria-hidden="true" /> {t.journey.cards.synced}
                        </div>
                    </CardShell>

                    <CardShell index={2}>
                        <div className="flex items-start gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><CreditCard className="h-5 w-5" aria-hidden="true" /></span>
                            <div>
                                <h3 className="dl-display text-lg font-extrabold text-slate-900">{payments.title}</h3>
                                <p className="mt-1 text-sm leading-relaxed text-slate-600">{payments.body}</p>
                            </div>
                        </div>
                        <div className="mt-4 rounded-xl bg-slate-50 p-3.5 ring-1 ring-slate-100">
                            <div className="mb-1 flex justify-between text-[11px] font-bold text-slate-500">
                                <span>{t.hero.mock.installment}</span>
                                <span>{chips.cardsAccepted}</span>
                            </div>
                            <div className="h-2 overflow-hidden rounded-full bg-slate-200">
                                <motion.div className="h-full bg-gradient-to-r from-emerald-500 to-emerald-400" initial={{ width: 0 }} whileInView={{ width: '66%' }} viewport={{ once: true }} transition={{ duration: 0.8 }} />
                            </div>
                            <p className="mt-2.5 flex items-center gap-1.5 text-xs font-semibold text-emerald-600"><MessageCircle className="h-3.5 w-3.5" aria-hidden="true" /> {t.hero.mock.receiptMsg}</p>
                        </div>
                        <div className="mt-4 rounded-xl bg-white p-3.5 ring-1 ring-slate-200">
                            <p className="mb-3 flex items-center gap-1.5 text-[13px] font-extrabold text-slate-800"><FlaskConical className="h-4 w-4 text-rose-500" aria-hidden="true" /> {t.hero.mock.labOrder}</p>
                            <LabTracker stages={t.hero.mock.labStages} />
                        </div>
                    </CardShell>

                    <CardShell index={3}>
                        <div className="flex items-start gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-white"><ShieldCheck className="h-5 w-5" aria-hidden="true" /></span>
                            <div>
                                <h3 className="dl-display text-lg font-extrabold text-slate-900">{privacy.title}</h3>
                                <p className="mt-1 text-sm leading-relaxed text-slate-600">{privacy.body}</p>
                            </div>
                        </div>
                        <ul className="mt-4 space-y-2.5">
                            {[
                                { icon: Lock, label: chips.encrypted },
                                { icon: ShieldCheck, label: chips.ownerOnly },
                                { icon: Check, label: chips.xray },
                            ].map(({ icon: Icon, label }) => (
                                <li key={label} className="flex items-center gap-2.5 rounded-xl bg-slate-50 px-3 py-2.5 text-[13px] font-bold text-slate-700 ring-1 ring-slate-100">
                                    <Icon className="h-4 w-4 text-rose-500" aria-hidden="true" /> {label}
                                </li>
                            ))}
                        </ul>
                    </CardShell>
                </div>
            </div>
        </section>
    );
}
