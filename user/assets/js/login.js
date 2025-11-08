window.addEventListener("DOMContentLoaded", () => {
  const loginBtn = document.querySelector("#login_btn");
  const errorBox = document.querySelector("#error");
  const successBox = document.querySelector("#success");

  loginBtn.addEventListener("click", async () => {
    const email = document.querySelector("#user_email").value.trim();
    const password = document.querySelector("#password").value.trim();

    errorBox.style.display = "none";
    successBox.style.display = "none";

    if (!email) {
      errorBox.textContent = "Please enter your email.";
      errorBox.style.display = "block";
      return;
    }

    if (!password) {
      errorBox.textContent = "Please enter your password.";
      errorBox.style.display = "block";
      return;
    }

    const form = document.querySelector("#login_form");
    const formData = new FormData(form);

    try {
      const response = await fetch("../engine/login/login_user.php", {
        method: "POST",
        body: formData,
      });

      if (response.ok) {
        const result = await response.json();

        if (result.success) {
          successBox.textContent = result.message;
          successBox.style.display = "block";
          setTimeout(() => {
            window.location.href = "./dashboard.php";
          }, 2000);
        } else {
          errorBox.textContent = result.message;
          errorBox.style.display = "block";
        }
      } else {
        throw new Error(`HTTP error: ${response.status}`);
      }
    } catch (error) {
      console.error("Error while trying to login:", error);
      errorBox.textContent = "An unexpected error occurred. Please try again.";
      errorBox.style.display = "block";
    }
  });
});
