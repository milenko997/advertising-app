// Google requires this notice when the reCAPTCHA badge is hidden
// (app.blade.php hides .grecaptcha-badge). Rendered only when reCAPTCHA is active.
export default function RecaptchaNotice({ className = '' }) {
    if (typeof window === 'undefined' || !window.recaptchaSiteKey) return null;

    const link = 'underline hover:text-gray-600 dark:hover:text-neutral-300';

    return (
        <p className={`text-[11px] leading-snug text-gray-400 dark:text-neutral-500 ${className}`}>
            Ova forma je zaštićena reCAPTCHA sistemom i primenjuju se Google{' '}
            <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer" className={link}>Politika privatnosti</a>{' '}i{' '}
            <a href="https://policies.google.com/terms" target="_blank" rel="noopener noreferrer" className={link}>Uslovi korišćenja</a>.
        </p>
    );
}
