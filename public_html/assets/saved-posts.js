(() => {
  'use strict';
  const key = 'gym.saved-post-ids';
  let fallback = [];
  function ids() {
    try {
      const value = JSON.parse(sessionStorage.getItem(key) || 'null');
      if (Array.isArray(value)) return value.filter(id => typeof id === 'string').slice(0, 100);
    } catch {}
    return fallback.slice();
  }
  function toggle(id) {
    const next = new Set(ids());
    if (next.has(id)) next.delete(id);
    else next.add(id);
    fallback = [...next].slice(-100);
    try { sessionStorage.setItem(key, JSON.stringify(fallback)); } catch {}
    return next.has(id);
  }
  window.GymSavedPosts = Object.freeze({ids, toggle});
})();
