/*
 * Visualizador de fichário: capa colorida, páginas 3×3 e animação de virar página.
 * Lê os dados do <script type="application/json" class="dex-binder__data">
 * gerado por renderViewerFichario() (includes/ficharios.php).
 */
(() => {
  "use strict";

  const SLOTS_PER_PAGE = 9;
  const TURN_DURATION = 760;
  const VIEW_KEY = "dexfolio-binder-view-v1";
  const narrowQuery = window.matchMedia("(max-width: 760px)");

  function escapeHtml(value) {
    return String(value ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  function safeImageUrl(url) {
    if (!url) return "";
    try {
      const parsed = new URL(url, window.location.href);
      return parsed.protocol === "https:" || parsed.protocol === "http:" ? parsed.href : "";
    } catch {
      return "";
    }
  }

  function loadView() {
    try {
      const stored = window.localStorage.getItem(VIEW_KEY);
      if (stored === "book" || stored === "page") return stored;
    } catch {
      /* localStorage indisponível */
    }
    return narrowQuery.matches ? "page" : "book";
  }

  function saveView(view) {
    try {
      window.localStorage.setItem(VIEW_KEY, view);
    } catch {
      /* localStorage indisponível */
    }
  }

  class BinderViewer {
    constructor(root) {
      this.root = root;
      this.data = JSON.parse(root.querySelector(".dex-binder__data").textContent);
      this.capacity = Math.max(1, Number(this.data.espacos) || SLOTS_PER_PAGE);
      this.totalPages = Math.ceil(this.capacity / SLOTS_PER_PAGE);
      this.cards = new Map((this.data.cartas || []).map((card) => [Number(card.slot), card]));
      this.editable = Boolean(this.data.editavel);
      this.view = narrowQuery.matches ? "page" : loadView();
      // Livro: índice do par de páginas (0 = capa fechada). Página: número da página (0 = capa).
      this.position = 0;
      this.isTurning = false;

      this.stage = root.querySelector("[data-binder-stage]");
      this.pagesEl = root.querySelector("[data-binder-pages]");
      this.turnLayer = root.querySelector("[data-binder-turn]");
      this.statusEl = root.querySelector("[data-binder-status]");
      this.pageLabelEl = root.querySelector("[data-binder-page-label]");
      this.prevButtons = Array.from(root.querySelectorAll("[data-binder-prev]"));
      this.nextButtons = Array.from(root.querySelectorAll("[data-binder-next]"));
      this.viewButtons = Array.from(root.querySelectorAll("[data-binder-view]"));

      if (!this.editable) this.createDetailsDialog();
      this.bindEvents();

      const highlightSlot = this.slotFromHash();
      if (highlightSlot !== null) {
        this.position = this.positionForSlot(highlightSlot);
        this.render();
        this.highlight(highlightSlot);
      } else {
        this.render();
        // Efeito de abertura: a capa vira sozinha logo depois de carregar.
        // A virada de página é o recurso principal do fichário, por isso ela é
        // animada mesmo quando o sistema pede menos animações (é curta e só
        // acontece por ação do usuário ou na abertura).
        window.setTimeout(() => {
          if (this.position === 0 && !this.isTurning) this.turn(1);
        }, 650);
      }
    }

    /* ---------- posições ---------- */

    maxPosition() {
      return this.view === "book" ? Math.ceil(this.totalPages / 2) : this.totalPages;
    }

    pagesAt(position) {
      if (this.view === "page") return [position];
      if (position === 0) return [null, 0];
      return [position * 2 - 1, position * 2];
    }

    pageForSlot(slot) {
      return Math.floor(slot / SLOTS_PER_PAGE) + 1;
    }

    positionForSlot(slot) {
      const page = this.pageForSlot(slot);
      return this.view === "book" ? Math.ceil(page / 2) : page;
    }

    slotFromHash() {
      const match = /^#slot-(\d+)$/.exec(window.location.hash);
      if (!match) return null;
      const slot = Number(match[1]);
      return slot >= 0 && slot < this.capacity ? slot : null;
    }

    /* ---------- renderização ---------- */

    renderCover(side) {
      const total = this.cards.size;
      return `
        <section class="binder-page binder-page--${side} binder-cover" data-rendered-page="0" role="button" tabindex="0" aria-label="Abrir o fichário ${escapeHtml(this.data.nome)}">
          <span class="binder-cover__rings" aria-hidden="true"><i></i><i></i><i></i></span>
          <span class="binder-cover__content">
            <span class="binder-cover__emblem" aria-hidden="true"></span>
            <strong class="binder-cover__title">${escapeHtml(this.data.nome)}</strong>
            <span class="binder-cover__owner">@${escapeHtml(this.data.dono)}</span>
            <span class="binder-cover__count">${total} / ${this.capacity} cartas</span>
          </span>
          <span class="binder-cover__hint">Clique para abrir</span>
        </section>
      `;
    }

    renderBackInside(side) {
      return `
        <section class="binder-page binder-page--${side} binder-page--back" data-rendered-page="end">
          <span class="binder-page--back__label">Fim do fichário</span>
        </section>
      `;
    }

    renderPocket(slot) {
      if (slot >= this.capacity) {
        return '<div class="pocket pocket--void" aria-hidden="true"></div>';
      }

      const number = slot + 1;
      const card = this.cards.get(slot);

      if (!card) {
        if (this.editable) {
          return `
            <button class="pocket pocket--empty pocket--add" type="button" data-binder-slot="${slot}" aria-label="Adicionar carta no espaço ${number}">
              <span class="pocket__plus" aria-hidden="true">+</span>
              <span class="pocket__empty"><small>Espaço</small><strong>#${number}</strong></span>
            </button>
          `;
        }
        return `
          <div class="pocket pocket--empty" data-slot-number="${slot}">
            <span class="pocket__empty"><small>Espaço</small><strong>#${number}</strong></span>
          </div>
        `;
      }

      const image = safeImageUrl(card.imagem);
      const title = escapeHtml(card.titulo);
      const media = image
        ? `<img class="pocket__image" src="${escapeHtml(image)}" alt="${title}" loading="lazy" decoding="async" draggable="false" />`
        : `<span class="pocket__noimage">${title}</span>`;
      const attributes = this.editable
        ? `data-binder-slot="${slot}" data-card="true" data-title="${title}" data-api-id="${escapeHtml(card.apiId)}" data-set="${escapeHtml(card.colecao)}" aria-label="Editar ${title} no espaço ${number}"`
        : `data-binder-card="${slot}" aria-label="Ver detalhes de ${title}"`;

      return `
        <button class="pocket pocket--filled" type="button" ${attributes}>
          ${media}
          <span class="pocket__slot-number" aria-hidden="true">#${number}</span>
        </button>
      `;
    }

    renderPage(page, side) {
      if (page === null) {
        return `<section class="binder-page binder-page--${side} binder-page--blank" aria-hidden="true"></section>`;
      }
      if (page === 0) return this.renderCover(side);
      if (page > this.totalPages) return this.renderBackInside(side);

      const first = (page - 1) * SLOTS_PER_PAGE;
      const pockets = [];
      for (let index = 0; index < SLOTS_PER_PAGE; index += 1) {
        pockets.push(this.renderPocket(first + index));
      }

      return `
        <section class="binder-page binder-page--${side}" data-rendered-page="${page}">
          <div class="binder-page__header">
            <span class="binder-page__number">Página ${page}</span>
            <span class="binder-page__brand">${escapeHtml(this.data.nome)}</span>
          </div>
          <div class="pocket-grid">${pockets.join("")}</div>
        </section>
      `;
    }

    renderPages() {
      if (this.view === "book") {
        const [left, right] = this.pagesAt(this.position);
        const closed = this.position === 0 ? " is-closed" : "";
        this.pagesEl.innerHTML = `<div class="book-spread${closed}">${this.renderPage(left, "left")}${this.renderPage(right, "right")}</div>`;
      } else {
        this.pagesEl.innerHTML = `<div class="single-page-wrap">${this.renderPage(this.position, "right")}</div>`;
      }
    }

    render() {
      this.renderPages();
      this.updateNavigation();
    }

    statusLabel() {
      if (this.position === 0) return "Capa";
      if (this.view === "page") return `Página ${this.position} de ${this.totalPages}`;
      const [left, right] = this.pagesAt(this.position);
      return right > this.totalPages
        ? `Página ${left} de ${this.totalPages}`
        : `Páginas ${left}–${right} de ${this.totalPages}`;
    }

    updateNavigation() {
      const label = this.statusLabel();
      if (this.statusEl) this.statusEl.textContent = label;
      if (this.pageLabelEl) this.pageLabelEl.textContent = label.replace(/ de \d+$/, "");

      const atStart = this.position === 0;
      const atEnd = this.position >= this.maxPosition();
      this.prevButtons.forEach((button) => {
        button.disabled = atStart || this.isTurning;
      });
      this.nextButtons.forEach((button) => {
        button.disabled = atEnd || this.isTurning;
      });
      this.viewButtons.forEach((button) => {
        const active = button.dataset.binderView === this.view;
        button.classList.toggle("is-active", active);
        button.setAttribute("aria-pressed", String(active));
      });
    }

    /* ---------- navegação ---------- */

    setView(view) {
      if (this.isTurning || (view !== "book" && view !== "page") || view === this.view) return;

      if (view === "page") {
        this.position = this.position === 0 ? 0 : Math.min(this.totalPages, this.position * 2 - 1);
      } else {
        this.position = this.position === 0 ? 0 : Math.ceil(this.position / 2);
      }

      this.view = view;
      saveView(view);
      this.render();
    }

    turn(direction) {
      if (this.isTurning) return;

      const step = direction < 0 ? -1 : 1;
      const target = Math.max(0, Math.min(this.maxPosition(), this.position + step));
      if (target === this.position) return;

      const reverse = target < this.position;
      const rendered = this.pagesEl.querySelectorAll(".binder-page");
      const front = this.view === "book" ? (reverse ? rendered[0] : rendered[1]) : rendered[0];

      if (!front || front.classList.contains("binder-page--blank")) {
        this.position = target;
        this.render();
        return;
      }

      let backPage;
      let backSide;
      if (this.view === "book") {
        const [targetLeft, targetRight] = this.pagesAt(target);
        backPage = reverse ? targetRight : targetLeft;
        backSide = reverse ? "right" : "left";
      } else {
        backPage = target;
        backSide = "right";
      }

      const layerRect = this.turnLayer.getBoundingClientRect();
      const pageRect = front.getBoundingClientRect();
      const leaf = document.createElement("div");
      leaf.className = `page-turn${reverse ? " page-turn--reverse" : ""}`;
      leaf.style.left = `${pageRect.left - layerRect.left}px`;
      leaf.style.top = `${pageRect.top - layerRect.top}px`;
      leaf.style.width = `${pageRect.width}px`;
      leaf.style.height = `${pageRect.height}px`;
      leaf.innerHTML = `
        <div class="page-turn__face page-turn__face--front">${front.outerHTML}</div>
        <div class="page-turn__face page-turn__face--back">${this.renderPage(backPage, backSide)}</div>
        <div class="page-turn__shade"></div>
      `;

      this.turnLayer.replaceChildren(leaf);
      this.isTurning = true;
      this.root.classList.add("is-page-turning");
      this.updateNavigation();

      let committed = false;
      let finished = false;

      const commit = () => {
        if (committed) return;
        committed = true;
        this.position = target;
        this.renderPages();
      };

      const finish = () => {
        if (finished) return;
        finished = true;
        window.clearTimeout(commitTimer);
        window.clearTimeout(fallbackTimer);
        commit();
        leaf.remove();
        this.isTurning = false;
        this.root.classList.remove("is-page-turning");
        this.updateNavigation();
      };

      // Troca as páginas de baixo quando a folha passa do meio do giro.
      const commitTimer = window.setTimeout(commit, TURN_DURATION * 0.46);
      const fallbackTimer = window.setTimeout(finish, TURN_DURATION + 140);

      leaf.addEventListener("animationend", (event) => {
        if (event.animationName === "page-turn-forward" || event.animationName === "page-turn-backward") {
          finish();
        }
      });
    }

    highlight(slot) {
      const pocket = this.pagesEl.querySelector(`[data-binder-slot="${slot}"], [data-binder-card="${slot}"], [data-slot-number="${slot}"]`);
      if (!pocket) return;
      pocket.classList.add("is-highlight");
      window.setTimeout(() => pocket.classList.remove("is-highlight"), 1800);
    }

    /* ---------- detalhes da carta (modo visitante) ---------- */

    createDetailsDialog() {
      const dialog = document.createElement("dialog");
      dialog.className = "card-dialog card-details";
      dialog.setAttribute("aria-labelledby", "cardDetailsTitle");
      dialog.innerHTML = `
        <div class="card-dialog__header">
          <div>
            <span data-details-slot>Espaço</span>
            <h2 id="cardDetailsTitle" data-details-title>Carta</h2>
          </div>
          <button class="dialog-close" type="button" data-details-close aria-label="Fechar">×</button>
        </div>
        <div class="card-details__body">
          <div class="card-details__image" data-details-image></div>
          <dl class="card-details__list" data-details-list></dl>
        </div>
      `;
      document.body.append(dialog);
      dialog.querySelector("[data-details-close]").addEventListener("click", () => dialog.close());
      dialog.addEventListener("click", (event) => {
        if (event.target === dialog) dialog.close();
      });
      this.detailsDialog = dialog;
    }

    openDetails(slot) {
      const card = this.cards.get(slot);
      if (!card || !this.detailsDialog) return;

      const dialog = this.detailsDialog;
      dialog.querySelector("[data-details-slot]").textContent = `Espaço ${slot + 1}`;
      dialog.querySelector("[data-details-title]").textContent = card.titulo;

      const imageBox = dialog.querySelector("[data-details-image]");
      const image = safeImageUrl(card.imagem);
      imageBox.innerHTML = image
        ? `<img src="${escapeHtml(image)}" alt="${escapeHtml(card.titulo)}" />`
        : '<span class="card-result__placeholder">Sem imagem</span>';

      const rows = [
        ["Coleção", card.colecao],
        ["Número", card.numero],
        ["Raridade", card.raridade],
        ["ID TCGdex", card.apiId],
      ].filter(([, value]) => value);
      dialog.querySelector("[data-details-list]").innerHTML = rows
        .map(([label, value]) => `<div><dt>${label}</dt><dd>${escapeHtml(value)}</dd></div>`)
        .join("");

      if (typeof dialog.showModal === "function") dialog.showModal();
      else dialog.setAttribute("open", "");
    }

    /* ---------- eventos ---------- */

    bindEvents() {
      this.prevButtons.forEach((button) => button.addEventListener("click", () => this.turn(-1)));
      this.nextButtons.forEach((button) => button.addEventListener("click", () => this.turn(1)));
      this.viewButtons.forEach((button) => {
        button.addEventListener("click", () => this.setView(button.dataset.binderView));
      });

      this.pagesEl.addEventListener("click", (event) => {
        if (this.isTurning) return;
        if (event.target.closest(".binder-cover")) {
          this.turn(1);
          return;
        }
        const cardButton = event.target.closest("[data-binder-card]");
        if (cardButton) this.openDetails(Number(cardButton.dataset.binderCard));
      });

      this.pagesEl.addEventListener("keydown", (event) => {
        if ((event.key === "Enter" || event.key === " ") && event.target.closest(".binder-cover")) {
          event.preventDefault();
          this.turn(1);
        }
      });

      document.addEventListener("keydown", (event) => {
        if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey) return;
        if (document.querySelector("dialog[open]")) return;
        if (event.target.closest("input, textarea, select, [contenteditable='true']")) return;
        if (event.key === "ArrowRight") this.turn(1);
        if (event.key === "ArrowLeft") this.turn(-1);
      });

      // Deslizar o dedo no celular também vira a página.
      let touchStart = null;
      this.stage.addEventListener(
        "touchstart",
        (event) => {
          const touch = event.changedTouches[0];
          touchStart = { x: touch.clientX, y: touch.clientY };
        },
        { passive: true },
      );
      this.stage.addEventListener(
        "touchend",
        (event) => {
          if (!touchStart) return;
          const touch = event.changedTouches[0];
          const dx = touch.clientX - touchStart.x;
          const dy = touch.clientY - touchStart.y;
          touchStart = null;
          if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.4) this.turn(dx < 0 ? 1 : -1);
        },
        { passive: true },
      );

      narrowQuery.addEventListener("change", (event) => {
        if (event.matches) this.setView("page");
      });
    }
  }

  document.querySelectorAll("[data-binder-viewer]").forEach((root) => {
    try {
      root.binderViewer = new BinderViewer(root);
    } catch (error) {
      console.error("Não foi possível montar o fichário.", error);
    }
  });
})();
