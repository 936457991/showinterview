(function () {
  function initHomeCases(section) {
    const tabs = Array.from(section.querySelectorAll("[data-home-cases-tab]"));
    const panels = Array.from(section.querySelectorAll("[data-home-cases-panel]"));

    tabs.forEach((tab) => {
      tab.addEventListener("click", () => {
        const target = tab.getAttribute("data-home-cases-tab");

        tabs.forEach((item) => {
          const isActive = item === tab;
          item.classList.toggle("is-active", isActive);
          item.setAttribute("aria-selected", isActive ? "true" : "false");
        });

        panels.forEach((panel) => {
          panel.hidden = panel.getAttribute("data-home-cases-panel") !== target;
        });
      });
    });
  }

  function getViewerImageUrl(image) {
    return image.getAttribute("data-original") ||
      image.getAttribute("data-src") ||
      image.getAttribute("src");
  }

  function initOriginalImageViewer(section) {
    const $ = window.jQuery;

    if (!window.Puock || !$ || !$.fn || typeof $.fn.viewer !== "function") {
      return false;
    }

    if (window.Puock.data && window.Puock.data.params && window.Puock.data.params.off_img_viewer) {
      return true;
    }

    const content = section.closest(".entry-content, .content-main");
    if (!content || content.getAttribute("data-home-cases-viewer") === "ready") {
      return true;
    }

    content.setAttribute("data-home-cases-viewer", "ready");

    try {
      $(content).viewer("destroy");
    } catch (error) {
      // Viewer may not have been initialized on very small/edge pages yet.
    }

    $(content).viewer({
      navbar: false,
      url: getViewerImageUrl
    });

    return true;
  }

  function initOriginalImageViewerWhenReady(section, attempt) {
    if (initOriginalImageViewer(section)) {
      return;
    }

    if (attempt < 20) {
      window.setTimeout(() => initOriginalImageViewerWhenReady(section, attempt + 1), 100);
    }
  }

  document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll(".home-cases-section").forEach((section) => {
      initHomeCases(section);
      initOriginalImageViewerWhenReady(section, 0);
    });
  });
})();
