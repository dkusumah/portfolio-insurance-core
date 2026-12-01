export function formatMoney(value, currencyCode = 'USD') {
  const num = Number(value || 0);
  const formatted = new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(num);
  return currencyCode ? `${currencyCode} ${formatted}` : formatted;
}

export function formatDate(value) {
  if (!value) return '—';
  return String(value).slice(0, 10);
}

export function daysUntil(dateStr) {
  if (!dateStr) return null;
  const target = new Date(dateStr);
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  return Math.ceil((target - today) / (1000 * 60 * 60 * 24));
}

export function statusBadgeClass(status) {
  const map = {
    active: 'bg-success',
    verified: 'bg-success',
    paid: 'bg-success',
    settled: 'bg-success',
    open: 'bg-primary',
    under_review: 'bg-info',
    pending: 'bg-warning text-dark',
    notification: 'bg-warning text-dark',
    draft: 'bg-secondary',
    unverified: 'bg-secondary',
    renewed: 'bg-info',
    expired: 'bg-danger',
    overdue: 'bg-danger',
    rejected: 'bg-danger',
    cancelled: 'bg-dark',
    closed: 'bg-dark',
  };
  return map[status] || 'bg-secondary';
}

export function extractErrorMessage(err, fallback = 'An unexpected error occurred.') {
  const data = err?.response?.data;
  if (data?.errors) {
    const firstKey = Object.keys(data.errors)[0];
    if (firstKey && Array.isArray(data.errors[firstKey])) {
      return data.errors[firstKey][0];
    }
  }
  return data?.message || err?.message || fallback;
}
