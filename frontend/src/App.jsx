import { useEffect, useState, useCallback } from 'react';
import { api, getUser, setUser, peso, today } from './api.js';

const DEMOS = [
  { username: 'supervisor', role: 'Market supervisor', note: 'Stalls, collectors, arrears, monthly report' },
  { username: 'collector1', role: 'Collector', note: 'Records payments for assigned stalls' },
  { username: 'collector2', role: 'Collector', note: 'Records payments for assigned stalls' },
];
const DEMO_PASS = 'demo1234';

const Head = ({ badge, children, center }) => (
  <div className={center ? 'center' : ''}><span className="pill">{badge}</span><h2>{children}</h2><div className="bar" /></div>
);
const Msg = ({ err, ok }) => err ? <div className="err" role="alert">{err}</div> : ok ? <div className="ok-msg">{ok}</div> : null;
const Table = ({ cols, rows, empty = 'Nothing here yet.' }) => (
  <div className="tablewrap"><table><thead><tr>{cols.map(c => <th key={c}>{c}</th>)}</tr></thead>
    <tbody>{rows.length ? rows : <tr><td colSpan={cols.length} className="empty">{empty}</td></tr>}</tbody></table></div>
);

function Login({ onLogin }) {
  const [f, setF] = useState({ username: '', password: '' }); const [err, setErr] = useState(''); const [busy, setBusy] = useState(false);
  const go = async (cred) => {
    setBusy(true); setErr('');
    try { const u = await api('login.php', { method: 'POST', body: cred }); setUser(u); onLogin(u); }
    catch (e) { setErr(e.message); } finally { setBusy(false); }
  };
  return (
    <div className="login">
      <div className="side">
        <div className="logo"><i>PP</i>PuestoPay</div>
        <h1>Every daily payment, <em>recorded</em> and accounted for.</h1>
        <p style={{ opacity: .9, fontSize: 18, maxWidth: 480 }}>Sta. Lumina Public Market collection system. 120 stalls, one clear record, no more paper tickets.</p>
      </div>
      <div className="form">
        <form onSubmit={e => { e.preventDefault(); go(f); }}>
          <Head badge="Sign in">Welcome <em>back</em></Head>
          <Msg err={err} />
          <label>Username<input value={f.username} onChange={e => setF({ ...f, username: e.target.value })} autoComplete="username" required /></label>
          <label>Password<input type="password" value={f.password} onChange={e => setF({ ...f, password: e.target.value })} autoComplete="current-password" required /></label>
          <button className="btn" disabled={busy}>{busy ? 'Signing in…' : 'Sign in'}</button>
          <div className="demo">
            <strong style={{ color: 'var(--navy)' }}>Demo accounts (password: {DEMO_PASS})</strong>
            {DEMOS.map(d => (
              <button type="button" key={d.username} onClick={() => { setF({ username: d.username, password: DEMO_PASS }); go({ username: d.username, password: DEMO_PASS }); }}>
                <b>{d.username}</b> · {d.role}<small>{d.note}</small>
              </button>))}
          </div>
        </form>
      </div>
    </div>
  );
}

function Dashboard({ user, go }) {
  const [date, setDate] = useState(today()); const [d, setD] = useState(null); const [err, setErr] = useState('');
  useEffect(() => { setErr(''); api(`payments.php?date=${date}${user.role === 'supervisor' ? '&summary=daily' : ''}`).then(setD).catch(e => setErr(e.message)); }, [date, user.role]);
  const sup = user.role === 'supervisor';
  return (<>
    <section className="hero"><h1>{sup ? <>Premier <em>Market Collection</em></> : <>Your collection, <em>today</em></>}</h1><p>Sta. Lumina Public Market · daily fees recorded since day one.</p></section>
    <section className="sec"><Head badge="Daily summary">Collection <em>at a glance</em></Head>
      <div className="row"><label>Date<input type="date" value={date} onChange={e => setDate(e.target.value)} /></label>
        <button className="btn or" onClick={() => go('payments')}>Record payments</button></div>
      <Msg err={err} />
      {d && (sup ? <>
        <div className="grid" style={{ marginBottom: 22 }}>
          <div className="card or stat"><b>{peso(d.grand_total)}</b><span>Total collected</span></div>
          <div className="card stat"><b>{d.per_collector.reduce((a, c) => a + c.payment_count, 0)}</b><span>Payments recorded</span></div>
          <div className="card stat"><b>{d.per_collector.length}</b><span>Collectors</span></div></div>
        <Table cols={['Collector', 'Payments', 'Total collected']} rows={d.per_collector.map(c => <tr key={c.collector_id}><td>{c.collector_name}</td><td>{c.payment_count}</td><td>{peso(c.total_collected)}</td></tr>)} />
      </> : <>
        <div className="grid" style={{ marginBottom: 22 }}>
          <div className="card or stat"><b>{peso(d.summary.total_collected)}</b><span>Collected on {d.date}</span></div>
          <div className="card stat"><b>{d.summary.payment_count}</b><span>Payments recorded</span></div></div>
        <Table cols={['Stall', 'Vendor', 'Amount']} rows={d.payments.map(p => <tr key={p.id}><td>{p.stall_number}</td><td>{p.vendor_name}</td><td>{peso(p.amount)}</td></tr>)} empty="No payments recorded for this date." />
      </>)}
    </section></>);
}

function Payments({ user }) {
  const [date, setDate] = useState(today()); const [stalls, setStalls] = useState([]); const [paid, setPaid] = useState([]);
  const [err, setErr] = useState(''); const [ok, setOk] = useState(''); const sup = user.role === 'supervisor';
  const load = useCallback(() => Promise.all([api('stalls.php'), api(`payments.php?date=${date}`)])
    .then(([s, p]) => { setStalls(s); setPaid(p.payments.filter(x => x.payment_date === date)); }).catch(e => setErr(e.message)), [date]);
  useEffect(() => { load(); }, [load]);
  const record = async (s) => {
    setErr(''); setOk('');
    try { await api('payments.php', { method: 'POST', body: { stall_id: s.id, payment_date: date, ...(s.collector_id ? {} : { collector_id: Number(prompt('No collector assigned. Collector ID?')) }) } });
      setOk(`Recorded ${peso(s.daily_rate)} for stall ${s.stall_number}.`); load(); } catch (e) { setErr(e.message); }
  };
  const edit = async (p) => {
    const amount = prompt('New amount', p.amount); if (amount === null) return;
    try { await api(`payments.php?id=${p.id}`, { method: 'PUT', body: { amount: Number(amount) } }); setOk('Payment updated.'); load(); } catch (e) { setErr(e.message); }
  };
  const byStall = Object.fromEntries(paid.map(p => [p.stall_id, p]));
  return (<section className="sec"><Head badge="Payments">Daily payment <em>entry</em></Head>
    <div className="row"><label>Payment date<input type="date" value={date} onChange={e => setDate(e.target.value)} /></label></div>
    <Msg err={err} ok={ok} />
    <Table cols={['Stall', 'Vendor', 'Daily rate', 'Status', 'Action']} empty="No stalls assigned to you." rows={stalls.map(s => { const p = byStall[s.id]; return (
      <tr key={s.id}><td><b>{s.stall_number}</b></td><td>{s.vendor_name}</td><td>{peso(s.daily_rate)}</td>
        <td><span className={'tag ' + (p ? 'ok' : 'no')}>{p ? 'Paid' : 'Unpaid'}</span></td>
        <td>{p ? (sup ? <button className="btn ghost sm" onClick={() => edit(p)}>Edit amount</button> : '—') : <button className="btn or sm" onClick={() => record(s)}>Record payment</button>}</td></tr>); })} />
  </section>);
}

function Stalls() {
  const empty = { stall_number: '', vendor_name: '', daily_rate: '', collector_id: '', start_date: today() };
  const [rows, setRows] = useState([]); const [cols, setCols] = useState([]); const [f, setF] = useState(empty); const [editId, setEditId] = useState(null);
  const [err, setErr] = useState(''); const [ok, setOk] = useState('');
  const load = () => Promise.all([api('stalls.php?arrears=1'), api('collectors.php')]).then(([s, c]) => { setRows(s); setCols(c); }).catch(e => setErr(e.message));
  useEffect(() => { load(); }, []);
  const save = async (e) => {
    e.preventDefault(); setErr(''); setOk('');
    const body = { ...f, daily_rate: Number(f.daily_rate), collector_id: f.collector_id === '' ? null : Number(f.collector_id) };
    try { await api(editId ? `stalls.php?id=${editId}` : 'stalls.php', { method: editId ? 'PUT' : 'POST', body });
      setOk(editId ? 'Stall updated.' : 'Stall added.'); setF(empty); setEditId(null); load(); } catch (e2) { setErr(e2.message); }
  };
  return (<section className="sec"><Head badge="Stall registry">Stalls, vendors <em>and rates</em></Head>
    <Msg err={err} ok={ok} />
    <form className="row" onSubmit={save}>
      <label>Stall no.<input value={f.stall_number} onChange={e => setF({ ...f, stall_number: e.target.value })} required /></label>
      <label>Vendor<input value={f.vendor_name} onChange={e => setF({ ...f, vendor_name: e.target.value })} required /></label>
      <label>Daily rate (₱)<input type="number" min="1" step="0.01" value={f.daily_rate} onChange={e => setF({ ...f, daily_rate: e.target.value })} required /></label>
      <label>Collector<select value={f.collector_id ?? ''} onChange={e => setF({ ...f, collector_id: e.target.value })}><option value="">Unassigned</option>{cols.map(c => <option key={c.id} value={c.id}>{c.full_name}</option>)}</select></label>
      <label>Start date<input type="date" value={f.start_date} onChange={e => setF({ ...f, start_date: e.target.value })} required /></label>
      <button className="btn or">{editId ? 'Save changes' : 'Add stall'}</button>
      {editId && <button type="button" className="btn ghost" onClick={() => { setEditId(null); setF(empty); }}>Cancel</button>}
    </form>
    <Table cols={['Stall', 'Vendor', 'Rate', 'Collector', 'Owed', '']} rows={rows.map(s => (
      <tr key={s.id}><td><b>{s.stall_number}</b></td><td>{s.vendor_name}</td><td>{peso(s.daily_rate)}</td><td>{s.collector_name || '—'}</td>
        <td>{peso(s.arrears?.amount_owed)}</td><td><button className="btn ghost sm" onClick={() => { setEditId(s.id); setF({ stall_number: s.stall_number, vendor_name: s.vendor_name, daily_rate: s.daily_rate, collector_id: s.collector_id ?? '', start_date: s.start_date }); scrollTo({ top: 0, behavior: 'smooth' }); }}>Edit</button></td></tr>))} />
  </section>);
}

function Collectors() {
  const empty = { username: '', password: '', full_name: '', contact_number: '' };
  const [rows, setRows] = useState([]); const [f, setF] = useState(empty); const [err, setErr] = useState(''); const [ok, setOk] = useState('');
  const load = () => api('collectors.php').then(setRows).catch(e => setErr(e.message));
  useEffect(() => { load(); }, []);
  const add = async (e) => {
    e.preventDefault(); setErr(''); setOk('');
    try {
      const u = await api('users.php', { method: 'POST', body: { username: f.username, password: f.password, role: 'collector' } });
      await api('collectors.php', { method: 'POST', body: { user_id: u.id, full_name: f.full_name, contact_number: f.contact_number } });
      setOk('Collector account created.'); setF(empty); load();
    } catch (e2) { setErr(e2.message); }
  };
  const edit = async (c) => {
    const full_name = prompt('Full name', c.full_name); if (full_name === null) return;
    const contact_number = prompt('Contact number', c.contact_number); if (contact_number === null) return;
    try { await api(`collectors.php?id=${c.id}`, { method: 'PUT', body: { full_name, contact_number } }); setOk('Collector updated.'); load(); } catch (e2) { setErr(e2.message); }
  };
  return (<section className="sec"><Head badge="Collectors">Our <em>collectors</em></Head>
    <Msg err={err} ok={ok} />
    <form className="row" onSubmit={add}>
      {[['full_name', 'Full name'], ['contact_number', 'Contact number'], ['username', 'Username'], ['password', 'Password (min 6)']].map(([k, l]) =>
        <label key={k}>{l}<input type={k === 'password' ? 'password' : 'text'} value={f[k]} onChange={e => setF({ ...f, [k]: e.target.value })} required /></label>)}
      <button className="btn or">Add collector</button>
    </form>
    <Table cols={['Name', 'Username', 'Contact', 'Stalls', '']} rows={rows.map(c => <tr key={c.id}><td><b>{c.full_name}</b></td><td>{c.username}</td><td>{c.contact_number}</td><td>{c.stall_count}</td>
      <td><button className="btn ghost sm" onClick={() => edit(c)}>Edit</button></td></tr>)} />
  </section>);
}

function Arrears() {
  const [date, setDate] = useState(today()); const [rows, setRows] = useState([]); const [open, setOpen] = useState(null); const [err, setErr] = useState('');
  useEffect(() => { api(`payments.php?arrears=1&date=${date}`).then(d => setRows(d.arrears || [])).catch(e => setErr(e.message)); }, [date]);
  const total = rows.reduce((a, r) => a + r.amount_owed, 0);
  return (<section className="sec"><Head badge="Arrears">Stalls with <em>unpaid days</em></Head>
    <div className="row"><label>As of<input type="date" value={date} onChange={e => setDate(e.target.value)} /></label></div><Msg err={err} />
    <div className="grid" style={{ marginBottom: 22 }}><div className="card or stat"><b>{peso(total)}</b><span>Total owed</span></div><div className="card stat"><b>{rows.length}</b><span>Stalls in arrears</span></div></div>
    <Table cols={['Stall', 'Vendor', 'Unpaid days', 'Amount owed', 'Unpaid dates']} empty="No arrears. Every stall is up to date." rows={rows.map(r => (
      <tr key={r.stall_id}><td><b>{r.stall_number}</b></td><td>{r.vendor_name}</td><td><span className="tag no">{r.unpaid_days}</span></td><td>{peso(r.amount_owed)}</td>
        <td><button className="btn ghost sm" onClick={() => setOpen(open === r.stall_id ? null : r.stall_id)}>{open === r.stall_id ? 'Hide' : 'Show'}</button>
          {open === r.stall_id && <div style={{ marginTop: 8, fontSize: 13 }}>{r.unpaid_dates.join(', ')}</div>}</td></tr>))} />
  </section>);
}

function Monthly() {
  const [month, setMonth] = useState(today().slice(0, 7)); const [d, setD] = useState(null); const [err, setErr] = useState('');
  useEffect(() => { api(`payments.php?summary=monthly&month=${month}`).then(setD).catch(e => setErr(e.message)); }, [month]);
  return (<section className="sec"><Head badge="Monthly report">Monthly <em>collection</em></Head>
    <div className="row"><label>Month<input type="month" value={month} onChange={e => setMonth(e.target.value)} /></label></div><Msg err={err} />
    {d && <><div className="grid" style={{ marginBottom: 22 }}><div className="card or stat"><b>{peso(d.month_total)}</b><span>Collected in {d.month}</span></div><div className="card stat"><b>{d.days.length}</b><span>Days with payments</span></div></div>
      <Table cols={['Date', 'Payments', 'Daily total']} empty="No payments this month." rows={d.days.map(x => <tr key={x.payment_date}><td>{x.payment_date}</td><td>{x.payment_count}</td><td>{peso(x.daily_total)}</td></tr>)} /></>}
  </section>);
}

export default function App() {
  const [user, setU] = useState(getUser()); const [page, setPage] = useState('dashboard');
  if (!user) return <Login onLogin={u => { setU(u); setPage('dashboard'); }} />;
  const sup = user.role === 'supervisor';
  const tabs = [['dashboard', 'Home'], ['payments', 'Payments'], ...(sup ? [['stalls', 'Stalls'], ['collectors', 'Collectors'], ['arrears', 'Arrears'], ['monthly', 'Monthly report']] : [])];
  const View = { dashboard: Dashboard, payments: Payments, stalls: Stalls, collectors: Collectors, arrears: Arrears, monthly: Monthly }[page];
  return (<>
    <div className="topbar"><span>Sta. Lumina Public Market</span><span>Signed in as {user.username} ({sup ? 'market supervisor' : 'collector'})</span></div>
    <header className="nav"><div className="logo"><i>PP</i>PuestoPay</div>
      <nav className="links" aria-label="Main">{tabs.map(([k, l]) => <button key={k} className={page === k ? 'on' : ''} onClick={() => setPage(k)}>{l}</button>)}</nav>
      <button className="btn" onClick={() => { setUser(null); setU(null); }}>Sign out</button></header>
    <main><View user={user} go={setPage} /></main>
    <footer>© PuestoPay · Public Market Stall Collection</footer></>);
}