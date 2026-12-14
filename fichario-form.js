/*
 * Formulários de fichário: seletor de cor (incluindo cor personalizada)
 * e prévia da capa enquanto o usuário escolhe nome e cor.
 */
(() => {
  "use strict";

  document.querySelectorAll("[data-binder-form]").forEach((form) => {
    const picker = form.querySelector("[data-color-picker]");
    if (!picker) return;

    const customRadio = picker.querySelector("[data-color-custom-radio]");
    const customInput = picker.querySelector("[data-color-custom-input]");
    const customDot = picker.querySelector("[data-color-custom-dot]");
    const nameInput = form.querySelector("[data-binder-name-input]");
    // O formulário pode indicar outra prévia (ex.: perfil) e outra variável CSS.
    const preview = document.querySelector(form.dataset.colorPreview || "[data-binder-preview]");
    const previewVar = form.dataset.colorVar || "--binder-color";
    const previewName = preview?.querySelector("[data-binder-preview-name]");

    function selectedColor() {
      const checked = picker.querySelector('input[type="radio"]:checked');
      if (!checked) return null;
      return checked.value === "custom" ? customInput?.value : checked.value;
    }

    function updatePreview() {
      const color = selectedColor();
      if (preview && color) preview.style.setProperty(previewVar, color);
      if (previewName && nameInput) previewName.textContent = nameInput.value.trim() || "Meu fichário";
    }

    customInput?.addEventListener("input", () => {
      if (customRadio) customRadio.checked = true;
      customDot?.style.setProperty("--swatch", customInput.value);
      updatePreview();
    });

    customInput?.addEventListener("click", () => {
      if (customRadio) customRadio.checked = true;
      updatePreview();
    });

    picker.addEventListener("change", updatePreview);
    nameInput?.addEventListener("input", updatePreview);
    updatePreview();
  });
})();
