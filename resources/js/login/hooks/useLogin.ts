import { useCallback, useState } from 'react';
import type { FieldErrors, LoginValues } from '../types';

interface UseLogin {
    values: LoginValues;
    errors: FieldErrors;
    formError: string | null;
    loading: boolean;
    success: boolean;
    setField: <K extends keyof LoginValues>(key: K, value: LoginValues[K]) => void;
    submit: () => Promise<void>;
}

/**
 * Posts credentials to the standard Laravel Breeze /login endpoint and follows
 * the resulting redirect (dashboard, SMS portal or two-factor challenge).
 */
export function useLogin(csrf: string): UseLogin {
    const [values, setValues] = useState<LoginValues>({ email: '', password: '', remember: false });
    const [errors, setErrors] = useState<FieldErrors>({});
    const [formError, setFormError] = useState<string | null>(null);
    const [loading, setLoading] = useState(false);
    const [success, setSuccess] = useState(false);

    const setField = useCallback(<K extends keyof LoginValues>(key: K, value: LoginValues[K]) => {
        setValues(prev => ({ ...prev, [key]: value }));
        setErrors(prev => ({ ...prev, [key]: undefined }));
        setFormError(null);
    }, []);

    const submit = useCallback(async () => {
        setLoading(true);
        setErrors({});
        setFormError(null);

        try {
            const response = await fetch('/login', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(values),
            });

            if (response.ok) {
                setSuccess(true);
                window.location.assign(response.redirected ? response.url : '/dashboard');
                return;
            }

            if (response.status === 422) {
                const payload = (await response.json()) as { errors?: FieldErrors; message?: string };
                setErrors(payload.errors ?? {});
                if (!payload.errors) setFormError(payload.message ?? 'These credentials do not match our records.');
            } else if (response.status === 419) {
                setFormError('Your session expired. Please refresh the page and try again.');
            } else if (response.status === 429) {
                setFormError('Too many attempts. Please wait a moment and try again.');
            } else {
                setFormError('Something went wrong. Please try again.');
            }
        } catch {
            setFormError('Network error — check your connection and try again.');
        } finally {
            setLoading(false);
        }
    }, [csrf, values]);

    return { values, errors, formError, loading, success, setField, submit };
}
