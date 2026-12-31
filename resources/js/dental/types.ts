export type ToothStatus = 'planned' | 'in_progress' | 'completed';

export type ToothFindingType = 'decay' | 'missing' | 'old_work';

export interface DentalProcedure {
    id: number;
    name_en: string;
    name_ar: string;
    name: string;
    category: string;
    default_price: number;
    color_code: string;
}

export interface ToothRecord {
    id: number;
    tooth_number: number;
    surface: string | null;
    procedure_id: number | null;
    procedure_name: string;
    procedure_category?: string | null;
    color_code: string;
    status: ToothStatus;
    phase?: 1 | 2 | 3;
    price: number;
    shade: string | null;
    notes: string | null;
    created_at?: string;
}

export interface TreatmentPlanSummary {
    id: number;
    title: string;
    option_label: string;
    option_group_id: string | null;
    status: string;
    is_accepted: boolean;
    total_amount: number;
    discount_amount: number;
    net_amount: number;
    items_count: number;
}

export interface ToothFinding {
    id: number;
    tooth_number: number;
    finding_type: ToothFindingType;
    surface: string | null;
    notes: string | null;
    created_at?: string;
}

export interface DentalScan3D {
    id: number;
    title: string;
    format: 'stl' | 'ply' | 'obj';
    url: string;
    taken_at: string | null;
    notes: string | null;
}

export interface VoiceToothAction {
    selected?: boolean;
    tooth_number: number;
    procedure_id: number | null;
    procedure_name: string;
    price: number;
    shade: string | null;
    surface: string | null;
    status: ToothStatus;
    notes: string;
}

export interface LabOrderDraft {
    tooth_number: number | null;
    material: string;
    shade: string | null;
    lab_name?: string;
    lab_whatsapp?: string;
    due_date?: string;
    notes: string;
}

export interface CreatedLabOrderSummary {
    id: number;
    public_token: string;
    tracking_url: string;
    whatsapp_url: string;
    status: string;
}

export interface VoiceApplyPayload {
    teeth_actions: Omit<VoiceToothAction, 'selected'>[];
    allergies: string[];
    lab_order_draft?: LabOrderDraft;
}

export interface VoiceParseResult {
    transcript: string;
    teeth_actions: VoiceToothAction[];
    allergies: string[];
    lab_order_draft: LabOrderDraft | null;
    used_fallback?: boolean;
}

export interface ChartState {
    locale: 'en' | 'ar';
    currency: string;
    patient: {
        id: number;
        name: string;
        phone: string | null;
        date_of_birth?: string | null;
        age?: number | null;
        allergies: string[];
        medical_red_flags?: string[];
    };
    chart: {
        id: number;
        dentition_type: 'adult' | 'deciduous';
        notes: string | null;
    };
    plan: {
        id: number;
        title: string;
        option_label?: string;
        option_group_id?: string | null;
        status: string;
        is_accepted?: boolean;
        total_amount: number;
        discount_amount: number;
        net_amount: number;
    };
    plans?: TreatmentPlanSummary[];
    phase_totals?: Record<string, number>;
    installments_summary: {
        count: number;
        paid_total: number;
        remaining_total: number;
    };
    procedures: DentalProcedure[];
    records: ToothRecord[];
    findings?: ToothFinding[];
    finding_types?: ToothFindingType[];
    scans_3d?: DentalScan3D[];
    shades: string[];
    surfaces: string[];
    endpoints: {
        state: string;
        storeRecord: string;
        updateRecordBase: string;
        storeFinding?: string;
        deleteFindingBase?: string;
        chartSettings: string;
        syncInstallments: string;
        createPlanOption?: string;
        acceptPlanBase?: string;
        voiceParse: string;
        voiceApply: string;
        labOrderStore: string;
        printTreatmentPlan?: string;
        comparePlansUrl?: string;
        patientProfileUrl?: string;
        financeUrl: string;
        settingsUrl?: string;
    };
}
