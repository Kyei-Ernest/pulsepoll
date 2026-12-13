(() => {
    "use strict";

    const root = document.documentElement;
    const themeKey = "pulsepoll-theme";

    function applyTheme(theme) {
        root.dataset.theme = theme;
        root.style.colorScheme = theme;
        document.querySelectorAll("[data-theme-toggle]").forEach((button) => {
            button.setAttribute("aria-label", theme === "dark" ? "Switch to light mode" : "Switch to dark mode");
        });
    }

    let savedTheme = null;
    try {
        savedTheme = localStorage.getItem(themeKey);
    } catch (error) {
        savedTheme = null;
    }

    const preferredTheme = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches
        ? "dark"
        : "light";

    applyTheme(savedTheme || preferredTheme);

    document.querySelectorAll("[data-theme-toggle]").forEach((button) => {
        button.addEventListener("click", () => {
            const next = root.dataset.theme === "dark" ? "light" : "dark";
            applyTheme(next);
            try {
                localStorage.setItem(themeKey, next);
            } catch (error) {
                /* storage can be unavailable in private mode */
            }
        });
    });

    // Copy-to-clipboard buttons
    document.addEventListener("click", async (event) => {
        const trigger = event.target.closest("[data-copy]");
        if (!trigger) {
            return;
        }

        const selector = trigger.getAttribute("data-copy");
        const target = selector ? document.querySelector(selector) : null;
        const value = target ? (target.value || target.textContent || "") : trigger.getAttribute("data-copy-value");

        if (!value) {
            return;
        }

        const original = trigger.textContent;
        try {
            await navigator.clipboard.writeText(value.trim());
            trigger.textContent = "Copied";
        } catch (error) {
            if (target && target.select) {
                target.select();
                document.execCommand("copy");
                trigger.textContent = "Copied";
            } else {
                trigger.textContent = "Copy failed";
            }
        }

        window.setTimeout(() => {
            trigger.textContent = original;
        }, 1600);
    });

    // Dynamic poll options
    const optionEditor = document.querySelector("[data-option-editor]");
    const addOptionButton = document.querySelector("[data-add-option]");

    function reindexOptions() {
        if (!optionEditor) {
            return;
        }
        const rows = optionEditor.querySelectorAll(".option-editor-row");
        rows.forEach((row, index) => {
            const badge = row.querySelector(".option-index");
            if (badge) {
                badge.textContent = String(index + 1);
            }
            const input = row.querySelector("input");
            if (input) {
                input.placeholder = index < 2 ? `Option ${index + 1}` : "Another option";
            }
            const remove = row.querySelector(".remove-option");
            if (remove) {
                remove.hidden = rows.length <= 2;
            }
        });

        if (addOptionButton) {
            addOptionButton.disabled = rows.length >= 10;
        }
    }

    if (optionEditor && addOptionButton) {
        addOptionButton.addEventListener("click", () => {
            const rows = optionEditor.querySelectorAll(".option-editor-row");
            if (rows.length >= 10) {
                return;
            }

            const row = document.createElement("div");
            row.className = "option-editor-row";
            row.innerHTML = `
                <span class="option-index" aria-hidden="true"></span>
                <input class="input" type="text" name="options[]" maxlength="120" placeholder="Another option">
                <button class="remove-option" type="button" aria-label="Remove option">×</button>
            `;
            optionEditor.appendChild(row);
            reindexOptions();
            const input = row.querySelector("input");
            if (input) {
                input.focus();
            }
        });

        optionEditor.addEventListener("click", (event) => {
            const remove = event.target.closest(".remove-option");
            if (!remove) {
                return;
            }
            const rows = optionEditor.querySelectorAll(".option-editor-row");
            if (rows.length <= 2) {
                return;
            }
            remove.closest(".option-editor-row").remove();
            reindexOptions();
        });

        reindexOptions();
    }

    // Vote button feedback
    document.querySelectorAll("[data-vote-form]").forEach((form) => {
        form.addEventListener("submit", () => {
            const button = form.querySelector("[data-vote-button]");
            if (!button) {
                return;
            }
            button.disabled = true;
            button.innerHTML = '<span class="spinner" aria-hidden="true"></span> Submitting…';
        });
    });

    // Search button feedback
    document.querySelectorAll("[data-search-form]").forEach((form) => {
        form.addEventListener("submit", () => {
            const button = form.querySelector("[data-search-button]");
            if (button) {
                button.textContent = "Searching…";
            }
        });
    });

    // Confirmation links
    document.querySelectorAll("[data-confirm]").forEach((element) => {
        element.addEventListener("click", (event) => {
            if (!window.confirm(element.getAttribute("data-confirm") || "Are you sure?")) {
                event.preventDefault();
            }
        });
    });

    // QR dialog
    const qrDialog = document.getElementById("qr-dialog");
    document.querySelectorAll("[data-qr]").forEach((button) => {
        button.addEventListener("click", () => {
            if (!qrDialog) {
                return;
            }
            const url = button.getAttribute("data-qr");
            const image = qrDialog.querySelector("[data-qr-image]");
            const label = qrDialog.querySelector("[data-qr-url]");
            if (image) {
                image.src = `https://api.qrserver.com/v1/create-qr-code/?size=420x420&margin=12&data=${encodeURIComponent(url)}`;
            }
            if (label) {
                label.textContent = url;
            }
            if (typeof qrDialog.showModal === "function") {
                qrDialog.showModal();
            }
        });
    });

    document.querySelectorAll("[data-dialog-close]").forEach((button) => {
        button.addEventListener("click", () => {
            const dialog = button.closest("dialog");
            if (dialog) {
                dialog.close();
            }
        });
    });

    if (qrDialog) {
        qrDialog.addEventListener("click", (event) => {
            if (event.target === qrDialog) {
                qrDialog.close();
            }
        });
    }

})();
