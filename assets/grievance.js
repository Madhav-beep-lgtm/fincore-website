// The grievance form: sent to the app with the company code and its picture, if any; the number and the
// token number that follows it are shown once it is in.
(() => {
  const box = document.querySelector("[data-grievance]");
  if (!box || !window.fetch || !window.FormData) return;
  const form = box.querySelector("[data-grievance-form]");
  const done = box.querySelector("[data-grievance-done]");
  const error = box.querySelector("[data-grievance-error]");
  const word = (text) => (window.FINCORE_TEXT || {})[text] || text;

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    error.hidden = true;
    const bad = [...form.querySelectorAll("[required]")].find((field) => field.value.trim() === "" || (field.type === "email" && !field.checkValidity()));
    if (bad) {
      bad.classList.add("is-invalid");
      bad.focus();
      return;
    }
    const button = form.querySelector("button[type=submit]");
    button.disabled = true;
    let body = {};
    let ok = false;
    try {
      const response = await fetch(box.dataset.grievanceUrl, { method: "POST", body: new FormData(form) });
      body = await response.json().catch(() => ({}));
      ok = response.ok;
    } catch (e) {
      body = { error: word("We could not reach FinCore just now. Please check your connection and try again, or ask us in the chat.") };
    }
    button.disabled = false;
    if (!ok) {
      error.textContent = body.error || word("The request could not be sent just now. Please try again in a minute, or ask us in the chat.");
      error.hidden = false;
      return;
    }
    box.querySelector("[data-grievance-number]").textContent = body.number;
    box.querySelector("[data-grievance-track]").textContent = body.track || "";
    box.querySelector("[data-grievance-link]").href = body.link;
    form.hidden = true;
    done.hidden = false;
  });
  form.addEventListener("input", (event) => event.target.classList.remove("is-invalid"));
})();
