/** Server-provided boot data injected by the Blade shell. */
export interface LoginBoot {
    csrf: string;
    status: string | null;
    canResetPassword: boolean;
    forgotUrl: string;
    signupUrl: string;
    appName: string;
}

export interface LoginValues {
    email: string;
    password: string;
    remember: boolean;
}

export type FieldErrors = Partial<Record<'email' | 'password', string[]>>;

declare global {
    interface Window {
        __LOGIN__: LoginBoot;
    }
}
