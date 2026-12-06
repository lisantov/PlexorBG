export function formatDateTime(value: string | null | undefined): string {
    return value ? new Date(value).toLocaleString() : '—';
}

export function formatDateOnly(value: string | null | undefined): string {
    return value ? new Date(value).toLocaleDateString() : '';
}

export function formatNewsCardDate(value: string | null): string {
    return value
        ? new Date(value).toLocaleDateString('ru-RU', {
              day: 'numeric',
              month: 'long',
          })
        : '';
}