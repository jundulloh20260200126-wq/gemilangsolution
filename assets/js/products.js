        const searchInput = document.getElementById("product-search");
        const productRows = document.querySelectorAll("#product-rows tr[data-search]");

        searchInput.addEventListener("input", () => {
            const query = searchInput.value.trim().toLocaleLowerCase("id");
            productRows.forEach((row) => {
                row.hidden = !row.dataset.search.includes(query);
            });
        });

        document.querySelectorAll("form[data-confirm-message]").forEach((form) => {
            form.addEventListener("submit", (event) => {
                if (!window.confirm(form.dataset.confirmMessage)) {
                    event.preventDefault();
                }
            });
        });
