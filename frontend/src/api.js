const BASE = '/api';
export const getUser = () => { try { return JSON.parse(localStorage.getItem('pp_user')); } catch { return null; } };
export const setUser = (u) => u ? localStorage.setItem('pp_user', JSON.stringify(u)) : localStorage.removeItem('pp_user');
export async function api(path, { method = 'GET', body } = {}) {
  const u = getUser();
  const res = await fetch(`${BASE}/${path}`, {
    method, headers: { 'Content-Type': 'application/json', ...(u ? { Authorization: `Bearer ${u.id}:${u.role}` } : {}) },
    body: body ? JSON.stringify(body) : undefined });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || `Request failed (${res.status})`);
  return data;
}
export const peso = (n) => '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });
export const today = () => new Date().toISOString().slice(0, 10);