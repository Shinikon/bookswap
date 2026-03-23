/**
 * Детальная страница книги
 */

document.addEventListener("DOMContentLoaded", () => {
  const rentBtn = document.getElementById("btn-rent");
  const swapBtn = document.getElementById("btn-swap");
  const favoriteBtn = document.querySelector(".btn-favorite");

  if (rentBtn) {
    rentBtn.addEventListener("click", () => {
      const bookId = rentBtn.dataset.bookId;
      document.getElementById("rent-book-id").value = bookId;
      openModal("modal-rent");
    });
  }

  if (swapBtn) {
    swapBtn.addEventListener("click", async () => {
      const bookId = swapBtn.dataset.bookId;
      document.getElementById("swap-book-id").value = bookId;

      const select = document.getElementById("swap-book-select");
      select.innerHTML = '<option value="">Загрузка ваших книг...</option>';

      openModal("modal-swap");

      try {
        const response = await fetch(
          `/api/exchanges/user-books?book_id=${bookId}`,
        );
        const data = await response.json();

        if (data.success && data.data.books.length > 0) {
          select.innerHTML =
            '<option value="">Выберите книгу...</option>' +
            data.data.books
              .map(
                (book) =>
                  `<option value="${book.user_book_id}">${escapeHtml(book.title)} — ${escapeHtml(book.author)}</option>`,
              )
              .join("");
        } else {
          select.innerHTML =
            '<option value="">У вас нет книг для обмена</option>';
        }
      } catch (error) {
        console.error("Failed to load swap books:", error);
        select.innerHTML = '<option value="">Ошибка загрузки</option>';
      }
    });
  }

  if (favoriteBtn) {
    favoriteBtn.addEventListener("click", toggleFavorite);
  }

  document
    .getElementById("btn-send-rent")
    ?.addEventListener("click", submitRentRequest);
  document
    .getElementById("btn-send-swap")
    ?.addEventListener("click", submitSwapRequest);
});

async function submitRentRequest() {
  const form = document.getElementById("rent-form");
  const formData = new FormData(form);

  const data = {
    book_id: formData.get("book_id"),
    rent_days: parseInt(formData.get("rent_days")),
    comment: formData.get("comment"),
  };

  const btn = document.getElementById("btn-send-rent");
  btn.disabled = true;
  btn.textContent = "Отправка...";

  try {
    const response = await fetch("/api/exchanges/rent", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(data),
    });

    const result = await response.json();

    if (result.success) {
      notifications.success("Запрос на аренду отправлен!");
      closeModal("modal-rent");
    } else {
      notifications.error(result.message || "Ошибка отправки запроса");
    }
  } catch (error) {
    notifications.error("Ошибка соединения с сервером");
  } finally {
    btn.disabled = false;
    btn.textContent = "Отправить запрос";
  }
}

async function submitSwapRequest() {
  const form = document.getElementById("swap-form");
  const formData = new FormData(form);

  const swapBookId = formData.get("swap_book_id");
  if (!swapBookId) {
    notifications.error("Выберите книгу для обмена");
    return;
  }

  const data = {
    book_id: formData.get("book_id"),
    swap_book_id: swapBookId,
    comment: formData.get("comment"),
  };

  const btn = document.getElementById("btn-send-swap");
  btn.disabled = true;
  btn.textContent = "Отправка...";

  try {
    const response = await fetch("/api/exchanges/swap", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(data),
    });

    const result = await response.json();

    if (result.success) {
      notifications.success("Предложение обмена отправлено!");
      closeModal("modal-swap");
    } else {
      notifications.error(result.message || "Ошибка отправки предложения");
    }
  } catch (error) {
    notifications.error("Ошибка соединения с сервером");
  } finally {
    btn.disabled = false;
    btn.textContent = "Отправить предложение";
  }
}

async function toggleFavorite() {
  const btn = document.querySelector(".btn-favorite");
  const bookId = btn.dataset.bookId;
  const isActive = btn.classList.contains("active");

  btn.disabled = true;

  try {
    if (isActive) {
      const response = await fetch(`/api/favorites/${bookId}`, {
        method: "DELETE",
      });

      if (response.ok) {
        btn.classList.remove("active");
        btn.querySelector("svg").setAttribute("fill", "none");
        notifications.success("Удалено из избранного");
      }
    } else {
      const response = await fetch("/api/favorites", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ book_id: bookId }),
      });

      const data = await response.json();

      if (data.success) {
        btn.classList.add("active");
        btn.querySelector("svg").setAttribute("fill", "currentColor");
        notifications.success("Добавлено в избранное");
      }
    }
  } catch (error) {
    notifications.error("Ошибка");
  } finally {
    btn.disabled = false;
  }
}
