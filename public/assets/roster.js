(() => {
  const views = Array.from(document.querySelectorAll("[data-view]"));
  const directory = document.querySelector("#artists");
  const indexLink = document.querySelector(".index-link");
  let lastArtist = "kratex";

  function render(moveFocus) {
    const route = location.hash.slice(1);

    const subsection = route === "services" || route === "booking";
    const view = subsection ? directory : views.find(item => item.id === route) || views[0];
    for (const item of views) item.hidden = item !== view;
    if (view !== directory) lastArtist = view.id;

    const isIndex = view === directory;
    indexLink.href = isIndex ? "#" + lastArtist : "#artists";
    indexLink.firstChild.textContent = isIndex ? "Back " : "Index ";
    indexLink.querySelector("span").textContent = isIndex ? "↙" : "↗";
    const title = view.querySelector("h1");
    document.title = title.textContent + " — World of Vibes";
    const section = subsection ? document.getElementById(route) : null;
    if (moveFocus) (section ? section.querySelector("h2") : title).focus({ preventScroll: true });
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
  window.addEventListener("pageshow", event => {
    if (event.persisted) render(false);
  });
})();
