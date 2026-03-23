/**
 * Регистрация
 */

document
  .getElementById("register-form")
  ?.addEventListener("submit", async (e) => {
    e.preventDefault();

    const form = e.target;
    const formData = new FormData(form);

    const password = formData.get("password");
    const confirm = formData.get("confirm_password");

    if (password !== confirm) {
      notifications.error("Пароли не совпадают");
      return;
    }

    if (password.length < 8) {
      notifications.error("Пароль должен быть не менее 8 символов");
      return;
    }

    const data = {
      full_name: formData.get("full_name"),
      email: formData.get("email"),
      phone: formData.get("phone") || null,
      password: password,
    };

    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = "Регистрация...";

    try {
      const response = await fetch("/api/auth/register", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(data),
      });

      const result = await response.json();

      if (result.success) {
        notifications.success("Регистрация успешна!");
        window.location.href = "/auth";
      } else {
        notifications.error(result.message || "Ошибка регистрации");
      }
    } catch (error) {
      notifications.error("Ошибка соединения с сервером");
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = originalText;
    }
  });

// Форматирование телефона
document.getElementById("phone")?.addEventListener("input", (e) => {
  let value = e.target.value.replace(/\D/g, "");
  if (value.length > 0) {
    if (value.length <= 11) {
      if (value[0] === "7" || value[0] === "8") {
        value = value.substring(1);
      }
      const match = value.match(/^(\d{0,3})(\d{0,3})(\d{0,2})(\d{0,2})$/);
      if (match) {
        e.target.value =
          "+7 " +
          (match[1] ? "(" + match[1] : "") +
          (match[2] ? ") " + match[2] : "") +
          (match[3] ? "-" + match[3] : "") +
          (match[4] ? "-" + match[4] : "");
      }
    }
  }
});
