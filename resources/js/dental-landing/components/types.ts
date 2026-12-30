import type { LandingDict, LandingLocale } from '../dentalLandingTranslations';

export interface LandingPageProps {
    locale: LandingLocale;
    t: LandingDict;
    onToggleLocale: () => void;
    trialUrl: string;
    loginUrl: string;
    whatsappUrl: string;
    contactUrl: string;
    monthlyPrice: number;
    currency: string;
    logoUrl: string;
}
