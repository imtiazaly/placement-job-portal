export type ProfileCompleteness = {
    percentage: number;
    completed: number;
    total: number;
    missingFields: string[];
};

export type ApplicationTimelineItem = {
    id: number;
    application_id: number;
    opportunity_title: string;
    company_name: string;
    from_status: string | null;
    to_status: string;
    note: string | null;
    created_at: string | null;
};

export type CandidateDashboardStats = {
    profileCompleteness: ProfileCompleteness;
    statusCounts: Record<string, number>;
    totalApplications: number;
    activeApplications: number;
    activeOpportunitiesCount: number;
    recentTimeline: ApplicationTimelineItem[];
};

export type EmployerJobSummary = {
    total: number;
    published: number;
    pending: number;
    closed: number;
};

export type EmployerApplicantSummary = {
    total: number;
    applied: number;
    shortlisted: number;
    interview: number;
    offered: number;
    rejected: number;
    withdrawn: number;
};

export type RecentOpportunityItem = {
    id: number;
    title: string;
    company_name: string;
    status: string;
    applications_count: number;
    deadline_at: string | null;
};

export type EmployerDashboardStats = {
    jobs: EmployerJobSummary;
    applicants: EmployerApplicantSummary;
    companiesCount: number;
    recentOpportunities: RecentOpportunityItem[];
};
