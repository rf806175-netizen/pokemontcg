/*
 * Formulário de anúncio: escolha da carta (busca na TCGdex ou cartas dos
 * fichários), título automático e contador da descrição.
 */
(() => {
  "use strict";

  const form = document.querySelector("[data-ad-form]");
  if (!form) return;

  const cardIdInput = form.querySelector("[data-ad-card-id]");
  const selected = form.querySelector("[data-ad-selected]");
  const selectedImage = form.querySelector("[data-ad-selected-image]");
  const selectedName = form.querySelector("[data-ad-selected-name]");
  const selectedMeta = form.querySelector("[data-ad-selected-meta]");
  const picker = form.querySelector("[data-ad-picker]");
  const searchInput = form.querySelector("[data-ad-search]");
  const searchButton = form.querySelector("[data-ad-search-button]");
  const status = form.querySelector("[data-ad-status]");
  const results = form.querySelector("[data-ad-results]");
  const titleInput = form.querySelector("[data-ad-title]");
  const description = form.querySelector("[data-ad-description]");
  const counter = form.querySelector("[data-ad-counter]");

  let searchController = null;
  let searchTimer = null;
  // O título só é preenchido automaticamente enquanto o usuário não o editar.
  let titleTouched = titleInput.value.trim() !== "";

  function setStatus(message, type = "") {
    status.textContent = message;
    status.className = "card-search__status";
    if (type) status.classList.add(`is-${type}`);
  }

  function selectCard(card) {
    cardIdInput.value = card.id;
    selectedImage.src = card.image || "";
    selectedImage.hidden = !card.image;
    selectedName.textContent = card.name;
    selectedMeta.textContent = card.meta || card.id;
    selected.hidden = false;
    picker.hidden = true;

    if (!titleTouched) titleInput.value = String(card.name).slice(0, 60);
    form.querySelector('[name="anuncio_valor"]')?.focus();
  }

  function createResult(card) {
    const button = document.createElement("button");
    button.className = "card-result";
    button.type = "button";

    if (card.image) {
      const image = document.createElement("img");
      image.src = card.image;
      image.alt = card.name;
      image.loading = "lazy";
      image.decoding = "async";
      button.append(image);
    } else {
      const placeholder = document.createElement("span");
      placeholder.className = "card-result__placeholder";
      placeholder.textContent = "Sem imagem";
      button.append(placeholder);
    }

    const body = document.createElement("span");
    body.className = "card-result__body";
    const name = document.createElement("strong");
    name.textContent = card.name;
    const id = document.createElement("small");
    id.textContent = `${card.id}${card.localId ? ` · #${card.localId}` : ""}`;
    body.append(name, id);
    button.append(body);

    button.addEventListener("click", () =>
      selectCard({ id: card.id, name: card.name, image: card.image, meta: card.localId ? `#${card.localId} · ${card.id}` : card.id }),
    );
    return button;
  }

  async function searchCards() {
    const query = searchInput.value.trim();
    if (query.length < 2) {
      setStatus("Digite pelo menos 2 caracteres.", "error");
      results.replaceChildren();
      return;
    }

    if (searchController) searchController.abort();
    searchController = new AbortController();
    results.replaceChildren();
    setStatus(`Buscando “${query}” na TCGdex...`, "loading");

    try {
      const response = await fetch(`api/cartas.php?q=${encodeURIComponent(query)}`, {
        signal: searchController.signal,
        headers: { Accept: "application/json" },
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || "Não foi possível consultar a TCGdex.");

      const cards = Array.isArray(data.cards) ? data.cards : [];
      results.replaceChildren(...cards.map(createResult));
      setStatus(cards.length ? `${cards.length} cartas encontradas. Clique em uma para escolher.` : "Nenhuma carta encontrada.");
    } catch (error) {
      if (error.name === "AbortError") return;
      setStatus(error.message || "Não foi possível consultar a TCGdex.", "error");
    }
  }

  searchButton.addEventListener("click", searchCards);
  searchInput.addEventListener("keydown", (event) => {
    if (event.key === "Enter") {
      event.preventDefault();
      searchCards();
    }
  });
  searchInput.addEventListener("input", () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(searchCards, 450);
  });

  form.querySelectorAll("[data-ad-option]").forEach((button) => {
    button.addEventListener("click", () =>
      selectCard({
        id: button.dataset.id,
        name: button.dataset.name,
        image: button.dataset.image,
        meta: button.dataset.meta,
      }),
    );
  });

  form.querySelector("[data-ad-change]").addEventListener("click", () => {
    picker.hidden = false;
    selected.hidden = true;
    searchInput.focus();
  });

  form.querySelectorAll("[data-ad-tab]").forEach((tab) => {
    tab.addEventListener("click", () => {
      form.querySelectorAll("[data-ad-tab]").forEach((other) => {
        const active = other === tab;
        other.classList.toggle("is-active", active);
        other.setAttribute("aria-selected", String(active));
      });
      form.querySelectorAll("[data-ad-panel]").forEach((panel) => {
        panel.hidden = panel.dataset.adPanel !== tab.dataset.adTab;
      });
    });
  });

  titleInput.addEventListener("input", () => {
    titleTouched = titleInput.value.trim() !== "";
  });

  function updateCounter() {
    counter.textContent = `${description.value.length}/400`;
  }
  description.addEventListener("input", updateCounter);
  updateCounter();

  form.addEventListener("submit", (event) => {
    if (!cardIdInput.value) {
      event.preventDefault();
      picker.hidden = false;
      setStatus("Escolha uma carta antes de publicar o anúncio.", "error");
      searchInput.focus();
    }
  });
})();
