
// The header gains its border once the page is scrolled.
const header = document.querySelector("[data-top]");
const markScrolled = () => header.classList.toggle("is-scrolled", window.scrollY > 8);
markScrolled();
window.addEventListener("scroll", markScrolled, { passive: true });

// On a phone the menu opens from its button and closes when a link in it, or anywhere outside it, is pressed.
const menu = document.querySelector("#menu");
const toggle = document.querySelector("[data-menu-toggle]");
const setMenu = (open) => {
  menu.classList.toggle("is-open", open);
  toggle.setAttribute("aria-expanded", open ? "true" : "false");
  toggle.setAttribute("aria-label", open ? "Close the menu" : "Open the menu");
  toggle.querySelector("use").setAttribute("href", open ? "#i-x" : "#i-menu");
};
toggle.addEventListener("click", (event) => {
  event.stopPropagation();
  setMenu(!menu.classList.contains("is-open"));
});
menu.addEventListener("click", (event) => { if (event.target.closest("a")) setMenu(false); });
document.addEventListener("click", (event) => { if (!event.target.closest("#menu")) setMenu(false); });
document.addEventListener("keydown", (event) => { if (event.key === "Escape") setMenu(false); });

// Sections rise into view once, as they are reached.
const reveals = document.querySelectorAll(".reveal");
if ("IntersectionObserver" in window) {
  const watcher = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("is-in");
        watcher.unobserve(entry.target);
      }
    });
  }, { rootMargin: "0px 0px -8% 0px", threshold: 0.08 });
  reveals.forEach((element) => watcher.observe(element));
} else {
  reveals.forEach((element) => element.classList.add("is-in"));
}

// "Ask for a price" on a package chooses it in the form.
document.querySelectorAll("[data-interest]").forEach((link) => {
  link.addEventListener("click", () => {
    const select = document.querySelector("[data-interest-select]");
    if (select) select.value = link.dataset.interest;
  });
});

// The form says which required box is empty before it is sent.
const form = document.querySelector("[data-demo-form]");
if (form) {
  form.addEventListener("submit", (event) => {
    let first = null;
    form.querySelectorAll("[required], [type=email]").forEach((field) => {
      const bad = !field.checkValidity() || (field.required && field.value.trim() === "");
      field.classList.toggle("is-invalid", bad);
      if (bad && !first) first = field;
    });
    if (first) {
      event.preventDefault();
      first.focus();
    }
  });
  form.addEventListener("input", (event) => event.target.classList.remove("is-invalid"));
}
