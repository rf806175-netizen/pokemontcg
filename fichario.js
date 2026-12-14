(() => {
  "use strict";

  const dialog = document.getElementById("cardDialog");
  if (!dialog) return;

  const saveForm = document.getElementById("saveCardForm");
  const deleteForm = document.getElementById("deleteCardForm");
  const saveSlot = document.getElementById("saveSlot");
  const saveApiId = document.getElementById("saveApiId");
  const deleteSlot = document.getElementById("deleteSlot");
  const dialogSlot = document.getElementById("dialogSlot");
  const dialogTitle = document.getElementById("dialogTitle");
  const currentCard = document.getElementById("currentCard");
  const removeButton = document.getElementById("removeCardButton");
  const sellLink = document.getElementById("sellCardLink");
  const searchForm = document.getElementById("cardSearchForm");
  const searchInput = document.getElementById("cardSearchInput");
  const searchStatus = document.getElementById("cardSearchStatus");
  const results = document.getElementById("cardResults");

  let activeSlot = null;
  let searchController = null;
  let searchTimer = null;

  function setStatus(message, type = "") {
    searchStatus.textContent = message;
    searchStatus.className = "card-search__status";
    if (type) searchStatus.classList.add(`is-${type}`);
  }

  function openDialog(button) {
    activeSlot = Number(button.dataset.binderSlot);
    const isFilled = button.dataset.card === "true";

    saveSlot.value = String(activeSlot);
    deleteSlot.value = String(activeSlot);
    saveApiId.value = "";
    dialogSlot.textContent = `Espaço ${activeSlot + 1}`;
    dialogTitle.textContent = isFilled ? "Editar carta" : "Adicionar carta";
    removeButton.hidden = !isFilled;
    if (sellLink) {
      sellLink.hidden = !isFilled;
      sellLink.href = isFilled ? `anunciar.php?carta=${encodeURIComponent(button.dataset.apiId)}` : "anunciar.php";
    }

    if (isFilled) {
      const details = [button.dataset.title, button.dataset.apiId];
      if (button.dataset.set) details.push(button.dataset.set);
      currentCard.textContent = `Carta atual: ${details.join(" · ")}`;
      currentCard.hidden = false;
    } else {
      currentCard.hidden = true;
      currentCard.textContent = "";
    }

    results.replaceChildren();
    searchInput.value = "";
    setStatus("Digite pelo menos 2 caracteres para buscar.");

    if (typeof dialog.showModal === "function") dialog.showModal();
    else dialog.setAttribute("open", "");
    searchInput.focus();
  }

  function closeDialog() {
    if (searchController) searchController.abort();
    if (typeof dialog.close === "function") dialog.close();
    else dialog.removeAttribute("open");
    activeSlot = null;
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
      image.addEventListener("error", () => {
        const placeholder = document.createElement("span");
        placeholder.className = "card-result__placeholder";
        placeholder.textContent = "Sem imagem";
        image.replaceWith(placeholder);
      }, { once: true });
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

    button.addEventListener("click", () => {
      if (activeSlot === null) return;
      saveApiId.value = card.id;
      results.querySelectorAll("button").forEach((resultButton) => {
        resultButton.disabled = true;
      });
      setStatus(`Salvando ${card.name} no espaço ${activeSlot + 1}...`, "loading");
      saveForm.submit();
    });

    return button;
  }

  async function searchCards() {
    const query = searchInput.value.trim();

    if (query.length < 2) {
      setStatus("Digite pelo menos 2 caracteres para buscar.", "error");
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

      if (!response.ok) {
        throw new Error(data.error || "Não foi possível consultar a TCGdex.");
      }

      const cards = Array.isArray(data.cards) ? data.cards : [];
      results.replaceChildren(...cards.map(createResult));
      setStatus(
        cards.length
          ? `${cards.length} ${cards.length === 1 ? "carta encontrada" : "cartas encontradas"}. Clique em uma carta para salvar no espaço ${activeSlot + 1}.`
          : "Nenhuma carta encontrada. Tente outro nome.",
      );
    } catch (error) {
      if (error.name === "AbortError") return;
      setStatus(error.message || "Não foi possível consultar a TCGdex.", "error");
    }
  }

  // As páginas do fichário são desenhadas pelo fichario-viewer.js e trocadas
  // a cada virada de página, por isso o clique é tratado por delegação.
  document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-binder-slot]");
    if (!button || button.closest(".page-turn")) return;
    if (button.closest("[data-binder-viewer]")?.classList.contains("is-page-turning")) return;
    openDialog(button);
  });

  searchForm.addEventListener("submit", (event) => {
    event.preventDefault();
    searchCards();
  });

  searchInput.addEventListener("input", () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(searchCards, 450);
  });

  document.getElementById("closeDialog").addEventListener("click", closeDialog);
  document.getElementById("cancelDialog").addEventListener("click", closeDialog);

  dialog.addEventListener("close", () => {
    if (searchController) searchController.abort();
    activeSlot = null;
  });

  removeButton.addEventListener("click", () => {
    if (window.confirm("Remover esta carta do fichário?")) {
      deleteForm.submit();
    }
  });

  document.querySelectorAll("[data-confirm-delete]").forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (!window.confirm("Excluir este fichário e todas as cartas salvos nele?")) {
        event.preventDefault();
      }
    });
  });
})();
