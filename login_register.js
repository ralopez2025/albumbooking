document.addEventListener("DOMContentLoaded", () => {
    const loginTab     = document.getElementById("loginTab");
    const registerTab  = document.getElementById("registerTab");
    const loginForm    = document.getElementById("loginForm");
    const registerForm = document.getElementById("registerForm");

    function activate(tab) {
        loginTab.classList.remove("active");
        registerTab.classList.remove("active");
        loginForm.classList.remove("active");
        registerForm.classList.remove("active");

        if (tab === "login") {
            loginTab.classList.add("active");
            loginForm.classList.add("active");
            loginForm.querySelector("input[name='email']").focus();
        } else {
            registerTab.classList.add("active");
            registerForm.classList.add("active");
            registerForm.querySelector("input[name='name']").focus();
        }
        localStorage.setItem("activeAuthTab", tab);
    }

    function togglePassword(inputId, icon) {
  const input = document.getElementById(inputId);
  const isHidden = input.type === "password";
  input.type = isHidden ? "text" : "password";

  // Toggle icon class
  icon.classList.toggle("fa-eye");
  icon.classList.toggle("fa-eye-slash");
}


    loginTab.addEventListener("click", () => activate("login"));
    registerTab.addEventListener("click", () => activate("register"));

    // --- Check registration success ---
    if (window.registrationSuccess) {
        activate("login"); // Switch to login form automatically
        window.registrationSuccess = false; // Reset flag
    } else {
        const saved = localStorage.getItem("activeAuthTab");
        activate(saved === "register" ? "register" : "login");
    }
});
