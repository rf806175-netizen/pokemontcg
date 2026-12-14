/*
 * Páginas estáticas (index.html e collection.html): consulta api/sessao.php e,
 * se o usuário estiver logado, troca "Entrar / Criar conta" por
 * "Sair / Mensagens / Perfil / Meus fichários". Sem PHP (arquivo aberto direto), nada muda.
 */
(() => {
  "use strict";

  const containers = document.querySelectorAll("[data-account-actions]");
  if (!containers.length || window.location.protocol === "file:") return;

  function link(text, href, className) {
    const anchor = document.createElement("a");
    anchor.className = className;
    anchor.href = href;
    anchor.textContent = text;
    return anchor;
  }

  fetch("api/sessao.php", { credentials: "same-origin", cache: "no-store", headers: { Accept: "application/json" } })
    .then((response) => (response.ok ? response.json() : null))
    .then((session) => {
      if (!session || !session.logado) return;

      containers.forEach((container) => {
        const profile = link("Meus fichários", "perfil.php", "button button--primary");
        if (session.username) profile.title = `Conectado como @${session.username}`;
        const messages = link("Mensagens", "conversas.php", "button button--ghost");
        const unread = Number(session.nao_lidas || 0);
        if (unread > 0) {
          const badge = document.createElement("b");
          badge.className = "header-badge";
          badge.textContent = unread > 99 ? "99+" : String(unread);
          badge.setAttribute("aria-label", "mensagens não lidas");
          messages.append(badge);
        }
        container.replaceChildren(
          link("Sair", "logout.php", "button button--ghost"),
          messages,
          link("Perfil", "editar-perfil.php", "button button--ghost"),
          profile,
        );
      });
    })
    .catch(() => {
      /* Sem servidor PHP: mantém os botões padrão. */
    });
})();
