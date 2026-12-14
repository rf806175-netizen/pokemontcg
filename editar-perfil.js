/*
 * Editar perfil: recorta a foto em quadrado e reduz para 400×400 antes do
 * envio (o PHP do XAMPP vem sem a extensão GD), o que também remove dados
 * escondidos da foto, como a localização GPS. Atualiza a prévia ao vivo.
 */
(() => {
  "use strict";

  const form = document.querySelector("[data-profile-form]");
  if (!form) return;

  const PHOTO_SIZE = 400;
  const photoInput = form.querySelector("[data-photo-input]");
  const photoStatus = form.querySelector("[data-photo-status]");
  const photoPreviews = document.querySelectorAll("[data-photo-preview] .user-avatar, [data-photo-preview-card] .user-avatar");
  const nameInput = form.querySelector("[data-profile-name]");
  const cityInput = form.querySelector("[data-profile-city]");
  const bioInput = form.querySelector("[data-profile-bio]");
  const contactInput = form.querySelector("[data-profile-contact]");
  const bioCounter = form.querySelector("[data-bio-counter]");
  const previewName = document.querySelector("[data-preview-name]");
  const previewCity = document.querySelector("[data-preview-city]");
  const previewBio = document.querySelector("[data-preview-bio]");
  const previewContact = document.querySelector("[data-preview-contact]");

  let previewUrl = null;

  function setPhotoStatus(message, isError = false) {
    photoStatus.textContent = message;
    photoStatus.classList.toggle("is-error", isError);
  }

  function showPhoto(blob) {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = URL.createObjectURL(blob);
    photoPreviews.forEach((avatar) => {
      const image = document.createElement("img");
      image.src = previewUrl;
      image.alt = "";
      avatar.replaceChildren(image);
      avatar.classList.add("has-photo");
    });
  }

  async function squarePhoto(file) {
    const bitmap = await createImageBitmap(file);
    const side = Math.min(bitmap.width, bitmap.height);
    const canvas = document.createElement("canvas");
    canvas.width = PHOTO_SIZE;
    canvas.height = PHOTO_SIZE;
    const context = canvas.getContext("2d");
    context.imageSmoothingQuality = "high";
    context.drawImage(
      bitmap,
      (bitmap.width - side) / 2,
      (bitmap.height - side) / 2,
      side,
      side,
      0,
      0,
      PHOTO_SIZE,
      PHOTO_SIZE,
    );
    bitmap.close?.();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, "image/jpeg", 0.88));
    if (!blob) throw new Error("toBlob falhou");
    return new File([blob], "foto.jpg", { type: "image/jpeg" });
  }

  photoInput?.addEventListener("change", async () => {
    const file = photoInput.files?.[0];
    if (!file) return;

    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
      photoInput.value = "";
      setPhotoStatus("Escolha uma imagem JPG, PNG ou WebP.", true);
      return;
    }

    setPhotoStatus("Preparando a foto...");

    try {
      const square = await squarePhoto(file);
      const transfer = new DataTransfer();
      transfer.items.add(square);
      photoInput.files = transfer.files;
      showPhoto(square);
      setPhotoStatus("Foto pronta. Clique em “Salvar perfil” para confirmar.");
    } catch {
      // Navegador sem suporte: envia o arquivo original (até 3 MB).
      if (file.size > 3 * 1024 * 1024) {
        photoInput.value = "";
        setPhotoStatus("A foto deve ter no máximo 3 MB.", true);
        return;
      }
      showPhoto(file);
      setPhotoStatus("Foto escolhida. Clique em “Salvar perfil” para confirmar.");
    }
  });

  function updatePreview() {
    if (previewName) previewName.textContent = nameInput.value.trim() || "Seu nome";
    if (previewCity) previewCity.textContent = cityInput.value.trim() ? ` · ${cityInput.value.trim()}` : "";
    if (previewBio) previewBio.textContent = bioInput.value.trim();
    if (previewContact) {
      previewContact.textContent = contactInput.value.trim();
      previewContact.hidden = contactInput.value.trim() === "";
    }
    if (bioCounter) bioCounter.textContent = `${bioInput.value.length}/300`;
  }

  [nameInput, cityInput, bioInput, contactInput].forEach((input) => input?.addEventListener("input", updatePreview));
  updatePreview();

  document.querySelector("[data-photo-remove]")?.addEventListener("click", (event) => {
    if (!window.confirm("Remover a sua foto de perfil?")) event.preventDefault();
  });
})();
