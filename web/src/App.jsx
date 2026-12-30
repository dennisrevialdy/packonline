import { useEffect, useRef, useState } from 'react';
import { api } from './api.js';
import { ART } from './art.js';

const rp = n => 'Rp' + Number(n).toLocaleString('id-ID');
const COL = { Mythic: '#f5b301', Legendary: '#a855f7', Rare: '#3b82f6', Uncommon: '#10b981', Standard: '#9ca3af' };
const BG = { common: '#d1fae5', rare: '#dbeafe', legend: '#ede9fe' };
const lo = t => +t.value_min;
const hi = t => +t.value_max;
const vtxt = t => (lo(t) === hi(t) ? rp(lo(t)) : rp(lo(t)) + ' – ' + rp(hi(t)));
const avgVal = t => (t.card_avg != null ? +t.card_avg : (lo(t) + hi(t)) / 2); // real cards if the tier has some
const rtp = p => (p.tiers.reduce((s, t) => s + avgVal(t) * t.prob_ppm / 1e6, 0) / p.price) * 100;
const win = p => p.tiers.filter(t => lo(t) >= p.price).reduce((s, t) => s + +t.prob_ppm, 0) / 1e4;
const base = p => p.slug.split('-')[0];

function Modal({ wide, onClose, children }) {
  return (
    <div className="modal on" onClick={e => e.target === e.currentTarget && onClose()}>
      <div className={'box' + (wide ? ' wide' : '')}>{children}</div>
    </div>
  );
}

function GoogleButton({ clientId, onDone }) {
  const box = useRef(null);
  const [err, setErr] = useState('');
  useEffect(() => {
    if (!clientId) return;
    const init = () => {
      window.google.accounts.id.initialize({
        client_id: clientId,
        callback: async resp => {
          const r = await api.google(resp.credential);
          if (r.ok) onDone(r.user, r.linked);
          else setErr(r.error || 'Google login failed');
        },
      });
      window.google.accounts.id.renderButton(box.current, { theme: 'outline', size: 'large', width: 280, text: 'continue_with' });
    };
    if (window.google?.accounts?.id) { init(); return; }
    let el = document.querySelector('script[data-gsi]');
    if (!el) {
      el = document.createElement('script');
      el.src = 'https://accounts.google.com/gsi/client';
      el.async = true;
      el.dataset.gsi = '1';
      document.head.appendChild(el);
    }
    el.addEventListener('load', init);
    return () => el.removeEventListener('load', init);
  }, [clientId]);
  if (!clientId) return null;
  return (
    <>
      <div ref={box} style={{ display: 'flex', justifyContent: 'center', minHeight: 44 }} />
      {err && <p className="err">{err}</p>}
      <div className="divider">or</div>
    </>
  );
}

function AuthModal({ onDone, onClose, clientId }) {
  const [mode, setMode] = useState('login');
  const [f, setF] = useState({ name: '', email: '', password: '' });
  const [err, setErr] = useState('');
  const [busy, setBusy] = useState(false);
  const set = k => e => setF({ ...f, [k]: e.target.value });

  async function submit(e) {
    e.preventDefault();
    setBusy(true);
    setErr('');
    const r = await (mode === 'login' ? api.login(f) : api.register(f));
    setBusy(false);
    if (r.ok) onDone(r.user);
    else setErr(r.error || 'Something went wrong');
  }

  const login = mode === 'login';
  return (
    <Modal onClose={onClose}>
      <h3>{login ? 'Log in' : 'Create account'}</h3>
      <GoogleButton clientId={clientId} onDone={onDone} />
      <form className="form" onSubmit={submit}>
        {!login && <input placeholder="Name" value={f.name} onChange={set('name')} required />}
        <input type="email" placeholder="Email" value={f.email} onChange={set('email')} required />
        <input type="password" placeholder="Password (min 8 characters)" value={f.password} onChange={set('password')} required minLength={8} />
        {err && <p className="err">{err}</p>}
        <button disabled={busy}>{busy ? 'Please wait...' : login ? 'Log in' : 'Sign up'}</button>
      </form>
      <p className="muted">
        {login ? 'No account yet? ' : 'Already have an account? '}
        <button className="link" onClick={() => { setMode(login ? 'register' : 'login'); setErr(''); }}>
          {login ? 'Sign up' : 'Log in'}
        </button>
      </p>
    </Modal>
  );
}

function Odds({ pack, onClose, onPool, bundle }) {
  return (
    <Modal onClose={onClose}>
      <h3>{pack.name}</h3>
      <div className="scroll">
        <table>
          <thead><tr><th>Tier</th><th>Value</th><th>Odds</th></tr></thead>
          <tbody>
            {pack.tiers.map(t => (
              <tr key={t.tier_name}>
                <td style={{ color: COL[t.tier_name], fontWeight: 700 }}>{t.tier_name}</td>
                <td>{vtxt(t)}</td>
                <td>{(t.prob_ppm / 1e4).toFixed(2)}%</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <p className="muted">RTP (average value returned): {rtp(pack).toFixed(1)}%. The prize pool is restocked after every opening, so odds never change.</p>
      {bundle && <p className="muted">{bundle.size}× pull: at least {bundle.min_small_hits} of {bundle.size} cards are {bundle.tier} or better. If the random draw gives fewer, weaker cards are upgraded to {bundle.tier}.</p>}
      <div className="row"><button className="ghost" onClick={onPool}>Prize Pool</button><button onClick={onClose}>Close</button></div>
    </Modal>
  );
}

function Pool({ pack, onClose, onOdds }) {
  const [cards, setCards] = useState(null);
  useEffect(() => {
    api.pool(pack.id).then(r => {
      const order = pack.tiers.map(t => t.tier_name);
      setCards((r.cards || []).sort((a, b) => order.indexOf(a.tier_name) - order.indexOf(b.tier_name)));
    });
  }, [pack]);
  return (
    <Modal wide onClose={onClose}>
      <h3>{pack.name} – Prize Pool</h3>
      {cards === null ? <p className="muted">Loading...</p> : !cards.length ? (
        <p className="muted">No cards added yet.</p>
      ) : (
        <div className="pgrid">
          {cards.map(c => (
            <div className="pc" key={c.id} style={{ borderColor: COL[c.tier_name] }}>
              <div className="im">{c.image_url ? <img src={c.image_url} alt="" /> : 'No photo'}</div>
              <b>{c.name}</b>
              <span style={{ color: COL[c.tier_name], fontWeight: 700 }}>{c.tier_name}</span><br />{rp(c.value)}
            </div>
          ))}
        </div>
      )}
      <div className="row"><button className="ghost" onClick={onOdds}>Odds</button><button onClick={onClose}>Close</button></div>
    </Modal>
  );
}

function Result({ pack, r, onClose, onAgain, onSold }) {
  const [flip, setFlip] = useState(false);
  const [sold, setSold] = useState(null);
  const [busy, setBusy] = useState(false);
  async function sell() {
    setBusy(true);
    const s = await api.sell([r.inventory_id]);
    setBusy(false);
    if (s.ok) { setSold(s.credited); onSold(s.balance); } else alert(s.error);
  }
  const c = COL[r.tier] || '#999';
  return (
    <Modal onClose={onClose}>
      <h3>{pack.name}</h3>
      <div className={'card' + (flip ? ' flip' : '')} onClick={() => setFlip(true)}>
        <div className="inner">
          <div className="face front" style={{ padding: 0, overflow: 'hidden', background: 'var(--surface)' }} dangerouslySetInnerHTML={{ __html: ART[base(pack)] }} />
          <div className="face back" style={{ borderColor: c, display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center' }}>
            {r.card.image_url && <img src={r.card.image_url} alt="" />}
            <div className="tier" style={{ color: c }}>{r.tier}</div>
            <div className="val">{rp(r.value)}</div>
            <div className="muted">{r.card.name}</div>
          </div>
        </div>
      </div>
      {!flip && <p className="muted">Tap the card to reveal</p>}
      {flip && (sold !== null ? (
        <p className="muted">Sold back for {rp(sold)}. It was added to your balance.</p>
      ) : (
        <button className="ghost" disabled={busy} onClick={sell} style={{ width: '100%', marginBottom: 8 }}>
          Sell back for {rp(r.sell_price)} ({r.sellback_percent}%)
        </button>
      ))}
      <div className="row"><button className="ghost" onClick={onClose}>Close</button><button onClick={onAgain}>Open Again</button></div>
    </Modal>
  );
}

function ResultMulti({ pack, r, onClose, onAgain, onSold }) {
  const [sel, setSel] = useState([]);
  const [sold, setSold] = useState([]);
  const [busy, setBusy] = useState(false);
  const items = [...r.results].sort((a, b) => b.value - a.value);
  const total = items.reduce((s, x) => s + x.value, 0);
  const left = items.filter(x => !sold.includes(x.inventory_id));
  const chosen = left.filter(x => sel.includes(x.inventory_id));
  const toggle = id => setSel(list => (list.includes(id) ? list.filter(x => x !== id) : [...list, id]));

  async function sell() {
    setBusy(true);
    const ids = chosen.map(x => x.inventory_id);
    const s = await api.sell(ids);
    setBusy(false);
    if (s.ok) { onSold(s.balance); setSold(o => [...o, ...ids]); setSel([]); } else alert(s.error);
  }

  return (
    <Modal wide onClose={onClose}>
      <h3>{pack.name} · {r.count}× pull</h3>
      <p className="muted">Spent {rp(pack.price * r.count)} · Total card value {rp(total)}</p>
      <div className="pgrid big">
        {items.map(c => {
          const id = c.inventory_id;
          const gone = sold.includes(id);
          return (
            <div key={id} className={'pc pick' + (sel.includes(id) ? ' on' : '')} style={{ borderColor: COL[c.tier], opacity: gone ? 0.35 : 1 }} onClick={() => !gone && toggle(id)}>
              <div className="im">{c.card.image_url ? <img src={c.card.image_url} alt="" /> : 'No photo'}</div>
              <b>{c.card.name}</b>
              <span style={{ color: COL[c.tier], fontWeight: 700 }}>{c.tier}</span>
              {c.guaranteed ? <span className="muted"> · guaranteed</span> : null}<br />
              {gone ? 'Sold' : rp(c.value)}
            </div>
          );
        })}
      </div>
      <p className="muted">Tap cards to pick the ones you want to sell back ({r.sellback_percent}% of their value). The rest stay in My Cards.</p>
      <div className="row">
        <button className="ghost" onClick={() => setSel(left.filter(x => x.tier === 'Standard').map(x => x.inventory_id))}>Select Standard</button>
        <button className="ghost" disabled={!chosen.length || busy} onClick={sell}>Sell {chosen.length} for {rp(chosen.reduce((s, x) => s + x.sell_price, 0))}</button>
      </div>
      <div className="row" style={{ marginTop: 8 }}>
        <button className="ghost" onClick={onClose}>Close</button>
        <button onClick={onAgain}>Open {r.count}× Again</button>
      </div>
    </Modal>
  );
}

function Cards({ onSold }) {
  const [data, setData] = useState(null);
  const load = async () => setData(await api.inventory());
  useEffect(() => { load(); }, []);

  async function sell(c) {
    if (!window.confirm('Sell ' + c.name + ' for ' + rp(c.sell_price) + '?')) return;
    const s = await api.sell([c.id]);
    if (s.ok) { onSold(s.balance); load(); } else { alert(s.error); load(); }
  }

  if (!data) return <p className="muted">Loading...</p>;
  if (!data.ok) return <p className="muted">{data.error}</p>;
  if (!data.items.length) return <p className="muted">You have no cards yet. Open a pack!</p>;
  return (
    <>
      <p className="muted">Selling back pays {data.sellback_percent}% of the card value to your balance. That balance can only be used to open packs.</p>
      <div className="pgrid big">
        {data.items.map(c => (
          <div className="pc" key={c.id} style={{ borderColor: COL[c.tier_name] }}>
            <div className="im">{c.image_url ? <img src={c.image_url} alt="" /> : 'No photo'}</div>
            <b>{c.name}</b>
            <span style={{ color: COL[c.tier_name], fontWeight: 700 }}>{c.tier_name}</span><br />{rp(c.value)}
            <button className="ghost" onClick={() => sell(c)}>Sell {rp(c.sell_price)}</button>
          </div>
        ))}
      </div>
    </>
  );
}

export default function App() {
  const [user, setUser] = useState(null);
  const [packs, setPacks] = useState([]);
  const [hist, setHist] = useState([]);
  const [ready, setReady] = useState(false);
  const [modal, setModal] = useState(null);
  const [view, setView] = useState('packs');
  const [cfg, setCfg] = useState({});
  const busy = useRef(false);

  const loadHist = async () => setHist((await api.history()).history || []);

  useEffect(() => {
    (async () => {
      const [p, m, c] = await Promise.all([api.packs(), api.me(), api.config()]);
      setCfg(c || {});
      setPacks((p.packs || []).map(x => ({ ...x, price: +x.price })));
      setUser(m.user || null);
      if (m.user) loadHist();
      setReady(true);
    })();
  }, []);

  const closeModal = () => { setModal(null); if (user) loadHist(); };
  const byId = id => packs.find(p => p.id === id);

  async function open(id, count = 1) {
    if (!user) return setModal({ type: 'auth' });
    if (busy.current) return;
    busy.current = true;
    const r = await api.open(id, count);
    busy.current = false;
    if (r.ok) {
      setUser(u => ({ ...u, balance: r.balance }));
      setModal(count === 1
        ? { type: 'result', id, r: { ...r.results[0], sellback_percent: r.sellback_percent } }
        : { type: 'result10', id, r });
    } else if (r.error === 'login required') {
      setUser(null);
      setModal({ type: 'auth' });
    } else {
      setModal({ type: 'msg', text: r.error });
    }
  }

  async function topup() {
    const r = await api.topup();
    if (r.ok) setUser(u => ({ ...u, balance: r.balance }));
    else setModal({ type: 'msg', text: r.error });
  }

  async function logout() {
    await api.logout();
    setUser(null);
    setHist([]);
    setView('packs');
  }

  const m = modal;
  const bz = cfg.bundle || { size: 10, min_small_hits: 5, tier: 'Uncommon' };
  return (
    <>
      <div className="demo">LOCAL DEV – React + PHP/MySQL backend</div>
      <header>
        <div className="logo">Pack<span>Online</span></div>
        {user ? (
          <div className="bal">
            <span className="me">{user.name}</span> · Balance: {rp(user.balance)}
            <button className="ghost" onClick={topup}>+ Dev top-up</button>
            <button className="ghost" onClick={logout}>Log out</button>
          </div>
        ) : (
          <div className="bal"><button onClick={() => setModal({ type: 'auth' })}>Log in / Sign up</button></div>
        )}
      </header>
      <main>
        {user && (
          <div className="tabs">
            <button className={view === 'packs' ? '' : 'ghost'} onClick={() => setView('packs')}>Packs</button>
            <button className={view === 'cards' ? '' : 'ghost'} onClick={() => setView('cards')}>My Cards</button>
          </div>
        )}
        {user && view === 'cards' ? (
          <>
            <h2>My Cards</h2>
            <Cards onSold={b => setUser(u => ({ ...u, balance: b }))} />
          </>
        ) : (
        <>
        <h2>Choose a Pack</h2>
        {!ready ? <p className="muted">Loading...</p> : !packs.length ? (
          <p className="muted">Cannot reach the backend. In the project folder run <b>php -S localhost:8000</b>.</p>
        ) : (
          <div className="grid">
            {packs.map(p => {
              const b = base(p);
              return (
                <div className="pack" key={p.id}>
                  <div className="art" style={{ background: BG[b] }} dangerouslySetInnerHTML={{ __html: ART[b] }} />
                  <span className={'tag ' + p.variant}>{p.variant === 'low' ? 'LOW CHANCE · BIG JACKPOT' : 'HIGH CHANCE · FREQUENT WINS'}</span>
                  <h3>{p.name}</h3>
                  <div className="price">{rp(p.price)}</div>
                  <div className="muted">
                    Top prize up to {rp(hi(p.tiers[0]))}<br />
                    Chance to win at least the pack price: {win(p).toFixed(1)}%<br />
                    RTP ± {rtp(p).toFixed(0)}%
                  </div>
                  <div className="row">
                    <button className="ghost" onClick={() => setModal({ type: 'odds', id: p.id })}>Odds</button>
                    <button className="ghost" onClick={() => setModal({ type: 'pool', id: p.id })}>Prize Pool</button>
                    <button onClick={() => open(p.id)}>Open Pack</button>
                  </div>
                  <button className="ten" onClick={() => open(p.id, bz.size)}>Open {bz.size}× for {rp(p.price * bz.size)}</button>
                  <span className="muted" style={{ fontSize: 12 }}>{bz.size}× pull guarantees at least {bz.min_small_hits} {bz.tier} or better</span>
                </div>
              );
            })}
          </div>
        )}
        {user && (
          <div className="hist">
            <h2>History</h2>
            <ul>
              {hist.length ? hist.map(h => (
                <li key={h.id}><span>{h.pack} – <b style={{ color: COL[h.tier_name] }}>{h.tier_name}</b></span><span>{rp(h.value)}</span></li>
              )) : <li className="muted">No packs opened yet.</li>}
            </ul>
          </div>
        )}
        </>
        )}
      </main>

      {m?.type === 'auth' && (
        <AuthModal
          clientId={cfg.google_client_id}
          onClose={() => setModal(null)}
          onDone={(u, linked) => {
            setUser(u);
            setModal(linked ? { type: 'msg', title: 'Account linked', text: 'Your existing account is now linked to Google. Password login is switched off for it, so use the Google button from now on.' } : null);
            loadHist();
          }}
        />
      )}
      {m?.type === 'odds' && <Odds pack={byId(m.id)} bundle={cfg.bundle} onClose={closeModal} onPool={() => setModal({ type: 'pool', id: m.id })} />}
      {m?.type === 'pool' && <Pool pack={byId(m.id)} onClose={closeModal} onOdds={() => setModal({ type: 'odds', id: m.id })} />}
      {m?.type === 'result' && <Result pack={byId(m.id)} r={m.r} onClose={closeModal} onAgain={() => { setModal(null); open(m.id); }} onSold={b => setUser(u => ({ ...u, balance: b }))} />}
      {m?.type === 'result10' && (
        <ResultMulti pack={byId(m.id)} r={m.r} onClose={closeModal} onAgain={() => { setModal(null); open(m.id, m.r.count); }} onSold={b => setUser(u => ({ ...u, balance: b }))} />
      )}
      {m?.type === 'msg' && (
        <Modal onClose={closeModal}>
          <h3>{m.title || 'Could not complete'}</h3>
          <p className="muted">{m.text}</p>
          <button onClick={closeModal}>OK</button>
        </Modal>
      )}
    </>
  );
}
