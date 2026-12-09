
document.addEventListener("DOMContentLoaded", () => {

    // Show or hide password

    const togglePassword =
        document.getElementById("togglePassword");

    const passwordInput =
        document.getElementById("password");

    if (togglePassword && passwordInput) {

        togglePassword.addEventListener("click", () => {

            const isHidden =
                passwordInput.type === "password";

            passwordInput.type =
                isHidden ? "text" : "password";

            togglePassword.textContent =
                isHidden ? "Hide" : "Show";

        });

    }

    // Fill demo account credentials

    const demoButtons =
        document.querySelectorAll(".demo-button");

    const emailInput =
        document.getElementById("email");

    demoButtons.forEach((button) => {

        button.addEventListener("click", () => {

            if (emailInput && passwordInput) {

                emailInput.value = button.dataset.email;

                passwordInput.value =
                    button.dataset.password;

            }

        });

    });

});
