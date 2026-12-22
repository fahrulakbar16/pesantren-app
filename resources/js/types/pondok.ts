export type Option = {
    value: string;
    label: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
    current_page: number;
    last_page: number;
};

/** Identitas pondok yang dibagikan ke semua halaman. */
export type PondokBrand = {
    name: string;
    shortName: string;
    tagline: string | null;
    logoUrl: string | null;
    city: string | null;
};
