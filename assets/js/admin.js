(() => {
  "use strict";
  const cfg = window.cyrlatAdminConfig || {};

  // 1. Live PHP AJAX Transliteration Preview
  const previewInput = document.getElementById("cyrlatPreviewInput");
  const previewBtn = document.getElementById("cyrlatPreviewBtn");
  const outLat = document.getElementById("cyrlatPreviewLat");
  const outCir = document.getElementById("cyrlatPreviewCir");
  const outSlug = document.getElementById("cyrlatPreviewSlug");

  if (previewInput && outLat && outCir && outSlug && cfg.ajaxUrl) {
    let timer = 0;
    const runPreview = async () => {
      if (previewBtn) previewBtn.disabled = true;
      try {
        const body = new URLSearchParams({
          action: "cyrlat_preview",
          nonce: cfg.previewNonce || "",
          text: previewInput.value || "",
        });
        const res = await fetch(cfg.ajaxUrl, {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
          body: body.toString(),
        });
        const json = await res.json();
        if (json && json.success && json.data) {
          outLat.textContent = json.data.latin || "—";
          outCir.textContent = json.data.cyrillic || "—";
          outSlug.textContent = json.data.slug ? "/" + json.data.slug : "/";
        }
      } catch (e) {
        /* keep current output on transient network error */
      } finally {
        if (previewBtn) previewBtn.disabled = false;
      }
    };

    previewInput.addEventListener("input", () => {
      clearTimeout(timer);
      timer = setTimeout(runPreview, 180);
    });
    if (previewBtn) previewBtn.addEventListener("click", runPreview);
  }

  // 2. Tools: Check Existing Slugs via AJAX
  const checkBtn = document.getElementById("cyrlatCheckSlugsBtn");
  const checkOut = document.getElementById("cyrlatCheckSlugsResult");

  if (checkBtn && checkOut && cfg.ajaxUrl) {
    checkBtn.addEventListener("click", async () => {
      checkBtn.disabled = true;
      const origLabel = checkBtn.textContent;
      checkBtn.textContent = cfg.checkingLabel || "Checking...";
      try {
        const body = new URLSearchParams({
          action: "cyrlat_check_slugs",
          nonce: cfg.checkNonce || "",
        });
        const res = await fetch(cfg.ajaxUrl, {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
          body: body.toString(),
        });
        const json = await res.json();
        checkOut.replaceChildren();
        if (!json || !json.success || !json.data) {
          const err = document.createElement("div");
          err.className = "notice notice-error";
          const p = document.createElement("p");
          p.textContent = cfg.checkErrorLabel || "Could not check slugs.";
          err.appendChild(p);
          checkOut.appendChild(err);
          return;
        }

        const rows = json.data.items || [];
        if (!rows.length) {
          const empty = document.createElement("div");
          empty.className = "wp-sr-empty";
          empty.textContent = cfg.allCleanLabel || "All post and page slugs already match the current SEO rules.";
          checkOut.appendChild(empty);
          return;
        }

        const table = document.createElement("table");
        table.className = "wp-sr-table";
        const thead = document.createElement("thead");
        const hrow = document.createElement("tr");
        [cfg.colTitle || "Title", cfg.colCurrent || "Current Slug", cfg.colSuggested || "Suggested Slug"].forEach((t) => {
          const th = document.createElement("th");
          th.textContent = t;
          hrow.appendChild(th);
        });
        thead.appendChild(hrow);
        table.appendChild(thead);

        const tbody = document.createElement("tbody");
        rows.forEach((item) => {
          const tr = document.createElement("tr");
          const tdTitle = document.createElement("td");
          tdTitle.textContent = item.title;
          const tdCur = document.createElement("td");
          const codeCur = document.createElement("code");
          codeCur.textContent = "/" + item.current;
          tdCur.appendChild(codeCur);
          const tdSug = document.createElement("td");
          const codeSug = document.createElement("code");
          codeSug.textContent = "/" + item.suggested;
          tdSug.appendChild(codeSug);
          tr.append(tdTitle, tdCur, tdSug);
          tbody.appendChild(tr);
        });
        table.appendChild(tbody);
        checkOut.appendChild(table);
      } catch (e) {
        /* ignore */
      } finally {
        checkBtn.disabled = false;
        checkBtn.textContent = origLabel;
      }
    });
  }

  // 3. Accessible Confirmation Modal for destructive actions (Bulk Slug & Reset)
  const modal = document.getElementById("wpSrConfirmModal");
  const modalTitle = document.getElementById("wpSrModalTitle");
  const modalDesc = document.getElementById("wpSrModalDesc");
  const modalConfirm = document.getElementById("wpSrModalConfirm");
  const modalCancel = document.getElementById("wpSrModalCancel");
  let pendingForm = null;
  let lastTrigger = null;

  if (modal && modalTitle && modalDesc && modalConfirm && modalCancel) {
    const closeModal = () => {
      modal.hidden = true;
      pendingForm = null;
      if (lastTrigger && typeof lastTrigger.focus === "function") {
        lastTrigger.focus();
      }
    };

    document.addEventListener("click", (event) => {
      const trigger = event.target.closest("[data-wp-sr-confirm]");
      if (!trigger) return;
      const form = trigger.closest("form");
      if (!form) return;
      event.preventDefault();
      pendingForm = form;
      lastTrigger = trigger;
      modalTitle.textContent = trigger.getAttribute("data-confirm-title") || "Confirm action";
      modalDesc.textContent = trigger.getAttribute("data-confirm-desc") || "Are you sure?";
      modalConfirm.textContent = trigger.getAttribute("data-confirm-ok") || "Confirm";
      modalConfirm.className = "wp-sr-btn " + (trigger.getAttribute("data-confirm-style") || "wp-sr-btn--primary");
      modal.hidden = false;
      modalCancel.focus();
    });

    modalConfirm.addEventListener("click", () => {
      if (pendingForm) {
        const form = pendingForm;
        pendingForm = null;
        modal.hidden = true;
        form.submit();
      }
    });

    modalCancel.addEventListener("click", closeModal);
    modal.addEventListener("click", (event) => {
      if (event.target === modal) closeModal();
    });
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && !modal.hidden) closeModal();
    });
  }

  // 4. Custom styled dropdowns (synced with hidden <select> for WP Settings API)
  const closeAllDropdowns = (except) => {
    document.querySelectorAll(".wp-sr-dropdown.is-open").forEach((dd) => {
      if (dd === except) return;
      dd.classList.remove("is-open");
      const trig = dd.querySelector(".wp-sr-dropdown__trigger");
      const menu = dd.querySelector(".wp-sr-dropdown__menu");
      if (trig) trig.setAttribute("aria-expanded", "false");
      if (menu) menu.hidden = true;
    });
  };

  document.addEventListener("click", (event) => {
    const trig = event.target.closest(".wp-sr-dropdown__trigger");
    if (trig) {
      const dd = trig.closest(".wp-sr-dropdown");
      const menu = dd && dd.querySelector(".wp-sr-dropdown__menu");
      const isOpen = dd.classList.contains("is-open");
      closeAllDropdowns(dd);
      if (menu) {
        dd.classList.toggle("is-open", !isOpen);
        trig.setAttribute("aria-expanded", String(!isOpen));
        menu.hidden = isOpen;
      }
      return;
    }

    const opt = event.target.closest(".wp-sr-dropdown__option");
    if (opt) {
      const dd = opt.closest(".wp-sr-dropdown");
      const targetId = dd && dd.getAttribute("data-target");
      const select = targetId && document.getElementById(targetId);
      const val = opt.getAttribute("data-value") || "";
      if (select) {
        select.value = val;
        select.dispatchEvent(new Event("change", { bubbles: true }));
      }
      const label = dd.querySelector(".wp-sr-dropdown__label");
      if (label) label.textContent = opt.getAttribute("data-label") || opt.textContent.trim();
      dd.querySelectorAll(".wp-sr-dropdown__option").forEach((btn) => {
        const selected = btn === opt;
        btn.classList.toggle("is-selected", selected);
        btn.setAttribute("aria-selected", String(selected));
      });
      closeAllDropdowns();
      return;
    }

    if (!event.target.closest(".wp-sr-dropdown")) {
      closeAllDropdowns();
    }
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") closeAllDropdowns();
  });

  // 5. Clean single-button JSON import
  const importBtn = document.getElementById("wpSrImportBtn");
  const importFile = document.getElementById("wpSrImportFile");
  const importForm = document.getElementById("wpSrImportForm");
  if (importBtn && importFile && importForm) {
    importBtn.addEventListener("click", () => importFile.click());
    importFile.addEventListener("change", () => {
      if (importFile.files && importFile.files.length) {
        importForm.submit();
      }
    });
  }
})();
