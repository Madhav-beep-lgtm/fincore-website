// The chat with the FinCore team. It opens with a greeting, the engines and a few quick replies. A
// conversation is kept in the app and found again by the token this browser was given when it began;
// the team answers it from Platform → Messages. New replies are looked for every few seconds while the
// chat is open, and now and then while it is closed. Once a visit, a hello shows beside the launcher.
(() => {
  const root = document.querySelector("[data-chat]");
  if (!root || !window.fetch || !window.URLSearchParams) return;

  const base = root.dataset.chatUrl.replace(/\/$/, "");
  const KEY = "fincore-chat";
  const launcher = root.querySelector("[data-chat-launcher]");
  const panel = root.querySelector("[data-chat-panel]");
  const scroller = root.querySelector("[data-chat-scroll]");
  const thread = root.querySelector("[data-chat-thread]");
  const start = root.querySelector("[data-chat-start]");
  const reply = root.querySelector("[data-chat-reply]");
  const box = reply.querySelector("textarea");
  const badge = root.querySelector("[data-chat-badge]");
  const error = root.querySelector("[data-chat-error]");
  const teaser = root.querySelector("[data-chat-teaser]");
  const word = (text) => (window.FINCORE_TEXT || {})[text] || text;
  const UNREACHABLE = word("We could not reach FinCore just now. Please check your connection and try again, or call us.");

  let token = null;
  try { token = localStorage.getItem(KEY); } catch (e) { token = null; }
  let last = 0;
  let seenTeam = 0;
  let open = false;
  let timer = null;
  let lastDay = "";

  const keep = (value) => {
    token = value;
    try { value ? localStorage.setItem(KEY, value) : localStorage.removeItem(KEY); } catch (e) { /* private mode: the chat lasts for this page */ }
  };

  const say = (message) => {
    error.textContent = message || "";
    error.hidden = !message;
  };

  const request = async (path, data) => {
    const options = data ? { method: "POST", body: data instanceof FormData ? data : new URLSearchParams(data) } : { cache: "no-store" };
    let response;
    try {
      response = await fetch(base + path, options);
    } catch (e) {
      const failure = new Error(UNREACHABLE);
      failure.status = 0;
      throw failure;
    }
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
      const failure = new Error(body.error || word("The message could not be sent. Please try again, or call us."));
      failure.status = response.status;
      throw failure;
    }
    return body;
  };

  const showing = () => {
    start.hidden = Boolean(token);
    reply.hidden = !token;
    thread.hidden = !token;
  };

  const add = (message) => {
    if (thread.querySelector(`[data-id="${message.id}"]`)) return;
    if (message.day !== lastDay) {
      const day = document.createElement("p");
      day.className = "chat-day";
      day.textContent = message.day;
      thread.append(day);
      lastDay = message.day;
    }
    const item = document.createElement("div");
    item.className = `chat-msg is-${message.from}` + (message.auto ? " is-auto" : "");
    item.dataset.id = message.id;
    const bubble = document.createElement("p");
    bubble.textContent = message.body;
    item.append(bubble);
    // Pictures sent with it: each opens a few times, then it is deleted.
    (message.files || []).forEach((file) => {
      const link = document.createElement(file.left > 0 ? "a" : "span");
      link.className = "chat-file" + (file.left > 0 ? "" : " is-gone");
      if (file.left > 0) {
        link.href = file.url;
        link.target = "_blank";
        link.rel = "noopener noreferrer";
        link.addEventListener("click", () => setTimeout(() => {
          file.left -= 1;
          link.textContent = file.left > 0 ? word("Picture, opens %d more times").replace("%d", String(file.left)) : word("Picture deleted");
        }, 300));
      }
      link.textContent = file.left > 0 ? word("Picture, opens %d more times").replace("%d", String(file.left)) : word("Picture deleted");
      item.append(link);
    });
    const meta = document.createElement("small");
    // An automatic answer says so: it was found in the site and the manual, not written by a person.
    meta.textContent = message.from !== "team" ? message.time : message.auto ? `${message.name} · ${word("automatic answer")} · ${message.time}` : `${message.name} · ${message.time}`;
    item.append(meta);
    thread.append(item);
    last = Math.max(last, message.id);
  };

  const scroll = () => { scroller.scrollTop = scroller.scrollHeight; };

  const setBadge = () => {
    const count = open ? 0 : Math.max(0, thread.querySelectorAll(".chat-msg.is-team").length - seenTeam);
    badge.textContent = count;
    badge.hidden = count === 0;
  };

  const markSeen = () => {
    seenTeam = thread.querySelectorAll(".chat-msg.is-team").length;
    try { localStorage.setItem(KEY + "-seen", String(seenTeam)); } catch (e) { /* nothing kept */ }
    setBadge();
  };

  const schedule = () => {
    clearTimeout(timer);
    if (!token) return;
    const wait = document.hidden ? 60000 : open ? 4000 : 30000;
    timer = setTimeout(poll, wait);
  };

  const poll = async () => {
    if (!token) return;
    try {
      // The team's messages count as seen only while the chat is open in front of the visitor.
      const seen = open && !document.hidden ? "&seen=1" : "";
      const data = await request(`/${encodeURIComponent(token)}?after=${last}${seen}`);
      const before = scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight < 40;
      // Messages the team deleted go from here too.
      (data.removed || []).forEach((id) => thread.querySelector(`[data-id="${id}"]`)?.remove());
      data.messages.forEach(add);
      if (data.messages.length && before) scroll();
      open ? markSeen() : setBadge();
    } catch (failure) {
      if (failure.status === 404) {
        // The conversation was removed: begin again.
        keep(null);
        thread.replaceChildren();
        last = 0;
        lastDay = "";
        showing();
      }
    }
    schedule();
  };

  const setOpen = (value) => {
    open = value;
    panel.hidden = !value;
    root.classList.toggle("is-open", value);
    launcher.setAttribute("aria-expanded", value ? "true" : "false");
    if (value) {
      hideTeaser();
      markSeen();
      if (token) {
        // Opening the chat tells the team their replies were seen.
        poll();
        scroll();
        box.focus({ preventScroll: true });
      } else {
        // A new visitor reads the greeting first.
        scroller.scrollTop = 0;
        (root.querySelector("[data-chat-quick]") ?? start.querySelector("input:not([tabindex='-1'])")).focus({ preventScroll: true });
      }
    }
    if (!value || !token) schedule();
  };

  const begin = async (fields) => {
    const data = await request("/start", fields);
    keep(data.token);
    thread.replaceChildren();
    last = 0;
    lastDay = "";
    data.messages.forEach(add);
    showing();
    setOpen(true);
    scroll();
  };

  const send = async (text, extra, image) => {
    const pending = document.createElement("div");
    pending.className = "chat-msg is-visitor is-pending";
    const bubble = document.createElement("p");
    bubble.textContent = text;
    pending.append(bubble);
    thread.append(pending);
    scroll();
    try {
      let fields = { body: text, ...extra };
      if (image) {
        fields = new FormData();
        fields.set("body", text);
        Object.entries(extra).forEach(([key, value]) => fields.set(key, value));
        fields.set("image", image);
      }
      const data = await request(`/${encodeURIComponent(token)}`, fields);
      pending.remove();
      add(data.message);
      scroll();
      // A question about the software is answered at once; the answer follows a moment later, as a reply would.
      if ((data.answers || []).length) {
        setTimeout(() => {
          data.answers.forEach(add);
          scroll();
          open ? markSeen() : setBadge();
        }, 700);
      }
    } catch (failure) {
      pending.classList.add("is-failed");
      say(failure.message);
      throw failure;
    }
  };

  // A quick reply is sent as it is in a conversation already begun; else it becomes the message of the start form.
  root.querySelectorAll("[data-chat-quick]").forEach((button) => button.addEventListener("click", async () => {
    const text = button.textContent.trim();
    say("");
    // Asking for a demo opens the demo form, which takes the email its sign-in is sent to.
    const demo = button.dataset.chatDemo;
    if (demo) {
      const form = document.getElementById("demo");
      if (form) {
        setOpen(false);
        form.scrollIntoView({ behavior: "smooth", block: "start" });
        form.querySelector("input:not([type=hidden])")?.focus({ preventScroll: true });
      } else {
        location.href = demo;
      }
      return;
    }
    if (token) {
      try { await send(text, {}); } catch (failure) { /* the failed bubble and the message say so */ }
      schedule();
      return;
    }
    start.elements.message.value = text;
    const empty = [...start.querySelectorAll("[required]")].find((field) => field.value.trim() === "") ?? start.elements.message;
    start.scrollIntoView({ block: "nearest" });
    empty.focus({ preventScroll: true });
  }));

  const TEASER_KEY = KEY + "-hello";
  function hideTeaser() {
    if (teaser.hidden) return;
    teaser.hidden = true;
    try { sessionStorage.setItem(TEASER_KEY, "1"); } catch (e) { /* shown again on the next page */ }
  }
  root.querySelector("[data-chat-teaser-open]").addEventListener("click", () => setOpen(true));
  root.querySelector("[data-chat-teaser-close]").addEventListener("click", hideTeaser);
  let greeted = false;
  try { greeted = sessionStorage.getItem(TEASER_KEY) === "1"; } catch (e) { greeted = false; }
  if (!greeted) {
    setTimeout(() => { if (!open && !token) teaser.hidden = false; }, 6000);
  }

  launcher.addEventListener("click", () => setOpen(!open));
  root.querySelector("[data-chat-close]").addEventListener("click", () => setOpen(false));
  document.addEventListener("keydown", (event) => { if (event.key === "Escape" && open) setOpen(false); });
  document.querySelectorAll("[data-chat-open]").forEach((link) => link.addEventListener("click", (event) => {
    event.preventDefault();
    setOpen(true);
  }));

  start.addEventListener("submit", async (event) => {
    event.preventDefault();
    say("");
    const bad = [...start.querySelectorAll("[required]")].find((field) => field.value.trim() === "");
    if (bad) {
      bad.classList.add("is-invalid");
      bad.focus();
      return;
    }
    const button = start.querySelector("button[type=submit]");
    button.disabled = true;
    try {
      await begin(Object.fromEntries(new FormData(start)));
      start.reset();
    } catch (failure) {
      say(failure.message);
    }
    button.disabled = false;
  });
  start.addEventListener("input", (event) => event.target.classList.remove("is-invalid"));

  reply.addEventListener("submit", async (event) => {
    event.preventDefault();
    const text = box.value.trim();
    const picture = reply.querySelector("[data-chat-image]");
    const image = picture && picture.files.length ? picture.files[0] : null;
    if (!text && !image) return;
    say("");
    box.value = "";
    box.style.height = "";
    if (picture) picture.value = "";
    reply.classList.remove("has-image");
    try { await send(text, {}, image); } catch (failure) { box.value = text; }
    schedule();
  });
  reply.querySelector("[data-chat-image]")?.addEventListener("change", (event) => {
    reply.classList.toggle("has-image", event.target.files.length > 0);
    box.focus();
  });
  box.addEventListener("keydown", (event) => {
    if (event.key === "Enter" && !event.shiftKey && !event.isComposing) {
      event.preventDefault();
      reply.requestSubmit();
    }
  });
  box.addEventListener("input", () => {
    box.style.height = "";
    box.style.height = Math.min(box.scrollHeight, 140) + "px";
  });

  document.addEventListener("visibilitychange", () => { if (!document.hidden && token) poll(); });
  // A demo asked for on this page begins a chat of its own; its sign-in message is there to read.
  window.addEventListener("fincore:chat", (event) => {
    if (token || !event.detail) return;
    keep(event.detail);
    showing();
    poll();
  });

  try { seenTeam = Number(localStorage.getItem(KEY + "-seen")) || 0; } catch (e) { seenTeam = 0; }
  showing();
  if (token) poll();
  if (location.hash === "#chat") setOpen(true);
})();
