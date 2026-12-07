/**
 * "Verifikovana firma" badge: an admin checked the company in the APR register.
 * size "sm" is the compact pill for cards and lists.
 */
export default function VerifiedBadge({ size = 'md', className = '' }) {
    const sizing = size === 'sm'
        ? 'text-[11px] px-1.5 py-0.5 gap-0.5'
        : 'text-xs px-2 py-0.5 gap-1';
    const icon = size === 'sm' ? 'w-3 h-3' : 'w-3.5 h-3.5';

    return (
        <span
            className={`inline-flex items-center ${sizing} rounded font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 ${className}`}
            title="Administrator je proverio podatke ove firme u registru APR-a"
        >
            <svg className={icon} viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fillRule="evenodd" d="M10 1.5l2.1 1.5 2.6-.1.8 2.4 2.1 1.6-.8 2.5.8 2.5-2.1 1.6-.8 2.4-2.6-.1L10 17.3l-2.1-1.5-2.6.1-.8-2.4-2.1-1.6.8-2.5-.8-2.5 2.1-1.6.8-2.4 2.6.1L10 1.5zm3.2 6.3a.75.75 0 00-1.1-1l-3 3.3-1.3-1.3a.75.75 0 10-1.1 1.1l1.9 1.8a.75.75 0 001.1 0l3.5-3.9z" clipRule="evenodd" />
            </svg>
            Verifikovana firma
        </span>
    );
}
