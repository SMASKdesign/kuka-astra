import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import '../css/admin.css';
import AdminApp from './admin/AdminApp';
import { I18nProvider } from './admin/i18n';

const container = document.getElementById('admin-app');

if (!container) {
    throw new Error('Admin application root was not found.');
}

createRoot(container).render(
    <StrictMode>
        <I18nProvider>
            <AdminApp />
        </I18nProvider>
    </StrictMode>,
);
