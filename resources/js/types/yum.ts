export interface CompanyProfile {
    company_name: string;
    rc_number?: string;
    tagline: string;
    email: string;
    phone: string;
    whatsapp_number: string;
    address: string;
    website_url: string;
    logo_path: string | null;
    meta_title: string;
    meta_description: string;
}

export interface VisitorCurrency {
    code: 'NGN' | 'USD';
    symbol: '₦' | '$';
    isNigeria: boolean;
    country: string;
}

export interface ServiceItem {
    id: number;
    service_category_id: number;
    name: string;
    slug: string;
    short_description: string | null;
    description: string | null;
    business_problems: string[] | null;
    benefits: string[] | null;
    scope: string[] | null;
    pricing_method: string;
    default_price: string | null;
    usd_price: string | null;
    currency: string;
    estimated_duration: string | null;
    is_featured: boolean;
    is_active: boolean;
    sort_order: number;
    internal_notes?: string | null;
    category?: ServiceCategoryItem;
}

export interface ServiceCategoryItem {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string | null;
    sort_order: number;
    is_active: boolean;
    services?: ServiceItem[];
}

export interface PortfolioItem {
    id: number;
    title: string;
    slug: string;
    client_name: string;
    is_client_confidential?: boolean;
    category: string;
    summary: string | null;
    challenge?: string | null;
    solution?: string | null;
    technologies: string[];
    featured_image?: string | null;
    gallery?: string[];
    completion_date: string | null;
    project_url?: string | null;
    is_featured?: boolean;
    status?: string;
}

export interface BlogPostItem {
    id: number;
    title: string;
    slug: string;
    category: string;
    tags?: string[] | null;
    excerpt: string | null;
    content?: string;
    featured_image?: string | null;
    is_featured?: boolean;
    status?: string;
    published_at: string | null;
    meta_title?: string | null;
    meta_description?: string | null;
    author?: { id: number; name: string } | null;
}

export interface TestimonialItem {
    id: number;
    client_name: string;
    company_name: string | null;
    role: string | null;
    quote: string;
    rating: number;
}

export interface LeadItem {
    id: number;
    reference_number: string;
    name: string;
    email: string;
    phone: string | null;
    whatsapp_number: string | null;
    organization: string | null;
    service_id: number | null;
    service?: { id: number; name: string } | null;
    enquiry_type: string;
    description: string;
    source: string;
    priority: string;
    status: string;
    assigned_to: number | null;
    assignee?: { id: number; name: string } | null;
    follow_up_date: string | null;
    converted_client_id?: number | null;
    internal_notes: string | null;
    created_at: string;
}
