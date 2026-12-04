(() => {
  'use strict';

  const cartKey = 'gym:cart';
  const checkoutKey = 'gym:current-checkout';
  let checkout;

  function read(key) {
    try { return JSON.parse(sessionStorage.getItem(key)); }
    catch { return null; }
  }

  function write(key, value) {
    try {
      if (value === null) sessionStorage.removeItem(key);
      else sessionStorage.setItem(key, JSON.stringify(value));
    } catch { /* The cart still works in memory if storage is unavailable. */ }
  }

  function readCart() {
    const cart = read(cartKey);
    return Array.isArray(cart) ? cart.filter(item => item && typeof item.productId === 'string'
      && Number.isSafeInteger(item.quantity) && item.quantity > 0) : [];
  }

  function fingerprint(items) {
    return JSON.stringify(items.map(item => [String(item.productId), Number(item.quantity ?? item.qty)]).sort());
  }

  window.GymStorefrontCart = {
    read: readCart,
    save: cart => write(cartKey, cart.length ? cart : null),
    recordCheckout(orderId, items) {
      checkout = { orderId, fingerprint: fingerprint(items) };
      write(checkoutKey, checkout);
    },
    canRetry(order, cart) {
      const current = checkout ?? read(checkoutKey);
      return Boolean(cart.length && current?.orderId === order.orderId
        && current.fingerprint === fingerprint(cart)
        && current.fingerprint === fingerprint(order.items));
    },
    completeCheckout(orderId) {
      const current = checkout ?? read(checkoutKey);
      if (current?.orderId !== orderId) return null;
      checkout = null;
      write(checkoutKey, null);
      return current.fingerprint;
    },
    fingerprint,
  };
})();
