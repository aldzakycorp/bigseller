(() => {
  const CACHE_PREFIX = 'bs:page:';
  const VERSION_KEY = 'bs:sync:version';
  const MAX_AGE_MS = 5 * 60 * 1000; // 5 menit (SWR)
  const POLL_MS = 45000;
  const memory = new Map();

  function canUse() {
    return window.history && window.localStorage && window.fetch;
  }
  if (!canUse()) return;

  function key(url) {
    try {
      const u = new URL(url, window.location.origin);
      u.hash = '';
      return CACHE_PREFIX + u.pathname + u.search;
    } catch { return null; }
  }

  function read(url) {
    const k = key(url);
    if (!k) return null;
    if (memory.has(k)) return memory.get(k);
    try {
      const raw = localStorage.getItem(k);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      memory.set(k, parsed);
      return parsed;
    } catch { return null; }
  }

  function write(url, payload) {
    const k = key(url);
    if (!k) return;
    memory.set(k, payload);
    try { localStorage.setItem(k, JSON.stringify(payload)); } catch {
      try {
        Object.keys(localStorage).forEach((kk) => { if (kk.startsWith(CACHE_PREFIX)) localStorage.removeItem(kk); });
        localStorage.setItem(k, JSON.stringify(payload));
      } catch {}
    }
  }

  function clearAll() {
    memory.clear();
    try { Object.keys(localStorage).forEach((kk) => { if (kk.startsWith(CACHE_PREFIX)) localStorage.removeItem(kk); }); } catch {}
  }

  function currentUrl() {
    return window.location.pathname + window.location.search;
  }

  function isInternalLink(a) {
    if (!a || a.target || a.hasAttribute('download')) return false;
    if (a.dataset.noSoft !== undefined) return false;
    const url = new URL(a.href, window.location.origin);
    if (url.origin !== window.location.origin) return false;
    if (url.pathname.startsWith('/logout')) return false;
    if (url.pathname.startsWith('/orders/export') || url.pathname.startsWith('/orders/template')) return false;
    const href = a.getAttribute('href') || '';
    if (href.startsWith('#')) return false;
    return true;
  }

  function captureState() {
    const main = document.getElementById('appMain');
    const scripts = document.getElementById('pageScripts');
    const title = document.getElementById('pageTitle');
    if (!main) return null;
    return {
      url: currentUrl(),
      title: document.title,
      pageTitle: title ? title.textContent : '',
      mainHtml: main.innerHTML,
      scriptsHtml: scripts ? scripts.innerHTML : '',
      ts: Date.now(),
    };
  }

  function saveCurrent() {
    const state = captureState();
    if (state) write(state.url, state);
  }

  function executeScripts(container, html) {
    container.innerHTML = html || '';
    const scripts = Array.from(container.querySelectorAll('script'));
    scripts.forEach((old) => {
      const s = document.createElement('script');
      for (const attr of old.attributes) s.setAttribute(attr.name, attr.value);
      if (old.src) {
        s.src = old.src;
        s.async = false;
      } else {
        s.textContent = old.textContent;
      }
      old.parentNode.replaceChild(s, old);
    });
  }

  function updateSidebarActive(url) {
    const target = new URL(url, window.location.origin);
    const path = target.pathname;
    document.querySelectorAll('aside nav a[href]').forEach((a) => {
      try {
        const u = new URL(a.href, window.location.origin);
        const active = u.pathname === path && u.search === target.search;
        // fallback: match by path when query differs (tabs/filters)
        const pathMatch = u.pathname === path;
        const isActive = active || (pathMatch && (u.search === '' || active));
        a.classList.toggle('bg-white/10', isActive);
        a.classList.toggle('text-white', isActive);
        a.classList.toggle('shadow-inner', isActive);
        a.classList.toggle('text-slate-300', !isActive);
        const icon = a.querySelector('span.w-7');
        if (icon) {
          icon.classList.toggle('bg-brand-500', isActive);
          icon.classList.toggle('text-white', isActive);
          icon.classList.toggle('bg-white/5', !isActive);
          icon.classList.toggle('text-slate-400', !isActive);
        }
        const dot = a.querySelector('span.ml-auto');
        if (dot) dot.style.display = isActive ? '' : 'none';
      } catch {}
    });
  }

  function applyState(state, options = {}) {
    const main = document.getElementById('appMain');
    const scripts = document.getElementById('pageScripts');
    const title = document.getElementById('pageTitle');
    if (!main || !state) return;
    main.innerHTML = state.mainHtml || '';
    if (title && typeof state.pageTitle === 'string') title.textContent = state.pageTitle;
    if (state.title) document.title = state.title;
    if (scripts) executeScripts(scripts, state.scriptsHtml || '');
    if (options.scroll === 'preserve') {
      window.scrollTo(0, options.scrollY || 0);
    } else if (options.scroll === 'top') {
      window.scrollTo(0, 0);
    } else if (options.scroll === 'restore') {
      window.scrollTo(0, options.scrollY || 0);
    }
    updateSidebarActive(state.url || currentUrl());
    bindMainForms();
  }

  async function fetchPage(url) {
    const target = new URL(url, window.location.origin);
    const res = await fetch(target.pathname + target.search, {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
      credentials: 'same-origin',
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const html = await res.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const main = doc.getElementById('appMain');
    const scripts = doc.getElementById('pageScripts');
    const title = doc.getElementById('pageTitle');
    if (!main) throw new Error('Main content not found');
    return {
      url: target.pathname + target.search,
      title: doc.title || document.title,
      pageTitle: title ? title.textContent : '',
      mainHtml: main.innerHTML,
      scriptsHtml: scripts ? scripts.innerHTML : '',
      ts: Date.now(),
    };
  }

  let inflight = null;
  async function navigate(url, opts = {}) {
    const target = new URL(url, window.location.origin);
    const targetUrl = target.pathname + target.search;
    const current = currentUrl();
    if (targetUrl === current && !opts.force) return;

    saveCurrent();
    if (typeof toggleSidebar === 'function') toggleSidebar(false);
    const cached = read(targetUrl);
    if (cached && !opts.force) {
      applyState(cached, { scroll: 'top' });
      history.pushState({ url: targetUrl }, '', targetUrl);
      revalidate(targetUrl, { silent: true });
      return;
    }

    try {
      const state = await fetchPage(targetUrl);
      write(targetUrl, state);
      applyState(state, { scroll: 'top' });
      history.pushState({ url: targetUrl }, '', targetUrl);
    } catch (e) {
      window.location.href = targetUrl; // fallback aman
    }
  }

  async function revalidate(url) {
    const target = new URL(url, window.location.origin);
    const targetUrl = target.pathname + target.search;
    if (inflight === targetUrl) return;
    inflight = targetUrl;
    try {
      const state = await fetchPage(targetUrl);
      const prev = read(targetUrl);
      write(targetUrl, state);
      if (currentUrl() === targetUrl) {
        const changed = !prev || prev.mainHtml !== state.mainHtml || prev.scriptsHtml !== state.scriptsHtml || prev.pageTitle !== state.pageTitle;
        if (changed) {
          const scrollY = window.scrollY;
          applyState(state, { scroll: 'preserve', scrollY });
        }
      }
    } catch (e) {
      // biarkan cache lama
    } finally {
      if (inflight === targetUrl) inflight = null;
    }
  }

  function bindMainForms() {
    const main = document.getElementById('appMain');
    if (!main) return;
    main.querySelectorAll('form[method="GET"], form:not([method])').forEach((form) => {
      if (form.dataset.softBound === '1') return;
      form.dataset.softBound = '1';
      form.addEventListener('submit', (e) => {
        if (form.hasAttribute('data-no-soft') || form.target === '_blank') return;
        if (form.enctype === 'multipart/form-data') return;
        e.preventDefault();
        const fd = new FormData(form);
        const params = new URLSearchParams();
        for (const [k, v] of fd.entries()) { if (typeof v === 'string') params.append(k, v); }
        const action = form.getAttribute('action') || window.location.pathname;
        const qs = params.toString();
        const url = action + (qs ? (action.includes('?') ? '&' : '?') + qs : '');
        navigate(url);
      });
    });
  }

  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target.closest('a[href]');
    if (!a || !isInternalLink(a)) return;
    e.preventDefault();
    navigate(a.href);
  });

  window.addEventListener('popstate', () => {
    const url = currentUrl();
    const cached = read(url);
    if (cached) {
      applyState(cached, { scroll: 'top' });
      revalidate(url);
    } else {
      fetchPage(url).then((state) => { write(url, state); applyState(state, { scroll: 'top' }); }).catch(() => window.location.reload());
    }
  });

  const origSendJson = window.sendJson;
  if (typeof origSendJson === 'function') {
    window.sendJson = async (...args) => {
      const result = await origSendJson(...args);
      clearAll();
      return result;
    };
  }

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method !== 'GET') clearAll();
  }, true);

  let prefetchTimer = null;
  document.addEventListener('pointerenter', (e) => {
    const a = e.target.closest && e.target.closest('a[href]');
    if (!a || !isInternalLink(a)) return;
    const url = new URL(a.href, window.location.origin).pathname + new URL(a.href, window.location.origin).search;
    const cached = read(url);
    if (cached && (Date.now() - cached.ts) < MAX_AGE_MS) return;
    clearTimeout(prefetchTimer);
    prefetchTimer = setTimeout(() => { fetchPage(url).then((state) => write(url, state)).catch(() => {}); }, 120);
  }, true);

  async function pollVersion() {
    try {
      const res = await fetch('/api/sync/version', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      if (!res.ok) return;
      const data = await res.json();
      const next = data.version || '';
      const prev = localStorage.getItem(VERSION_KEY) || '';
      if (prev && next && prev !== next) {
        clearAll();
        revalidate(currentUrl());
      }
      if (next) localStorage.setItem(VERSION_KEY, next);
    } catch {}
  }

  saveCurrent();
  bindMainForms();
  setTimeout(pollVersion, 3000);
  setInterval(pollVersion, POLL_MS);
  window.__appCache = { clearAll, revalidateCurrent: () => revalidate(currentUrl()), read };
})();
