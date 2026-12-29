(() => {
  'use strict';
  const config = window.clvTrack;
  if (!config || navigator.webdriver) return;
  const store = {
    get: (key) => { try { return JSON.parse(sessionStorage.getItem(key)); } catch { return null; } },
    set: (key, value) => { try { sessionStorage.setItem(key, JSON.stringify(value)); } catch { return; } },
  };
  const scope = config.url;
  const hosts = [['instagram', 'instagram.com'], ['facebook', 'facebook.com'], ['facebook', 'fb.com'], ['tiktok', 'tiktok.com'], ['pinterest', 'pinterest.'], ['pinterest', 'pin.it'], ['youtube', 'youtube.com'], ['youtube', 'youtu.be'], ['whatsapp', 'whatsapp.com'], ['whatsapp', 'wa.me'], ['google', 'google.'], ['bing', 'bing.com']];
  const known = (host) => hosts.find(([, part]) => (part.endsWith('.') ? `.${host}`.includes(`.${part}`) : host === part || host.endsWith(`.${part}`)))?.[0];
  const detect = () => {
    const query = new URLSearchParams(location.search);
    const utm = (query.get('utm_source') || '').toLowerCase().trim();
    const paid = /cpc|ppc|paid|ads|anuncio/.test((query.get('utm_medium') || '').toLowerCase());
    const campaign = (query.get('utm_campaign') || '').slice(0, 80);
    const alias = { ig: 'instagram', insta: 'instagram', fb: 'facebook', meta: 'facebook', wpp: 'whatsapp', whats: 'whatsapp', tt: 'tiktok', yt: 'youtube', gmb: 'google' };
    const named = alias[utm] || utm.replace(/[^a-z0-9._-]+/g, '-').replace(/^[^a-z0-9]+/, '').slice(0, 40);
    if (query.has('gclid') || (named === 'google' && paid)) return { source: 'google-ads', campaign };
    if (['instagram', 'facebook'].includes(named) && paid) return { source: 'meta-ads', campaign };
    if (named) return { source: named, campaign };
    let host = '';
    try { host = new URL(document.referrer).hostname.toLowerCase(); } catch { host = ''; }
    if (!host || host === location.hostname) return { source: query.has('fbclid') ? 'facebook' : 'direto', campaign };
    return { source: known(host) || host.replace(/^www\./, '').slice(0, 40), campaign };
  };
  const originKey = `clv-origin:${scope}`;
  const seenKey = `clv-seen:${scope}`;
  let origin = store.get(originKey);
  if (!origin) { origin = detect(); store.set(originKey, origin); }
  const seen = new Set(store.get(seenKey) || []);
  let queue = [];
  let timer;
  const flush = () => {
    clearTimeout(timer);
    if (!queue.length) return;
    const body = JSON.stringify({ ...origin, events: queue.splice(0, 30) });
    if (!navigator.sendBeacon?.(config.url, new Blob([body], { type: 'application/json' }))) fetch(config.url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body, keepalive: true, credentials: 'omit' }).catch(() => {});
    if (queue.length) flush();
  };
  const track = (type, product = 0) => {
    const id = `${type}:${product}`;
    if (seen.has(id)) return;
    seen.add(id);
    store.set(seenKey, [...seen]);
    queue.push(product ? { type, product } : { type });
    clearTimeout(timer);
    timer = setTimeout(flush, 1500);
  };
  window.addEventListener('clv-track', (event) => {
    const general = { product: 'viewer', select: 'picker' }[event.detail.type];
    if (general) track(general);
    track(event.detail.type, event.detail.product);
  });
  document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');
    if (!link || !/^https?:$/.test(link.protocol)) return;
    const maps = /(^|\.)google\.[a-z.]+$/.test(link.hostname) && link.pathname.startsWith('/maps') || ['maps.app.goo.gl', 'share.google', 'maps.google.com'].includes(link.hostname);
    const target = maps ? 'maps' : known(link.hostname);
    if (['whatsapp', 'instagram', 'tiktok', 'pinterest', 'youtube', 'facebook', 'maps'].includes(target)) { track(`click_${target}`); flush(); }
  }, true);
  window.addEventListener('pagehide', flush);
  document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') flush(); });
  track('visit');
  if (document.querySelector('.clv-catalog:not(.clv-booking-page)')) track('catalog');
  if (document.querySelector('.clv-booking-page')) track('booking_start');
})();
