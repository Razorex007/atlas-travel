const photoInput = document.querySelector("#photo");
const photoPreview = document.querySelector("#photo-preview");
const previewPlaceholder = document.querySelector("#preview-placeholder");

if (photoInput && photoPreview && previewPlaceholder) {
    photoInput.addEventListener("change", function () {
        const selectedFile = photoInput.files[0];

        if (!selectedFile) {
            photoPreview.hidden = true;
            photoPreview.src = "";
            previewPlaceholder.hidden = false;
            return;
        }

        const previewUrl = URL.createObjectURL(selectedFile);

        photoPreview.src = previewUrl;
        photoPreview.hidden = false;
        previewPlaceholder.hidden = true;

        photoPreview.addEventListener(
            "load",
            function () {
                URL.revokeObjectURL(previewUrl);
            },
            { once: true }
        );
    });
}

function createCharacterCounter(fieldId, counterId) {
    const field = document.querySelector(fieldId);
    const counter = document.querySelector(counterId);

    if (!field || !counter) {
        return;
    }

    function updateCounter() {
        counter.textContent = Array.from(field.value).length;
    }

    field.addEventListener("input", updateCounter);
    updateCounter();
}

createCharacterCounter("#caption", "#caption-count");
createCharacterCounter("#travel-tip", "#tip-count");
createCharacterCounter("#bio", "#bio-count");

// Keep mobile navigation usable with a mouse, touch, or keyboard.
function setupNavigation() {
    const header = document.querySelector(".site-header");
    const menuButton = document.querySelector(".menu-toggle");
    const menu = document.querySelector("#site-menu");

    if (!header || !menuButton || !menu) {
        return;
    }

    const mobileScreen = window.matchMedia("(max-width: 800px)");
    let menuIsOpen = false;

    function updateMenu() {
        const isMobile = mobileScreen.matches;

        menuButton.hidden = !isMobile;
        menu.hidden = isMobile && !menuIsOpen;
        menuButton.setAttribute("aria-expanded", String(isMobile && menuIsOpen));
        menuButton.setAttribute("aria-label", menuIsOpen ? "Close menu" : "Open menu");
        menuButton.textContent = menuIsOpen ? "Close −" : "Menu +";
        header.classList.toggle("menu-open", isMobile && menuIsOpen);
    }

    menuButton.addEventListener("click", function () {
        menuIsOpen = !menuIsOpen;
        updateMenu();
    });

    header.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && menuIsOpen) {
            menuIsOpen = false;
            updateMenu();
            menuButton.focus();
        }
    });

    menu.addEventListener("click", function (event) {
        if (event.target.closest("a")) {
            menuIsOpen = false;
            updateMenu();
        }
    });

    mobileScreen.addEventListener("change", function () {
        menuIsOpen = false;
        updateMenu();
    });

    header.classList.add("menu-enhanced");
    updateMenu();
}

// Reveal sections gently; leave them visible if motion is reduced or JS is unavailable.
function setupSectionReveals() {
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const sections = document.querySelectorAll("[data-reveal]");

    if (reducedMotion.matches || !("IntersectionObserver" in window)) {
        return;
    }

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add("is-visible");
                observer.unobserve(entry.target);
            }
        });
    }, {
        rootMargin: "0px 0px -20px 0px",
        threshold: 0.08,
    });

    sections.forEach(function (section) {
        section.classList.add("reveal-ready");
        observer.observe(section);
    });

    reducedMotion.addEventListener("change", function (event) {
        if (event.matches) {
            observer.disconnect();
            sections.forEach(function (section) {
                section.classList.remove("reveal-ready");
            });
        }
    });
}

setupNavigation();
setupSectionReveals();
