(() => {
  const views = Array.from(document.querySelectorAll("[data-view]"));
  const home = document.querySelector("#home");
  const agency = document.querySelector(".agency");
  const reel = home.querySelector("video");
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const directory = document.querySelector("#artists");
  const indexLink = document.querySelector(".index-link");
  let returnRoute = home.id;

  function updatePlayback(onReel) {
    if (onReel && !reducedMotion.matches) {
      // The native play control also works when a browser blocks autoplay.
      reel.play().catch(() => {});
    } else {
      reel.pause();
    }
  }

  function render(moveFocus) {
    const route = location.hash.slice(1);

    const target = route ? document.getElementById(route) : home;
    const section = target && target.classList.contains("agency-row") ? target : null;
    const view = views.includes(target) ? target : home;
    for (const item of views) item.hidden = item !== view;
    agency.hidden = view !== home && view !== directory;
    if (view !== directory) returnRoute = section ? section.id : view.id;

    const isIndex = view === directory;
    indexLink.href = isIndex ? "#" + returnRoute : "#artists";
    indexLink.firstChild.textContent = isIndex ? "Back " : "Index ";
    indexLink.querySelector("span").textContent = isIndex ? "↙" : "↗";
    const title = section ? section.querySelector("h2") : view.querySelector("h1");
    document.title = view === home && !section ? "World of Vibes — Artists & Live Events" : title.textContent + " — World of Vibes";
    updatePlayback(view === home && !section);
    if (moveFocus) title.focus({ preventScroll: true });
    if (section) section.scrollIntoView();
    else window.scrollTo(0, 0);
  }

  document.querySelector(".skip").addEventListener("click", event => {
    event.preventDefault();
    const main = document.getElementById("main");
    main.focus({ preventScroll: true });
    main.scrollIntoView();
  });
  render(false);
  window.addEventListener("hashchange", () => render(true));
  reducedMotion.addEventListener("change", () => {
    if (reducedMotion.matches) reel.pause();
  });
  window.addEventListener("pageshow", event => {
    if (event.persisted) render(false);
  });
})();
