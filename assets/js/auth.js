/**
 * Авторизация
 */

document.addEventListener("DOMContentLoaded", () => {
  const loginForm = document.getElementById("login-form");
  if (!loginForm) return;

  loginForm.addEventListener("submit", async (e) => {
    e.preventDefault();

    const form = e.target;
    const formData = new FormData(form);

    const email = formData.get("email");
    const password = formData.get("password");

    if (!email || !password) {
      alert("Заполните все поля");
      return;
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = "Вход...";

    try {
      console.log("Sending login request for:", email);

      const response = await fetch("/api/auth/login", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({ email, password }),
      });

      console.log("Response status:", response.status);

      // Проверяем Content-Type ответа
      const contentType = response.headers.get("content-type");
      if (!contentType || !contentType.includes("application/json")) {
        const text = await response.text();
        console.error("Non-JSON response:", text);
        throw new Error("Сервер вернул некорректный ответ");
      }

      const result = await response.json();
      console.log("Login response:", result);

      if (result.success) {
        alert("Вход выполнен успешно!");
        window.location.href = result.data.redirect || "/profile";
      } else {
        alert(result.message || "Неверный email или пароль");
      }
    } catch (error) {
      console.error("Login error:", error);
      alert("Ошибка соединения с сервером: " + error.message);
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = originalText;
    }
  });
});
