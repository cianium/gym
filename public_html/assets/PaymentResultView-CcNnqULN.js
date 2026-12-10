import { a as e, n as t, r as n, t as r } from "./jsx-runtime-d5rYQebX.js";
import { n as i, t as a } from "./circle-check-Bmj4ndXf.js";
import {
  $ as o,
  B as s,
  d as c,
  j as l,
  k as u,
  r as d,
} from "./index-e0f6d038bb.js?v=20261210-gym-brand2";
import { t as f } from "./clock-nKqGcUJh.js";
import { t as p } from "./loader-circle-b0lv0L23.js";
import { t as m } from "./shield-check-DAjaVvgz.js";
var h = t(`circle-x`, [
    [`circle`, { cx: `12`, cy: `12`, r: `10`, key: `1mglay` }],
    [`path`, { d: `m15 9-6 6`, key: `1uzhvr` }],
    [`path`, { d: `m9 9 6 6`, key: `z0biqf` }],
  ]),
  g = t(`headphones`, [
    [
      `path`,
      {
        d: `M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3`,
        key: `1xhozi`,
      },
    ],
  ]),
  _ = e(n(), 1),
  v = r(),
  y = 3e3,
  b = 6e4,
  pendingStatuses = new Set([`pending`, `processing`, `verification_pending`]),
  refundStatuses = {
    refunded: [`وجه بازگردانده شد`, `بازگشت وجه این سفارش ثبت شده است.`],
    refund_required: [`در انتظار بازگشت وجه`, `وضعیت بازگشت وجه این سفارش در حال پیگیری است.`],
    reconciliation_required: [`نیازمند بررسی پرداخت`, `وضعیت این تراکنش در حال بررسی است. برای پیگیری با پشتیبانی تماس بگیرید.`],
  };

function ReceiptItem({ item }) {
  const [busy, setBusy] = _.useState(false);
  const [message, setMessage] = _.useState('');
  async function save() {
    setBusy(true);
    setMessage('');
    try {
      await window.GymOrderDownload.save(item.downloadToken);
      setMessage('دانلود آغاز شد.');
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  return v.jsxs('li', {
    className: 'rounded-xl border border-white/10 p-3 space-y-2 break-words',
    children: [
      v.jsx('span', { children: item.title + ' × ' + u(item.qty) }),
      item.downloadToken && v.jsx('button', {
        type: 'button',
        onClick: save,
        disabled: busy,
        className: 'block min-h-[44px] px-3 rounded-xl bg-[#254F38]/50 text-[#F5F2EC] font-bold focus-visible:ring-2 focus-visible:ring-[#F5F2EC] disabled:opacity-70',
        children: busy ? 'در حال دریافت فایل…' : 'دانلود PDF',
      }),
      v.jsx('p', {
        role: 'status',
        className: 'text-[#C8C4BC] empty:hidden',
        children: message || window.GymOrderDownload.unavailable[item.downloadStatus],
      }),
    ],
  });
}

const x = ({
    orderId: e,
    onRetryPayment: retryPayment,
    canRetryPayment,
    onNavigate: n,
    onOrderPaidSuccess: r,
  }) => {
    let [x, S] = (0, _.useState)(null),
      [C, w] = (0, _.useState)(!0),
      [T, E] = (0, _.useState)(null),
      [D, O] = (0, _.useState)(!1),
      [k, A] = (0, _.useState)(0),
      N = (0, _.useRef)(null),
      latestRequest = _.useRef(0),
      paidCallback = _.useRef(r),
      P = e || new URLSearchParams(window.location.search).get('orderId');
    paidCallback.current = r;

    const F = _.useCallback(async (orderId, manual = false) => {
      const requestId = ++latestRequest.current;
      if (manual) {
        w(true);
        E(null);
      }
      try {
        const order = await c(orderId);
        if (requestId !== latestRequest.current) return null;
        S(order);
        if (order.status === 'paid' && N.current !== order.orderId) {
          N.current = order.orderId;
          paidCallback.current?.(order);
        }
        return order;
      } catch (error) {
        if (manual && requestId === latestRequest.current) {
          E(error instanceof Error ? error.message : 'اطلاعات سفارش دریافت نشد.');
        }
        return null;
      } finally {
        if (manual && requestId === latestRequest.current) w(false);
      }
    }, []);

    _.useEffect(() => {
      S(null);
      O(false);
      A(0);
      if (P) F(P, true);
      else {
        w(false);
        E('شناسهٔ سفارش در آدرس پیدا نشد.');
      }
      return () => { latestRequest.current++; };
    }, [P, F]);

    _.useEffect(() => {
      const reloadReceipt = event => {
        if (event.persisted) window.location.reload();
      };
      window.addEventListener('pageshow', reloadReceipt);
      return () => window.removeEventListener('pageshow', reloadReceipt);
    }, []);

    const I = x?.orderId === P && pendingStatuses.has(x?.status);
    _.useEffect(() => {
      if (!I || D || C) return;
      const started = Date.now();
      let active = true;
      let next;
      async function poll() {
        A(Math.min(60, Math.round((Date.now() - started) / 1000)));
        const order = await F(P);
        if (active && (!order || pendingStatuses.has(order.status))) next = window.setTimeout(poll, y);
      }
      next = window.setTimeout(poll, y);
      const deadline = window.setTimeout(() => {
        active = false;
        window.clearTimeout(next);
        O(true);
      }, b);
      return () => {
        active = false;
        window.clearTimeout(next);
        window.clearTimeout(deadline);
      };
    }, [P, I, D, C, F]);

    const refund = refundStatuses[x?.status];
    const canRetry = x && ['failed', 'cancelled'].includes(x.status) && canRetryPayment(x);
    let L =
      d.find((e) => e.id === x?.gateway)?.title ||
      (x?.gateway === `sep` ? `درگاه سامان (سپ)` : `درگاه آنلاین زرین‌پال`);
    return (0, v.jsx)(`div`, {
      dir: `rtl`,
      className: `min-h-screen pb-28 md:pb-16 pt-4 sm:pt-8 px-3 sm:px-6 overflow-x-hidden`,
      children: (0, v.jsxs)(`div`, {
        className: `max-w-2xl mx-auto space-y-5 min-w-0`,
        children: [
          (0, v.jsxs)(`div`, {
            "aria-live": `polite`,
            className: `bg-[#232329] border border-white/10 rounded-3xl p-5 sm:p-8 shadow-2xl space-y-6 min-w-0`,
            children: [
              C
                ? (0, v.jsxs)(`div`, {
                    className: `py-12 text-center space-y-4`,
                    children: [
                      (0, v.jsx)(p, {
                        className: `w-10 h-10 text-[#FF581F] animate-spin mx-auto`,
                      }),
                      (0, v.jsxs)(`div`, {
                        className: `space-y-1`,
                        children: [
                          (0, v.jsx)(`h1`, {
                            className: `text-base sm:text-lg font-extrabold text-[#F5F2EC]`,
                            children: `در حال استعلام وضعیت سفارش از سرور...`,
                          }),
                          (0, v.jsx)(`p`, {
                            className: `text-xs text-[#C8C4BC]`,
                            children: `لطفاً چند لحظه صبر کنید تا تأییدیه نهایی درگاه دریافت شود.`,
                          }),
                        ],
                      }),
                    ],
                  })
                : T || !x
                  ? (0, v.jsxs)(`div`, {
                      className: `py-8 text-center space-y-4`,
                      children: [
                        (0, v.jsx)(`div`, {
                          className: `w-14 h-14 rounded-2xl bg-[#9E3A34]/20 border border-[#9E3A34]/50 flex items-center justify-center mx-auto text-[#F28B82]`,
                          children: (0, v.jsx)(i, { className: `w-7 h-7` }),
                        }),
                        (0, v.jsx)(`h1`, {
                          className: `text-lg font-extrabold text-[#F5F2EC]`,
                          children: T || `اطلاعات سفارش یافت نشد`,
                        }),
                        (0, v.jsxs)(`div`, {
                          className: `flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 pt-2`,
                          children: [
                            P && v.jsx('button', {
                              type: 'button',
                              onClick: () => F(P, true),
                              className: 'min-h-[44px] px-5 py-2.5 rounded-xl bg-[#18181C] border border-white/15 text-[#F5F2EC] font-bold focus-visible:ring-2 focus-visible:ring-[#FF581F]',
                              children: 'بررسی دوباره',
                            }),
                            (0, v.jsxs)(`button`, {
                              type: `button`,
                              onClick: () => window.location.assign(`/athlete#recover`),
                              className: `min-h-[44px] px-5 py-2.5 rounded-xl bg-[#FF581F] text-[#101013] font-extrabold text-xs sm:text-sm inline-flex items-center justify-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F5F2EC]`,
                              children: [
                                (0, v.jsx)(s, { className: `w-4 h-4` }),
                                (0, v.jsx)(`span`, {
                                  children: `بازیابی سفارش`,
                                }),
                              ],
                            }),
                            (0, v.jsxs)(`button`, {
                              type: `button`,
                              onClick: () => n(`contact`),
                              className: `min-h-[44px] px-5 py-2.5 rounded-xl bg-[#18181C] border border-white/15 text-[#F5F2EC] font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FF581F]`,
                              children: [
                                (0, v.jsx)(g, {
                                  className: `w-4 h-4 text-[#FF581F]`,
                                }),
                                (0, v.jsx)(`span`, {
                                  children: `تماس با پشتیبانی`,
                                }),
                              ],
                            }),
                          ],
                        }),
                      ],
                    })
                  : x.status === `paid`
                    ? (0, v.jsxs)(`div`, {
                        className: `space-y-6 min-w-0`,
                        children: [
                          (0, v.jsxs)(`div`, {
                            className: `flex flex-col items-center text-center space-y-3`,
                            children: [
                              (0, v.jsx)(`div`, {
                                className: `w-16 h-16 rounded-2xl bg-[#254F38]/35 border border-[#3E7B59]/70 flex items-center justify-center text-[#9CE2B9]`,
                                children: (0, v.jsx)(a, {
                                  className: `w-9 h-9`,
                                }),
                              }),
                              (0, v.jsx)(`span`, {
                                className: `px-3 py-1 rounded-full bg-[#254F38]/30 border border-[#3E7B59]/50 text-[#9CE2B9] text-xs font-bold`,
                                children: `پرداخت موفق و تأیید شده`,
                              }),
                              (0, v.jsx)(`h1`, {
                                className: `text-xl sm:text-2xl font-extrabold text-[#F5F2EC]`,
                                children: `سفارش شما با موفقیت ثبت و فعال شد`,
                              }),
                              (0, v.jsx)(`p`, {
                                className: `text-xs sm:text-sm text-[#C8C4BC] max-w-md leading-relaxed`,
                                children: `رسید تراکنش ثبت شد. جزئیات و فایل‌های این سفارش در ادامه آمده‌اند.`,
                              }),
                            ],
                          }),
                          (0, v.jsxs)(`div`, {
                            className: `bg-[#18181C] border border-white/10 rounded-2xl p-4 sm:p-5 space-y-3 text-xs sm:text-sm min-w-0`,
                            children: [
                              (0, v.jsxs)(`div`, {
                                className: `flex items-center justify-between gap-2 pb-2.5 border-b border-white/10`,
                                children: [
                                  (0, v.jsx)(`span`, {
                                    className: `text-[#C8C4BC]`,
                                    children: `شماره سفارش:`,
                                  }),
                                  (0, v.jsx)(`span`, {
                                    className: `font-extrabold text-[#F5F2EC] tabular-nums`,
                                    children: x.orderNumber,
                                  }),
                                ],
                              }),
                              (0, v.jsxs)(`div`, {
                                className: `flex items-center justify-between gap-2 pb-2.5 border-b border-white/10`,
                                children: [
                                  (0, v.jsx)(`span`, {
                                    className: `text-[#C8C4BC]`,
                                    children: `کد پیگیری بانکی:`,
                                  }),
                                  (0, v.jsx)(`span`, {
                                    className: `font-mono font-extrabold text-[#FF581F] tabular-nums`,
                                    children: x.trackingCode,
                                  }),
                                ],
                              }),
                              (0, v.jsxs)(`div`, {
                                className: `flex items-center justify-between gap-2 pb-2.5 border-b border-white/10`,
                                children: [
                                  (0, v.jsx)(`span`, {
                                    className: `text-[#C8C4BC]`,
                                    children: `درگاه پرداخت:`,
                                  }),
                                  (0, v.jsx)(`span`, {
                                    className: `font-semibold text-[#F5F2EC]`,
                                    children: L,
                                  }),
                                ],
                              }),
                              (0, v.jsxs)(`div`, {
                                className: `flex items-center justify-between gap-2 pt-0.5`,
                                children: [
                                  (0, v.jsx)(`span`, {
                                    className: `text-[#C8C4BC] font-bold`,
                                    children: `مبلغ پرداخت‌شده:`,
                                  }),
                                  (0, v.jsxs)(`div`, {
                                    className: `flex items-baseline gap-1 whitespace-nowrap`,
                                    children: [
                                      (0, v.jsx)(`span`, {
                                        className: `text-base sm:text-lg font-extrabold text-[#FF581F] tabular-nums`,
                                        children: u(x.totalAmount),
                                      }),
                                      (0, v.jsx)(`span`, {
                                        className: `text-xs text-[#C8C4BC]`,
                                        children: `تومان`,
                                      }),
                                    ],
                                  }),
                                ],
                              }),
                            ],
                          }),
                          x.items.length > 0 && v.jsxs('section', {
                            className: 'rounded-2xl bg-[#18181C] p-4 border border-white/10 space-y-3',
                            children: [
                              v.jsx('h2', { className: 'font-bold text-[#F5F2EC]', children: 'اقلام سفارش' }),
                              v.jsx('ul', {
                                className: 'space-y-2 text-sm text-[#F5F2EC]',
                                children: x.items.map(item => v.jsx(ReceiptItem, { item }, item.productId)),
                              }),
                            ],
                          }),
                          (0, v.jsx)(`div`, {
                            className: `pt-2`,
                            children: (0, v.jsxs)(`button`, {
                              type: `button`,
                              onClick: () => window.location.assign(`/athlete#orders`),
                              className: `w-full min-h-[48px] px-6 py-3 rounded-xl bg-[#FF581F] hover:opacity-95 active:scale-[0.98] text-[#101013] font-extrabold text-sm flex items-center justify-center gap-2 transition-[transform,opacity] duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F5F2EC]`,
                              children: [
                                (0, v.jsx)(`span`, {
                                  children: `مشاهده سفارش‌ها`,
                                }),
                                (0, v.jsx)(o, {
                                  className: `w-4 h-4 shrink-0`,
                                }),
                              ],
                            }),
                          }),
                        ],
                      })
                    : I
                      ? (0, v.jsxs)(`div`, {
                          className: `space-y-6 min-w-0 text-center py-4`,
                          children: [
                            (0, v.jsx)(`div`, {
                              className: `w-16 h-16 rounded-2xl bg-[#FF581F]/15 border border-[#FF581F]/45 flex items-center justify-center text-[#FF581F] mx-auto`,
                              children:
                                D || x.status === `verification_pending`
                                  ? (0, v.jsx)(f, { className: `w-8 h-8` })
                                  : (0, v.jsx)(p, {
                                      className: `w-8 h-8 animate-spin motion-reduce:animate-none`,
                                    }),
                            }),
                            x.status === `verification_pending`
                              ? (0, v.jsxs)(`div`, {
                                  className: `space-y-2`,
                                  children: [
                                    (0, v.jsx)(`span`, {
                                      className: `inline-block px-3 py-1 rounded-full bg-[#FF581F]/20 border border-[#FF581F]/45 text-[#FFB18A] text-xs font-bold`,
                                      children: `در صف استعلام شاپرک (Verification Pending)`,
                                    }),
                                    (0, v.jsx)(`h1`, {
                                      className: `text-xl sm:text-2xl font-extrabold text-[#F5F2EC]`,
                                      children: `در حال بررسی و تایید نهایی تراکنش با بانک`,
                                    }),
                                    (0, v.jsxs)(`p`, {
                                      className: `text-xs sm:text-sm text-[#C8C4BC] max-w-md mx-auto leading-relaxed`,
                                      children: [
                                        `به دلیل کندی موقت ارتباط با شبکه بانکی، استعلام نهایی سفارش`,
                                        ` `,
                                        (0, v.jsx)(`span`, {
                                          className: `text-[#F5F2EC] font-bold`,
                                          children: x.orderNumber,
                                        }),
                                        ` در صف بررسی خودکار قرار دارد و موجودی سفارش شما کاملاً رزرو و محفوظ است.`,
                                      ],
                                    }),
                                  ],
                                })
                              : D
                                ? (0, v.jsxs)(`div`, {
                                    className: `space-y-2`,
                                    children: [
                                      (0, v.jsx)(`h1`, {
                                        className: `text-xl sm:text-2xl font-extrabold text-[#F5F2EC]`,
                                        children: `در حال بررسی است`,
                                      }),
                                      (0, v.jsxs)(`p`, {
                                        className: `text-xs sm:text-sm text-[#C8C4BC] max-w-md mx-auto leading-relaxed`,
                                        children: [
                                          `تأییدیه نهایی بانک برای سفارش`,
                                          ` `,
                                          (0, v.jsx)(`span`, {
                                            className: `text-[#F5F2EC] font-bold`,
                                            children: x.orderNumber,
                                          }),
                                          ` هنوز دریافت نشده و تراکنش شما در حال بررسی است. به محض تأیید شاپرک، وضعیت سفارش در حساب کاربری به‌روز می‌شود.`,
                                        ],
                                      }),
                                    ],
                                  })
                                : (0, v.jsxs)(`div`, {
                                    className: `space-y-2`,
                                    children: [
                                      (0, v.jsx)(`h1`, {
                                        className: `text-xl sm:text-2xl font-extrabold text-[#F5F2EC]`,
                                        children: `در حال دریافت تأییدیه از بانک...`,
                                      }),
                                      (0, v.jsxs)(`p`, {
                                        className: `text-xs sm:text-sm text-[#C8C4BC] max-w-md mx-auto leading-relaxed`,
                                        children: [
                                          `وضعیت پرداخت هر ۳ ثانیه به‌صورت خودکار بررسی می‌شود (زمان سپری‌شده:`,
                                          ` `,
                                          (0, v.jsx)(`span`, {
                                            className: `tabular-nums text-[#FF581F] font-bold`,
                                            children: l(k),
                                          }),
                                          ` `,
                                          `از ۶۰ ثانیه).`,
                                        ],
                                      }),
                                    ],
                                  }),
                            (0, v.jsxs)(`div`, {
                              className: `bg-[#18181C] border border-white/10 rounded-2xl p-4 text-xs sm:text-sm space-y-2 text-start`,
                              children: [
                                (0, v.jsxs)(`div`, {
                                  className: `flex items-center justify-between gap-2`,
                                  children: [
                                    (0, v.jsx)(`span`, {
                                      className: `text-[#C8C4BC]`,
                                      children: `شماره سفارش:`,
                                    }),
                                    (0, v.jsx)(`span`, {
                                      className: `font-bold text-[#F5F2EC] tabular-nums`,
                                      children: x.orderNumber,
                                    }),
                                  ],
                                }),
                                (0, v.jsxs)(`div`, {
                                  className: `flex items-center justify-between gap-2`,
                                  children: [
                                    (0, v.jsx)(`span`, {
                                      className: `text-[#C8C4BC]`,
                                      children: `مبلغ تراکنش:`,
                                    }),
                                    (0, v.jsxs)(`span`, {
                                      className: `font-extrabold text-[#FF581F] tabular-nums`,
                                      children: [u(x.totalAmount), ` تومان`],
                                    }),
                                  ],
                                }),
                              ],
                            }),
                            (0, v.jsxs)(`div`, {
                              className: `flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 pt-2`,
                              children: [
                                (0, v.jsxs)(`button`, {
                                  type: `button`,
                                  onClick: () => { O(false); A(0); F(P, true); },
                                  className: `min-h-[44px] px-5 py-2.5 rounded-xl bg-[#FF581F] text-[#101013] font-extrabold text-xs sm:text-sm inline-flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F5F2EC]`,
                                  children: [
                                    (0, v.jsx)(s, { className: `w-4 h-4` }),
                                    (0, v.jsx)(`span`, {
                                      children: `بررسی مجدد وضعیت`,
                                    }),
                                  ],
                                }),
                                (0, v.jsxs)(`button`, {
                                  type: `button`,
                                  onClick: () => n(`contact`),
                                  className: `min-h-[44px] px-5 py-2.5 rounded-xl bg-[#18181C] border border-white/15 text-[#F5F2EC] font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FF581F]`,
                                  children: [
                                    (0, v.jsx)(g, {
                                      className: `w-4 h-4 text-[#FF581F]`,
                                    }),
                                    (0, v.jsx)(`span`, {
                                      children: `تماس با پشتیبانی`,
                                    }),
                                  ],
                                }),
                              ],
                            }),
                          ],
                        })
                      : (0, v.jsxs)(`div`, {
                          className: `space-y-6 min-w-0`,
                          children: [
                            (0, v.jsxs)(`div`, {
                              className: `flex flex-col items-center text-center space-y-3`,
                              children: [
                                (0, v.jsx)(`div`, {
                                  className: `w-16 h-16 rounded-2xl bg-[#9E3A34]/20 border border-[#9E3A34]/50 flex items-center justify-center text-[#F28B82]`,
                                  children: (0, v.jsx)(h, {
                                    className: `w-9 h-9`,
                                  }),
                                }),
                                (0, v.jsx)(`span`, {
                                  className: `px-3 py-1 rounded-full bg-white/5 border border-white/15 text-[#E0DCD3] text-xs font-bold`,
                                  children:
                                    refund?.[0] ?? (x.status === `cancelled`
                                      ? `انصراف از پرداخت`
                                      : `تراکنش تکمیل نشد`),
                                }),
                                (0, v.jsx)(`h1`, {
                                  className: `text-xl sm:text-2xl font-extrabold text-[#F5F2EC]`,
                                  children:
                                    refund?.[0] ?? (x.status === `cancelled`
                                      ? `پرداخت به درخواست شما متوقف شد`
                                      : `ارتباط با درگاه بانکی تکمیل نشد`),
                                }),
                                (0, v.jsx)(`p`, {
                                  className: `text-xs sm:text-sm text-[#C8C4BC] max-w-md leading-relaxed`,
                                  children: refund?.[1] ?? `اگر مبلغی از حساب شما کسر شده، برای پیگیری کد سفارش را به پشتیبانی بدهید.`,
                                }),
                              ],
                            }),
                            (0, v.jsxs)(`div`, {
                              className: `bg-[#18181C] border border-white/10 rounded-2xl p-4 text-xs sm:text-sm space-y-2`,
                              children: [
                                (0, v.jsxs)(`div`, {
                                  className: `flex items-center justify-between gap-2`,
                                  children: [
                                    (0, v.jsx)(`span`, {
                                      className: `text-[#C8C4BC]`,
                                      children: `شماره سفارش:`,
                                    }),
                                    (0, v.jsx)(`span`, {
                                      className: `font-bold text-[#F5F2EC] tabular-nums`,
                                      children: x.orderNumber,
                                    }),
                                  ],
                                }),
                                (0, v.jsxs)(`div`, {
                                  className: `flex items-center justify-between gap-2`,
                                  children: [
                                    (0, v.jsx)(`span`, {
                                      className: `text-[#C8C4BC]`,
                                      children: `مبلغ قابل پرداخت:`,
                                    }),
                                    (0, v.jsxs)(`div`, {
                                      className: `flex items-baseline gap-1 whitespace-nowrap`,
                                      children: [
                                        (0, v.jsx)(`span`, {
                                          className: `font-extrabold text-[#FF581F] tabular-nums`,
                                          children: u(x.totalAmount),
                                        }),
                                        (0, v.jsx)(`span`, {
                                          className: `text-xs text-[#C8C4BC]`,
                                          children: `تومان`,
                                        }),
                                      ],
                                    }),
                                  ],
                                }),
                              ],
                            }),
                            (0, v.jsxs)(`div`, {
                              className: `flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1`,
                              children: [
                                canRetry && (0, v.jsxs)(`button`, {
                                  type: `button`,
                                  onClick: retryPayment,
                                  className: `flex-1 min-h-[48px] px-5 py-3 rounded-xl bg-[#FF581F] hover:opacity-95 active:scale-[0.98] text-[#101013] font-extrabold text-sm flex items-center justify-center gap-2 transition-[transform,opacity] duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F5F2EC]`,
                                  children: [
                                    (0, v.jsx)(s, {
                                      className: `w-4 h-4 shrink-0`,
                                    }),
                                    (0, v.jsx)(`span`, {
                                      children: `بازبینی خرید و تلاش دوباره`,
                                    }),
                                  ],
                                }),
                                !refund && !canRetry && v.jsx('a', {
                                  href: '/shop',
                                  className: 'min-h-[48px] px-5 py-3 rounded-xl bg-[#FF581F] text-[#101013] font-bold text-sm inline-flex items-center justify-center focus-visible:ring-2 focus-visible:ring-[#F5F2EC]',
                                  children: 'بازگشت به فروشگاه',
                                }),
                                (0, v.jsxs)(`button`, {
                                  type: `button`,
                                  onClick: () => n(`contact`),
                                  className: `min-h-[48px] px-5 py-3 rounded-xl bg-[#18181C] hover:border-[#FF581F]/50 border border-white/15 text-[#F5F2EC] font-bold text-sm flex items-center justify-center gap-2 transition-[transform,opacity] duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FF581F]`,
                                  children: [
                                    (0, v.jsx)(g, {
                                      className: `w-4 h-4 text-[#FF581F] shrink-0`,
                                    }),
                                    (0, v.jsx)(`span`, {
                                      children: `تماس با پشتیبانی`,
                                    }),
                                  ],
                                }),
                              ],
                            }),
                          ],
                        }),
              (0, v.jsxs)(`div`, {
                className: `pt-4 border-t border-white/10 flex items-center justify-center gap-2 text-[11px] text-[#C8C4BC]`,
                children: [
                  (0, v.jsx)(m, {
                    className: `w-4 h-4 text-[#3E7B59] shrink-0`,
                  }),
                  (0, v.jsx)(`span`, {
                    children: `وضعیت سفارش مستقیماً از فروشگاه دریافت می‌شود.`,
                  }),
                ],
              }),
            ],
          }),
        ],
      }),
    });
  };
export { x as PaymentResultView };
