const showLogin = document.getElementById("show-login");
const showSignup = document.getElementById("show-signup");
const login = document.getElementById("loginSection");
const signup = document.getElementById("signupSection");

const signupForm = document.getElementById("signup-form");
const signupPassword = document.getElementById("signup-password");
const confirmPassword = document.getElementById("confirm-password");
const feedbackMsg = document.getElementById("feedback-msg");

showLogin.addEventListener("click", function () {
    showLogin.classList.add("active");
    showSignup.classList.remove("active");
    signup.classList.add("hidden");
    login.classList.remove("hidden");
    feedbackMsg.textContent = "";

});

showSignup.addEventListener("click", function () {
    showSignup.classList.add("active");
    showLogin.classList.remove("active");
    login.classList.add("hidden");
    signup.classList.remove("hidden");
    feedbackMsg.textContent = "";

});

signupForm.addEventListener("submit", function (event) {
    const passwordValue = signupPassword.value;
    const confirmPasswordValue = confirmPassword.value;
    if (passwordValue.length < 8) {
        feedbackMsg.textContent = "كلمة المرور يجب أن تكون  8أحرف على الأقل";
        feedbackMsg.style.color = "var(--danger)";
        event.preventDefault();
    }else if(passwordValue !== confirmPasswordValue) {
       feedbackMsg.textContent = "تأكيد كلمة المرور غير صحيح!!";
       feedbackMsg.style.color = "var(--danger)"; 
       event.preventDefault();
    }
});
const toggleBtns = document.querySelectorAll(".toggle-password");

toggleBtns.forEach(function (btn) {
  btn.addEventListener("click", function () {
    const input = btn.previousElementSibling;
    if (input.type === "password") {
      input.type = "text";
      btn.textContent = "🙈";
    } else {
      input.type = "password";
      btn.textContent = "👁️";
    }
  });
});
