export function EmptyState({ message }: { message: string }) {
    return <p className="admin-empty" role="status">{message}</p>;
}
