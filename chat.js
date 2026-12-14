/*
 * Chat (conversas.php): envia mensagens sem recarregar a página e busca
 * mensagens novas em api/chat.php a cada poucos segundos (polling).
 * Sem JavaScript o formulário continua funcionando com recarga normal.
 */
(() => {
  "use strict";

  const POLL_OPEN = 3000; // conversa aberta e aba visível
  const POLL_IDLE = 10000; // só a lista de conversas
  const POLL_HIDDEN = 20000; // aba em segundo plano

  const form = document.querySelector("[data-chat-form]");
  const messages = document.querySelector("[data-chat-messages]");
  const list = document.querySelector("[data-chat-list]");
  const input = form?.querySelector("[data-chat-input]");
  const status = form?.querySelector("[data-chat-status]");
  const sendButton = form?.querySelector("[data-chat-send]");
  const end = document.getElementById("fim");
  const defaultHint = status?.textContent ?? "";
  const baseTitle = document.title.replace(/^\(\d+\+?\)\s*/, "");

  const chatId = Number(form?.dataset.chatId || 0);
  let lastId = Number(form?.dataset.lastId || 0);
  let lastDay = form?.dataset.lastDay || "";
  let timer = null;
  let polling = false;
  let sending = false;

  /* ---------- tela ---------- */

  function isNearBottom() {
    if (!messages) return true;
    return messages.scrollHeight - messages.scrollTop - messages.clientHeight < 120;
  }

  function scrollToBottom() {
    if (messages) messages.scrollTop = messages.scrollHeight;
  }

  function setStatus(text, isError = false) {
    if (!status) return;
    status.textContent = text || defaultHint;
    status.classList.toggle("is-error", isError);
  }

  function addDaySeparator(day) {
    if (!day || day === lastDay) return;
    const separator = document.createElement("div");
    separator.className = "chat-day";
    const label = document.createElement("span");
    label.textContent = day;
    separator.append(label);
    messages.insertBefore(separator, end);
    lastDay = day;
  }

  function buildMessage(message) {
    const bubble = document.createElement("div");
    bubble.className = `chat-message${message.minha ? " chat-message--mine" : ""}`;
    if (message.id) bubble.dataset.messageId = String(message.id);
    const text = document.createElement("p");
    text.textContent = message.corpo; // textContent: nunca interpreta HTML
    const time = document.createElement("time");
    time.textContent = message.hora || "";
    bubble.append(text, time);
    return bubble;
  }

  function appendMessage(message) {
    if (messages.querySelector(`[data-message-id="${message.id}"]`)) return;
    document.querySelector("[data-chat-start]")?.remove();
    addDaySeparator(message.dia);
    messages.insertBefore(buildMessage(message), end);
    lastId = Math.max(lastId, message.id);
  }

  function updateUnread(total) {
    document.querySelectorAll("[data-unread-badge]").forEach((badge) => {
      badge.textContent = total > 99 ? "99+" : String(total);
      badge.hidden = total < 1;
    });
    document.title = total > 0 ? `(${total > 99 ? "99+" : total}) ${baseTitle}` : baseTitle;
  }

  function updateList(html) {
    if (!list || typeof html !== "string") return;
    const scroll = list.scrollTop;
    list.innerHTML = html; // HTML gerado pelo PHP com tudo escapado
    list.scrollTop = scroll;
  }

  /* ---------- polling ---------- */

  function schedule() {
    clearTimeout(timer);
    const delay = document.hidden ? POLL_HIDDEN : chatId ? POLL_OPEN : POLL_IDLE;
    timer = setTimeout(poll, delay);
  }

  async function poll() {
    if (polling) return schedule();
    polling = true;

    const params = new URLSearchParams();
    if (chatId) {
      params.set("chat", String(chatId));
      params.set("depois", String(lastId));
      params.set("visivel", document.hidden ? "0" : "1");
    }

    try {
      const response = await fetch(`api/chat.php?${params}`, {
        credentials: "same-origin",
        cache: "no-store",
        headers: { Accept: "application/json" },
      });

      if (response.status === 401) {
        setStatus("Sua sessão terminou. Entre de novo para continuar.", true);
        return; // para o polling
      }

      if (response.ok) {
        const data = await response.json();
        if (Array.isArray(data.mensagens) && data.mensagens.length && messages) {
          const stick = isNearBottom();
          data.mensagens.forEach(appendMessage);
          if (stick) scrollToBottom();
        }
        updateList(data.lista_html);
        updateUnread(Number(data.nao_lidas || 0));
      }
    } catch {
      /* sem conexão: tenta de novo no próximo ciclo */
    } finally {
      polling = false;
    }

    schedule();
  }

  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) poll();
    else schedule();
  });

  /* ---------- envio ---------- */

  function autoGrow() {
    if (!input) return;
    input.style.height = "auto";
    input.style.height = `${Math.min(input.scrollHeight, 160)}px`;
  }

  async function send(event) {
    event.preventDefault();
    if (sending || !input) return;

    const text = input.value.trim();
    if (!text) {
      input.focus();
      return;
    }

    sending = true;
    sendButton.disabled = true;
    setStatus("Enviando...");

    const body = new FormData(form);
    body.set("mensagem", text);

    let pending = null;
    if (chatId && messages) {
      // Mostra a mensagem na hora; ela é confirmada quando o servidor responde.
      pending = buildMessage({ corpo: text, minha: true, hora: "..." });
      pending.classList.add("is-pending");
      document.querySelector("[data-chat-start]")?.remove();
      messages.insertBefore(pending, end);
      scrollToBottom();
      input.value = "";
      autoGrow();
    }

    try {
      const response = await fetch(form.action, {
        method: "POST",
        body,
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });
      const data = await response.json().catch(() => ({}));

      if (!response.ok || !data.ok) {
        throw new Error(data.erro || "Não foi possível enviar a mensagem.");
      }

      if (!chatId) {
        // Primeira mensagem: a conversa acabou de ser criada.
        window.location.href = `conversas.php?chat=${data.chat_id}`;
        return;
      }

      pending?.remove();
      appendMessage(data.mensagem);
      scrollToBottom();
      setStatus("");
      poll(); // atualiza a lista de conversas
    } catch (error) {
      if (pending) {
        pending.remove();
        input.value = text; // devolve o texto para tentar de novo
        autoGrow();
      }
      setStatus(error.message, true);
    } finally {
      sending = false;
      sendButton.disabled = false;
      input.focus();
    }
  }

  if (form && input) {
    form.addEventListener("submit", send);
    input.addEventListener("input", () => {
      autoGrow();
      if (status?.classList.contains("is-error")) setStatus("");
    });
    input.addEventListener("keydown", (event) => {
      if (event.key === "Enter" && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        form.requestSubmit();
      }
    });
    autoGrow();
    if (input.value) {
      input.focus();
      input.setSelectionRange(input.value.length, input.value.length);
    }
  }

  scrollToBottom();
  schedule();
})();
