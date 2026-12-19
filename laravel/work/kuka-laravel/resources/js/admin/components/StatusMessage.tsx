export type SubmitState = { busy: boolean; error: string; success: string };

export const initialSubmitState: SubmitState = { busy: false, error: '', success: '' };

export function StatusMessage({ state }: { state: SubmitState }) {
    return (
        <>
            {state.error ? <p className="admin-message admin-message--error" role="alert">{state.error}</p> : null}
            {state.success ? <p className="admin-message admin-message--success" role="status">{state.success}</p> : null}
        </>
    );
}
