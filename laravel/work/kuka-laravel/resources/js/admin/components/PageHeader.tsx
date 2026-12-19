import type { ReactNode } from 'react';
import { useI18n } from '../i18n';

type PageHeaderProps = {
    title: string;
    description: string;
    status?: ReactNode;
};

export function PageHeader({ title, description, status }: PageHeaderProps) {
    const { t } = useI18n();

    return (
        <header className="admin-pageHeader" aria-label={t('pageHeader.overview', { title })}>
            <div className="admin-pageHeader__intro">
                <p>{description}</p>
                {status}
            </div>
        </header>
    );
}
