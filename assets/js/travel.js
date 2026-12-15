// Homepage travel viewer. Nothing advances until the visitor asks it to.
function setupTravelGallery() {
    const data = document.querySelector("#travel-data");
    const hero = document.querySelector(".home-hero");
    const controls = document.querySelector("#travel-controls");

    if (!data || !hero || !controls) {
        return;
    }

    let slides;

    try {
        slides = JSON.parse(data.textContent);
    } catch (error) {
        return;
    }

    if (!Array.isArray(slides) || slides.length < 2) {
        return;
    }

    const hold = document.querySelector("#travel-hold");
    const next = document.querySelector("#travel-next");
    const label = document.querySelector("#travel-hold-label");
    const help = document.querySelector("#travel-help");
    const count = document.querySelector("#travel-count");
    const status = document.querySelector("#travel-status");
    const locationLink = document.querySelector("#travel-location");
    const locationName = document.querySelector("#travel-location-name");
    const authorLink = document.querySelector("#travel-author");
    const authorName = document.querySelector("#travel-author-name");
    const viewLink = document.querySelector("#travel-view");
    const layers = [
        document.querySelector("#travel-image-front"),
        document.querySelector("#travel-image-back"),
    ];

    if ([hold, next, label, help, count, status, locationLink, locationName,
        authorLink, authorName, viewLink, ...layers].some((element) => !element)) {
        return;
    }

    const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const photoCache = new Map();
    const failedPhotos = new Set();
    const dwellTime = 1400;
    let currentIndex = 0;
    let activeLayer = 0;
    let holding = false;
    let busy = false;
    let frameId = null;
    let startedAt = 0;
    let pointerId = null;
    let holdSource = null;
    let generation = 0;

    function announce() {
        const slide = slides[currentIndex];
        status.textContent = `Photo ${currentIndex + 1} of ${slides.length}. ` +
            `${slide.location}, by @${slide.username}.`;
    }

    function updateCredits() {
        const slide = slides[currentIndex];

        locationName.textContent = slide.location;
        locationLink.href = slide.postUrl;
        authorName.textContent = `@${slide.username}`;
        authorLink.href = slide.profileUrl;
        viewLink.href = slide.postUrl;
        count.textContent = String(currentIndex + 1).padStart(2, "0") +
            " / " + String(slides.length).padStart(2, "0");
    }

    function hasAnotherPhoto() {
        return slides.some((slide, index) => index !== currentIndex && !failedPhotos.has(index));
    }

    function updateButtons() {
        const available = hasAnotherPhoto();

        next.disabled = busy || holding || !available;
        hold.disabled = !available;
        controls.setAttribute("aria-busy", String(busy));
    }

    function stopHold(shouldAnnounce = true) {
        const wasHolding = holding;
        const capturedPointer = pointerId;

        holding = false;
        holdSource = null;
        pointerId = null;
        generation += 1;
        cancelAnimationFrame(frameId);
        frameId = null;
        hold.style.setProperty("--travel-progress", "0");
        hold.setAttribute("aria-pressed", "false");
        label.textContent = "Hold to travel";
        hero.classList.remove("is-travelling");

        if (capturedPointer !== null && hold.hasPointerCapture(capturedPointer)) {
            hold.releasePointerCapture(capturedPointer);
        }

        updateButtons();

        if (wasHolding && shouldAnnounce) {
            announce();
        }
    }

    // Load only the next requested image, plus one image ahead after each change.
    function loadPhoto(index) {
        if (photoCache.has(index)) {
            return photoCache.get(index);
        }

        const promise = new Promise(function (resolve, reject) {
            const image = new Image();
            let finished = false;
            const timeout = setTimeout(() => finish(new Error("Image timed out")), 8000);

            function finish(error) {
                if (finished) {
                    return;
                }

                finished = true;
                clearTimeout(timeout);
                image.onload = null;
                image.onerror = null;
                error ? reject(error) : resolve();
            }

            image.onload = function () {
                if (typeof image.decode === "function") {
                    image.decode().then(() => finish()).catch(finish);
                } else {
                    finish();
                }
            };
            image.onerror = () => finish(new Error("Image could not load"));
            image.src = slides[index].image;
        });

        photoCache.set(index, promise);
        return promise;
    }

    function preloadNext() {
        for (let offset = 1; offset < slides.length; offset += 1) {
            const index = (currentIndex + offset) % slides.length;

            if (!failedPhotos.has(index)) {
                loadPhoto(index).catch(() => {});
                break;
            }
        }
    }

    async function advance(reason) {
        if (busy) {
            return;
        }

        const requestedGeneration = generation;
        busy = true;
        updateButtons();

        try {
            for (let offset = 1; offset < slides.length; offset += 1) {
                const index = (currentIndex + offset) % slides.length;

                if (failedPhotos.has(index)) {
                    continue;
                }

                if (holding) {
                    label.textContent = "Travelling…";
                }

                const incoming = layers[1 - activeLayer];

                try {
                    await loadPhoto(index);

                    if (requestedGeneration !== generation || document.hidden) {
                        return;
                    }

                    incoming.src = slides[index].image;

                    if (typeof incoming.decode === "function") {
                        await incoming.decode();
                    }
                } catch (error) {
                    failedPhotos.add(index);
                    continue;
                }

                // Releasing while an image loads must not start a later change.
                if (requestedGeneration !== generation || document.hidden) {
                    return;
                }

                incoming.hidden = false;
                // Establish the transparent layer before starting its fade.
                void incoming.offsetWidth;
                incoming.classList.add("is-active");
                layers[activeLayer].classList.remove("is-active");
                activeLayer = 1 - activeLayer;
                currentIndex = index;
                updateCredits();
                help.textContent = "Hold to explore. Release to stay.";

                if (reason === "next") {
                    announce();
                }

                await new Promise((resolve) => setTimeout(resolve, motion.matches ? 0 : 650));
                preloadNext();
                return;
            }

            stopHold(false);
            help.textContent = "Other photos could not load. You can still open this journey.";
            status.textContent = help.textContent;
        } finally {
            busy = false;
            label.textContent = holding ? "Travelling…" : "Hold to travel";
            updateButtons();
        }
    }

    function tick(timestamp) {
        if (!holding) {
            return;
        }

        const progress = Math.min((timestamp - startedAt) / dwellTime, 1);
        hold.style.setProperty("--travel-progress", String(progress));

        if (progress < 1) {
            frameId = requestAnimationFrame(tick);
            return;
        }

        frameId = null;
        advance("hold").finally(function () {
            if (holding) {
                startedAt = performance.now();
                frameId = requestAnimationFrame(tick);
            }
        });
    }

    function startHold(source) {
        if (holding || busy || !hasAnotherPhoto() || document.hidden) {
            return;
        }

        holding = true;
        holdSource = source;
        startedAt = performance.now();
        hold.setAttribute("aria-pressed", "true");
        label.textContent = "Travelling…";
        hero.classList.add("is-travelling");
        updateButtons();
        frameId = requestAnimationFrame(tick);
    }

    hold.addEventListener("pointerdown", function (event) {
        if (event.button !== 0 || !event.isPrimary || holding || busy) {
            return;
        }

        event.preventDefault();
        hold.focus({ preventScroll: true });
        pointerId = event.pointerId;

        try {
            hold.setPointerCapture(pointerId);
        } catch (error) {
            // Window-level release handlers also stop the hold if capture is unavailable.
        }

        startHold("pointer");
    });

    function releasePointer(event) {
        if (holdSource === "pointer" && event.pointerId === pointerId) {
            stopHold();
        }
    }

    window.addEventListener("pointerup", releasePointer);
    window.addEventListener("pointercancel", releasePointer);
    hold.addEventListener("lostpointercapture", releasePointer);
    hold.addEventListener("contextmenu", (event) => event.preventDefault());

    hold.addEventListener("keydown", function (event) {
        if (event.key === " " || event.key === "Enter") {
            event.preventDefault();

            if (!event.repeat) {
                startHold("keyboard");
            }
        }
    });

    hold.addEventListener("keyup", function (event) {
        if ((event.key === " " || event.key === "Enter") && holdSource === "keyboard") {
            event.preventDefault();
            stopHold();
        }
    });

    hold.addEventListener("blur", () => stopHold());
    hold.addEventListener("click", (event) => event.preventDefault());
    next.addEventListener("click", function () {
        if (!busy && !holding) {
            generation += 1;
            advance("next");
        }
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            stopHold();
        }
    });

    document.addEventListener("visibilitychange", function () {
        if (document.hidden) {
            stopHold();
        }
    });
    window.addEventListener("blur", () => stopHold());
    window.addEventListener("pagehide", () => stopHold(false));
    motion.addEventListener("change", () => stopHold());

    hero.classList.add("has-travel");
    controls.hidden = false;
    updateCredits();
    updateButtons();
    preloadNext();
}

setupTravelGallery();
