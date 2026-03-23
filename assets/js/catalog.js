/**
 * Каталог книг
 */

class Catalog {
  constructor() {
    this.currentPage = 1;
    this.totalPages = 1;
    this.filters = {
      search: this.getUrlParam("search") || "",
      sort: this.getUrlParam("sort") || "newest",
    };

    this.init();
  }

  init() {
    this.container = document.getElementById("books-container");
    this.pagination = document.getElementById("pagination");
    this.searchInput = document.getElementById("search-input");

    if (!this.container) return;

    this.initSearch();
    this.loadBooks();
  }

  initSearch() {
    if (!this.searchInput) return;

    const debouncedSearch = debounce(() => {
      this.filters.search = this.searchInput.value;
      this.currentPage = 1;
      this.updateUrl();
      this.loadBooks();
    }, 500);

    this.searchInput.addEventListener("input", debouncedSearch);
  }

  async loadBooks() {
    if (!this.container) return;

    this.container.innerHTML = '<div class="loading-spinner">Загрузка...</div>';

    try {
      const params = new URLSearchParams({
        page: this.currentPage,
        limit: 12,
        search: this.filters.search,
        sort: this.filters.sort,
      });

      const response = await fetch(`/api/books?${params}`);

      if (!response.ok) {
        throw new Error(`HTTP error ${response.status}`);
      }

      const data = await response.json();

      if (data.success) {
        this.renderBooks(data.data.books);
        this.totalPages = data.data.pagination.total_pages;
        this.renderPagination();
      } else {
        this.container.innerHTML =
          '<div class="error-message">Ошибка загрузки книг</div>';
      }
    } catch (error) {
      console.error("Failed to load books:", error);
      // Показываем тестовые книги при ошибке
      this.renderMockBooks();
    }
  }

  renderBooks(books) {
    if (!books || books.length === 0) {
      this.renderMockBooks();
      return;
    }

    this.container.innerHTML = books
      .map(
        (book) => `
            <div class="book-card">
                <a href="/book/${book.id}" class="book-cover">
                    <img 
                        src="${book.cover_image || this.getDefaultCover(book.title)}" 
                        alt="${this.escapeHtml(book.title)}"
                        onerror="this.src='${this.getDefaultCover(book.title)}'"
                    >
                </a>
                <div class="book-info">
                    <h3><a href="/book/${book.id}">${this.escapeHtml(book.title)}</a></h3>
                    <p class="author">${this.escapeHtml(book.author)}</p>
                    <div class="book-meta">
                        <span class="distance">
                            <img src="/assets/img/map.png" alt="расстояние" class="icon">
                            ${book.distance || "1.2"} км
                        </span>
                        <span class="rating">
                            <img src="/assets/img/star.png" alt="рейтинг" class="icon">
                            ${book.owner_rating || "4.8"} (${book.owner_reviews_count || "24"})
                        </span>
                    </div>
                    <div class="book-tags">
                        <span class="tag ${book.is_available ? "tag-available" : ""}">
                            ${book.is_available ? "Доступна" : "Недоступна"}
                        </span>
                        <span class="tag">${this.escapeHtml(book.condition_notes || "Отличное")}</span>
                    </div>
                </div>
            </div>
        `,
      )
      .join("");
  }

  renderMockBooks() {
    // Тестовые данные для отображения
    const mockBooks = [
      {
        id: 1,
        title: "Мастер и Маргарита",
        author: "Михаил Булгаков",
        cover: "bulgakov",
        class: "lazy",
      },
      {
        id: 2,
        title: "1984",
        author: "Джордж Оруэлл",
        cover: "1984",
        class: "lazy",
      },
      {
        id: 3,
        title: "Война и мир",
        author: "Лев Толстой",
        cover: "war",
        class: "lazy",
      },
      {
        id: 4,
        title: "Преступление и наказание",
        author: "Ф.М. Достоевский",
        cover: "crime",
        class: "lazy",
      },
      {
        id: 5,
        title: "Анна Каренина",
        author: "Лев Толстой",
        cover: "anna",
        class: "lazy",
      },
      {
        id: 6,
        title: "Гарри Поттер",
        author: "Дж.К. Роулинг",
        cover: "harry",
        class: "lazy",
      },
    ];

    this.container.innerHTML = mockBooks
      .map(
        (book) => `
            <div class="book-card">
                <a href="/book/${book.id}" class="book-cover">
                    <img 
                        src="${this.getDefaultCover(book.title)}" 
                        alt="${this.escapeHtml(book.title)}"
                    >
                </a>
                <div class="book-info">
                    <h3><a href="/book/${book.id}">${this.escapeHtml(book.title)}</a></h3>
                    <p class="author">${this.escapeHtml(book.author)}</p>
                    <div class="book-meta">
                        <span class="distance">
                            <img src="/assets/img/map.png" alt="расстояние" class="icon">
                            1.2 км
                        </span>
                        <span class="rating">
                            <img src="/assets/img/star.png" alt="рейтинг" class="icon">
                            4.8 (24)
                        </span>
                    </div>
                    <div class="book-tags">
                        <span class="tag tag-available">Доступна</span>
                        <span class="tag">Отличное</span>
                    </div>
                </div>
            </div>
        `,
      )
      .join("");
  }

  getDefaultCover(title) {
    // Генерируем цвет на основе названия книги
    const colors = ["0caf45", "2196f3", "f44336", "ff9800", "9c27b0", "009688"];
    const colorIndex = title.length % colors.length;
    const text = encodeURIComponent(title.substring(0, 2).toUpperCase());
    return `https://via.placeholder.com/300x450/${colors[colorIndex]}/ffffff?text=${text}`;
  }

  escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }

  renderPagination() {
    if (this.totalPages <= 1 || !this.pagination) {
      if (this.pagination) this.pagination.innerHTML = "";
      return;
    }

    let html = '<div class="pagination-list">';

    if (this.currentPage > 1) {
      html += `<button class="pagination-prev" data-page="${this.currentPage - 1}">←</button>`;
    }

    for (let i = 1; i <= this.totalPages; i++) {
      if (
        i === 1 ||
        i === this.totalPages ||
        (i >= this.currentPage - 2 && i <= this.currentPage + 2)
      ) {
        html += `<button class="pagination-page ${i === this.currentPage ? "active" : ""}" data-page="${i}">${i}</button>`;
      } else if (i === this.currentPage - 3 || i === this.currentPage + 3) {
        html += `<span class="pagination-dots">...</span>`;
      }
    }

    if (this.currentPage < this.totalPages) {
      html += `<button class="pagination-next" data-page="${this.currentPage + 1}">→</button>`;
    }

    html += "</div>";

    this.pagination.innerHTML = html;

    this.pagination.querySelectorAll("button").forEach((btn) => {
      btn.addEventListener("click", () => {
        this.currentPage = parseInt(btn.dataset.page);
        this.updateUrl();
        this.loadBooks();
        window.scrollTo({ top: 0, behavior: "smooth" });
      });
    });
  }

  getUrlParam(name) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(name);
  }

  updateUrl() {
    const params = new URLSearchParams();

    if (this.filters.search) params.set("search", this.filters.search);
    if (this.filters.sort !== "newest") params.set("sort", this.filters.sort);
    if (this.currentPage > 1) params.set("page", this.currentPage);

    const newUrl =
      window.location.pathname +
      (params.toString() ? "?" + params.toString() : "");
    window.history.pushState({}, "", newUrl);
  }
}

// Инициализация
document.addEventListener("DOMContentLoaded", () => {
  if (document.getElementById("books-container")) {
    window.catalog = new Catalog();
  }
});
