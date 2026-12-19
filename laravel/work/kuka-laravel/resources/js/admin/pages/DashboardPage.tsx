import { AdminSession } from '../api';
import { PageHeader } from '../components/PageHeader';
import { type MessageKey, type Translate, useI18n } from '../i18n';
import { ALL_VIEWS, ViewId, isVisible } from '../navigation';

type Props = {
    session: AdminSession;
    onNavigate: (view: ViewId) => void;
};

/** 役割コード → 辞書のキー。表示名そのものは locales/*.ts の role.* にある。 */
const roleKeys: Record<string, MessageKey> = {
    system_admin: 'role.system_admin',
    super_admin: 'role.super_admin',
    price_editor: 'role.price_editor',
    price_publisher: 'role.price_publisher',
    content_editor: 'role.content_editor',
    inquiry_operator: 'role.inquiry_operator',
    auditor: 'role.auditor',
};

function displayRoles(roles: string[], separator: string, t: Translate): string {
    return roles.map((role) => (role in roleKeys ? t(roleKeys[role]) : role)).join(separator) || t('role.unassigned');
}

export function DashboardPage({ session, onNavigate }: Props) {
    const { t, st } = useI18n();
    const features = ALL_VIEWS.filter((item) => item.id !== 'dashboard' && item.id !== 'account');
    const available = features.filter((item) => isVisible(item, session.permissions));
    const ready = features.filter((item) => item.pending === null);

    return (
        <>
            <PageHeader
                title={t('nav.dashboard.label')}
                description={t('nav.dashboard.description')}
            />

            <section className="admin-summary" aria-label={t('dashboard.summaryAria')}>
                <article className="admin-summary__item">
                    <span>{t('dashboard.role')}</span>
                    <strong>{displayRoles(session.roles, t('role.separatorShort'), t)}</strong>
                    <p>{t('dashboard.roleNote')}</p>
                </article>
                <article className="admin-summary__item">
                    <span>{t('dashboard.permissions')}</span>
                    <strong>{session.permissions.length}<small>{t('dashboard.permissionsUnit')}</small></strong>
                    <p>{t('dashboard.permissionsNote')}</p>
                </article>
                <article className="admin-summary__item">
                    <span>{t('dashboard.available')}</span>
                    <strong>{available.length}<small> / {features.length}</small></strong>
                    <p>{t('dashboard.availableNote')}</p>
                </article>
                <article className="admin-summary__item">
                    <span>{t('dashboard.ready')}</span>
                    <strong className="is-pending">{ready.length}<small> / {features.length}</small></strong>
                    <p>{t('dashboard.readyNote')}</p>
                </article>
            </section>

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{t('dashboard.featuresTitle')}</h2>
                    <p>{t('dashboard.featuresLead')}</p>
                </div>
                <div className="admin-quickGrid">
                    {available.map((item) => (
                        <button type="button" key={item.id} onClick={() => onNavigate(item.id)}>
                            <span className="admin-quickGrid__mark" aria-hidden="true">{t(`nav.${item.id}.mark`)}</span>
                            <span className="admin-quickGrid__body">
                                <strong>
                                    {t(`nav.${item.id}.label`)}
                                    {item.pending !== null ? <span className="admin-status admin-status--pending">{t('shell.pending')}</span> : null}
                                </strong>
                                <span>{t(`nav.${item.id}.description`)}</span>
                            </span>
                        </button>
                    ))}
                </div>
            </section>

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{t('dashboard.loginInfoTitle')}</h2>
                    <p>{t('dashboard.loginInfoLeadBefore')}<code>GET /api/v1/admin/session</code>{t('dashboard.loginInfoLeadAfter')}</p>
                </div>
                <dl className="admin-definition">
                    <dt>{t('dashboard.name')}</dt>
                    <dd>{st(session.name)}</dd>
                    <dt>{t('dashboard.loginId')}</dt>
                    <dd><code>{session.username}</code></dd>
                    <dt>{t('dashboard.role')}</dt>
                    <dd>{displayRoles(session.roles, t('role.separatorLong'), t)}</dd>
                    <dt>{t('dashboard.permissionList')}</dt>
                    <dd>
                        <ul className="admin-chipList">
                            {session.permissions.map((permission) => (
                                <li key={permission}><code>{permission}</code></li>
                            ))}
                        </ul>
                    </dd>
                </dl>
            </section>
        </>
    );
}
