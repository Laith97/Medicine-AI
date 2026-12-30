import { useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { ArrowRight, ChevronDown, Mail, MessageCircle } from 'lucide-react';
import type { LandingPageProps } from './types';

export function Faq({ t }: LandingPageProps) {
    const [openIndex, setOpenIndex] = useState<number | null>(0);
    return (
        <section id="faq" className="scroll-mt-24 bg-white py-16 sm:py-20" aria-labelledby="dl-faq-title">
            <div className="mx-auto max-w-3xl px-4 sm:px-6">
                <motion.div initial={{ opacity: 0, y: 20 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ duration: 0.45 }} className="text-center">
                    <span className="inline-flex rounded-full bg-sky-50 px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-sky-700 ring-1 ring-sky-100">{t.faq.eyebrow}</span>
                    <h2 id="dl-faq-title" className="dl-display mt-4 text-3xl font-extrabold text-slate-900 sm:text-4xl">{t.faq.title}</h2>
                </motion.div>

                <div className="mt-9 space-y-3">
                    {t.faq.items.map((item, i) => {
                        const open = openIndex === i;
                        return (
                            <motion.div key={item.q} initial={{ opacity: 0, y: 12 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ delay: i * 0.04, duration: 0.35 }} className={`overflow-hidden rounded-2xl border bg-white transition ${open ? 'border-rose-200 shadow-md shadow-rose-500/5 ring-1 ring-rose-100' : 'border-slate-200'}`}>
                                <h3>
                                    <button
                                        type="button"
                                        onClick={() => setOpenIndex(open ? null : i)}
                                        aria-expanded={open}
                                        aria-controls={`dl-faq-panel-${i}`}
                                        id={`dl-faq-button-${i}`}
                                        className="flex w-full items-center justify-between gap-3 px-5 py-4 text-start"
                                    >
                                        <span className="dl-display text-[15px] font-extrabold text-slate-900">{item.q}</span>
                                        <ChevronDown className={`h-5 w-5 shrink-0 transition-transform duration-300 ${open ? 'rotate-180 text-rose-500' : 'text-slate-400'}`} aria-hidden="true" />
                                    </button>
                                </h3>
                                <AnimatePresence initial={false}>
                                    {open && (
                                        <motion.div
                                            id={`dl-faq-panel-${i}`}
                                            role="region"
                                            aria-labelledby={`dl-faq-button-${i}`}
                                            initial={{ height: 0, opacity: 0 }}
                                            animate={{ height: 'auto', opacity: 1 }}
                                            exit={{ height: 0, opacity: 0 }}
                                            transition={{ duration: 0.25 }}
                                        >
                                            <p className="px-5 pb-5 text-sm leading-relaxed text-slate-600">{item.a}</p>
                                        </motion.div>
                                    )}
                                </AnimatePresence>
                            </motion.div>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

export function FinalCta(props: LandingPageProps) {
    const { t, trialUrl, whatsappUrl } = props;
    return (
        <section className="bg-white pb-16 pt-2 sm:pb-20" aria-labelledby="dl-final-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <motion.div initial={{ opacity: 0, y: 24 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ duration: 0.5 }} className="dl-dark-banner relative overflow-hidden rounded-[28px] px-6 py-14 text-center text-white shadow-2xl shadow-slate-900/20 sm:px-10">
                    <div className="dl-dot-grid pointer-events-none absolute inset-0 opacity-60" aria-hidden="true" />
                    <div className="relative">
                        <h2 id="dl-final-title" className="dl-display mx-auto max-w-2xl text-3xl font-extrabold leading-tight sm:text-[2.6rem]">
                            {t.finalCta.title}
                        </h2>
                        <p className="mx-auto mt-3 max-w-xl text-base leading-relaxed text-slate-300">{t.finalCta.sub}</p>
                        <div className="mt-7 flex flex-wrap items-center justify-center gap-3">
                            <a href={trialUrl} className="dl-btn-rose inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm font-bold text-white sm:text-base">
                                {t.finalCta.primary}
                                <ArrowRight className="h-4 w-4 rtl:rotate-180" aria-hidden="true" />
                            </a>
                            <a href={whatsappUrl} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-6 py-3 text-sm font-bold text-white backdrop-blur transition hover:bg-white/20 sm:text-base">
                                <MessageCircle className="h-4 w-4 text-emerald-300" aria-hidden="true" />
                                {t.finalCta.secondary}
                            </a>
                        </div>
                    </div>
                </motion.div>
            </div>
        </section>
    );
}

export function Footer(props: LandingPageProps) {
    const { t, logoUrl, contactUrl } = props;
    const year = new Date().getFullYear();
    const email = 'info@medcuraai.com';
    return (
        <footer className="border-t border-slate-200 bg-white" role="contentinfo">
            <div className="mx-auto max-w-6xl px-4 py-12 sm:px-6">
                <div className="grid gap-10 md:grid-cols-[1.4fr_1fr_1fr]">
                    <div>
                        <img src={logoUrl} alt="MedCura AI" className="h-12 w-auto object-contain" width={160} height={48} loading="lazy" />
                        <p className="mt-3 max-w-xs text-sm leading-relaxed text-slate-500">{t.footer.tagline}</p>
                        <p className="mt-3 text-xs font-semibold text-slate-400">{t.footer.madeFor}</p>
                    </div>
                    <nav aria-label={t.footer.explore}>
                        <h3 className="dl-display text-sm font-extrabold text-slate-900">{t.footer.explore}</h3>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li><a href="#features" className="font-medium text-slate-500 transition hover:text-rose-600">{t.footer.features}</a></li>
                            <li><a href="#story" className="font-medium text-slate-500 transition hover:text-rose-600">{t.footer.story}</a></li>
                            <li><a href="#faq" className="font-medium text-slate-500 transition hover:text-rose-600">{t.footer.faq}</a></li>
                        </ul>
                    </nav>
                    <div>
                        <h3 className="dl-display text-sm font-extrabold text-slate-900">{t.footer.support}</h3>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li>
                                <a href={`mailto:${email}`} className="inline-flex items-center gap-1.5 font-medium text-slate-500 transition hover:text-rose-600">
                                    <Mail className="h-3.5 w-3.5" aria-hidden="true" /> <span dir="ltr">{email}</span>
                                </a>
                            </li>
                            <li><a href={contactUrl} className="font-medium text-slate-500 transition hover:text-rose-600">{t.footer.contact}</a></li>
                            <li><a href={props.whatsappUrl} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1.5 font-medium text-slate-500 transition hover:text-emerald-600"><MessageCircle className="h-3.5 w-3.5" aria-hidden="true" /> {t.footer.whatsappLabel}</a></li>
                        </ul>
                    </div>
                </div>
                <div className="mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-6 text-xs font-medium text-slate-400">
                    <p>© {year} MedCura AI. {t.footer.rights}</p>
                    <div className="flex gap-5">
                        <a href="#top" className="transition hover:text-rose-600">{t.footer.privacy}</a>
                        <a href="#top" className="transition hover:text-rose-600">{t.footer.terms}</a>
                    </div>
                </div>
            </div>
        </footer>
    );
}
