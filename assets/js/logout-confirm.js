(() => {
    const dialog = document.querySelector(".logout-dialog");
    const logoutForm = document.querySelector(".logout-form");

    if (!dialog || !logoutForm || typeof dialog.showModal !== "function") {
        return;
    }

    const cancelButton = dialog.querySelector("[data-logout-cancel]");
    const confirmButton = dialog.querySelector("[data-logout-confirm]");
    const logoutButton = logoutForm.querySelector('button[type="submit"]');
    let confirmed = false;

    logoutForm.addEventListener("submit", (event) => {
        if (confirmed) {
            confirmed = false;
            return;
        }

        event.preventDefault();
        dialog.showModal();
    });

    cancelButton.addEventListener("click", () => {
        dialog.close("cancel");
    });

    confirmButton.addEventListener("click", () => {
        confirmed = true;
        dialog.close("confirm");
        logoutForm.requestSubmit();
    });

    dialog.addEventListener("close", () => {
        if (dialog.returnValue !== "confirm") {
            logoutButton.focus();
        }
    });
})();
