export type TopupStatus = 'menunggu' | 'diterima' | 'ditolak';

export type Topup = {
    id: number;
    studentId: number;
    student: string;
    nis: string;
    amount: number;
    transferDate: string;
    senderName: string;
    note: string | null;
    proofUrl: string | null;
    status: TopupStatus;
    statusLabel: string;
    submittedBy: string | null;
    submittedAt: string;
    reviewedBy: string | null;
    reviewedAt: string | null;
    rejectionReason: string | null;
};

export type PocketHistory = {
    id: number;
    type: 'masuk' | 'keluar';
    typeLabel: string;
    amount: number;
    balanceAfter: number;
    description: string | null;
    recordedBy: string | null;
    at: string;
    student?: string;
};

export const topupBadge: Record<TopupStatus, string> = {
    menunggu: 'bg-warning text-warning-foreground',
    diterima: 'bg-success-soft text-primary',
    ditolak: 'bg-danger-soft text-destructive',
};

/** Satu kabar/notifikasi untuk wali. */
export type NewsItem = {
    id: string;
    title: string;
    body: string | null;
    tone: 'success' | 'danger' | 'warning';
    url: string | null;
    time: string;
    read: boolean;
};

export const newsDot: Record<NewsItem['tone'], string> = {
    success: 'bg-primary',
    danger: 'bg-destructive',
    warning: 'bg-amber-600',
};
