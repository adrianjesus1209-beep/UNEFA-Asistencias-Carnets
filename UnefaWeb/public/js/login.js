/**
 * UNIVERSIDAD NACIONAL EXPERIMENTAL POLITÉCNICA DE LA FANB (UNEFA)
 * Controlador de Autenticación Institucional (Portal Web)
 */

(function () {
  "use strict";

  let currentRole = "student";

  window.switchRole = function (role) {
    currentRole = role;
    const tabStudent = document.getElementById("tabStudent");
    const tabAdmin = document.getElementById("tabAdmin");
    const modalityInput = document.getElementById("loginModalityInput");
    const identifierLabelText = document.getElementById("identifierLabelText");
    const identifierHint = document.getElementById("identifierHint");
    const cedulaInput = document.getElementById("cedulaInput");
    const submitBtnText = document.getElementById("submitBtnText");
    const alertBox = document.getElementById("loginAlertBox");
    const registerPromptRow = document.getElementById("registerPromptRow");

    if (alertBox) alertBox.classList.add("hidden");
    if (modalityInput) modalityInput.value = role === "student" ? "student" : "staff";

    if (role === "student") {
      if (tabStudent) tabStudent.classList.add("active");
      if (tabAdmin) tabAdmin.classList.remove("active");
      if (identifierLabelText) identifierLabelText.textContent = "Cédula de Identidad";
      if (identifierHint) identifierHint.textContent = "Estudiantes";
      if (cedulaInput) cedulaInput.placeholder = "27450892";
      if (submitBtnText) submitBtnText.textContent = "Ingresar como Estudiante";
      if (registerPromptRow) registerPromptRow.style.display = "flex";
    } else {
      if (tabAdmin) tabAdmin.classList.add("active");
      if (tabStudent) tabStudent.classList.remove("active");
      if (identifierLabelText) identifierLabelText.textContent = "Cédula de Identidad";
      if (identifierHint) identifierHint.textContent = "Docente, Coordinador, Director o Soporte TI";
      if (cedulaInput) cedulaInput.placeholder = "14230890";
      if (submitBtnText) submitBtnText.textContent = "Ingresar como Personal";
      if (registerPromptRow) registerPromptRow.style.display = "none";
    }
  };

  window.toggleForgotNote = function () {
    const note = document.getElementById("forgotPwdNote");
    if (note) note.classList.toggle("hidden");
  };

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

  document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("loginForm");
    if (!form) return;

    form.addEventListener("submit", (e) => {
      const cedulaInput = document.getElementById("cedulaInput");
      const passwordInput = document.getElementById("passwordInput");
      const alertBox = document.getElementById("loginAlertBox");

      const cedula = cedulaInput ? cedulaInput.value.trim() : "";
      const pass = passwordInput ? passwordInput.value.trim() : "";

      if (!cedula || !pass) {
        e.preventDefault();
        if (alertBox) {
          alertBox.innerHTML =
            "<strong>Error de autenticación:</strong> Ingrese su número de cédula y contraseña institucional.";
          alertBox.classList.remove("hidden");
        }
        return;
      }

      if (cedula.length < 6) {
        e.preventDefault();
        if (alertBox) {
          alertBox.innerHTML =
            "<strong>Error de documento:</strong> El número de cédula debe tener al menos 6 dígitos.";
          alertBox.classList.remove("hidden");
        }
        return;
      }

      if (pass.length < 6) {
        e.preventDefault();
        if (alertBox) {
          alertBox.innerHTML =
            "<strong>Error de seguridad:</strong> La contraseña debe tener al menos 6 caracteres.";
          alertBox.classList.remove("hidden");
        }
        return;
      }

      if (alertBox) alertBox.classList.add("hidden");
    });
  });
})();
