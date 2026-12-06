import type { RoleSlug } from './models';

export type User = {
    id: number;
    name: string;
    email: string;
    initials: string;
    role: RoleSlug;
    role_label: string;
    two_factor_enabled: boolean;
    avatar?: string;
};

export type Auth = {
    user: User;
    can: {
        admin?: boolean;
        create_project?: boolean;
    };
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
