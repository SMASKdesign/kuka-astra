import { FormEvent, useEffect, useRef, useState } from 'react';
import axios from '../../shared/http';
import type { ContactFixture, Locale, PublicPagePayload } from '../types';

type Step = 'input' | 'confirm' | 'complete';
type FormValues = { customerType: string; category: string; name: string; company: string; email: string; phone: string; message: string; privacy: boolean };
type FormErrors = Partial<Record<keyof FormValues, string>>;

const initialValues: FormValues = { customerType: '', category: '', name: '', company: '', email: '', phone: '', message: '', privacy: false };

function format(template: string, values: Record<string, string | number>) {
    return Object.entries(values).reduce((result, [key, value]) => result.replaceAll(`{${key}}`, String(value)), template);
}

function StepIndicator({ step, contact }: { step: Step; contact: ContactFixture }) {
    const steps: Array<{ id: Step; label: string }> = [
        { id: 'input', label: contact.ui.steps.input }, { id: 'confirm', label: contact.ui.steps.confirm }, { id: 'complete', label: contact.ui.steps.complete },
    ];
    const current = steps.findIndex((item) => item.id === step);
    return <ol className="contact-steps" aria-label={contact.ui.steps.aria}>{steps.map((item, index) => <li key={item.id} className={`contact-step ${index === current ? 'is-active' : ''} ${index < current ? 'is-complete' : ''}`} aria-current={index === current ? 'step' : undefined}><span className="contact-step__number">{index < current ? '✓' : index + 1}</span><span>{item.label}</span></li>)}</ol>;
}

function validate(values: FormValues, contact: ContactFixture): FormErrors {
    const errors: FormErrors = {}; const copy = contact.ui.errors;
    if (!values.customerType) errors.customerType = copy.customerType;
    if (!values.category) errors.category = copy.category;
    if (!values.name.trim()) errors.name = copy.name;
    if (!values.email.trim()) errors.email = copy.email;
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email)) errors.email = copy.email_format;
    if (!values.phone.trim()) errors.phone = copy.phone;
    else if (!/^[0-9+()\-\s]{10,20}$/.test(values.phone)) errors.phone = copy.phone_format;
    if (!values.message.trim()) errors.message = copy.message;
    else if (values.message.trim().length < 10) errors.message = copy.message_length;
    if (!values.privacy) errors.privacy = copy.privacy;
    return errors;
}

function FieldLabel({ contact, name }: { contact: ContactFixture; name: string }) {
    const field = contact.fields[name];
    return <>{field.label}<span className={field.required ? 'required' : 'field__hint'}> {field.required ? contact.ui.required : contact.ui.optional}</span></>;
}

export default function ContactWizard({ contact, urls, locale, sendingEnabled = false }: { contact: ContactFixture; urls: PublicPagePayload['urls']; locale: Locale; sendingEnabled?: boolean }) {
    const [step, setStep] = useState<Step>('input');
    const [values, setValues] = useState<FormValues>(initialValues);
    const [privacyReviewed, setPrivacyReviewed] = useState(false);
    const [errors, setErrors] = useState<FormErrors>({});
    const [sendError, setSendError] = useState('');
    const [busy, setBusy] = useState(false);
    const errorRef = useRef<HTMLDivElement>(null); const busyRef = useRef(false); const completedRef = useRef(false);
    // 見えない項目。ボットだけが埋めるので、値が入っていればサーバ側で捨てられる。
    const honeypotRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        const handlePopState = () => {
            const path = window.location.pathname;
            if (path === new URL(urls.contactConfirm, window.location.origin).pathname && values.name) setStep('confirm');
            else if (path === new URL(urls.contactComplete, window.location.origin).pathname && completedRef.current) setStep('complete');
            else { setStep('input'); if (path !== new URL(urls.contact, window.location.origin).pathname) window.history.replaceState({ contactStep: 'input' }, '', urls.contact); }
        };
        window.addEventListener('popstate', handlePopState); return () => window.removeEventListener('popstate', handlePopState);
    }, [urls, values.name]);

    useEffect(() => {
        const handlePrivacyReviewed = () => setPrivacyReviewed(true);
        const handlePrivacyAgreed = () => {
            setPrivacyReviewed(true);
            setValues((current) => ({ ...current, privacy: true }));
            setErrors((current) => ({ ...current, privacy: undefined }));
        };
        document.addEventListener('kuka:privacy-reviewed', handlePrivacyReviewed);
        document.addEventListener('kuka:privacy-agreed', handlePrivacyAgreed);
        return () => {
            document.removeEventListener('kuka:privacy-reviewed', handlePrivacyReviewed);
            document.removeEventListener('kuka:privacy-agreed', handlePrivacyAgreed);
        };
    }, []);

    const setValue = <K extends keyof FormValues>(key: K, value: FormValues[K]) => { setValues((current) => ({ ...current, [key]: value })); setErrors((current) => ({ ...current, [key]: undefined })); };

    const goToConfirm = (event: FormEvent) => {
        event.preventDefault(); const nextErrors = validate(values, contact); setErrors(nextErrors);
        if (Object.keys(nextErrors).length > 0) { window.requestAnimationFrame(() => errorRef.current?.focus()); return; }
        setSendError('');
        setStep('confirm'); window.history.pushState({ contactStep: 'confirm' }, '', urls.contactConfirm); document.querySelector('[data-contact-wizard]')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const submit = async () => {
        if (!sendingEnabled || busyRef.current || completedRef.current) return;
        busyRef.current = true; setBusy(true); setSendError('');

        try {
            await axios.get('/sanctum/csrf-cookie');
            await axios.post(urls.inquiry, {
                customer_type: values.customerType,
                category: values.category,
                locale,
                name: values.name.trim(),
                company: values.company.trim() || null,
                email: values.email.trim(),
                phone: values.phone.trim(),
                message: values.message.trim(),
                agreed: values.privacy,
                website: honeypotRef.current?.value ?? '',
            });

            completedRef.current = true;
            setStep('complete');
            window.history.pushState({ contactStep: 'complete' }, '', urls.contactComplete);
        } catch (caught) {
            // 429 は連投。それ以外（CSRF初期化失敗を含む）は共通の送信失敗案内にする。
            setSendError(axios.isAxiosError(caught) && caught.response?.status === 429 ? contact.ui.send_throttled : contact.ui.send_failed);
            window.requestAnimationFrame(() => errorRef.current?.focus());
        } finally {
            setBusy(false); busyRef.current = false;
        }
    };

    const restart = () => { setValues(initialValues); setPrivacyReviewed(false); document.dispatchEvent(new CustomEvent('kuka:privacy-reset')); setErrors({}); setSendError(''); setStep('input'); completedRef.current = false; window.history.replaceState({ contactStep: 'input' }, '', urls.contact); };
    const errorEntries = Object.entries(errors).filter((entry): entry is [string, string] => Boolean(entry[1]));
    const labelOf = (list: { code: string; label: string }[], code: string) => list.find((item) => item.code === code)?.label ?? '';

    return (
        <section className="contact-wizard" aria-labelledby="contact-wizard-title" aria-busy={busy}>
            <StepIndicator step={step} contact={contact} />
            {step === 'input' ? (
                <form className="contact-form" onSubmit={goToConfirm} noValidate autoComplete="off">
                    <div><h2 id="contact-wizard-title">{contact.ui.input_title}</h2><p className="field__hint">{contact.ui.no_connection}</p></div>
                    {errorEntries.length ? <div ref={errorRef} className="error-summary" role="alert" tabIndex={-1}><strong>{contact.ui.error_title}</strong><ul>{errorEntries.map(([key, message]) => <li key={key}><a href={`#contact-${key}`}>{message}</a></li>)}</ul></div> : null}
                    <fieldset className="field" id="contact-customerType" aria-describedby={errors.customerType ? 'contact-customerType-error' : undefined}><legend><FieldLabel contact={contact} name="customerType" /></legend><div className="choice-list">{contact.customerTypes.map((item) => <label key={item.code}><input type="radio" name="customerType" value={item.code} checked={values.customerType === item.code} onChange={() => setValue('customerType', item.code)} />{item.label}</label>)}</div>{errors.customerType ? <p id="contact-customerType-error" className="field__error">{errors.customerType}</p> : null}</fieldset>
                    <div className="field"><label htmlFor="contact-category"><FieldLabel contact={contact} name="category" /></label><select id="contact-category" value={values.category} aria-invalid={Boolean(errors.category)} aria-describedby={errors.category ? 'contact-category-error' : undefined} onChange={(event) => setValue('category', event.target.value)}><option value="">{contact.ui.select}</option>{contact.categories.map((item) => <option key={item.code} value={item.code}>{item.label}</option>)}</select>{errors.category ? <p id="contact-category-error" className="field__error">{errors.category}</p> : null}</div>
                    <div className="contact-form__row"><div className="field"><label htmlFor="contact-name"><FieldLabel contact={contact} name="name" /></label><input id="contact-name" value={values.name} aria-invalid={Boolean(errors.name)} aria-describedby={errors.name ? 'contact-name-error' : undefined} onChange={(event) => setValue('name', event.target.value)} />{errors.name ? <p id="contact-name-error" className="field__error">{errors.name}</p> : null}</div><div className="field"><label htmlFor="contact-company"><FieldLabel contact={contact} name="company" /></label><input id="contact-company" value={values.company} onChange={(event) => setValue('company', event.target.value)} /></div></div>
                    <div className="contact-form__row"><div className="field"><label htmlFor="contact-email"><FieldLabel contact={contact} name="email" /></label><input id="contact-email" type="email" inputMode="email" value={values.email} aria-invalid={Boolean(errors.email)} aria-describedby={errors.email ? 'contact-email-error' : undefined} onChange={(event) => setValue('email', event.target.value)} />{errors.email ? <p id="contact-email-error" className="field__error">{errors.email}</p> : null}</div><div className="field"><label htmlFor="contact-phone"><FieldLabel contact={contact} name="phone" /></label><input id="contact-phone" type="tel" inputMode="tel" value={values.phone} aria-invalid={Boolean(errors.phone)} aria-describedby={errors.phone ? 'contact-phone-error' : undefined} onChange={(event) => setValue('phone', event.target.value)} />{errors.phone ? <p id="contact-phone-error" className="field__error">{errors.phone}</p> : null}</div></div>
                    <div className="field"><label htmlFor="contact-message"><FieldLabel contact={contact} name="message" /></label><textarea id="contact-message" value={values.message} aria-invalid={Boolean(errors.message)} aria-describedby={errors.message ? 'contact-message-hint contact-message-error' : 'contact-message-hint'} onChange={(event) => setValue('message', event.target.value)} /><span id="contact-message-hint" className="field__hint">{contact.ui.message_hint}</span>{errors.message ? <p id="contact-message-error" className="field__error">{errors.message}</p> : null}</div>
                    <div className="field" id="contact-privacy">
                        {contact.ui.privacy_link && contact.ui.privacy_consent_after ? (
                            <div className="contact-privacy-consent">
                                <input id="contact-privacy-consent" type="checkbox" checked={values.privacy} disabled={!privacyReviewed} aria-invalid={Boolean(errors.privacy)} aria-describedby={[!privacyReviewed ? 'contact-privacy-review-helper' : '', 'contact-privacy-hint', errors.privacy ? 'contact-privacy-error' : ''].filter(Boolean).join(' ')} onChange={(event) => { if (privacyReviewed) setValue('privacy', event.target.checked); }} />
                                <div className="contact-privacy-copy">
                                    <div className="contact-privacy-main"><button type="button" className="contact-privacy-link" data-privacy-modal-open>{contact.ui.privacy_link}</button><label htmlFor="contact-privacy-consent">{contact.ui.privacy_consent_after}</label></div>
                                    {!privacyReviewed && contact.ui.privacy_review_helper ? <span id="contact-privacy-review-helper" className="contact-privacy-review-helper">{contact.ui.privacy_review_helper}</span> : null}
                                    <span id="contact-privacy-hint" className="field__hint">{contact.privacySummary}</span>
                                    {errors.privacy ? <p id="contact-privacy-error" className="field__error">{errors.privacy}</p> : null}
                                </div>
                            </div>
                        ) : (
                            <label className="choice-list"><span><input type="checkbox" checked={values.privacy} aria-invalid={Boolean(errors.privacy)} aria-describedby={errors.privacy ? 'contact-privacy-hint contact-privacy-error' : 'contact-privacy-hint'} onChange={(event) => setValue('privacy', event.target.checked)} /> <strong>{contact.ui.privacy_label}</strong></span></label>
                        )}
                        {!(contact.ui.privacy_link && contact.ui.privacy_consent_after) ? <><span id="contact-privacy-hint" className="field__hint">{contact.privacySummary}</span>{errors.privacy ? <p id="contact-privacy-error" className="field__error">{errors.privacy}</p> : null}</> : null}
                    </div>
                    <div aria-hidden="true" className="sr-only"><label htmlFor="contact-website">Website</label><input id="contact-website" ref={honeypotRef} name="website" type="text" tabIndex={-1} autoComplete="off" defaultValue="" /></div>
                    <div className="contact-actions"><button className="button" type="submit">{contact.ui.confirm_button}</button></div>
                </form>
            ) : null}
            {step === 'confirm' ? (
                <div><span className="fixture-badge">{contact.ui.not_sent}</span><h2 id="contact-wizard-title">{contact.ui.confirm_title}</h2>
                    {sendError ? <div ref={errorRef} className="error-summary" role="alert" tabIndex={-1}><strong>{sendError}</strong></div> : null}
                    <dl className="confirm-list"><div className="confirm-list__row"><dt>{contact.fields.customerType.label}</dt><dd>{labelOf(contact.customerTypes, values.customerType)}</dd></div><div className="confirm-list__row"><dt>{contact.ui.category_short}</dt><dd>{labelOf(contact.categories, values.category)}</dd></div><div className="confirm-list__row"><dt>{contact.fields.name.label}</dt><dd>{values.name}</dd></div><div className="confirm-list__row"><dt>{contact.fields.company.label}</dt><dd>{values.company || contact.ui.none}</dd></div><div className="confirm-list__row"><dt>{contact.ui.email_short}</dt><dd>{values.email}</dd></div><div className="confirm-list__row"><dt>{contact.ui.phone_short}</dt><dd>{values.phone}</dd></div><div className="confirm-list__row"><dt>{contact.ui.message_short}</dt><dd>{values.message}</dd></div></dl>
                    <div className="notice-box section-box">{contact.ui.confirm_notice}</div>
                    {/* 押せないボタンだけだと故障に見えるので、理由を必ず添える。 */}
                    {sendingEnabled ? null : (
                        <p className="contact-send-disabled" id="contact-send-disabled" role="status">{contact.ui.send_disabled_notice}</p>
                    )}
                    <div className="contact-actions"><button className="button button--outline" type="button" disabled={busy} onClick={() => { setStep('input'); window.history.pushState({ contactStep: 'input' }, '', urls.contact); }}>{contact.ui.edit}</button><button className="button" type="button" disabled={busy || !sendingEnabled || completedRef.current} aria-busy={busy} aria-describedby={sendingEnabled ? undefined : 'contact-send-disabled'} onClick={() => { void submit(); }}>{busy ? contact.ui.sending : contact.ui.send_button}</button></div>
                </div>
            ) : null}
            {step === 'complete' ? <div className="complete-panel"><div className="complete-panel__mark" aria-hidden="true">✓</div><h2 id="contact-wizard-title">{contact.ui.complete_title}</h2><p>{contact.ui.complete_text.split('\n').map((line, index) => <span key={line}>{line}{index === 0 ? <br /> : null}</span>)}</p><div className="notice-box complete-panel__notice">{contact.ui.complete_notice}</div><button className="button" type="button" onClick={restart}>{contact.ui.restart}</button></div> : null}
            <p className="sr-only" aria-live="polite">{format(contact.ui.current_screen, { step: contact.ui.steps[step] })}</p>
        </section>
    );
}
