(() => {
  const toggle = document.querySelector("#home-nav .nav-toggle");
  const menu = document.getElementById("primary-nav-links");

  if (!toggle || !menu) {
    return;
  }

  // Open or close navigation
  const setExpanded = (expanded, returnFocus = false) => {
    toggle.setAttribute("aria-expanded", String(expanded));

    toggle.setAttribute(
      "aria-label",
      expanded ? "Close navigation menu" : "Open navigation menu",
    );

    menu.classList.toggle("is-open", expanded);

    if (returnFocus) {
      toggle.focus();
    }
  };

  // Hamburger button click
  toggle.addEventListener("click", () => {
    const isExpanded = toggle.getAttribute("aria-expanded") === "true";

    setExpanded(!isExpanded);
  });

  // Close menu after clicking a navigation link
  menu.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
      setExpanded(false);
    });
  });

  // Close menu using Escape key
  document.addEventListener("keydown", (event) => {
    if (
      event.key === "Escape" &&
      toggle.getAttribute("aria-expanded") === "true"
    ) {
      setExpanded(false, true);
    }
  });

  // Reset menu when returning to desktop screen size
  window.addEventListener("resize", () => {
    if (window.innerWidth > 850) {
      setExpanded(false);
    }
  });
})();
