/**
 * BookSwap - Главный JavaScript файл
 */

// Глобальные переменные
const API_BASE = "/api";
let currentUser = null;

// Инициализация при загрузке страницы
document.addEventListener("DOMContentLoaded", () => {
  initModals();
  initNotifications();
  checkAuth();
});

/**
 * Модальные окна
 */
function initModals() {
  document.querySelectorAll(".modal-close, .modal-cancel").forEach((btn) => {
    btn.addEventListener("click", (e) => {
      const modal = e.target.closest(".modal");
      if (modal) closeModal(modal);
    });
  });

  document.querySelectorAll(".modal").forEach((modal) => {
    modal.addEventListener("click", (e) => {
      if (e.target === modal) {
        closeModal(modal);
      }
    });
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      document.querySelectorAll(".modal.active").forEach(closeModal);
    }
  });
}

function openModal(modal) {
  if (typeof modal === "string") {
    modal = document.getElementById(modal);
  }
  if (!modal) return;

  modal.classList.add("active");
  document.body.style.overflow = "hidden";
}

function closeModal(modal) {
  if (typeof modal === "string") {
    modal = document.getElementById(modal);
  }
  if (!modal) return;

  modal.classList.remove("active");
  document.body.style.overflow = "";
}

window.openModal = openModal;
window.closeModal = closeModal;

/**
 * Система уведомлений
 */
function initNotifications() {
  if (!document.getElementById("notification-container")) {
    const container = document.createElement("div");
    container.id = "notification-container";
    container.className = "notification-container";
    document.body.appendChild(container);
  }

  window.notifications = {
    container: document.getElementById("notification-container"),

    show(message, type = "info", duration = 5000) {
      const notification = document.createElement("div");
      notification.className = `notification notification-${type}`;
      notification.innerHTML = `
                <div class="notification-content">
                    <span class="notification-message">${message}</span>
                    <button class="notification-close">&times;</button>
                </div>
            `;

      this.container.appendChild(notification);

      setTimeout(() => {
        notification.classList.add("show");
      }, 10);

      const closeBtn = notification.querySelector(".notification-close");
      closeBtn.addEventListener("click", () => {
        notification.classList.remove("show");
        setTimeout(() => notification.remove(), 300);
      });

      if (duration > 0) {
        setTimeout(() => {
          if (notification.parentNode) {
            notification.classList.remove("show");
            setTimeout(() => notification.remove(), 300);
          }
        }, duration);
      }

      return notification;
    },

    success(message, duration) {
      return this.show(message, "success", duration);
    },

    error(message, duration) {
      return this.show(message, "error", duration);
    },

    warning(message, duration) {
      return this.show(message, "warning", duration);
    },
  };
}

/**
 * Проверка авторизации
 */
async function checkAuth() {
  try {
    const response = await fetch(`${API_BASE}/auth/me`);

    const contentType = response.headers.get("content-type");
    if (!contentType || !contentType.includes("application/json")) {
      return;
    }

    const data = await response.json();

    if (data.success) {
      currentUser = data.data.user;
      updateUIForAuth();
    }
  } catch (error) {
    console.log("Not authenticated");
  }
}

function updateUIForAuth() {
  document
    .querySelectorAll(".auth-only")
    .forEach((el) => (el.style.display = "block"));
  document
    .querySelectorAll(".guest-only")
    .forEach((el) => (el.style.display = "none"));

  const userNameEl = document.getElementById("user-name");
  if (userNameEl && currentUser) {
    userNameEl.textContent = currentUser.full_name;
  }
}

// Вспомогательные функции
function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

function formatDate(dateString) {
  const date = new Date(dateString);
  const day = date.getDate().toString().padStart(2, "0");
  const month = (date.getMonth() + 1).toString().padStart(2, "0");
  const year = date.getFullYear();
  return `${day}.${month}.${year}`;
}

function escapeHtml(text) {
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

window.debounce = debounce;
window.formatDate = formatDate;
window.escapeHtml = escapeHtml;
