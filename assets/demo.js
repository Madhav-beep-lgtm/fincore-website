// The three-day demo. The visitor asks for it here; the FinCore team opens it and the sign-in is emailed
// to them. The request is remembered on this device for three days, so coming back shows it again. Its
// chat, if a new one was begun for it, is handed to the chat on this page.
(() => {
  const box = document.querySelector("[data-demo]");
  if (!box || !window.fetch || !window.URLSearchParams) return;

  const KEY = "fincore-demo";
  const form = box.querySelector("[data-demo-start]");
  const wait = box.querySelector("[data-demo-wait]");
  const ready = box.querySelector("[data-demo-ready]");
  const extend = box.querySelector("[data-demo-extend]");
  const paid = box.querySelector("[data-demo-paid]");
  const extendError = box.querySelector("[data-demo-extend-error]");
  let visitor = {};
  const error = box.querySelector("[data-demo-error]");
  const word = (text) => (window.FINCORE_TEXT || {})[text] || text;
  const UNREACHABLE = word("We could not reach FinCore just now. Please check your connection and try again, or ask us in the chat.");

  const show = (part) => {
    [form, wait, ready, extend, paid].forEach((each) => { if (each) each.hidden = each !== part; });
  };

  const say = (message) => {
    error.textContent = message || "";
    error.hidden = !message;
  };

  const fill = (demo) => {
    box.querySelector("[data-demo-name]").textContent = demo.name;
    box.querySelector("[data-demo-email]").textContent = demo.email;
    show(ready);
  };

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    say("");
    const bad = [...form.querySelectorAll("[required]")].find((field) => field.value.trim() === "" || (field.type === "email" && !field.checkValidity()));
    if (bad) {
      bad.classList.add("is-invalid");
      bad.focus();
      return;
    }
    const fields = Object.fromEntries(new FormData(form));
    try {
      const chat = localStorage.getItem("fincore-chat");
      if (chat) fields.chat = chat;
    } catch (e) { /* no chat kept on this device */ }

    show(wait);
    let body = {};
    let ok = false;
    try {
      const response = await fetch(box.dataset.demoUrl, { method: "POST", body: new URLSearchParams(fields) });
      body = await response.json().catch(() => ({}));
      ok = response.ok;
    } catch (e) {
      body = { error: UNREACHABLE };
    }
    // One free demo each: whoever had theirs may pay for more days instead.
    if (!ok && body.extend && extend) {
      visitor = { email: fields.email, phone: fields.phone };
      box.querySelector("[data-demo-extend-why]").textContent = body.error || "";
      show(extend);
      extend.querySelector("[name=reference]").focus({ preventScroll: true });
      return;
    }
    if (!ok) {
      show(form);
      say(body.error || word("The request could not be sent just now. Please try again in a minute, or ask us in the chat."));
      return;
    }

    try {
      localStorage.setItem(KEY, JSON.stringify({ ...body, ends: Date.now() + 3 * 24 * 3600 * 1000 }));
      if (body.chat && !localStorage.getItem("fincore-chat")) {
        localStorage.setItem("fincore-chat", body.chat);
        window.dispatchEvent(new CustomEvent("fincore:chat", { detail: body.chat }));
      }
    } catch (e) { /* shown now; not kept */ }
    fill(body);
  });
  form.addEventListener("input", (event) => event.target.classList.remove("is-invalid"));

  if (extend) {
    extend.addEventListener("submit", async (event) => {
      event.preventDefault();
      extendError.hidden = true;
      const reference = extend.querySelector("[name=reference]");
      if (reference.value.trim().length < 4) {
        reference.classList.add("is-invalid");
        reference.focus();
        return;
      }
      const button = extend.querySelector("button[type=submit]");
      button.disabled = true;
      let body = {};
      let ok = false;
      try {
        const response = await fetch(box.dataset.demoExtendUrl, { method: "POST", body: new URLSearchParams({ ...visitor, method: extend.querySelector("[name=method]").value, reference: reference.value.trim() }) });
        body = await response.json().catch(() => ({}));
        ok = response.ok;
      } catch (e) {
        body = { error: UNREACHABLE };
      }
      button.disabled = false;
      if (!ok) {
        extendError.textContent = body.error || word("The request could not be sent just now. Please try again in a minute, or ask us in the chat.");
        extendError.hidden = false;
        return;
      }
      try { localStorage.setItem(KEY, JSON.stringify({ status: "paid", ends: Date.now() + 7 * 24 * 3600 * 1000 })); } catch (e) { /* shown now */ }
      show(paid);
    });
    extend.addEventListener("input", (event) => event.target.classList.remove("is-invalid"));
  }

  // A request sent from this device in the last three days is shown again.
  try {
    const kept = JSON.parse(localStorage.getItem(KEY) || "null");
    if (kept && kept.ends > Date.now() && kept.status === "paid" && paid) {
      show(paid);
    } else if (kept && kept.ends > Date.now()) {
      fill(kept);
    } else if (kept) {
      localStorage.removeItem(KEY);
    }
  } catch (e) { /* nothing kept */ }
})();
