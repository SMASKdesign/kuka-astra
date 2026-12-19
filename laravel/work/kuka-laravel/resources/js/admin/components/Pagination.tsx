import { useI18n } from '../i18n';

type Props = { page: number; lastPage: number; total: number; onChange: (page: number) => void };

export function Pagination({ page, lastPage, total, onChange }: Props) {
    const { t } = useI18n();

    if (total === 0) return null;

    return (
        <div className="admin-pagination">
            <span>{t('common.pageStatus', { total, page, lastPage })}</span>
            <div>
                <button type="button" className="admin-button--secondary" disabled={page <= 1} onClick={() => onChange(page - 1)}>{t('common.previous')}</button>
                <button type="button" className="admin-button--secondary" disabled={page >= lastPage} onClick={() => onChange(page + 1)}>{t('common.next')}</button>
            </div>
        </div>
    );
}
