// Mirrors Password::defaults() in AppServiceProvider: min 10, mixed case, numbers.
// (The "not found in a data breach" check can only run on the server.)
const RULES = [
    { label: 'Najmanje 10 karaktera', test: (v) => v.length >= 10 },
    { label: 'Veliko slovo',          test: (v) => /\p{Lu}/u.test(v) },
    { label: 'Malo slovo',            test: (v) => /\p{Ll}/u.test(v) },
    { label: 'Broj',                  test: (v) => /\d/.test(v) },
];

export function passwordMeetsRequirements(value) {
    return RULES.every((r) => r.test(value ?? ''));
}

export default function PasswordRequirements({ value = '' }) {
    return (
        <ul className="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 text-xs" aria-label="Uslovi za lozinku">
            {RULES.map((rule) => {
                const ok = rule.test(value);
                return (
                    <li
                        key={rule.label}
                        className={`flex items-center gap-1.5 ${ok ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-neutral-400'}`}
                    >
                        <svg className="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            {ok
                                ? <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M5 13l4 4L19 7" />
                                : <circle cx="12" cy="12" r="4" strokeWidth={2} />}
                        </svg>
                        <span>{rule.label}</span>
                        <span className="sr-only">{ok ? '(ispunjeno)' : '(nije ispunjeno)'}</span>
                    </li>
                );
            })}
        </ul>
    );
}
