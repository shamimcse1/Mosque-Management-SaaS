import { useState } from 'react';
import { Eye, EyeOff, Lock } from 'lucide-react';
import { InputField, type InputFieldProps } from './InputField';

type PasswordFieldProps = Omit<InputFieldProps, 'icon' | 'type' | 'trailing'>;

/** Password input with an accessible show/hide toggle. */
export function PasswordField(props: PasswordFieldProps) {
    const [visible, setVisible] = useState(false);
    const Toggle = visible ? EyeOff : Eye;

    return (
        <InputField
            {...props}
            icon={Lock}
            type={visible ? 'text' : 'password'}
            trailing={
                <button
                    type="button"
                    onClick={() => setVisible(v => !v)}
                    aria-label={visible ? 'Hide password' : 'Show password'}
                    aria-pressed={visible}
                    className="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-gray-500 transition-colors hover:text-gray-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400/50"
                >
                    <Toggle aria-hidden="true" className="h-[18px] w-[18px]" />
                </button>
            }
        />
    );
}
