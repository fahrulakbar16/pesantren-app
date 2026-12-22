export type User = {
    id: number;
    name: string;
    username: string | null;
    role: Role;
    email: string | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Role = 'superadmin' | 'admin' | 'ustadz' | 'wali';

export type Auth = {
    user: User;
    role: Role | null;
    isAdmin: boolean;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
