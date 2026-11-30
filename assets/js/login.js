        const passwordInput = document.getElementById("password");
        const toggleButton = document.querySelector(".auth-toggle");

        if (passwordInput && toggleButton) {
            toggleButton.addEventListener("click", () => {
                const isHidden = passwordInput.type === "password";
                passwordInput.type = isHidden ? "text" : "password";
                toggleButton.setAttribute("aria-label", isHidden ? "Sembunyikan password" : "Tampilkan password");
            });
        }
