export type ProjectStatus = 'intake' | 'researching' | 'needs_verification' | 'ready' | 'published';

export type SiteTheme = 'atelier-blush' | 'botanical-linen' | 'monograph-ink';

export interface ProjectSummary {
    id: number;
    uuid: string;
    slug: string | null;
    business_name: string;
    city: string | null;
    status: ProjectStatus;
    theme: SiteTheme;
    sources_count: number;
    facts_count: number;
    unresolved_conflicts_count: number;
    sections_count: number;
    inquiries_count: number;
    published_at: string | null;
    updated_at: string | null;
    public_url: string | null;
}

export interface BusinessSource {
    id: number;
    project_id: number;
    type: 'owner_input' | 'google_business' | 'social_link' | 'website_link' | 'uploaded_file' | 'web_search';
    platform: string | null;
    label: string;
    url: string | null;
    file_path: string | null;
    original_filename: string | null;
    mime_type: string | null;
    file_role: 'logo' | 'hero' | 'gallery' | 'price_list' | 'document' | null;
    scrape_status: 'pending' | 'fetched' | 'blocked_by_platform' | 'failed' | 'manual_fallback';
    scrape_note: string | null;
    raw_content: string | null;
    extracted_data: Record<string, any> | null;
    public_url: string | null;
}

export interface DisambiguationCandidate {
    id: number;
    project_id: number;
    name: string;
    address: string | null;
    category: string | null;
    phone_snippet: string | null;
    summary: string | null;
    source_url: string | null;
    confidence: number;
    is_selected: boolean;
}

export interface BusinessFact {
    id: number;
    project_id: number;
    fact_key: string;
    label: string;
    value_json: Record<string, any>;
    display_value: string;
    source_id: number | null;
    source_label: string;
    source_url: string | null;
    confidence: number;
    verification_status: 'verified' | 'unverified' | 'conflicted' | 'omitted';
}

export interface ConflictCandidate {
    value: string;
    display_value: string;
    source_id: number | null;
    source_label: string;
    source_url: string | null;
}

export interface FactConflict {
    id: number;
    project_id: number;
    fact_key: string;
    label: string;
    candidates_json: ConflictCandidate[];
    status: 'unresolved' | 'resolved';
    resolved_value_json: Record<string, any> | null;
}

export interface VerificationQuestion {
    id: number;
    project_id: number;
    fact_key: string;
    question: string;
    reason: string | null;
    suggested_placeholder: string | null;
    status: 'pending' | 'answered' | 'omitted';
    answer_text: string | null;
}

export interface SectionRevision {
    id: number;
    site_section_id: number;
    version: number;
    content_json: Record<string, any>;
    instruction: string | null;
    change_source: 'ai_initial' | 'ai_regenerate' | 'manual_edit' | 'rollback';
    created_at: string;
}

export interface SiteSection {
    id: number;
    project_id: number;
    section_key: string;
    title: string;
    sort_order: number;
    is_visible: boolean;
    content_json: Record<string, any>;
    cited_fact_ids: number[] | null;
    version: number;
    revisions: SectionRevision[];
}

export interface SiteInquiry {
    id: number;
    project_id: number;
    visitor_name: string;
    visitor_contact: string;
    message: string;
    created_at: string;
}

export interface ProjectFull {
    id: number;
    uuid: string;
    slug: string | null;
    business_name: string | null;
    city: string | null;
    owner_notes: string | null;
    status: ProjectStatus;
    theme: SiteTheme;
    brand_meta: Record<string, any> | null;
    published_at: string | null;
    sources?: BusinessSource[];
    candidates?: DisambiguationCandidate[];
    facts?: BusinessFact[];
    conflicts?: FactConflict[];
    questions?: VerificationQuestion[];
    sections?: SiteSection[];
    inquiries?: SiteInquiry[];
}

export interface SharedPageProps {
    flash?: {
        success?: string | null;
        error?: string | null;
    };
    geminiConfigured?: boolean;
    geminiModel?: string;
}
