// Función para llenar todas las notas con un valor específico
function llenarTodasNotas(valor) {
  const inputs = document.querySelectorAll(".nota-input:not(.nota-existente)");
  inputs.forEach((input) => {
    input.value = valor;
  });
  actualizarContador();
}

// Función para limpiar todas las notas
function limpiarTodasNotas() {
  const inputs = document.querySelectorAll(".nota-input:not(.nota-existente)");
  inputs.forEach((input) => {
    input.value = "";
  });
  actualizarContador();
}

// Función para actualizar el contador de notas pendientes
function actualizarContador() {
  const inputs = document.querySelectorAll(".nota-input:not(.nota-existente)");
  let notasConValor = 0;

  inputs.forEach((input) => {
    if (input.value.trim() !== "" && !isNaN(parseFloat(input.value))) {
      notasConValor++;
    }
  });

  const countElement = document.getElementById("count-pendientes");
  if (countElement) {
    countElement.textContent = notasConValor;
  }
}

// Función para validar el formulario antes del envío
function validarFormulario() {
  const inputs = document.querySelectorAll(".nota-input:not(.nota-existente)");
  let notasValidas = 0;
  let errores = [];

  inputs.forEach((input, index) => {
    const valor = input.value.trim();
    if (valor !== "") {
      const nota = parseFloat(valor);
      if (isNaN(nota)) {
        errores.push(`Fila ${index + 1}: "${valor}" no es un número válido`);
      } else if (nota < 0 || nota > 20) {
        errores.push(`Fila ${index + 1}: La nota debe estar entre 0 y 20`);
      } else {
        notasValidas++;
      }
    }
  });

  if (errores.length > 0) {
    alert("Errores encontrados:\n\n" + errores.join("\n"));
    return false;
  }

  if (notasValidas === 0) {
    alert("Debe ingresar al menos una nota válida para continuar.");
    return false;
  }

  // Confirmación antes de enviar
  const mensaje = `¿Está seguro de que desea registrar ${notasValidas} nota(s)?\n\nEsta acción no se puede deshacer.`;
  return confirm(mensaje);
}

// Función para validar notas en tiempo real
function validarNotaEnTiempoReal(input) {
  const valor = input.value.trim();

  // Remover clases de validación anteriores
  input.classList.remove("is-valid", "is-invalid");

  if (valor === "") {
    return;
  }

  const nota = parseFloat(valor);

  if (isNaN(nota) || nota < 0 || nota > 20) {
    input.classList.add("is-invalid");
    input.style.borderColor = "#dc3545";
    input.style.backgroundColor = "#ffe6e6";

    if (isNaN(nota)) {
      input.title = "Debe ingresar un número válido";
    } else {
      input.title = "La nota debe estar entre 0 y 20";
    }
  } else {
    input.classList.add("is-valid");
    input.style.borderColor = "#28a745";
    input.style.backgroundColor = "#e8f5e8";
    input.title = "Nota válida";
  }
}

// Función para formatear automáticamente las notas
function formatearNota(input) {
  let valor = input.value.trim();

  if (valor === "") {
    return;
  }

  // Convertir a número y limitar decimales
  let nota = parseFloat(valor);

  if (!isNaN(nota)) {
    // Redondear a 1 decimal
    nota = Math.round(nota * 10) / 10;

    // Asegurar que esté en el rango válido
    if (nota < 0) nota = 0;
    if (nota > 20) nota = 20;

    input.value = nota.toString();
  }
}

// Función para manejar navegación con teclado
function manejarTeclado(event, input) {
  const inputs = Array.from(
    document.querySelectorAll(".nota-input:not(.nota-existente)")
  );
  const currentIndex = inputs.indexOf(input);

  switch (event.key) {
    case "Enter":
      event.preventDefault();
      // Ir al siguiente input
      if (currentIndex < inputs.length - 1) {
        inputs[currentIndex + 1].focus();
      }
      break;

    case "ArrowUp":
      event.preventDefault();
      if (currentIndex > 0) {
        inputs[currentIndex - 1].focus();
      }
      break;

    case "ArrowDown":
      event.preventDefault();
      if (currentIndex < inputs.length - 1) {
        inputs[currentIndex + 1].focus();
      }
      break;
  }
}

// Función para mostrar estadísticas rápidas
function mostrarEstadisticas() {
  const inputs = document.querySelectorAll(".nota-input:not(.nota-existente)");
  let notas = [];

  inputs.forEach((input) => {
    const valor = parseFloat(input.value.trim());
    if (!isNaN(valor)) {
      notas.push(valor);
    }
  });

  if (notas.length === 0) {
    alert("No hay notas ingresadas para mostrar estadísticas.");
    return;
  }

  const promedio = notas.reduce((sum, nota) => sum + nota, 0) / notas.length;
  const minima = Math.min(...notas);
  const maxima = Math.max(...notas);
  const aprobados = notas.filter((nota) => nota >= 11).length;
  const desaprobados = notas.filter((nota) => nota < 11).length;

  const mensaje =
    `📊 ESTADÍSTICAS RÁPIDAS\n\n` +
    `📈 Promedio: ${promedio.toFixed(2)}\n` +
    `📉 Nota mínima: ${minima}\n` +
    `📊 Nota máxima: ${maxima}\n` +
    `✅ Aprobados: ${aprobados}\n` +
    `❌ Desaprobados: ${desaprobados}\n` +
    `📝 Total de notas: ${notas.length}`;

  alert(mensaje);
}

// Función para resaltar campos vacíos
function resaltarCamposVacios() {
  const inputs = document.querySelectorAll(".nota-input:not(.nota-existente)");

  inputs.forEach((input) => {
    if (input.value.trim() === "") {
      input.style.animation = "blink 0.5s ease-in-out 3";
      input.style.borderColor = "#f39c12";
      input.style.backgroundColor = "#fff9e6";

      // Remover el resaltado después de la animación
      setTimeout(() => {
        input.style.animation = "";
        input.style.borderColor = "";
        input.style.backgroundColor = "";
      }, 1500);
    }
  });
}

// Función para validar la sesión seleccionada
function validarSesionSeleccionada() {
  const cursoSelect = document.querySelector('select[name="curso"]');
  const sesionSelect = document.querySelector('select[name="sesion"]');

  if (cursoSelect && sesionSelect) {
    cursoSelect.addEventListener("change", function () {
      // Cuando cambie el curso, resetear la sesión
      sesionSelect.value = "";

      // Si no hay curso seleccionado, deshabilitar sesiones
      if (this.value === "") {
        sesionSelect.disabled = true;
        sesionSelect.innerHTML =
          '<option value="">Primero seleccione un curso</option>';
      }
    });
  }
}

// Inicialización cuando el DOM esté listo
document.addEventListener("DOMContentLoaded", function () {
  // Agregar event listeners a todos los inputs de notas
  const inputs = document.querySelectorAll(".nota-input:not(.nota-existente)");

  inputs.forEach((input) => {
    // Validación en tiempo real
    input.addEventListener("input", function () {
      validarNotaEnTiempoReal(this);
      actualizarContador();
    });

    // Formatear cuando pierde el foco
    input.addEventListener("blur", function () {
      formatearNota(this);
      actualizarContador();
    });

    // Navegación con teclado
    input.addEventListener("keydown", function (event) {
      manejarTeclado(event, this);
    });

    // Permitir solo números y puntos decimales
    input.addEventListener("keypress", function (event) {
      const char = String.fromCharCode(event.which);
      if (!/[0-9.]/.test(char)) {
        event.preventDefault();
      }

      // Prevenir múltiples puntos decimales
      if (char === "." && this.value.includes(".")) {
        event.preventDefault();
      }
    });
  });

  // Actualizar contador inicial
  actualizarContador();

  // Agregar botón de estadísticas si hay inputs disponibles
  if (inputs.length > 0) {
    const bulkActions = document.querySelector(".bulk-actions");
    if (bulkActions) {
      const statsButton = document.createElement("button");
      statsButton.type = "button";
      statsButton.className = "btn btn-secondary";
      statsButton.innerHTML =
        '<i class="fas fa-chart-bar"></i> Ver Estadísticas';
      statsButton.onclick = mostrarEstadisticas;
      bulkActions.appendChild(statsButton);
    }
  }

  // Agregar validación de sesión
  validarSesionSeleccionada();

  // Agregar atajos de teclado globales
  document.addEventListener("keydown", function (event) {
    // Ctrl + S para guardar (si hay notas pendientes)
    if (event.ctrlKey && event.key === "s") {
      event.preventDefault();
      const form = document.getElementById("form-notas");
      if (form && validarFormulario()) {
        form.submit();
      }
    }

    // Ctrl + R para limpiar todas las notas
    if (event.ctrlKey && event.key === "r") {
      event.preventDefault();
      if (confirm("¿Está seguro de que desea limpiar todas las notas?")) {
        limpiarTodasNotas();
      }
    }
  });

  // Mostrar atajos de teclado en el título o tooltip
  const pageTitle = document.querySelector("h1");
  if (pageTitle) {
    pageTitle.title =
      "Atajos: Ctrl+S (Guardar), Ctrl+R (Limpiar), Enter (Siguiente campo)";
  }
});

// Función para preguntar antes de salir si hay cambios sin guardar
window.addEventListener("beforeunload", function (event) {
  const inputs = document.querySelectorAll(".nota-input:not(.nota-existente)");
  let tieneNotas = false;

  inputs.forEach((input) => {
    if (input.value.trim() !== "") {
      tieneNotas = true;
    }
  });

  if (tieneNotas) {
    event.preventDefault();
    event.returnValue =
      "¿Está seguro de que desea salir? Los cambios no guardados se perderán.";
    return event.returnValue;
  }
});

// Agregar estilos CSS para la animación de parpadeo
const style = document.createElement("style");
style.textContent = `
    @keyframes blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
    
    .is-valid {
        border-color: #28a745 !important;
        background-color: #e8f5e8 !important;
    }
    
    .is-invalid {
        border-color: #dc3545 !important;
        background-color: #ffe6e6 !important;
    }
    
    .nota-input:focus {
        box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        transform: scale(1.02);
        transition: all 0.2s ease;
    }
    
    .nota-input.is-valid:focus {
        box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.2);
    }
    
    .nota-input.is-invalid:focus {
        box-shadow: 0 0 0 2px rgba(220, 53, 69, 0.2);
    }
`;
document.head.appendChild(style);
