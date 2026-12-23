export type StaffRole = 'lead' | 'practitioner' | 'owner';

/** A login of the practice side. */
export type Staff = {
    id: number;
    name: string;
    email: string;
    role: StaffRole;
    is_active: boolean;
};

/** Who is logged in. */
export type User = Pick<Staff, 'id' | 'name' | 'email'>;

export type Auth = {
    user: User;
    /** What this login may open. The server checks it too. */
    can: Record<'patients' | 'site' | 'staff', boolean>;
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
