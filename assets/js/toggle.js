(() => {
  "use strict";
  const cfg = window.wpSrTranslitConfig || { cookieName: "cyrlat_script" };

  document.addEventListener("click", (event) => {
    const link = event.target.closest("[data-sr-script]");
    if (!link) return;
    const script = link.getAttribute("data-sr-script");
    if (script !== "lat" && script !== "cir") return;
    document.cookie = `${cfg.cookieName}=${script}; path=/; max-age=${60 * 60 * 24 * 365}; SameSite=Lax`;
  });
})();
