(function () {
  function openModal(modal) {
    if (!modal) return;
    modal.hidden = false;
    modal.dataset.open = "1";

    // Focus the close button for accessibility.
    var closeBtn = modal.querySelector("[data-jrt-ai-agent-modal-close]");
    if (closeBtn) closeBtn.focus();

    // Prevent background scroll.
    document.body.classList.add("jrt-ai-agent-modal-open");
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.hidden = true;
    delete modal.dataset.open;

    document.body.classList.remove("jrt-ai-agent-modal-open");
  }

  function toggleProviderFields() {
    var sel = document.getElementById("jrt_ai_agent_provider");
    if (!sel) return;

    var val = sel.value || "openai";

    document.querySelectorAll(".jrt-ai-agent-provider-fields").forEach(function (el) {
      var p = el.getAttribute("data-provider");
      el.style.display = (p === val) ? "" : "none";
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    // Init WP color picker
    if (window.jQuery && jQuery.fn.wpColorPicker) {
      jQuery(".jrt-ai-agent-color-field").wpColorPicker();
    }

    // Provider fields toggle
    toggleProviderFields();
    var sel = document.getElementById("jrt_ai_agent_provider");
    if (sel) {
      sel.addEventListener("change", toggleProviderFields);
    }
  });

  document.addEventListener("click", function (e) {
    var openBtn = e.target.closest("[data-jrt-ai-agent-modal-open]");
    if (openBtn) {
      e.preventDefault();
      openModal(document.getElementById(openBtn.getAttribute("data-jrt-ai-agent-modal-open")));
      return;
    }

    var closeBtn = e.target.closest("[data-jrt-ai-agent-modal-close]");
    if (closeBtn) {
      e.preventDefault();
      closeModal(document.getElementById(closeBtn.getAttribute("data-jrt-ai-agent-modal-close")));
      return;
    }

    // Click overlay to close
    var overlay = e.target.closest(".jrt-ai-agent-modal__overlay");
    if (overlay) {
      var modal = overlay.closest(".jrt-ai-agent-modal");
      closeModal(modal);
    }
  });

  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;

    var openModalEl = document.querySelector(".jrt-ai-agent-modal[data-open='1']");
    if (openModalEl) {
      closeModal(openModalEl);
    }
  });
})();
