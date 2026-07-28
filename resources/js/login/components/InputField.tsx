import type { InputHTMLAttributes, ReactNode } from 'react';
import type { LucideIcon } from 'lucide-react';

export interface InputFieldProps extends InputHTMLAttributes<HTMLInputElement> {
    id: string;
    label: string;
    icon: LucideIcon;
    error?: string;
    /** Optional right-side adornment (e.g. the password visibility toggle). */
    trailing?: ReactNode;
}

/**
 * Glass input with a leading icon, animated focus underline and accessible
 * error messaging.
 */
export function InputField({ id, label, icon: Icon, error, trailing, className = '', ...props }: InputFieldProps) {
    const errorId = `${id}-error`;

    return (
        <div>
            <label htmlFor={id} className="sr-only">{label}</label>
            <div className="group relative">
                <Icon
                    aria-hidden="true"
                    className="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-gray-500 transition-colors duration-200 group-focus-within:text-emerald-400"
                />
                <input
                    id={id}
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? errorId : undefined}
                    placeholder={label}
                    className={`w-full rounded-xl border bg-white/[0.04] py-3 pl-12 text-sm text-white placeholder-gray-500 outline-none transition-all duration-200
                        focus:bg-white/[0.07] focus:ring-2
                        ${trailing ? 'pr-12' : 'pr-4'}
                        ${error
                            ? 'border-rose-400/60 focus:border-rose-400/70 focus:ring-rose-400/20'
                            : 'border-white/10 focus:border-emerald-400/50 focus:ring-emerald-400/25'}
                        ${className}`}
                    {...props}
                />
                {trailing}
                {/* Animated focus underline: emerald → gold */}
                <span
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-x-4 bottom-0 h-px origin-center scale-x-0 bg-gradient-to-r from-emerald-400 via-gold-soft to-emerald-400 transition-transform duration-300 group-focus-within:scale-x-100"
                />
            </div>
            {error && (
                <p id={errorId} role="alert" className="mt-1.5 text-xs text-rose-300">{error}</p>
            )}
        </div>
    );
}
