// Animaciones para las métricas
document.addEventListener("DOMContentLoaded", function () {
  // Animar barras de progreso
  const progressBars = document.querySelectorAll(
    ".progress-fill, .consistency-fill"
  );
  progressBars.forEach((bar) => {
    const width = bar.style.width;
    bar.style.width = "0%";
    setTimeout(() => {
      bar.style.transition = "width 1s ease-in-out";
      bar.style.width = width;
    }, 100);
  });

  // Animar contadores de estadísticas
  const statNumbers = document.querySelectorAll(".stat-card h3");
  statNumbers.forEach((stat) => {
    const finalValue = parseFloat(stat.textContent);
    if (!isNaN(finalValue)) {
      let currentValue = 0;
      const increment = finalValue / 30;
      const timer = setInterval(() => {
        currentValue += increment;
        if (currentValue >= finalValue) {
          stat.textContent =
            finalValue % 1 === 0
              ? finalValue.toString()
              : finalValue.toFixed(2);
          clearInterval(timer);
        } else {
          stat.textContent =
            currentValue % 1 === 0
              ? Math.floor(currentValue).toString()
              : currentValue.toFixed(2);
        }
      }, 50);
    }
  });

  // Efecto hover para las tarjetas de curso
  const cursoCards = document.querySelectorAll(".curso-card");
  cursoCards.forEach((card) => {
    card.addEventListener("mouseenter", function () {
      this.style.transform = "translateY(-2px)";
      this.style.boxShadow = "0 8px 25px rgba(0,0,0,0.15)";
    });

    card.addEventListener("mouseleave", function () {
      this.style.transform = "translateY(0)";
      this.style.boxShadow = "0 2px 10px rgba(0,0,0,0.1)";
    });
  });

  // Tooltip para las sesiones pendientes
  const sesionesPendientes = document.querySelectorAll(
    ".sesion-card.pendiente"
  );
  sesionesPendientes.forEach((sesion) => {
    sesion.setAttribute(
      "title",
      "Evaluación pendiente - La calificación se mostrará una vez que el docente la registre"
    );
  });

  // Smooth scrolling para navegación interna
  const enlaces = document.querySelectorAll('a[href^="#"]');
  enlaces.forEach((enlace) => {
    enlace.addEventListener("click", function (e) {
      e.preventDefault();
      const destino = document.querySelector(this.getAttribute("href"));
      if (destino) {
        destino.scrollIntoView({
          behavior: "smooth",
          block: "start",
        });
      }
    });
  });
});

// Función para imprimir reporte de un curso específico
function imprimirCurso(nombreCurso) {
  const contenido = document.querySelector(`[data-curso="${nombreCurso}"]`);
  if (contenido) {
    const ventanaImpresion = window.open("", "_blank");
    ventanaImpresion.document.write(`
                    <html>
                        <head>
                            <title>Reporte de ${nombreCurso}</title>
                            <style>
                                body { font-family: Arial, sans-serif; margin: 20px; }
                                .header { text-align: center; margin-bottom: 30px; }
                                .curso-info { margin-bottom: 20px; }
                                .no-print { display: none; }
                            </style>
                        </head>
                        <body>
                            <div class="header">
                                <h1>Reporte Académico - ${nombreCurso}</h1>
                                <p>Fecha: ${new Date().toLocaleDateString()}</p>
                            </div>
                            ${contenido.innerHTML}
                        </body>
                    </html>
                `);
    ventanaImpresion.document.close();
    ventanaImpresion.print();
  }
}

// Función para exportar datos (placeholder para futuras implementaciones)
function exportarDatos() {
  alert(
    "Funcionalidad de exportación en desarrollo. Próximamente podrá descargar los reportes en PDF."
  );
}
