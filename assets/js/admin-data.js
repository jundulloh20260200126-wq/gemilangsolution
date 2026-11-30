        document.querySelectorAll("[data-table-search]").forEach((input) => {
            input.addEventListener("input", () => {
                const tableName = input.dataset.tableSearch;
                const query = input.value.trim().toLocaleLowerCase("id");
                document.querySelectorAll(`[data-table-row="${tableName}"]`).forEach((row) => {
                    row.hidden = !row.dataset.search.includes(query);
                });
            });
        });

        document.querySelectorAll("form[data-confirm-message]").forEach((form) => {
            form.addEventListener("submit", (event) => {
                if (!window.confirm(form.dataset.confirmMessage)) {
                    event.preventDefault();
                }
            });
        });
