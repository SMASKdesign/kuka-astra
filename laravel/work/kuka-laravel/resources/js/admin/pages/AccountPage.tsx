import { FormEvent, useState } from 'react';
import { AdminSession, errorMessage, updatePassword } from '../api';
import { PageHeader } from '../components/PageHeader';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { useI18n } from '../i18n';

export function AccountPage({ session }: { session: AdminSession }) {
    const { t } = useI18n();
    const [state, setState] = useState(initialSubmitState);

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = event.currentTarget;
        const data = new FormData(form);
        setState({ busy: true, error: '', success: '' });

        try {
            await updatePassword(
                String(data.get('current_password') ?? ''),
                String(data.get('password') ?? ''),
                String(data.get('password_confirmation') ?? ''),
            );
            form.reset();
            setState({ busy: false, error: '', success: t('account.changed') });
        } catch (error) {
            setState({ busy: false, error: errorMessage(error, t('account.changeFailed')), success: '' });
        }
    }

    return (
        <>
            <PageHeader
                title={t('nav.account.label')}
                description={t('account.description', { username: session.username })}
            />
            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{t('account.newPasswordTitle')}</h2>
                    <p>{t('account.lead')}</p>
                </div>
                <form onSubmit={submit} className="admin-form admin-form--compact">
                    <label>{t('account.currentPassword')}<input name="current_password" type="password" autoComplete="current-password" required /></label>
                    <label>{t('account.newPassword')}<input name="password" type="password" autoComplete="new-password" required /></label>
                    <label>{t('account.newPasswordConfirm')}<input name="password_confirmation" type="password" autoComplete="new-password" required /></label>
                    <StatusMessage state={state} />
                    <div><button type="submit" disabled={state.busy}>{state.busy ? t('account.updating') : t('account.submit')}</button></div>
                </form>
            </section>
        </>
    );
}
