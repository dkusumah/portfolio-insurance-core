export function formatDate(value) {
  if (!value) return '—';
  return String(value).slice(0, 10);
}

export function statusBadgeClass(status) {
  const map = {
    verified: 'bg-success',
    active: 'bg-success',
    pending: 'bg-warning text-dark',
    unverified: 'bg-secondary',
    inactive: 'bg-secondary',
    rejected: 'bg-danger',
  };
  return map[status] || 'bg-secondary';
}

export function extractErrorMessage(err, fallback = 'Operation failed.') {
  const data = err?.response?.data;
  if (data?.errors) {
    const firstKey = Object.keys(data.errors)[0];
    if (firstKey && Array.isArray(data.errors[firstKey])) {
      return data.errors[firstKey][0];
    }
  }
  return data?.message || err?.message || fallback;
}
