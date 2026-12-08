/** Gerado a partir de app/Data/UserData.php (não editar à mão). */
export type User = App.Data.UserData;

export type Auth = {
    /** `null` para visitantes (páginas públicas). */
    user: User | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
