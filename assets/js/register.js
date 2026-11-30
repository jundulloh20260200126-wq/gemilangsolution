        document.querySelectorAll(".auth-toggle").forEach((button) => {
            button.addEventListener("click", () => {
                const input = document.getElementById(button.getAttribute("aria-controls"));
                const isHidden = input.type === "password";
                input.type = isHidden ? "text" : "password";
                button.setAttribute("aria-label", isHidden ? "Sembunyikan password" : "Tampilkan password");
            });
        });
