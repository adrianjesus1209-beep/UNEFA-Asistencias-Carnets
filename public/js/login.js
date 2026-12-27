/**
 * UNIVERSIDAD NACIONAL EXPERIMENTAL POLITÉCNICA DE LA FANB (UNEFA)
 * Controlador de Autenticación Institucional (Portal Web)
 * 100% JavaScript Local — Sin Dependencias Externas
 */

(function () {
  "use strict";

  let currentRole = "student";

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
      // El enlace de registro es para Estudiantes
      if (registerPromptRow) registerPromptRow.style.display = "flex";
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
      // El personal institucional es gestionado internamente
      if (registerPromptRow) registerPromptRow.style.display = "none";
      if (directorCodeGroup) directorCodeGroup.style.display = "block";
    }
  };

  document.addEventListener("DOMContentLoaded", function () {
    const cedulaInput = document.getElementById("cedulaInput");
    const directorCodeInput = document.getElementById("directorCodeInput");
    const alertBox = document.getElementById("loginAlertBox");
    if (cedulaInput) {
      cedulaInput.addEventListener("input", function () {
        if (currentRole === "student") {
          this.value = this.value.replace(/[^0-9]/g, "");
        }
      });
    }
    const prevValue = cedulaInput ? cedulaInput.value.trim() : "";
    const hadDirectorCode = directorCodeInput && directorCodeInput.value.trim() !== "";
    const hadDirectorError = alertBox && alertBox.textContent.toLowerCase().includes("director");
    if (hadDirectorCode || hadDirectorError || (prevValue !== "" && !/^[0-9]+$/.test(prevValue))) {
      const preservedAlert = alertBox ? alertBox.innerHTML : "";
      const alertWasVisible = alertBox && !alertBox.classList.contains("hidden");
      window.switchRole("admin");
      if (alertWasVisible && alertBox) {
        alertBox.innerHTML = preservedAlert;
        alertBox.classList.remove("hidden");
      }
    }
  });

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

  window.handleLogin = function (event) {
    if (event) event.preventDefault();

    const form = document.getElementById("loginForm");
    const docType = document.getElementById("docType");
    const cedulaInput = document.getElementById("cedulaInput");
    const loginIdentifierInput = document.getElementById("loginIdentifierInput");
    const passwordInput = document.getElementById("passwordInput");
    const alertBox = document.getElementById("loginAlertBox");
    const submitBtn = document.getElementById("submitBtn");

    const rawIdentifier = cedulaInput ? cedulaInput.value.trim() : "";
    const pass = passwordInput ? passwordInput.value.trim() : "";
    const nationality = docType ? docType.value : "V";

    if (!rawIdentifier || !pass) {
      if (alertBox) {
        alertBox.innerHTML =
          "<strong>Error de autenticación:</strong> Ingrese su identificador y contraseña institucional.";
        alertBox.classList.remove("hidden");
      }
      return false;
    }

    const isNumericOnly = /^[0-9]+$/.test(rawIdentifier);
    if (currentRole === "student" && (!isNumericOnly || rawIdentifier.length < 6)) {
      if (alertBox) {
        alertBox.innerHTML =
          "<strong>Error de documento:</strong> El número de cédula debe tener al menos 6 dígitos.";
        alertBox.classList.remove("hidden");
      }
      return false;
    }

    if (currentRole !== "student" && rawIdentifier.length < 3) {
      if (alertBox) {
        alertBox.innerHTML =
          "<strong>Error de acceso:</strong> Ingrese una cédula, usuario o correo válido.";
        alertBox.classList.remove("hidden");
      }
      return false;
    }

    if (pass.length < 6) {
      if (alertBox) {
        alertBox.innerHTML =
          "<strong>Error de seguridad:</strong> La contraseña debe tener al menos 6 caracteres.";
        alertBox.classList.remove("hidden");
      }
      return false;
    }

    if (alertBox) alertBox.classList.add("hidden");

    if (loginIdentifierInput) {
      loginIdentifierInput.value = isNumericOnly ? `${nationality}${rawIdentifier}` : rawIdentifier;
    }

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = "<span>Validando credenciales...</span>";
    }

    if (form) {
      form.submit();
    }

    return true;
  };
})();
