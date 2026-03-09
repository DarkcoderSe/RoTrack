/**
 * Format a number as RAP (Recent Average Price).
 */
export function formatRAP(value: number): string {
    return new Intl.NumberFormat('en-US').format(value) + ' RAP';
}

/**
 * Format a value change with a sign.
 */
export function formatChange(value: number): string {
    const formatted = new Intl.NumberFormat('en-US').format(Math.abs(value));
    const sign = value >= 0 ? '+' : '-';
    return `${sign}${formatted} RAP`;
}

/**
 * Format a percentage change with a sign.
 */
export function formatChangePercent(percent: number): string {
    const sign = percent >= 0 ? '+' : '';
    return `${sign}${percent.toFixed(2)}%`;
}

/**
 * Format a date string into a relative time (e.g., "2 hours ago").
 */
export function formatRelativeTime(dateString: string | null): string {
    if (!dateString) return 'Never';

    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now.getTime() - date.getTime()) / 1000);

    if (diffInSeconds < 60) return 'Just now';
    if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)} minutes ago`;
    if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)} hours ago`;
    if (diffInSeconds < 172800) return 'Yesterday';
    
    return `${Math.floor(diffInSeconds / 86400)} days ago`;
}

/**
 * Format a date string into a readable format (e.g., "Jan 15, 2026").
 */
export function formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

/**
 * Get the Tailwind color class based on a value change.
 */
export function getChangeColor(value: number): string {
    if (value > 0) return 'text-green-500';
    if (value < 0) return 'text-red-500';
    return 'text-gray-400';
}

/**
 * Get the Shadcn badge variant based on a value change.
 */
export function getChangeBadgeVariant(value: number): 'success' | 'destructive' | 'secondary' {
    if (value > 0) return 'success';
    if (value < 0) return 'destructive';
    return 'secondary';
}
