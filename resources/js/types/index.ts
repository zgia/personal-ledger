export interface AuthUser {
    id: number;
    name: string;
    username: string;
}

export interface LedgerSummary {
    id: number;
    name: string;
    default_currency: string;
    is_default: boolean;
    role: 'owner' | 'editor' | 'viewer';
    can_write: boolean;
    owner: { id: number; name: string; username: string };
}

export interface Category {
    id: number;
    name: string;
    icon: string;
    color: string;
    sort: number;
    is_active: boolean;
    transactions_count?: number;
}

export interface TransactionItem {
    id: number;
    occurred_on: string;
    project: string;
    amount: number;
    currency: string;
    remark: string | null;
    category_id: number;
    category: Category;
    created_at: string;
}

export interface TransactionSummary {
    totals: Record<string, number>;
    count: number;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface TransactionPagination {
    data: TransactionItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}

export interface TransactionFilters {
    currency?: string;
    from?: string;
    to?: string;
    category_id?: string;
    search?: string;
    sort?: 'date_desc' | 'date_asc' | 'amount_desc' | 'amount_asc';
}

export interface PageProps {
    [key: string]: unknown;
    auth: {
        user: AuthUser | null;
    };
    ledgers: LedgerSummary[];
    currentLedger: LedgerSummary | null;
    flash: {
        success: string | null;
        error: string | null;
    };
    appName: string;
    currencySymbols: Record<string, string>;
}

export interface DailyTotal {
    date: string;
    total: number;
    count: number;
}

export interface CategoryBreakdown {
    category_id: number | null;
    name: string;
    icon: string;
    color: string;
    total: number;
    count: number;
    percentage: number;
}

export interface ProjectBreakdown {
    project: string;
    total: number;
    count: number;
}

export type RecentTransaction = TransactionItem;

export interface MonthComparison {
    current: number;
    previous: number;
    percentage: number | null;
}

export interface DashboardProps extends PageProps {
    currency: string;
    currencies: string[];
    period: { start: string; end: string; label: string };
    summary: {
        monthTotal: number;
        todayTotal: number;
        dailyAverage: number;
        monthCount: number;
        elapsedDays: number;
    };
    dailyTrend: DailyTotal[];
    categoryBreakdown: CategoryBreakdown[];
    recentTransactions: RecentTransaction[];
    hasAnyTransactions: boolean;
    canWrite: boolean;
}
