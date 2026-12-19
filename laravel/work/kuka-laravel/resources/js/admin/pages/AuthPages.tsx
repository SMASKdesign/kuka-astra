import { FormEvent, useState } from 'react';
import { errorMessage, login } from '../api';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { LanguageSwitch, useI18n } from '../i18n';

function AuthFrame({ title, children }: { title: string; children: React.ReactNode }) {
    return (
        <main className="admin-auth">
            {/* ログイン前でも言語を選べるよう、画面右上に置く。 */}
            <LanguageSwitch className="admin-auth__language" />
            <section className="admin-auth__panel" aria-labelledby="admin-auth-title">
                <p className="admin-eyebrow">KUKA PRECIOUS METALS</p>
                <h1 id="admin-auth-title">{title}</h1>
                {children}
            </section>
        </main>
    );
}

export function LoginPage() {
    const [state, setState] = useState(initialSubmitState);
    const { t } = useI18n();

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        setState({ busy: true, error: '', success: '' });

        try {
            await login(String(form.get('username') ?? ''), String(form.get('password') ?? ''), form.get('remember') === 'on');
            window.location.assign('/admin');
        } catch (error) {
            setState({ busy: false, error: errorMessage(error, t('auth.failed')), success: '' });
        }
    }

    return (
        <AuthFrame title={t('auth.title')}>
            <form onSubmit={submit} className="admin-form">
                <label>{t('auth.loginId')}<input name="username" type="text" autoComplete="username" autoCapitalize="none" spellCheck={false} required /></label>
                <label>{t('auth.password')}<input name="password" type="password" autoComplete="current-password" required /></label>
                <label className="admin-checkbox"><input name="remember" type="checkbox" />{t('auth.remember')}</label>
                <StatusMessage state={state} />
                <button type="submit" disabled={state.busy}>{state.busy ? t('auth.checking') : t('auth.submit')}</button>
            </form>
        </AuthFrame>
    );
}
