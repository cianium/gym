(() => {
  'use strict';

  async function save(token, orderToken = '') {
    let response;
    try {
      response = await fetch('/api/v1/downloads/' + encodeURIComponent(token), {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          Accept: 'application/pdf, application/json',
          ...(orderToken ? { 'X-Order-Token': orderToken } : {}),
        },
      });
    } catch {
      throw new Error('ارتباط برای دانلود برقرار نشد. دوباره تلاش کنید.');
    }
    if (!response.ok) {
      const data = await response.json().catch(() => ({}));
      throw new Error(data.error || 'دانلود فایل انجام نشد. دوباره تلاش کنید.');
    }
    if (!response.headers.get('Content-Type')?.toLowerCase().startsWith('application/pdf')) {
      throw new Error('فایل برنامه دریافت نشد.');
    }

    const url = URL.createObjectURL(await response.blob());
    const filename = response.headers.get('Content-Disposition')?.match(/filename="?([\w-]+\.pdf)"?/i);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = filename?.[1] || 'training-program.pdf';
    document.body.append(anchor);
    anchor.click();
    anchor.remove();
    setTimeout(() => URL.revokeObjectURL(url), 60_000);
  }

  window.GymOrderDownload = {
    save,
    unavailable: {
      expired: 'مهلت دانلود به پایان رسیده است.',
      limit: 'سقف دانلود این فایل تکمیل شده است.',
      unavailable: 'فایل برای دانلود در دسترس نیست.',
    },
  };
})();
