/**
 * UNIVERSIDAD NACIONAL EXPERIMENTAL POLITÉCNICA DE LA FANB (UNEFA)
 * Controlador de Autenticación Institucional (Portal Web)
 * 100% JavaScript Local — Sin Dependencias Externas
 *
 * IMPORTANTE:
 * - NO intercepta el submit. El navegador envía POST /login con @csrf.
 * - El bloque del "Código de acceso del Director" NO se muestra por defecto.
 *   Solo aparece cuando el backend lo pide (error que menciona "director"
 *   o cuando hay old('director_code') de un intento previo).
 */

(function () {
  "use strict";

  let currentRole = "student";

  // ─────────────────────────────────────────────────────────────
  // Cambio manual de rol (Estudiante / Personal)
  // ─────────────────────────────────────────────────────────────
  window.switchRole = function (role) {
    currentRole = role;

    const tabStudent = document.getElementById("tabStudent");
    const tabAdmin = document.getElementById("tabAdmin");
    const identifierLabelText = document.getElementById("identifierLabelText");
    const identifierHint = document.getElementById("identifierHint");
    const cedulaInput = document.getElementById("cedulaInput");
    const submitBtnText = document.getElementById("submitBtnText");
    const alertBox = document.getElementById("loginAlertBox");
    const registerPromptRow = document.getElementById("registerPromptRow");
    const directorCodeGroup = document.getElementById("directorCodeGroup");

    if (alertBox) alertBox.classList.add("hidden");

    if (role === "student") {
      if (tabStudent) tabStudent.classList.add("active");
      if (tabAdmin) tabAdmin.classList.remove("active");
      if (identifierLabelText) identifierLabelText.textContent = "Cédula de Identidad";
      if (identifierHint) identifierHint.textContent = "Estudiantes";
      if (cedulaInput) {
        cedulaInput.placeholder = "27450892";
        cedulaInput.inputMode = "numeric";
        cedulaInput.value = cedulaInput.value.replace(/[^0-9]/g, "");
      }
      if (submitBtnText) submitBtnText.textContent = "Ingresar como Estudiante";
      if (registerPromptRow) registerPromptRow.style.display = "flex";
      // El estudiante nunca necesita código de Director
      if (directorCodeGroup) directorCodeGroup.style.display = "none";
    } else {
      if (tabAdmin) tabAdmin.classList.add("active");
      if (tabStudent) tabStudent.classList.remove("active");
      if (identifierLabelText) identifierLabelText.textContent = "Cédula o Usuario";
      if (identifierHint) identifierHint.textContent = "Personal Docente / Administrativo";
      if (cedulaInput) {
        cedulaInput.placeholder = "00000000 o admin";
        cedulaInput.inputMode = "text";
      }
      if (submitBtnText) submitBtnText.textContent = "Ingresar como Personal";
      if (registerPromptRow) registerPromptRow.style.display = "none";
      // ⚠️ IMPORTANTE: NO mostrar el bloque del código aquí.
      // Solo se muestra si el backend lo pide (error de "director" o old director_code).
      // Si ya estaba visible por un error previo, se mantiene visible.
    }
  };

  // ─────────────────────────────────────────────────────────────
  // Toggle visibilidad de contraseña
  // ─────────────────────────────────────────────────────────────
  window.togglePasswordVisibility = function () {
    const passwordInput = document.getElementById("passwordInput");
    if (!passwordInput) return;

    const btn = document.querySelector(".btn-toggle-pwd");
    const eyeOpen = btn ? btn.querySelector(".icon-eye") : null;
    const eyeOff = btn ? btn.querySelector(".icon-eye-off") : null;

    if (passwordInput.type === "password") {
      passwordInput.type = "text";
      if (eyeOpen && eyeOff) {
        eyeOpen.style.display = "none";
        eyeOff.style.display = "block";
      }
    } else {
      passwordInput.type = "password";
      if (eyeOpen && eyeOff) {
        eyeOpen.style.display = "block";
        eyeOff.style.display = "none";
      }
    }
  };

  // ─────────────────────────────────────────────────────────────
  // Prepara el campo hidden "login" con "V12345678" o el valor tal cual
  // ─────────────────────────────────────────────────────────────
  function prepareLoginIdentifier() {
    const docType = document.getElementById("docType");
    const cedulaInput = document.getElementById("cedulaInput");
    const loginIdentifierInput = document.getElementById("loginIdentifierInput");

    if (!cedulaInput || !loginIdentifierInput) return;

    const rawIdentifier = cedulaInput.value.trim();
    const nationality = docType ? docType.value : "V";
    const isNumericOnly = /^[0-9]+$/.test(rawIdentifier);

    if (rawIdentifier === "") {
      loginIdentifierInput.value = "";
      return;
    }

    if (isNumericOnly) {
      loginIdentifierInput.value = `${nationality}${rawIdentifier}`;
    } else {
      loginIdentifierInput.value = rawIdentifier;
    }
  }

  // ─────────────────────────────────────────────────────────────
  // Detecta si el backend pidió código del Director y muestra el bloque.
  // Señales:
  //   1. Hay old('director_code') no vacío (el usuario ya intentó con código).
  //   2. El error en #loginAlertBox menciona "director".
  // ─────────────────────────────────────────────────────────────
  function detectDirectorCodeFromBackendState() {
    const directorCodeInput = document.getElementById("directorCodeInput");
    const alertBox = document.getElementById("loginAlertBox");
    const directorCodeGroup = document.getElementById("directorCodeGroup");
    const tabAdmin = document.getElementById("tabAdmin");
    const tabStudent = document.getElementById("tabStudent");
    const identifierHint = document.getElementById("identifierHint");
    const submitBtnText = document.getElementById("submitBtnText");
    const identifierLabelText = document.getElementById("identifierLabelText");

    const hadDirectorCode = directorCodeInput && directorCodeInput.value.trim() !== "";
    const alertText = alertBox ? alertBox.textContent.toLowerCase() : "";
    const hadDirectorError = alertText.includes("director");

    if (hadDirectorCode || hadDirectorError) {
      // Mostrar el bloque del código
      if (directorCodeGroup) {
        directorCodeGroup.style.display = "block";
      }

      // Cambiar la UI a modo "Personal" para que sea coherente
      currentRole = "admin";
      if (tabAdmin) tabAdmin.classList.add("active");
      if (tabStudent) tabStudent.classList.remove("active");
      if (identifierLabelText) identifierLabelText.textContent = "Cédula o Usuario";
      if (identifierHint) identifierHint.textContent = "Personal Docente / Administrativo";
      if (submitBtnText) submitBtnText.textContent = "Ingresar como Personal";
    }
  }

  // ─────────────────────────────────────────────────────────────
  // Inicialización
  // ─────────────────────────────────────────────────────────────
  document.addEventListener("DOMContentLoaded", function () {
    const cedulaInput = document.getElementById("cedulaInput");
    const docType = document.getElementById("docType");
    const loginForm = document.getElementById("loginForm");

    // 1. Filtro de solo dígitos en modo estudiante
    if (cedulaInput) {
      cedulaInput.addEventListener("input", function () {
        if (currentRole === "student") {
          this.value = this.value.replace(/[^0-9]/g, "");
        }
      });
    }

    // 2. Detectar si el backend pidió código del Director
    detectDirectorCodeFromBackendState();

    // 3. NO interceptar el submit. Solo preparar el campo hidden antes de enviar.
    if (loginForm) {
      loginForm.addEventListener("submit", function () {
        prepareLoginIdentifier();
      });
    }

    // 4. Auto-sync del campo hidden cuando cambia la cédula o el docType
    const syncOnChange = function () {
      prepareLoginIdentifier();
    };
    if (cedulaInput) cedulaInput.addEventListener("input", syncOnChange);
    if (docType) docType.addEventListener("change", syncOnChange);
  });
})();