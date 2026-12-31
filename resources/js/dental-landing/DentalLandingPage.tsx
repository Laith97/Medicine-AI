import { useCallback, useEffect, useMemo, useState } from 'react';
import { dentalLandingTranslations, type LandingLocale } from './dentalLandingTranslations';
import { Navbar } from './components/Navbar';
import { Hero } from './components/Hero';
import { Dental3DShowcase } from './components/Dental3DShowcase';
import { Bento } from './components/Bento';
import { Journey } from './components/Journey';
import { Onboarding } from './components/Pricing';
import { Faq, FinalCta, Footer } from './components/Closing';

export interface DentalLandingRootProps {
    trialUrl: string;
    loginUrl: string;
    whatsappUrl: string;
    contactUrl: string;
    monthlyPrice: number;
    currency: string;
    logoUrl: string;
}

const STORAGE_KEY = 'medcura-dental-landing-lang';

function initialLocale(): LandingLocale {
    const fromQuery = new URLSearchParams(window.location.search).get('lang');
    if (fromQuery === 'ar' || fromQuery === 'en') return fromQuery;
    try {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        if (saved === 'ar' || saved === 'en') return saved;
    } catch {
        // storage unavailable — fall through to browser language
    }
    return window.navigator.language.toLowerCase().startsWith('ar') ? 'ar' : 'en';
}

export default function DentalLandingPage(props: DentalLandingRootProps) {
    const [locale, setLocale] = useState<LandingLocale>(() => initialLocale());
    const t = useMemo(() => dentalLandingTranslations[locale], [locale]);

    useEffect(() => {
        document.documentElement.lang = locale;
        document.documentElement.dir = t.dir;
        document.documentElement.classList.add('dental-landing-html');
        document.body.classList.add('dental-landing-body');
        document.body.dataset.dlLocale = locale;
        document.title = locale === 'ar' ? 'ميّدكورا لطب الأسنان — عيادتك كلها بشاشة وحدة' : 'MedCura Dental — Your entire clinic, powered by your voice';
        try {
            window.localStorage.setItem(STORAGE_KEY, locale);
        } catch {
            // ignore storage errors
        }
    }, [locale, t]);

    const toggleLocale = useCallback(() => {
        setLocale((current) => (current === 'en' ? 'ar' : 'en'));
    }, []);

    const pageProps = { ...props, locale, t, onToggleLocale: toggleLocale };

    return (
        <div id="top" className={`dental-landing-root dl-font-en min-h-screen bg-white text-slate-900 ${locale === 'ar' ? 'text-right' : 'text-left'}`}>
            <Navbar {...pageProps} />
            <main>
                <Hero {...pageProps} />
                <Dental3DShowcase {...pageProps} />
                <Bento {...pageProps} />
                <Journey {...pageProps} />
                <Onboarding {...pageProps} />
                <Faq {...pageProps} />
                <FinalCta {...pageProps} />
            </main>
            <Footer {...pageProps} />
        </div>
    );
}
