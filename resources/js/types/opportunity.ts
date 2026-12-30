export type OpportunitySkill = {
    id: number;
    name: string;
    is_required?: boolean;
};

export type OpportunityCompany = {
    id: number;
    name: string;
    location: string | null;
    is_verified: boolean;
    industry?: string | null;
    website?: string | null;
    description?: string | null;
};

export type OpportunityListItem = {
    id: number;
    title: string;
    slug: string;
    type: string;
    work_mode: string;
    location: string | null;
    salary_min: number | null;
    salary_max: number | null;
    status: string;
    deadline_at: string | null;
    company: OpportunityCompany;
    skills: OpportunitySkill[];
};

export type OpportunityDetail = OpportunityListItem & {
    description: string;
};

export type OpportunityFilters = {
    search: string;
    work_mode: string;
    city: string;
    type: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type PaginatedOpportunities = {
    data: OpportunityListItem[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export type OpportunityApplicationState = {
    hasApplied: boolean;
    appliedStatus: string | null;
    isClosed: boolean;
    isExpired: boolean;
    canApply: boolean;
    existingResumeUrl: string | null;
};
