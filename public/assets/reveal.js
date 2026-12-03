// Content stays visible when scripting, motion, or the observer is unavailable.
(() => {
  if (!("IntersectionObserver" in window) || !window.matchMedia("(prefers-reduced-motion: no-preference)").matches) return;

  const targets = document.querySelectorAll([
    ".project-heading", ".project-panel", ".agency-row:not(.project-index) > h2",
    ".agency-intro", ".story-grid a", ".footer-grid > *", ".page-intro",
    ".case-head", ".case-visual", ".case-copy", ".case-credits", ".next-case",
    ".founder-profile", ".award-entry", ".contact-card", ".team-section",
    ".story-head", ".story-figure", ".story-inset", ".offering", ".listing-mast",
    ".journal-story", ".portfolio-card", ".artist-tile"
  ].join(","));
  const observer = new IntersectionObserver(entries => {
    let previousParent;
    let groupIndex = 0;
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      const target = entry.target;
      groupIndex = target.parentElement === previousParent ? Math.min(groupIndex + 1, 2) : 0;
      previousParent = target.parentElement;
      target.style.setProperty("--reveal-delay", groupIndex * 65 + "ms");
      target.classList.add("reveal-in");
      observer.unobserve(target);
    }
  }, { threshold: 0.01 });

  targets.forEach(target => observer.observe(target));
})();
