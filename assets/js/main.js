document.addEventListener("DOMContentLoaded", () => {
  // ============================================================
  // Show / Hide Password Toggle
  // ============================================================
  document.querySelectorAll(".show-password").forEach((btn) => {
    btn.addEventListener("click", () => {
      const input = btn.previousElementSibling;
      input.type = input.type === "password" ? "text" : "password";
      btn.textContent = input.type === "password" ? "Show" : "Hide";
    });
  });

  // ============================================================
  // Role Selector (register.php)
  // ============================================================
  const roleInputs = document.querySelectorAll('input[name="role_display"]');
  const roleField = document.getElementById("role");
  const bioGroup = document.getElementById("bio_group");
  const roleLabels = document.querySelectorAll(".role-option");

  if (roleInputs.length) {
    roleInputs.forEach((input) => {
      input.addEventListener("change", () => {
        const val = input.value;
        if (roleField) roleField.value = val;
        if (bioGroup)
          bioGroup.style.display = val === "seller" ? "block" : "none";
        roleLabels.forEach((label) => label.classList.remove("active"));
        input.closest(".role-option").classList.add("active");
      });
    });
  }

  // ============================================================
  // Validation Helpers
  // ============================================================
  function validateEmail(email) {
    if (!email) return "Email is required.";
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))
      return "Invalid email format.";
    return "";
  }

  function validatePassword(password) {
    if (!password) return "Password is required.";
    if (password.length < 8 || password.length > 12)
      return "Password must be 8-12 characters.";
    if (!/[A-Z]/.test(password))
      return "Password must contain at least one uppercase letter.";
    if (!/[a-z]/.test(password))
      return "Password must contain at least one lowercase letter.";
    if (!/[0-9]/.test(password))
      return "Password must contain at least one number.";
    if (!/[!@#$%^&*]/.test(password))
      return "Password must contain at least one special character (!@#$%^&*).";
    if (["password", "12345678", "qwerty"].includes(password.toLowerCase()))
      return "Password is too common.";
    return "";
  }

  function validateConfirmPassword(password, confirm) {
    if (!confirm) return "Please confirm your password.";
    if (password !== confirm) return "Passwords do not match.";
    return "";
  }

  function validateFullName(name) {
    if (!name) return "Full name is required.";
    if (name.length < 2 || name.length > 100)
      return "Full name must be 2-100 characters.";
    if (!/^[a-zA-Z\s\-]+$/.test(name))
      return "Full name can only contain letters, spaces, or hyphens.";
    return "";
  }

  function validatePhone(phone) {
    if (!phone) return "Phone number is required.";
    if (!/^\+?[0-9]{9,15}$/.test(phone))
      return "Please enter a valid phone number.";
    return "";
  }

  function clearErrors(spans) {
    Object.values(spans).forEach((s) => {
      if (s) s.textContent = "";
    });
  }

  function showError(spans, field, message) {
    if (spans[field]) spans[field].textContent = message;
  }

  // ============================================================
  // DEV MODE — Show verification code on screen without reload
  // ============================================================
  function showDevBox(code, email) {
    let box = document.getElementById("dev_box_dynamic");
    if (!box) {
      box = document.createElement("div");
      box.id = "dev_box_dynamic";
      box.style.cssText =
        "background:#fff9c4;border:2px solid #f47920;" +
        "border-radius:6px;padding:12px 16px;margin-bottom:16px;" +
        "font-family:sans-serif;font-size:14px;";
      const form = document.querySelector("form");
      if (form) {
        form.parentNode.insertBefore(box, form);
      } else {
        document.body.appendChild(box);
      }
    }
    box.innerHTML =
      "🛠 <strong>DEV MODE — Verification Code: </strong>" +
      '<span style="font-size:1.4rem;font-weight:bold;letter-spacing:0.2rem;' +
      'color:#d4600a;margin:0 8px;">' +
      code +
      "</span>" +
      '<br><small style="color:#555;">Sent to: ' +
      email +
      "</small>";
  }

  // ============================================================
  // Register Form
  // ============================================================
  const registerForm = document.getElementById("registerForm");
  if (registerForm) {
    const getCodeBtn = document.getElementById("getCodeBtn");
    const successMessage = document.getElementById("success_message");
    const errorSpans = {
      full_name: document.getElementById("full_name_error"),
      email: document.getElementById("email_error"),
      code: document.getElementById("code_error"),
      phone: document.getElementById("phone_error"),
      password: document.getElementById("password_error"),
      confirm_password: document.getElementById("confirm_password_error"),
    };

    // --- Get Code ---
    getCodeBtn.addEventListener("click", () => {
      clearErrors(errorSpans);
      const email = document.getElementById("email").value.trim();
      const emailErr = validateEmail(email);
      if (emailErr) {
        showError(errorSpans, "email", emailErr);
        return;
      }

      getCodeBtn.disabled = true;
      getCodeBtn.textContent = "Wait 60s";

      fetch("api/auth/send_code.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email, purpose: "register" }),
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            successMessage.textContent =
              "Verification code sent! Check your email.";
            if (data.dev_code) {
              showDevBox(data.dev_code, data.dev_email);
            }
          } else {
            showError(errorSpans, data.field || "email", data.message);
            getCodeBtn.disabled = false;
            getCodeBtn.textContent = "Get Code";
          }
        })
        .catch(() => {
          showError(
            errorSpans,
            "email",
            "An error occurred. Please try again.",
          );
          getCodeBtn.disabled = false;
          getCodeBtn.textContent = "Get Code";
        })
        .finally(() => {
          setTimeout(() => {
            getCodeBtn.disabled = false;
            getCodeBtn.textContent = "Get Code";
          }, 60000);
        });
    }); // end getCodeBtn click

    // --- Register Submit ---
    registerForm.addEventListener("submit", (e) => {
      e.preventDefault();
      clearErrors(errorSpans);
      successMessage.textContent = "";

      const fullName = document.getElementById("full_name").value.trim();
      const email = document.getElementById("email").value.trim();
      const code = document.getElementById("code").value.trim();
      const phone = document.getElementById("phone").value.trim();
      const password = document.getElementById("password").value;
      const confirmPass = document.getElementById("confirm_password").value;
      const role = document.getElementById("role").value;
      const bio = document.getElementById("bio")?.value.trim() || "";

      const errors = {
        full_name: validateFullName(fullName),
        email: validateEmail(email),
        code: code ? "" : "Verification code is required.",
        phone: validatePhone(phone),
        password: validatePassword(password),
        confirm_password: validateConfirmPassword(password, confirmPass),
      };

      let hasErrors = false;
      for (const [field, msg] of Object.entries(errors)) {
        if (msg) {
          showError(errorSpans, field, msg);
          hasErrors = true;
        }
      }
      if (hasErrors) return;

      const btn = document.getElementById("registerBtn");
      btn.disabled = true;
      btn.textContent = "Creating account...";

      fetch("api/auth/register.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          full_name: fullName,
          email,
          code,
          phone,
          password,
          role,
          bio,
        }),
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            successMessage.textContent = data.message;
            setTimeout(() => {
              window.location.href =
                data.status === "pending" ? "login.php?pending=1" : "login.php";
            }, 2000);
          } else {
            showError(errorSpans, data.field || "email", data.message);
            btn.disabled = false;
            btn.textContent = "Create Account";
          }
        })
        .catch(() => {
          showError(
            errorSpans,
            "email",
            "An error occurred. Please try again.",
          );
          btn.disabled = false;
          btn.textContent = "Create Account";
        });
    }); // end registerForm submit
  } // end if registerForm

  // ============================================================
  // Login Form
  // ============================================================
  const loginForm = document.getElementById("loginForm");
  if (loginForm) {
    const successMessage = document.getElementById("success_message");
    const errorSpans = {
      email: document.getElementById("email_error"),
      password: document.getElementById("password_error"),
    };

    loginForm.addEventListener("submit", (e) => {
      e.preventDefault();
      clearErrors(errorSpans);
      successMessage.textContent = "";

      const email = document.getElementById("email").value.trim();
      const password = document.getElementById("password").value;

      const errors = {
        email: validateEmail(email),
        password: password ? "" : "Password is required.",
      };

      let hasErrors = false;
      for (const [field, msg] of Object.entries(errors)) {
        if (msg) {
          showError(errorSpans, field, msg);
          hasErrors = true;
        }
      }
      if (hasErrors) return;

      const btn = document.getElementById("loginBtn");
      btn.disabled = true;
      btn.textContent = "Logging in...";

      fetch("api/auth/login.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email, password }),
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            successMessage.textContent = data.message;
            setTimeout(() => {
              window.location.href = data.redirect;
            }, 1500);
          } else {
            document.getElementById("email").value = "";
            document.getElementById("password").value = "";
            showError(errorSpans, "email", data.message);
            btn.disabled = false;
            btn.textContent = "Log In";
          }
        })
        .catch(() => {
          showError(
            errorSpans,
            "email",
            "An error occurred. Please try again.",
          );
          btn.disabled = false;
          btn.textContent = "Log In";
        });
    }); // end loginForm submit
  } // end if loginForm

  // ============================================================
  // Forgot Password Form
  // ============================================================
  const forgotForm = document.getElementById("forgotForm");
  if (forgotForm) {
    const getCodeBtn = document.getElementById("getCodeBtn");
    const successMessage = document.getElementById("success_message");
    const errorSpans = {
      email: document.getElementById("email_error"),
      code: document.getElementById("code_error"),
      password: document.getElementById("password_error"),
      confirm_password: document.getElementById("confirm_password_error"),
    };

    // --- Get Code ---
    getCodeBtn.addEventListener("click", () => {
      clearErrors(errorSpans);
      const email = document.getElementById("email").value.trim();
      const emailErr = validateEmail(email);
      if (emailErr) {
        showError(errorSpans, "email", emailErr);
        return;
      }

      getCodeBtn.disabled = true;
      getCodeBtn.textContent = "Wait 60s";

      fetch("api/auth/forgot.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email }),
      })
        .then((r) => r.json())
        .then((data) => {
          successMessage.textContent = data.message;
          if (data.dev_code) {
            showDevBox(data.dev_code, data.dev_email);
          }
        })
        .catch(() => {
          showError(
            errorSpans,
            "email",
            "An error occurred. Please try again.",
          );
        })
        .finally(() => {
          setTimeout(() => {
            getCodeBtn.disabled = false;
            getCodeBtn.textContent = "Get Code";
          }, 60000);
        });
    }); // end getCodeBtn click

    // --- Forgot Submit ---
    forgotForm.addEventListener("submit", (e) => {
      e.preventDefault();
      clearErrors(errorSpans);
      successMessage.textContent = "";

      const email = document.getElementById("email").value.trim();
      const code = document.getElementById("code").value.trim();
      const password = document.getElementById("password").value;
      const confirmPass = document.getElementById("confirm_password").value;

      const errors = {
        email: validateEmail(email),
        code: code ? "" : "Reset code is required.",
        password: validatePassword(password),
        confirm_password: validateConfirmPassword(password, confirmPass),
      };

      let hasErrors = false;
      for (const [field, msg] of Object.entries(errors)) {
        if (msg) {
          showError(errorSpans, field, msg);
          hasErrors = true;
        }
      }
      if (hasErrors) return;

      const btn = document.getElementById("forgotBtn");
      btn.disabled = true;
      btn.textContent = "Resetting...";

      fetch("api/auth/reset.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email, code, password }),
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            successMessage.textContent = data.message;
            setTimeout(() => {
              window.location.href = "login.php?reset=success";
            }, 2000);
          } else {
            showError(errorSpans, data.field || "email", data.message);
            btn.disabled = false;
            btn.textContent = "Reset Password";
          }
        })
        .catch(() => {
          showError(
            errorSpans,
            "email",
            "An error occurred. Please try again.",
          );
          btn.disabled = false;
          btn.textContent = "Reset Password";
        });
    }); // end forgotForm submit
  } // end if forgotForm
}); // end DOMContentLoaded
