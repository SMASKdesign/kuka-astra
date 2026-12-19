import { FormEvent, useCallback, useEffect, useState } from 'react';
import { AdminSession, AdminUser, AdminUserInput, createUser, deleteUser, errorMessage, fetchUsers, updateUser } from '../api';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { PageHeader } from '../components/PageHeader';
import { Pagination } from '../components/Pagination';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { useI18n } from '../i18n';

type RoleOption = { code: string; name: string };

const emptyInput: AdminUserInput = {
    username: '', name: '', roles: [], is_active: true, password: '', password_confirmation: '',
};

export function UsersPage({ session }: { session: AdminSession }) {
    const { t, st, intlLocale } = useI18n();
    const [rows, setRows] = useState<AdminUser[]>([]);
    const [roles, setRoles] = useState<RoleOption[]>([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [page, setPage] = useState(1);
    const [editing, setEditing] = useState<AdminUser | null>(null);
    const [input, setInput] = useState<AdminUserInput>(emptyInput);
    const [state, setState] = useState(initialSubmitState);
    const [removing, setRemoving] = useState<AdminUser | null>(null);
    const [loading, setLoading] = useState(true);
    const canManageBusinessAdmins = session.roles.includes('system_admin');

    const load = useCallback(async () => {
        setLoading(true);
        try {
            const result = await fetchUsers({ page });
            setRows(result.data);
            setRoles((result.meta.roles as RoleOption[] | undefined) ?? []);
            setMeta({ current_page: result.meta.current_page, last_page: result.meta.last_page, total: result.meta.total });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('users.loadFailed')), success: '' });
        } finally {
            setLoading(false);
        }
    }, [page]);

    useEffect(() => {
        void load();
    }, [load]);

    function startCreate() {
        setEditing(null);
        setInput(emptyInput);
        setState(initialSubmitState);
    }

    function startEdit(user: AdminUser) {
        setEditing(user);
        setInput({
            username: user.username, name: user.name, roles: [...user.roles],
            is_active: user.is_active, password: '', password_confirmation: '',
        });
        setState(initialSubmitState);
    }

    function toggleRole(code: string) {
        setInput((current) => ({
            ...current,
            roles: current.roles.includes(code) ? current.roles.filter((role) => role !== code) : [...current.roles, code],
        }));
    }

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        setState({ busy: true, error: '', success: '' });
        try {
            if (editing === null) {
                await createUser(input);
            } else {
                await updateUser(editing.id, input);
            }
            await load();
            startCreate();
            setState({ busy: false, error: '', success: editing === null ? t('users.added') : t('users.updated') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('users.saveFailed')), success: '' });
        }
    }

    async function confirmRemove() {
        if (removing === null) return;
        try {
            await deleteUser(removing.id);
            setRemoving(null);
            await load();
            setState({ busy: false, error: '', success: t('users.deleted') });
        } catch (caught) {
            setRemoving(null);
            setState({ busy: false, error: errorMessage(caught, t('users.deleteFailed')), success: '' });
        }
    }

    return (
        <>
            <PageHeader title={t('nav.users.label')} description={t('users.description')} />

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{t('users.listTitle')}</h2>
                    <p>{t('users.count', { count: meta.total })}</p>
                </div>

                {loading ? <p className="admin-loading" role="status">{t('users.loading')}</p> : null}

                {!loading && (
                    <div className="admin-tableWrap">
                        <table className="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">{t('users.loginId')}</th>
                                    <th scope="col">{t('users.name')}</th>
                                    <th scope="col">{t('users.roles')}</th>
                                    <th scope="col">{t('users.status')}</th>
                                    <th scope="col">{t('users.lastLogin')}</th>
                                    <th scope="col"><span className="admin-visuallyHidden">{t('users.actions')}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((user) => (
                                    <tr key={user.id} className={user.is_active ? '' : 'is-muted'}>
                                        <th scope="row">
                                            <code>{user.username}</code>
                                            {user.username === session.username ? <span className="admin-status admin-status--ready">{t('users.self')}</span> : null}
                                        </th>
                                        <td>{st(user.name)}</td>
                                        <td>{user.role_names.map(st).join(t('role.separatorLong')) || t('role.unassigned')}</td>
                                        <td>{user.is_active ? t('users.active') : t('users.suspended')}</td>
                                        <td className="admin-table__nowrap">
                                            {user.last_login_at === null ? '—' : new Date(user.last_login_at).toLocaleString(intlLocale)}
                                        </td>
                                        <td>
                                            {user.is_system_managed ? (
                                                <span className="admin-status">{t('users.systemManaged')}</span>
                                            ) : canManageBusinessAdmins || !user.roles.includes('super_admin') ? (
                                                <div className="admin-rowActions">
                                                    <button type="button" className="admin-button--link" onClick={() => startEdit(user)}>{t('users.edit')}</button>
                                                    <button type="button" className="admin-button--link is-danger" onClick={() => setRemoving(user)}>{t('users.delete')}</button>
                                                </div>
                                            ) : <span className="admin-status">{t('users.locked')}</span>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <Pagination page={meta.current_page} lastPage={meta.last_page} total={meta.total} onChange={setPage} />
            </section>

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{editing === null ? t('users.formAdd') : t('users.formEdit', { name: editing.name })}</h2>
                    <p>{t('users.passwordRuleBefore')}<strong>{t('users.passwordRuleStrong')}</strong>{t('users.passwordRuleAfter')}{editing !== null ? t('users.passwordEditOnly') : null}</p>
                </div>

                <form className="admin-form admin-form--grid" onSubmit={submit}>
                    <label>
                        {t('users.loginId')}
                        <input
                            type="text"
                            value={input.username}
                            required
                            pattern="[A-Za-z0-9._-]+"
                            autoCapitalize="none"
                            spellCheck={false}
                            onChange={(event) => setInput({ ...input, username: event.target.value })}
                        />
                        <span className="admin-field__hint">{t('users.loginIdHint')}</span>
                    </label>
                    <label>{t('users.name')}<input type="text" value={input.name} required onChange={(event) => setInput({ ...input, name: event.target.value })} /></label>
                    <label>{t('users.password')}<input type="password" value={input.password} autoComplete="new-password" required={editing === null} onChange={(event) => setInput({ ...input, password: event.target.value })} /></label>
                    <label>{t('users.passwordConfirm')}<input type="password" value={input.password_confirmation} autoComplete="new-password" required={editing === null} onChange={(event) => setInput({ ...input, password_confirmation: event.target.value })} /></label>

                    <fieldset className="admin-fieldset">
                        <legend>{t('users.roles')}</legend>
                        <div className="admin-checkGrid">
                            {roles.map((role) => (
                                <label key={role.code} className="admin-checkbox">
                                    <input type="checkbox" checked={input.roles.includes(role.code)} onChange={() => toggleRole(role.code)} />
                                    {st(role.name)}<code>{role.code}</code>
                                </label>
                            ))}
                        </div>
                    </fieldset>

                    <label className="admin-checkbox">
                        <input type="checkbox" checked={input.is_active} onChange={(event) => setInput({ ...input, is_active: event.target.checked })} />
                        {t('users.enable')}
                    </label>

                    <StatusMessage state={state} />
                    <div className="admin-actions">
                        {editing !== null ? <button type="button" className="admin-button--secondary" onClick={startCreate}>{t('users.backToNew')}</button> : null}
                        <button type="submit" disabled={state.busy}>{state.busy ? t('users.saving') : editing === null ? t('users.add') : t('users.update')}</button>
                    </div>
                </form>
            </section>

            <ConfirmDialog
                open={removing !== null}
                title={t('users.deleteTitle')}
                description={t('users.deleteDescription', { name: removing?.name ?? '', username: removing?.username ?? '' })}
                confirmLabel={t('users.deleteConfirm')}
                onCancel={() => setRemoving(null)}
                onConfirm={() => void confirmRemove()}
            />
        </>
    );
}
