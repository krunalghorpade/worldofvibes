(() => {
  const views = Array.from(document.querySelectorAll("[data-view]"));
  const home = document.querySelector("#home");
  const agency = document.querySelector(".agency");
  const films = Array.from(document.querySelectorAll("video"));
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const directory = document.querySelector("#artists");
  const indexLink = document.querySelector(".index-link");
  let returnRoute = home.id;

  const visibleFilms = new Set();
  function updatePlayback() {
    for (const film of films) {
      if (visibleFilms.has(film) && !document.hidden && !reducedMotion.matches) {
        film.muted = true;
        film.play().catch(() => {}); // The poster is the fallback when autoplay is unavailable.
      } else {
        film.pause();
      }
    }
  }
  const observer = new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (entry.isIntersecting) visibleFilms.add(entry.target);
      else visibleFilms.delete(entry.target);
    }
    updatePlayback();
  });
  films.forEach(film => observer.observe(film));

  function render(moveFocus) {
    const route = location.hash.slice(1);

    const target = route ? document.getElementById(route === "work" ? "projects" : route) : home;
    const section = target && target.matches(".agency-row, .release-project") ? target : null;
    const view = views.includes(target) ? target : home;
    for (const item of views) item.hidden = item !== view;
    document.body.classList.toggle("home-view", view === home);
    agency.hidden = view !== home && view !== directory;
    if (view !== directory) returnRoute = section ? section.id : view.id;

    const isIndex = view === directory;
    indexLink.href = isIndex ? "#" + returnRoute : "#artists";
    indexLink.firstChild.textContent = isIndex ? "Back " : "Artists ";
    indexLink.querySelector("span").textContent = isIndex ? "↙" : "↗";
    const title = section ? section.querySelector("h2, h3") : view.querySelector("h1");
    document.title = view === home && !section ? "World of Vibes — Artists & Live Events" : title.textContent + " — World of Vibes";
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
  reducedMotion.addEventListener("change", updatePlayback);
  document.addEventListener("visibilitychange", updatePlayback);
  window.addEventListener("pageshow", event => {
    if (event.persisted) render(false);
  });
})();
