import { useI18n } from '../i18n';

type Props = {
    open: boolean;
    title: string;
    description: string;
    confirmLabel: string;
    onCancel: () => void;
    onConfirm: () => void;
};

export function ConfirmDialog({ open, title, description, confirmLabel, onCancel, onConfirm }: Props) {
    const { t } = useI18n();

    if (!open) return null;

    return (
        <div className="admin-dialog" role="dialog" aria-modal="true" aria-labelledby="admin-dialog-title">
            <button type="button" className="admin-dialog__backdrop" aria-label={t('common.close')} onClick={onCancel} />
            <div className="admin-dialog__panel">
                <h2 id="admin-dialog-title">{title}</h2>
                <p>{description}</p>
                <div className="admin-actions">
                    <button type="button" className="admin-button--secondary" onClick={onCancel}>{t('common.cancel')}</button>
                    <button type="button" className="admin-button--danger" onClick={onConfirm}>{confirmLabel}</button>
                </div>
            </div>
        </div>
    );
}
