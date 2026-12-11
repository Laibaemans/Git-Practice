document.addEventListener("DOMContentLoaded", () => {
  const body = document.body;
  const toggle = document.getElementById("menuToggle");
  const drawer = document.getElementById("sideDrawer");
  const close = document.getElementById("drawerClose");
  const scrim = document.getElementById("drawerScrim");

  function setDrawer(open) {
    body.classList.toggle("drawer-open", open);
    if (toggle) toggle.setAttribute("aria-expanded", String(open));
    if (drawer) drawer.setAttribute("aria-hidden", String(!open));
    if (open && close) close.focus();
    if (!open && toggle) toggle.focus();
  }

  if (toggle) toggle.addEventListener("click", () => setDrawer(true));
  if (close) close.addEventListener("click", () => setDrawer(false));
  if (scrim) scrim.addEventListener("click", () => setDrawer(false));

  document.addEventListener("keydown", event => {
    if (event.key === "Escape" && body.classList.contains("drawer-open")) {
      setDrawer(false);
    }
  });

  if (drawer) {
    drawer.querySelectorAll("a").forEach(link => {
      link.addEventListener("click", () => setDrawer(false));
    });
  }

  // Smoothly reveal sections as they enter the viewport.
  const cards = document.querySelectorAll(".game-card");
  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add("in-view");
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    cards.forEach(card => observer.observe(card));
  }
});
