import { useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { ArrowRight, Globe, Menu, X } from 'lucide-react';
import type { LandingPageProps } from './types';

export function Navbar({ locale, t, onToggleLocale, trialUrl, loginUrl, logoUrl }: LandingPageProps) {
    const [open, setOpen] = useState(false);
    const links = [
        { href: '#demo-3d', label: t.nav.demo3d },
        { href: '#features', label: t.nav.features },
        { href: '#story', label: t.nav.story },
        { href: '#faq', label: t.nav.faq },
    ];

    return (
        <header className="sticky top-0 z-50 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
            <nav className="mx-auto flex h-[68px] max-w-6xl items-center justify-between gap-3 px-4 sm:px-6" aria-label="MedCura Dental">
                <a href="#top" className="flex shrink-0 items-center gap-2.5">
                    <span className="flex h-11 items-center rounded-xl bg-white px-2 ring-1 ring-slate-200">
                        <img src={logoUrl} alt="MedCura AI" className="h-9 w-auto max-w-[150px] object-contain" width={150} height={36} />
                    </span>
                    <span className="hidden leading-tight min-[420px]:block">
                        <span className="dl-display block text-[15px] font-extrabold text-slate-900">MedCura Dental</span>
                        <span className="block text-[11px] font-medium text-slate-500">{t.brandTagline}</span>
                    </span>
                </a>

                <ul className="hidden items-center gap-7 lg:flex">
                    {links.map((link) => (
                        <li key={link.href}>
                            <a href={link.href} className="text-sm font-semibold text-slate-600 transition hover:text-rose-600">
                                {link.label}
                            </a>
                        </li>
                    ))}
                </ul>

                <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                    <button
                        type="button"
                        onClick={onToggleLocale}
                        aria-label={t.nav.toggleLabel}
                        className="inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-rose-300 hover:text-rose-600"
                    >
                        <Globe className="h-3.5 w-3.5" aria-hidden="true" />
                        {locale === 'en' ? 'عربي' : 'EN'}
                    </button>
                    <a href={loginUrl} className="hidden text-sm font-semibold text-slate-700 transition hover:text-rose-600 md:block">
                        {t.nav.login}
                    </a>
                    <a href={trialUrl} className="dl-btn-rose hidden items-center gap-1.5 rounded-full px-4 py-2 text-sm font-bold text-white sm:inline-flex">
                        {t.nav.trial}
                        <ArrowRight className="h-4 w-4 rtl:rotate-180" aria-hidden="true" />
                    </a>
                    <button type="button" className="rounded-lg border border-slate-300 p-2 text-slate-700 lg:hidden" onClick={() => setOpen((v) => !v)} aria-expanded={open} aria-label={open ? t.nav.closeLabel : t.nav.menuLabel}>
                        {open ? <X className="h-5 w-5" aria-hidden="true" /> : <Menu className="h-5 w-5" aria-hidden="true" />}
                    </button>
                </div>
            </nav>

            <AnimatePresence>
                {open && (
                    <motion.div initial={{ height: 0, opacity: 0 }} animate={{ height: 'auto', opacity: 1 }} exit={{ height: 0, opacity: 0 }} transition={{ duration: 0.22 }} className="overflow-hidden border-t border-slate-100 lg:hidden">
                        <ul className="space-y-1 px-4 py-4">
                            {links.map((link) => (
                                <li key={link.href}>
                                    <a href={link.href} onClick={() => setOpen(false)} className="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-rose-50 hover:text-rose-600">
                                        {link.label}
                                    </a>
                                </li>
                            ))}
                            <li className="flex gap-2 pt-2">
                                <a href={loginUrl} className="flex-1 rounded-full border border-slate-300 px-4 py-2.5 text-center text-sm font-bold text-slate-700">
                                    {t.nav.login}
                                </a>
                                <a href={trialUrl} className="dl-btn-rose flex-1 rounded-full px-4 py-2.5 text-center text-sm font-bold text-white">
                                    {t.nav.trial}
                                </a>
                            </li>
                        </ul>
                    </motion.div>
                )}
            </AnimatePresence>
        </header>
    );
}
