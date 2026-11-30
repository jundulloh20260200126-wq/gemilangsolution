        const usernameInput = document.getElementById("username");
        const emailPreview = document.getElementById("email-preview");
        if (usernameInput && emailPreview) {
            const updateEmailPreview = () => {
                const username = usernameInput.value.trim().toLowerCase();
                if (!username) {
                    emailPreview.value = "";
                    return;
                }
                const localPart = username
                    .replace(/\.{2,}/g, ".")
                    .replace(/^\.+|\.+$/g, "") || "user";
                emailPreview.value = `${localPart}@gemilang.test`;
            };
            usernameInput.addEventListener("input", updateEmailPreview);
            updateEmailPreview();
        }

        const roleSelect = document.getElementById("role");
        const rolePanels = document.querySelectorAll("[data-role-permissions]");
        if (roleSelect) {
            const updatePermissionPanel = () => {
                rolePanels.forEach((panel) => {
                    panel.classList.toggle("active", panel.dataset.rolePermissions === roleSelect.value);
                });
            };
            roleSelect.addEventListener("change", updatePermissionPanel);
            updatePermissionPanel();
        }

        const userSearch = document.getElementById("user-search");
        userSearch.addEventListener("input", () => {
            const query = userSearch.value.trim().toLocaleLowerCase("id");
            document.querySelectorAll("[data-user-row]").forEach((row) => {
                row.hidden = !row.dataset.search.includes(query);
            });
        });
