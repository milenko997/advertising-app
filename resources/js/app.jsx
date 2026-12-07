import './bootstrap';

import { createRoot } from 'react-dom/client';
import { createInertiaApp, router } from '@inertiajs/react';

router.on('navigate', () => {
    if (window.gtag && window.gaId) {
        window.gtag('config', window.gaId, { page_path: window.location.pathname });
    }
});

createInertiaApp({
    title: (title) => title ? `${title} | Transporteri` : 'Transporteri',
    // Each page is its own chunk, loaded on first visit, so the first load
    // only downloads the shared code plus the page being opened.
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.jsx');
        const page = pages[`./Pages/${name}.jsx`];
        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }
        return page();
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#6366f1',
    },
});
