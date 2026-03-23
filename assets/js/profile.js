/**
 * Профиль пользователя
 */

document.addEventListener("DOMContentLoaded", () => {
  loadProfileStats();
  loadUserBooks();
  loadUserRents();
  loadUserRequests();

  document.querySelectorAll(".tab-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      document
        .querySelectorAll(".tab-btn")
        .forEach((b) => b.classList.remove("active"));
      document
        .querySelectorAll(".tab-content")
        .forEach((c) => c.classList.remove("active"));

      btn.classList.add("active");
      const tabId = btn.dataset.tab;
      document.getElementById(`tab-${tabId}`).classList.add("active");

      const url = new URL(window.location);
      url.searchParams.set("tab", tabId);
      window.history.pushState({}, "", url);
    });
  });
});

async function loadProfileStats() {
  try {
    const response = await fetch("/api/auth/me");
    const data = await response.json();

    if (data.success && data.data.user) {
      const user = data.data.user;
      document.getElementById("books-count").textContent =
        user.books_count || 0;
      document.getElementById("active-rents").textContent =
        user.active_rents_count || 0;
      document.getElementById("rating").textContent = (
        user.rating || 0
      ).toFixed(1);
    }
  } catch (error) {
    console.error("Failed to load stats:", error);
  }
}

async function loadUserBooks() {
  const container = document.getElementById("user-books");
  if (!container) return;

  try {
    const response = await fetch("/api/books/my");
    const data = await response.json();

    if (data.success && data.data.books) {
      if (data.data.books.length === 0) {
        container.innerHTML = `
                    <div class="empty-state">
                        <p>У вас пока нет книг</p>
                        <a href="/add-book" class="btn-primary">Добавить первую книгу</a>
                    </div>
                `;
        return;
      }

      container.innerHTML = data.data.books
        .map(
          (book) => `
                <div class="book-card">
                    <a href="/book/${book.id}" class="book-cover">
                        <img src="${book.cover_image || "https://via.placeholder.com/300x450"}" alt="${escapeHtml(book.title)}">
                    </a>
                    <div class="book-info">
                        <h3><a href="/book/${book.id}">${escapeHtml(book.title)}</a></h3>
                        <p class="author">${escapeHtml(book.author)}</p>
                        <div class="book-tags">
                            <span class="tag ${book.is_available ? "tag-available" : "tag-unavailable"}">
                                ${book.is_available ? "Доступна" : "В аренде"}
                            </span>
                            <span class="tag">${escapeHtml(book.condition_notes || "Отличное")}</span>
                        </div>
                        <div class="book-actions">
                            <button class="btn-outline delete-book" data-id="${book.user_book_id}">Удалить</button>
                        </div>
                    </div>
                </div>
            `,
        )
        .join("");

      document.querySelectorAll(".delete-book").forEach((btn) => {
        btn.addEventListener("click", deleteBook);
      });
    }
  } catch (error) {
    console.error("Failed to load books:", error);
    container.innerHTML =
      '<div class="error-message">Ошибка загрузки книг</div>';
  }
}

async function loadUserRents() {
  const container = document.getElementById("user-rents");
  if (!container) return;

  try {
    const response = await fetch("/api/exchanges/my-rents");
    const data = await response.json();

    if (data.success && data.data.rents) {
      if (data.data.rents.length === 0) {
        container.innerHTML =
          '<div class="empty-state">У вас нет активных аренд</div>';
        return;
      }

      container.innerHTML = data.data.rents
        .map((rent) => {
          const daysLeft = Math.max(0, rent.days_left);
          const total = rent.rent_days || 14;
          const progress = Math.min(
            100,
            Math.round(((total - daysLeft) / total) * 100),
          );

          return `
                    <div class="rent-card">
                        <div class="rent-header">
                            <h3><a href="/book/${rent.book_id}">${escapeHtml(rent.title)}</a></h3>
                            <span class="status-tag status-${daysLeft <= 0 ? "overdue" : "active"}">
                                ${daysLeft <= 0 ? "Просрочена" : "Активна"}
                            </span>
                        </div>
                        <p><strong>Владелец:</strong> ${escapeHtml(rent.owner_name)}</p>
                        <p><strong>Срок:</strong> ${formatDate(rent.start_date)} — ${formatDate(rent.end_date)}</p>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ${progress}%"></div>
                            <div class="progress-text">Осталось дней: <strong>${daysLeft}</strong></div>
                        </div>
                    </div>
                `;
        })
        .join("");
    }
  } catch (error) {
    console.error("Failed to load rents:", error);
    container.innerHTML =
      '<div class="error-message">Ошибка загрузки аренд</div>';
  }
}

async function loadUserRequests() {
  const incomingContainer = document.getElementById("incoming-requests");
  const outgoingContainer = document.getElementById("outgoing-requests");

  if (!incomingContainer && !outgoingContainer) return;

  try {
    const response = await fetch("/api/exchanges/my-requests");
    const data = await response.json();

    if (data.success) {
      renderRequests(incomingContainer, data.data.incoming, "incoming");
      renderRequests(outgoingContainer, data.data.outgoing, "outgoing");
    }
  } catch (error) {
    console.error("Failed to load requests:", error);
  }
}

function renderRequests(container, requests, type) {
  if (!container) return;

  if (!requests || requests.length === 0) {
    container.innerHTML = '<div class="empty-state">Нет запросов</div>';
    return;
  }

  container.innerHTML = requests
    .map((req) => {
      const isIncoming = type === "incoming";

      return `
            <div class="request-card">
                <div class="request-header">
                    <h3><a href="/book/${req.book_id}">${escapeHtml(req.book_title)}</a></h3>
                    <span class="status-tag">${req.status_name || "Ожидает"}</span>
                </div>
                <p><strong>${isIncoming ? "От" : "Кому"}:</strong> ${escapeHtml(isIncoming ? req.requester_name : req.owner_name)}</p>
                <p><strong>Тип:</strong> ${req.exchange_type === "swap" ? "Обмен" : "Аренда"}</p>
                ${req.rent_days ? `<p><strong>Срок:</strong> ${req.rent_days} дней</p>` : ""}
                ${
                  isIncoming
                    ? `
                    <div class="request-actions">
                        <button class="btn-primary accept-request" data-id="${req.id}">Принять</button>
                        <button class="btn-outline reject-request" data-id="${req.id}">Отклонить</button>
                    </div>
                `
                    : ""
                }
            </div>
        `;
    })
    .join("");

  if (type === "incoming") {
    container.querySelectorAll(".accept-request").forEach((btn) => {
      btn.addEventListener("click", () =>
        updateRequestStatus(btn.dataset.id, 2),
      );
    });

    container.querySelectorAll(".reject-request").forEach((btn) => {
      btn.addEventListener("click", () =>
        updateRequestStatus(btn.dataset.id, 5),
      );
    });
  }
}

async function updateRequestStatus(exchangeId, statusId) {
  try {
    const response = await fetch(`/api/exchanges/${exchangeId}/status`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ status_id: statusId }),
    });

    const data = await response.json();

    if (data.success) {
      notifications.success(
        statusId === 2 ? "Запрос принят" : "Запрос отклонен",
      );
      loadUserRequests();
      loadProfileStats();
    } else {
      notifications.error(data.message || "Ошибка");
    }
  } catch (error) {
    notifications.error("Ошибка соединения с сервером");
  }
}

async function deleteBook(e) {
  if (!confirm("Удалить книгу из библиотеки?")) return;

  const bookId = e.target.dataset.id;
  const card = e.target.closest(".book-card");

  try {
    const response = await fetch(`/api/books/${bookId}`, {
      method: "DELETE",
    });

    const data = await response.json();

    if (data.success) {
      card.remove();
      loadProfileStats();
      notifications.success("Книга удалена");
    } else {
      notifications.error(data.message || "Ошибка удаления");
    }
  } catch (error) {
    notifications.error("Ошибка соединения с сервером");
  }
}
