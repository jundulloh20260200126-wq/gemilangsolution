        (() => {
            const grid = document.querySelector(".package-grid");
            const search = document.querySelector("#package-search");
            const typeFilter = document.querySelector("#package-type-filter");
            const sortSelect = document.querySelector("#package-sort");
            const resultCount = document.querySelector("#package-result-count");
            const emptyState = grid.querySelector("[data-no-results]");
            const cards = Array.from(grid.querySelectorAll(".package-card"));
            const collator = new Intl.Collator("id", { sensitivity: "base", numeric: true });
            const normalize = value => value.trim().toLocaleLowerCase("id-ID");

            const updatePackages = () => {
                const query = normalize(search.value);
                const selectedType = typeFilter.value;
                const visibleCards = [];

                cards.forEach(card => {
                    const name = card.dataset.packageName || "";
                    const type = card.dataset.packageType || "";
                    const speed = card.dataset.packageSpeed || "";
                    const matchesSearch = !query || normalize(`${name} ${type} ${speed} Mbps`).includes(query);
                    const matchesType = !selectedType || type === selectedType;
                    card.hidden = !(matchesSearch && matchesType);
                    if (!card.hidden) visibleCards.push(card);
                });

                const compareText = (key, direction) => (left, right) => direction * collator.compare(left.dataset[key] || "", right.dataset[key] || "");
                const comparators = {
                    "name-asc": compareText("packageName", 1),
                    "name-desc": compareText("packageName", -1),
                    "type-asc": compareText("packageType", 1),
                    "type-desc": compareText("packageType", -1),
                    "speed-asc": (left, right) => Number(left.dataset.packageSpeed) - Number(right.dataset.packageSpeed),
                    "speed-desc": (left, right) => Number(right.dataset.packageSpeed) - Number(left.dataset.packageSpeed)
                };
                const comparator = comparators[sortSelect.value];
                visibleCards.sort(comparator || ((left, right) => Number(left.dataset.originalIndex) - Number(right.dataset.originalIndex)));
                visibleCards.forEach(card => grid.appendChild(card));
                grid.appendChild(emptyState);

                emptyState.hidden = visibleCards.length > 0;
                resultCount.textContent = `Menampilkan ${visibleCards.length} dari ${cards.length} paket`;
            };

            search.addEventListener("input", updatePackages);
            typeFilter.addEventListener("change", updatePackages);
            sortSelect.addEventListener("change", updatePackages);
            updatePackages();
        })();
