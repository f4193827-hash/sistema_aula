// scripts/mis_hijos.js
// JavaScript para la página Mis Hijos

document.addEventListener("DOMContentLoaded", function () {
  // Auto-ocultar alertas después de 5 segundos
  autoHideAlerts();

  // Agregar efectos de hover a las tarjetas
  addCardHoverEffects();

  // Animar entrada de tarjetas
  animateCardsEntry();
});

/**
 * Auto-oculta las alertas después de 5 segundos
 */
function autoHideAlerts() {
  setTimeout(function () {
    const alerts = document.querySelectorAll(".alert");
    alerts.forEach((alert) => {
      alert.style.opacity = "0";
      alert.style.transform = "translateY(-10px)";
      setTimeout(() => (alert.style.display = "none"), 300);
    });
  }, 5000);
}

/**
 * Agrega efectos de hover a las tarjetas de hijos
 */
function addCardHoverEffects() {
  const hijoCards = document.querySelectorAll(".hijo-card");

  hijoCards.forEach((card) => {
    card.addEventListener("mouseenter", function () {
      this.style.transform = "translateY(-5px)";
    });

    card.addEventListener("mouseleave", function () {
      this.style.transform = "translateY(0)";
    });
  });
}

/**
 * Anima la entrada de las tarjetas con efecto stagger
 */
function animateCardsEntry() {
  const cards = document.querySelectorAll(".hijo-card");

  cards.forEach((card, index) => {
    card.style.opacity = "0";
    card.style.transform = "translateY(20px)";

    setTimeout(() => {
      card.style.transition = "opacity 0.5s ease, transform 0.5s ease";
      card.style.opacity = "1";
      card.style.transform = "translateY(0)";
    }, index * 100);
  });
}

/**
 * Función placeholder para ver detalle de cursos (para futuras implementaciones)
 */
function verDetalleCursos(dniHijo) {
  // Redirigir a la página de análisis de cursos con el filtro del hijo
  window.location.href = `analisis_cursos.php?hijo_dni=${dniHijo}`;
}
