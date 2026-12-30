// Small wrapper around the PHP endpoints. Cookies (login session) are sent automatically.
async function call(url, body) {
  try {
    const opts = body === undefined ? {} : { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) };
    const r = await fetch('/api/' + url, opts);
    return await r.json();
  } catch {
    return { ok: false, error: 'Cannot reach the backend' };
  }
}

export const api = {
  packs: () => call('packs.php'),
  pool: id => call('pool.php?pack_id=' + id),
  me: () => call('me.php'),
  history: () => call('history.php'),
  register: b => call('register.php', b),
  login: b => call('login.php', b),
  logout: () => call('logout.php', {}),
  open: (pack_id, count = 1) => call('open_pack.php', { pack_id, count }),
  config: () => call('config_public.php'),
  google: credential => call('google_login.php', { credential }),
  topup: () => call('dev_topup.php', { amount: 500000 }),
  inventory: () => call('inventory.php'),
  sell: ids => call('sell_back.php', { ids }),
};
