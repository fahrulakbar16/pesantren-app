export type ChildSummary = {
    id: number;
    name: string;
    photo_url: string | null;
    nis: string | null;
    classroom: string | null;
    room: string | null;
    status: string;
    attendance: {
        percent: number | null;
        excused: number;
        absent: number;
        total: number;
    };
    lastRecitation: {
        summary: string;
        grade: string;
        gradeLabel: string;
        date: string;
    } | null;
};

export const gradeBadge: Record<string, string> = {
    lancar: 'bg-success-soft text-primary',
    kurang_lancar: 'bg-warning text-warning-foreground',
    ulang: 'bg-danger-soft text-destructive',
};
