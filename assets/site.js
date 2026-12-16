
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

// The screens at the top take turns every five seconds, pausing while the pointer is over them; a name
// under the frame shows its screen. With reduced motion they change only when a name is pressed.
const show = document.querySelector("[data-slides]");
if (show) {
  const slides = [...show.querySelectorAll(".slide")];
  const tabs = [...show.querySelectorAll("[data-slide-tab]")];
  const caption = show.querySelector("[data-slide-caption]");
  const card = show.querySelector(".float-one");
  const title = show.querySelector("[data-slide-title]");
  const note = show.querySelector("[data-slide-note]");
  const still = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  let current = 0;
  let timer = null;
  const go = (index) => {
    current = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => slide.classList.toggle("is-active", i === current));
    tabs.forEach((tab, i) => {
      tab.setAttribute("aria-selected", i === current ? "true" : "false");
      tab.tabIndex = i === current ? 0 : -1;
    });
    const slide = slides[current];
    if (slide.loading === "lazy") slide.loading = "eager";
    const next = slides[(current + 1) % slides.length];
    if (next.loading === "lazy") next.loading = "eager";
    caption.textContent = slide.dataset.caption;
    if (card && title && note) {
      card.classList.add("is-changing");
      setTimeout(() => {
        title.textContent = slide.dataset.title;
        note.textContent = slide.dataset.note;
        card.hidden = slide.dataset.title === "" && slide.dataset.note === "";
        card.classList.remove("is-changing");
      }, 300);
    }
  };
  const run = () => {
    clearInterval(timer);
    if (!still && slides.length > 1) timer = setInterval(() => go(current + 1), 5000);
  };
  tabs.forEach((tab, i) => tab.addEventListener("click", () => { go(i); run(); }));
  show.querySelector(".slide-tabs").addEventListener("keydown", (event) => {
    if (event.key !== "ArrowRight" && event.key !== "ArrowLeft") return;
    go(current + (event.key === "ArrowRight" ? 1 : -1));
    tabs[current].focus();
    run();
  });
  const pause = (paused) => {
    show.querySelector(".slide-tabs").classList.toggle("is-paused", paused);
    paused ? clearInterval(timer) : run();
  };
  show.querySelector(".frame").addEventListener("mouseenter", () => pause(true));
  show.querySelector(".frame").addEventListener("mouseleave", () => pause(false));
  document.addEventListener("visibilitychange", () => pause(document.hidden));
  run();
}

// The gallery: tabs show the screens of one kind, and a screen opens large in the viewer, which steps
// through the screens shown by arrows, the keyboard or a swipe.
(() => {
  const grid = document.querySelector("[data-gallery]");
  const viewer = document.querySelector("[data-viewer]");
  if (!grid || !viewer || typeof viewer.showModal !== "function") return;

  const shots = [...grid.querySelectorAll(".shot")];
  const tabs = [...document.querySelectorAll("[data-gallery-filter]")];
  const image = viewer.querySelector("[data-viewer-image]");
  const caption = viewer.querySelector("[data-viewer-caption]");
  const text = viewer.querySelector("[data-viewer-text]");
  const count = viewer.querySelector("[data-viewer-count]");
  let at = 0;

  tabs.forEach((tab) => tab.addEventListener("click", () => {
    const group = tab.dataset.galleryFilter;
    tabs.forEach((each) => each.setAttribute("aria-pressed", each === tab ? "true" : "false"));
    shots.forEach((shot) => {
      shot.hidden = group !== "" && shot.dataset.group !== group;
      shot.classList.add("is-in");
    });
  }));

  const visible = () => shots.filter((shot) => !shot.hidden);

  function show(index) {
    const list = visible();
    if (list.length === 0) return;
    at = (index + list.length) % list.length;
    const shot = list[at];
    const picture = shot.querySelector("img");
    image.src = picture.currentSrc || picture.src;
    image.alt = picture.alt;
    caption.textContent = shot.querySelector("figcaption strong").textContent;
    const words = shot.querySelector("figcaption span");
    text.textContent = words ? words.textContent : "";
    count.textContent = ((window.FINCORE_TEXT || {})["%1$d of %2$d"] || "%1$d of %2$d").replace("%1$d", String(at + 1)).replace("%2$d", String(list.length));
    viewer.querySelectorAll("[data-viewer-step]").forEach((step) => { step.hidden = list.length < 2; });
  }

  grid.addEventListener("click", (event) => {
    const button = event.target.closest("[data-gallery-open]");
    if (!button) return;
    show(visible().indexOf(button.closest(".shot")));
    viewer.showModal();
  });
  viewer.querySelectorAll("[data-viewer-step]").forEach((step) => step.addEventListener("click", () => show(at + Number(step.dataset.viewerStep))));
  viewer.querySelector("[data-viewer-close]").addEventListener("click", () => viewer.close());
  viewer.addEventListener("click", (event) => { if (event.target === viewer || event.target.classList.contains("viewer-stage")) viewer.close(); });
  viewer.addEventListener("keydown", (event) => {
    if (event.key === "ArrowRight") show(at + 1);
    if (event.key === "ArrowLeft") show(at - 1);
  });
  let touchX = null;
  viewer.addEventListener("touchstart", (event) => { touchX = event.touches[0].clientX; }, { passive: true });
  viewer.addEventListener("touchend", (event) => {
    if (touchX === null) return;
    const moved = event.changedTouches[0].clientX - touchX;
    if (Math.abs(moved) > 50) show(at + (moved < 0 ? 1 : -1));
    touchX = null;
  });
})();
