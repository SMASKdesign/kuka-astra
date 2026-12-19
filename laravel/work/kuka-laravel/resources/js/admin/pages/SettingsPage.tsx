import { FormEvent, useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { SiteSettings, errorMessage, fetchSettings, saveSettings, sendSettingsTestMail } from '../api';
import { PageHeader } from '../components/PageHeader';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { type MessageKey, serverMessage, useI18n } from '../i18n';

type MailStatus = Pick<SiteSettings, 'smtp_password_configured' | 'smtp_configured' | 'contact_sending_ready'>;
type FormValues = Omit<SiteSettings, 'updated_at' | keyof MailStatus>;
type Field = { key: keyof FormValues; labelKey: MessageKey; hintKey?: MessageKey; type?: string; wide?: boolean; multiline?: boolean; maxLength?: number };

const COMPANY_FIELDS: Field[] = [
    { key: 'company_name', labelKey: 'settings.field.company_name' },
    { key: 'representative', labelKey: 'settings.field.representative' },
    { key: 'founded_on', labelKey: 'settings.field.founded_on', type: 'date' },
    { key: 'capital_yen', labelKey: 'settings.field.capital_yen', type: 'number', hintKey: 'settings.hint.capital_yen' },
    { key: 'corporate_number', labelKey: 'settings.field.corporate_number', maxLength: 13, hintKey: 'settings.hint.corporate_number' },
    { key: 'business_description', labelKey: 'settings.field.business_description', wide: true, multiline: true },
    { key: 'address', labelKey: 'settings.field.address', wide: true },
    { key: 'phone', labelKey: 'settings.field.phone' },
    { key: 'business_hours', labelKey: 'settings.field.business_hours' },
    { key: 'holiday', labelKey: 'settings.field.holiday' },
    { key: 'invoice_registration_number', labelKey: 'settings.field.invoice_registration_number', maxLength: 14, hintKey: 'settings.hint.invoice_registration_number' },
];

const PLACEHOLDERS = ['{name}', '{inquiry_id}', '{customer_type}', '{inquiry_type}', '{company_name}', '{company}', '{email}', '{phone}', '{message}'];

export function SettingsPage() {
    const { t, intlLocale } = useI18n();
    const [values, setValues] = useState<FormValues | null>(null);
    const [savedValues, setSavedValues] = useState<FormValues | null>(null);
    const [mailStatus, setMailStatus] = useState<MailStatus>({ smtp_password_configured: false, smtp_configured: false, contact_sending_ready: false });
    const [smtpPassword, setSmtpPassword] = useState('');
    const [lineQrFile, setLineQrFile] = useState<File | null>(null);
    const [updatedAt, setUpdatedAt] = useState<string | null>(null);
    const [state, setState] = useState(initialSubmitState);
    const [testState, setTestState] = useState(initialSubmitState);
    const [testRecipient, setTestRecipient] = useState('');
    const [loadError, setLoadError] = useState('');
    const [headerActions, setHeaderActions] = useState<HTMLElement | null>(null);
    const dirty = values !== null && savedValues !== null
        && (JSON.stringify(values) !== JSON.stringify(savedValues) || smtpPassword !== '' || lineQrFile !== null);

    function applySettings(settings: SiteSettings) {
        const { updated_at: at, smtp_password_configured, smtp_configured, contact_sending_ready, ...rest } = settings;
        setValues(rest);
        setSavedValues(rest);
        setMailStatus({ smtp_password_configured, smtp_configured, contact_sending_ready });
        setUpdatedAt(at);
        setSmtpPassword('');
        setLineQrFile(null);
    }

    useEffect(() => {
        setHeaderActions(document.getElementById('admin-settings-header-actions'));
    }, []);

    useEffect(() => {
        let active = true;
        fetchSettings()
            .then((settings) => active && applySettings(settings))
            .catch((caught) => active && setLoadError(errorMessage(caught, t('settings.loadFailed'))));
        return () => { active = false; };
    }, []);

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (values === null || state.busy) return;
        setState({ busy: true, error: '', success: '' });
        try {
            const { line_qr_url: _lineQrUrl, ...settingsInput } = values;
            const saved = await saveSettings({ ...settingsInput, smtp_password: smtpPassword }, lineQrFile);
            applySettings(saved);
            setState({ busy: false, error: '', success: t('settings.saveSuccess') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('settings.saveFailed')), success: '' });
        }
    }

    async function sendTestMail() {
        setTestState({ busy: true, error: '', success: '' });
        try {
            const response = await sendSettingsTestMail(testRecipient);
            setTestState({ busy: false, error: '', success: serverMessage(response.message) });
        } catch (caught) {
            setTestState({ busy: false, error: errorMessage(caught, t('settings.testMailFailed')), success: '' });
        }
    }

    function setProfilePublished(field: string, published: boolean) {
        setValues((current) => current === null ? null : {
            ...current,
            profile_visible: current.profile_fields.filter((key) => key === field
                ? published
                : current.profile_visible.includes(key)),
        });
    }

    if (loadError !== '') {
        return <><PageHeader title={t('nav.settings.label')} description={t('settings.descriptionShort')} /><section className="admin-panel"><p className="admin-message admin-message--error" role="alert">{loadError}</p></section></>;
    }
    if (values === null) {
        return <><PageHeader title={t('nav.settings.label')} description={t('settings.descriptionShort')} /><p className="admin-loading" role="status">{t('settings.loading')}</p></>;
    }

    return (
        <>
            {headerActions ? createPortal(<div className="admin-priceActions" role="region" aria-label={t('settings.saveRegionAria')}>
                <div className="admin-priceActions__state" aria-live="polite"><span>{t('settings.stateLabel')}</span><strong>{state.busy ? t('settings.saving') : dirty ? t('settings.stateUnsaved') : t('settings.stateSaved')}</strong></div>
                <div className="admin-priceActions__buttons"><button type="submit" form="admin-settings-form" className="admin-button--secondary" disabled={!dirty || state.busy}>{state.busy ? t('settings.saving') : t('settings.saveChanges')}</button></div>
            </div>, headerActions) : null}
            <PageHeader title={t('nav.settings.label')} description={t('settings.description')} status={updatedAt === null ? undefined : <span className="admin-status admin-status--ready">{t('settings.lastUpdated', { date: new Date(updatedAt).toLocaleDateString(intlLocale) })}</span>} />
            <section className="admin-panel">
                <div className="admin-panel__heading"><h2>{t('settings.company.title')}</h2><p>{t('settings.company.lead')}</p></div>
                <form id="admin-settings-form" className="admin-form admin-form--grid" onSubmit={submit}>
                    {COMPANY_FIELDS.map((field) => {
                        const inputId = `company-setting-${String(field.key)}`;
                        return <div key={field.key} className={`admin-settingField${field.wide === true ? ' is-wide' : ''}`}>
                            <div className="admin-settingField__labelRow">
                                <label htmlFor={inputId}>{t(field.labelKey)}</label>
                                <label className="admin-checkbox admin-settingField__publication"><input type="checkbox" aria-label={t('settings.publishFieldAria', { label: t(field.labelKey) })} checked={values.profile_visible.includes(String(field.key))} onChange={(event) => setProfilePublished(String(field.key), event.target.checked)} />{t('settings.publish')}</label>
                            </div>
                            {field.multiline === true
                                ? <textarea id={inputId} rows={4} value={String(values[field.key] ?? '')} onChange={(event) => setValues({ ...values, [field.key]: event.target.value })} />
                                : <input id={inputId} type={field.type ?? 'text'} min={field.type === 'number' ? 0 : undefined} inputMode={field.key === 'corporate_number' ? 'numeric' : undefined} maxLength={field.maxLength} value={String(values[field.key] ?? '')} onChange={(event) => setValues({ ...values, [field.key]: field.key === 'capital_yen' ? (event.target.value === '' ? null : Number(event.target.value)) : event.target.value })} />}
                            {field.hintKey !== undefined ? <span className="admin-field__hint">{t(field.hintKey)}</span> : null}
                        </div>;
                    })}

                    <fieldset className="admin-fieldset is-wide">
                        <legend><span className="admin-settingField__legend"><span>{t('settings.antique.legend')}</span><label className="admin-checkbox admin-settingField__publication"><input type="checkbox" aria-label={t('settings.publishFieldAria', { label: t('settings.antique.legend') })} checked={values.profile_visible.includes('antique_license')} onChange={(event) => setProfilePublished('antique_license', event.target.checked)} />{t('settings.publish')}</label></span></legend>
                        <p className="admin-field__hint">{t('settings.antique.hint')}</p>
                        <div className="admin-form admin-form--grid">
                            <label>{t('settings.antique.authority')}<input type="text" value={values.antique_license_authority} onChange={(event) => setValues({ ...values, antique_license_authority: event.target.value })} /></label>
                            <label>{t('settings.antique.number')}<input type="text" value={values.antique_license_number} onChange={(event) => setValues({ ...values, antique_license_number: event.target.value })} /></label>
                        </div>
                    </fieldset>

                    <fieldset className="admin-fieldset is-wide">
                        <legend>{t('settings.line.legend')}</legend>
                        <div className="admin-form admin-form--grid">
                            <label className="admin-checkbox is-wide"><input type="checkbox" checked={values.line_enabled} onChange={(event) => setValues({ ...values, line_enabled: event.target.checked })} />{t('settings.line.enable')}</label>
                            <p className="admin-field__hint is-wide">{t('settings.line.hint')}</p>
                            <label className="is-wide">{t('settings.line.url')}<input type="url" inputMode="url" placeholder="https://..." value={values.line_url} required={values.line_enabled} onChange={(event) => setValues({ ...values, line_url: event.target.value })} /></label>
                            <label className="is-wide">{t('settings.line.qr')}<input type="file" accept="image/png,image/jpeg,image/webp" required={values.line_enabled && values.line_qr_url === null && lineQrFile === null} onChange={(event) => setLineQrFile(event.target.files?.[0] ?? null)} /><span className="admin-field__hint">{t('settings.line.qrHint')}</span></label>
                            {values.line_qr_url !== null ? <div className="admin-line-qr-preview is-wide"><span>{t('settings.line.currentQr')}</span><img src={values.line_qr_url} alt={t('settings.line.qrAlt')} /></div> : null}
                            {lineQrFile !== null ? <p className="admin-field__hint is-wide">{t('settings.line.selected', { name: lineQrFile.name })}</p> : null}
                        </div>
                    </fieldset>

                    <fieldset className="admin-fieldset is-wide">
                        <legend>{t('settings.contact.legend')}</legend>
                        <div className="admin-form admin-form--grid">
                            <label className="admin-checkbox is-wide"><input type="checkbox" checked={values.contact_sending_enabled} onChange={(event) => setValues({ ...values, contact_sending_enabled: event.target.checked })} />{t('settings.contact.enable')}</label>
                            <p className="admin-field__hint is-wide">{t('settings.contact.statusBefore')}<strong>{mailStatus.contact_sending_ready ? t('settings.contact.ready') : t('settings.contact.stopped')}</strong>{t('settings.contact.statusAfter')}</p>
                        </div>
                    </fieldset>

                    <fieldset className="admin-fieldset is-wide">
                        <legend>{t('settings.smtp.legend')}</legend>
                        <p className="admin-field__hint">{t('settings.smtp.statusBefore')}<strong>{mailStatus.smtp_configured ? t('settings.smtp.configured') : t('settings.smtp.notConfigured')}</strong>{t('settings.smtp.statusAfter')}</p>
                        <div className="admin-form admin-form--grid">
                            <label>{t('settings.smtp.host')}<input type="text" value={values.smtp_host} onChange={(event) => setValues({ ...values, smtp_host: event.target.value })} /></label>
                            <label>{t('settings.smtp.port')}<input type="number" min="1" max="65535" value={values.smtp_port ?? ''} onChange={(event) => setValues({ ...values, smtp_port: event.target.value === '' ? null : Number(event.target.value) })} /></label>
                            <label>{t('settings.smtp.scheme')}<select value={values.smtp_scheme} onChange={(event) => setValues({ ...values, smtp_scheme: event.target.value as SiteSettings['smtp_scheme'] })}><option value="smtp">SMTP / STARTTLS</option><option value="smtps">SMTPS</option></select></label>
                            <label>{t('settings.smtp.username')}<input type="text" autoComplete="off" value={values.smtp_username} onChange={(event) => setValues({ ...values, smtp_username: event.target.value })} /></label>
                            <label className="is-wide">{t('settings.smtp.password')}<input type="password" autoComplete="new-password" value={smtpPassword} onChange={(event) => setSmtpPassword(event.target.value)} /><span className="admin-field__hint">{mailStatus.smtp_password_configured ? t('settings.smtp.passwordHintSet') : t('settings.smtp.passwordHintUnset')}</span></label>
                            <label>{t('settings.smtp.fromAddress')}<input type="email" value={values.mail_from_address} onChange={(event) => setValues({ ...values, mail_from_address: event.target.value })} /></label>
                            <label>{t('settings.smtp.fromName')}<input type="text" value={values.mail_from_name} onChange={(event) => setValues({ ...values, mail_from_name: event.target.value })} /></label>
                        </div>
                    </fieldset>

                    <fieldset className="admin-fieldset is-wide">
                        <legend>{t('settings.notify.legend')}</legend>
                        <div className="admin-form admin-form--grid"><label className="admin-checkbox is-wide"><input type="checkbox" checked={values.inquiry_notification_enabled} onChange={(event) => setValues({ ...values, inquiry_notification_enabled: event.target.checked })} />{t('settings.notify.enable')}</label><label className="is-wide">{t('settings.notify.email')}<input type="email" value={values.inquiry_notification_email ?? ''} disabled={!values.inquiry_notification_enabled} required={values.inquiry_notification_enabled} onChange={(event) => setValues({ ...values, inquiry_notification_email: event.target.value })} /><span className="admin-field__hint">{t('settings.notify.hint')}</span></label></div>
                    </fieldset>

                    <fieldset className="admin-fieldset is-wide">
                        <legend>{t('settings.autoReply.legend')}</legend>
                        <div className="admin-form admin-form--grid">
                            <label className="admin-checkbox is-wide"><input type="checkbox" checked={values.inquiry_auto_reply_enabled} onChange={(event) => setValues({ ...values, inquiry_auto_reply_enabled: event.target.checked })} />{t('settings.autoReply.enable')}</label>
                            <label className="is-wide">{t('settings.autoReply.replyTo')}<input type="email" value={values.inquiry_auto_reply_reply_to ?? ''} disabled={!values.inquiry_auto_reply_enabled} required={values.inquiry_auto_reply_enabled} onChange={(event) => setValues({ ...values, inquiry_auto_reply_reply_to: event.target.value })} /></label>
                            <label className="is-wide">{t('settings.autoReply.subject')}<input type="text" value={values.inquiry_auto_reply_subject} required onChange={(event) => setValues({ ...values, inquiry_auto_reply_subject: event.target.value })} /></label>
                            <label className="is-wide">{t('settings.autoReply.body')}<textarea rows={16} value={values.inquiry_auto_reply_body} required onChange={(event) => setValues({ ...values, inquiry_auto_reply_body: event.target.value })} /><span className="admin-field__hint">{t('settings.autoReply.placeholders', { list: PLACEHOLDERS.join(' ') })}</span></label>
                        </div>
                    </fieldset>

                    <fieldset className="admin-fieldset is-wide">
                        <legend>{t('settings.testMail.legend')}</legend>
                        <p className="admin-field__hint">{t('settings.testMail.hint')}</p>
                        <div className="admin-form admin-form--grid"><label className="is-wide">{t('settings.testMail.recipient')}<input type="email" value={testRecipient} onChange={(event) => setTestRecipient(event.target.value)} /></label><StatusMessage state={testState} /><div className="admin-actions is-wide"><button type="button" className="admin-button--secondary" disabled={!mailStatus.smtp_configured || testState.busy} onClick={() => void sendTestMail()}>{testState.busy ? t('settings.testMail.sending') : t('settings.testMail.send')}</button></div></div>
                    </fieldset>

                    <StatusMessage state={state} />
                    <div className="admin-actions"><button type="submit" disabled={!dirty || state.busy}>{state.busy ? t('settings.saving') : t('settings.save')}</button></div>
                </form>
            </section>
        </>
    );
}
