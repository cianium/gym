(() => {
  const button = document.getElementById('scan');
  const video = document.getElementById('preview');
  const message = document.getElementById('scan-info');
  const input = document.getElementById('passcode');
  input.addEventListener('input', () => {
    input.value = input.value.replace(/[۰-۹٠-٩]/g, c => String(c.charCodeAt(0) & 15)).replace(/[\s-]/g,'');
  });
  let generation = 0;
  let active = false;
  function stop() {
    ++generation;
    active = false;
    video.srcObject?.getTracks().forEach(track => track.stop());
    video.srcObject = null;
    video.hidden = true;
    button.textContent = 'اسکن QR';
  }
  window.addEventListener('pagehide', stop);
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); });
  button.onclick = async () => {
    if (active) return stop();
    if (!window.BarcodeDetector || !navigator.mediaDevices?.getUserMedia) {
      message.textContent = 'این مرورگر اسکن را پشتیبانی نمی‌کند. کد عددی را وارد کنید.';
      return;
    }
    const session = ++generation;
    active = true;
    button.textContent = 'توقف دوربین';
    message.textContent = 'کد را مقابل دوربین بگیرید.';
    try {
      const reader = new BarcodeDetector({formats:['qr_code']});
      const stream = await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'},audio:false});
      if (session !== generation || !active) { stream.getTracks().forEach(track=>track.stop()); return; }
      video.srcObject = stream;
      video.hidden = false;
      await video.play();
      while (active && stream === video.srcObject) {
        const codes = await reader.detect(video);
        if (!active || stream !== video.srcObject) return;
        const pass = codes.find(c => /^\d{12}$/.test(c.rawValue));
        if (pass) {
          document.getElementById('passcode').value = pass.rawValue;
          message.textContent = 'کد خوانده شد. ثبت ورود را بزنید.';
          stop();
          return;
        }
        await new Promise(resolve => setTimeout(resolve,200));
      }
    } catch {
      if (session !== generation) return;
      stop();
      message.textContent = 'دوربین در دسترس نیست. از کد عددی استفاده کنید.';
    }
  };
})();