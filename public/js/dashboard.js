/**
 * Interactividad unificada del portal UNEFA.
 * Shell común + secciones de estudiante, docente y coordinación.
 */
(function () {
    'use strict';

    var loginUrl = document.body.getAttribute('data-login-url') || '/login';

    // ── Shell común ────────────────────────────────────────────────
    if (!('commandForElement' in HTMLButtonElement.prototype)) {
        document.querySelectorAll('button[command="show-modal"][commandfor]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                var objetivo = document.getElementById(boton.getAttribute('commandfor'));
                if (objetivo && typeof objetivo.showModal === 'function' && !objetivo.open) {
                    objetivo.showModal();
                }
            });
        });
    }

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        var fueraDelDialogo = function (evento, dialogo) {
            var rect = dialogo.getBoundingClientRect();
            return (
                evento.clientX < rect.left ||
                evento.clientX > rect.right ||
                evento.clientY < rect.top ||
                evento.clientY > rect.bottom
            );
        };

        document.querySelectorAll('dialog[closedby="any"]').forEach(function (dialogo) {
            var presionadoFuera = false;
            dialogo.addEventListener('pointerdown', function (evento) {
                presionadoFuera = fueraDelDialogo(evento, dialogo);
            });
            dialogo.addEventListener('pointerup', function (evento) {
                if (presionadoFuera && fueraDelDialogo(evento, dialogo)) {
                    dialogo.close();
                }
                presionadoFuera = false;
            });
        });
    }

    var INACTIVITY_LIMIT = 600;
    var remainingSeconds = INACTIVITY_LIMIT;
    var timerInterval = null;

    var timerDisplays = document.querySelectorAll('[data-inactivity-timer]');
    var timerBars = document.querySelectorAll('[data-inactivity-bar]');
    var sessionExpiredDialog = document.getElementById('sessionExpiredDialog');
    var logoutDialog = document.getElementById('logoutDialog');
    var sidebar = document.getElementById('dashboardSidebar');
    var sidebarBackdrop = document.getElementById('sidebarBackdrop');
    var mobileToggle = document.getElementById('mobileSidebarToggle');
    var notifToggle = document.getElementById('notifPopoverToggle');
    var notifPopover = document.getElementById('notifPopover');
    var notifBadge = document.getElementById('notifBadgeCount');
    var markAllReadBtn = document.getElementById('markAllNotifRead');

    function formatTime(sec) {
        var m = String(Math.floor(sec / 60)).padStart(2, '0');
        var s = String(sec % 60).padStart(2, '0');
        return m + ':' + s;
    }

    function renderTimer() {
        var formatted = formatTime(remainingSeconds);
        timerDisplays.forEach(function (el) {
            el.textContent = formatted;
            el.classList.toggle('text-unefa-gold', remainingSeconds <= 60);
        });
        var pct = Math.max(0, (remainingSeconds / INACTIVITY_LIMIT) * 100);
        timerBars.forEach(function (bar) {
            bar.style.width = pct + '%';
        });
    }

    function resetInactivity() {
        if (remainingSeconds <= 0) return;
        remainingSeconds = INACTIVITY_LIMIT;
        renderTimer();
    }

    function startInactivityWatch() {
        renderTimer();
        timerInterval = window.setInterval(function () {
            remainingSeconds -= 1;
            renderTimer();
            if (remainingSeconds <= 0) {
                window.clearInterval(timerInterval);
                if (sessionExpiredDialog && typeof sessionExpiredDialog.showModal === 'function' && !sessionExpiredDialog.open) {
                    sessionExpiredDialog.showModal();
                }
            }
        }, 1000);

        ['click', 'keydown', 'pointerdown', 'scroll'].forEach(function (evt) {
            window.addEventListener(evt, resetInactivity, { passive: true });
        });
    }

    function setSidebarOpen(open) {
        if (!sidebar || !sidebarBackdrop || !mobileToggle) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        sidebarBackdrop.classList.toggle('hidden', !open);
        mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', function () {
            var isOpen = mobileToggle.getAttribute('aria-expanded') === 'true';
            setSidebarOpen(!isOpen);
        });
    }
    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', function () {
            setSidebarOpen(false);
        });
    }

    function setNotifOpen(open) {
        if (!notifPopover || !notifToggle) return;
        notifPopover.classList.toggle('hidden', !open);
        notifToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (notifToggle && notifPopover) {
        notifToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            setNotifOpen(notifPopover.classList.contains('hidden'));
        });

        document.addEventListener('click', function (e) {
            if (!notifPopover.contains(e.target) && !notifToggle.contains(e.target)) {
                setNotifOpen(false);
            }
        });
    }

    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function () {
            if (notifBadge) notifBadge.classList.add('hidden');
            document.querySelectorAll('[data-notif-unread]').forEach(function (dot) {
                dot.classList.add('hidden');
            });
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (notifPopover && !notifPopover.classList.contains('hidden')) {
            setNotifOpen(false);
            if (notifToggle) notifToggle.focus();
        }
        if (mobileToggle && mobileToggle.getAttribute('aria-expanded') === 'true') {
            setSidebarOpen(false);
            mobileToggle.focus();
        }
    });

    // Logout: si hay diálogo lo abrimos; si no, enviamos el form directo.
    // Se protege contra doble envío con window.__logoutInFlight.
    var sidebarLogoutForm = document.getElementById('sidebarLogoutForm');

    document.querySelectorAll('[data-open-logout]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (window.__logoutInFlight) return;

            if (logoutDialog && typeof logoutDialog.showModal === 'function') {
                logoutDialog.showModal();
            } else if (sidebarLogoutForm) {
                window.__logoutInFlight = true;
                sidebarLogoutForm.submit();
            } else {
                window.location.href = loginUrl;
            }
        });
    });

    var cancelLogoutBtn = document.getElementById('cancelLogoutBtn');
    if (cancelLogoutBtn) {
        cancelLogoutBtn.addEventListener('click', function () {
            if (logoutDialog) logoutDialog.close();
        });
    }

    var confirmLogoutBtn = document.getElementById('confirmLogoutBtn');
    if (confirmLogoutBtn) {
        confirmLogoutBtn.addEventListener('click', function () {
            // Evitar doble envío si el usuario hace doble clic o si el
            // script de inactividad dispara al mismo tiempo.
            if (window.__logoutInFlight) return;
            window.__logoutInFlight = true;

            if (sidebarLogoutForm) {
                sidebarLogoutForm.submit();
            } else {
                window.location.href = loginUrl;
            }
        });
    }

    var confirmExpiredBtn = document.getElementById('confirmExpiredBtn');
    if (confirmExpiredBtn) {
        confirmExpiredBtn.addEventListener('click', function () {
            window.location.href = loginUrl;
        });
    }

    startInactivityWatch();

    // ── Carnet (estudiante/docente) ────────────────────────────────
    var tablist = document.getElementById('cardSideTablist');
    var tabAnverso = document.getElementById('tabAnverso');
    var tabReverso = document.getElementById('tabReverso');
    var panelAnverso = document.getElementById('panelAnverso');
    var panelReverso = document.getElementById('panelReverso');

    if (tablist && tabAnverso && tabReverso && panelAnverso && panelReverso) {
        var selectSide = function (side) {
            var isFront = side === 'anverso';
            tabAnverso.setAttribute('aria-selected', isFront ? 'true' : 'false');
            tabAnverso.tabIndex = isFront ? 0 : -1;
            tabReverso.setAttribute('aria-selected', isFront ? 'false' : 'true');
            tabReverso.tabIndex = isFront ? -1 : 0;
            panelAnverso.hidden = !isFront;
            panelReverso.hidden = isFront;
        };

        tabAnverso.addEventListener('click', function () { selectSide('anverso'); });
        tabReverso.addEventListener('click', function () { selectSide('reverso'); });
        tablist.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft' || e.key === 'ArrowRight' || e.key === 'Home' || e.key === 'End') {
                e.preventDefault();
                var next = e.key === 'Home'
                    ? 'anverso'
                    : e.key === 'End'
                        ? 'reverso'
                        : (tabAnverso.getAttribute('aria-selected') === 'true' ? 'reverso' : 'anverso');
                selectSide(next);
                (next === 'anverso' ? tabAnverso : tabReverso).focus();
            }
        });
    }

    var cardQrSecEl = document.getElementById('cardQrSeconds');
    var cardQrBarEl = document.getElementById('cardQrProgress');
    var cardQrTokenEl = document.getElementById('qrTokenId');
    var cardQrSvg = document.getElementById('cardDynamicQrSvg');

    if (cardQrSecEl || cardQrBarEl || cardQrSvg) {
        var qrCountdown = 60;

        var updateCardQrUI = function () {
            if (cardQrSecEl) cardQrSecEl.textContent = qrCountdown + 's';
            if (cardQrBarEl) cardQrBarEl.style.width = ((qrCountdown / 60) * 100) + '%';
        };

        var rotateToken = function () {
            qrCountdown = 60;
            var hex = Math.floor(100000 + Math.random() * 900000);
            if (cardQrTokenEl) cardQrTokenEl.textContent = 'Token: hmac-2026-' + hex + '-008492';
            if (cardQrSvg) {
                cardQrSvg.querySelectorAll('rect').forEach(function (r, idx) {
                    if (idx > 40 && idx % 5 === 0) {
                        r.setAttribute('fill', Math.random() > 0.5 ? '#06152a' : '#ffffff');
                    }
                });
            }
            updateCardQrUI();
        };

        window.setInterval(function () {
            qrCountdown -= 1;
            if (qrCountdown <= 0) {
                rotateToken();
            } else {
                updateCardQrUI();
            }
        }, 1000);

        var btnRotateQrNow = document.getElementById('btnRotateQrNow');
        if (btnRotateQrNow) btnRotateQrNow.addEventListener('click', rotateToken);
    }

    // ── Actualizar fotografía (crop/zoom/rotación) ─────────────────
    var cropImg = document.getElementById('cropImageEl');
    if (cropImg) {
        var zoom = 115;
        var rotation = 0;
        var fileInput = document.getElementById('photoFileInput');
        var previewImg = document.getElementById('previewCardPhoto');
        var zoomRange = document.getElementById('zoomRange');
        var zoomValue = document.getElementById('zoomValue');
        var metaPill = document.getElementById('photoMetaPill');
        var photoAlertBox = document.getElementById('photoAlertBox');

        var applyTransform = function () {
            var t = 'scale(' + (zoom / 100) + ') rotate(' + rotation + 'deg)';
            cropImg.style.transform = t;
            if (previewImg) previewImg.style.transform = t;
            if (zoomValue) zoomValue.textContent = zoom + '%';
        };

        if (zoomRange) {
            zoomRange.addEventListener('input', function () {
                zoom = parseInt(zoomRange.value, 10);
                applyTransform();
            });
        }

        var btnRotatePhoto = document.getElementById('btnRotatePhoto');
        if (btnRotatePhoto) {
            btnRotatePhoto.addEventListener('click', function () {
                rotation = (rotation + 90) % 360;
                applyTransform();
            });
        }

        var btnResetCrop = document.getElementById('btnResetCrop');
        if (btnResetCrop) {
            btnResetCrop.addEventListener('click', function () {
                zoom = 115;
                rotation = 0;
                if (zoomRange) zoomRange.value = '115';
                applyTransform();
            });
        }

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                var file = fileInput.files && fileInput.files[0];
                if (!file) return;
                if (photoAlertBox) photoAlertBox.classList.add('hidden');

                if (file.type !== 'image/jpeg' && file.type !== 'image/png') {
                    if (photoAlertBox) {
                        photoAlertBox.textContent = 'ERROR_VALIDACION: Solo se admiten imágenes en formato JPEG o PNG.';
                        photoAlertBox.classList.remove('hidden');
                    }
                    return;
                }

                if (file.size > 5 * 1024 * 1024) {
                    if (photoAlertBox) {
                        photoAlertBox.textContent = 'ERROR_VALIDACION: El archivo supera el límite máximo permitido de 5 MB.';
                        photoAlertBox.classList.remove('hidden');
                    }
                    return;
                }

                var reader = new FileReader();
                reader.onload = function (ev) {
                    var src = ev.target.result;
                    var probe = new Image();
                    probe.onload = function () {
                        cropImg.src = src;
                        if (previewImg) previewImg.src = src;
                        var sizeMb = (file.size / (1024 * 1024)).toFixed(2).replace('.', ',');
                        var ext = file.type === 'image/png' ? 'PNG' : 'JPEG';
                        var validDims = probe.width >= 600 && probe.height >= 800;
                        if (metaPill) {
                            metaPill.textContent = (validDims ? '✓ ' : '⚠ ') + probe.width + ' × ' + probe.height + ' px · ' + ext + ' · ' + sizeMb + ' MB · ' + (validDims ? 'Formato válido' : 'Resolución inferior a 600×800');
                            metaPill.className = validDims
                                ? 'inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-[#d1fae5] text-[#065f46] text-xs font-mono font-bold'
                                : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-[#ffdad6] text-[#93000a] text-xs font-mono font-bold';
                        }
                    };
                    probe.src = src;
                };
                reader.readAsDataURL(file);
            });
        }
    }

    // ── Escáner QR estudiante ──────────────────────────────────────
    var SCAN_STYLES = {
        present: {
            card: 'mt-4 p-4 rounded-xl border-2 border-unefa-green bg-[#d1fae5]/35 flex items-start gap-3.5',
            icon: 'w-10 h-10 rounded-full bg-unefa-green text-white flex items-center justify-center shrink-0 font-black',
            sym: '✓',
            h: 'text-sm font-black uppercase tracking-wide text-[#065f46]'
        },
        late: {
            card: 'mt-4 p-4 rounded-xl border-2 border-unefa-gold-dark bg-unefa-gold/15 flex items-start gap-3.5',
            icon: 'w-10 h-10 rounded-full bg-unefa-gold text-unefa-navy flex items-center justify-center shrink-0 font-black',
            sym: '!',
            h: 'text-sm font-black uppercase tracking-wide text-unefa-navy'
        },
        error: {
            card: 'mt-4 p-4 rounded-xl border-2 border-unefa-red bg-[#ffdad6] flex items-start gap-3.5',
            icon: 'w-10 h-10 rounded-full bg-unefa-red text-white flex items-center justify-center shrink-0 font-black',
            sym: '✕',
            h: 'text-sm font-black uppercase tracking-wide text-[#93000a]'
        }
    };

    function bindScannerController(cfg) {
        var btnWebcam = document.getElementById(cfg.btnCamId);
        var simButtons = document.querySelectorAll('[' + cfg.simAttr + ']');
        if (!btnWebcam && !simButtons.length) return;

        var mediaStream = null;
        var videoEl = document.getElementById(cfg.videoId);
        var simEl = document.getElementById(cfg.simViewId);
        var scanCard = document.getElementById(cfg.cardId);
        var scanIcon = document.getElementById(cfg.iconId);
        var scanHeading = document.getElementById(cfg.headingId);
        var scanDetail = document.getElementById(cfg.detailId);
        var scanMeta = document.getElementById(cfg.metaId);

        var updateResultCard = function (type, title, desc, sub) {
            if (!scanCard || !SCAN_STYLES[type]) return;
            var st = SCAN_STYLES[type];
            scanCard.className = st.card;
            if (scanIcon) { scanIcon.className = st.icon; scanIcon.textContent = st.sym; }
            if (scanHeading) { scanHeading.className = st.h; scanHeading.textContent = title; }
            if (scanDetail) scanDetail.textContent = desc;
            if (scanMeta) scanMeta.textContent = sub;
        };

        if (btnWebcam) {
            btnWebcam.addEventListener('click', function () {
                if (mediaStream) {
                    mediaStream.getTracks().forEach(function (t) { t.stop(); });
                    mediaStream = null;
                    if (videoEl) videoEl.classList.add('hidden');
                    if (simEl) simEl.classList.remove('hidden');
                    btnWebcam.textContent = 'Activar Cámara Real';
                    return;
                }
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    updateResultCard('error', 'SIN_PERMISOS_CAMARA', 'El navegador no soporta captura de cámara web.', 'Verifique los permisos o use HTTPS.');
                    return;
                }
                navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                    .then(function (stream) {
                        mediaStream = stream;
                        if (videoEl) {
                            videoEl.srcObject = mediaStream;
                            videoEl.classList.remove('hidden');
                        }
                        if (simEl) simEl.classList.add('hidden');
                        btnWebcam.textContent = 'Detener Cámara';
                    })
                    .catch(function () {
                        updateResultCard('error', 'SIN_PERMISOS_CAMARA', cfg.camErrDetail, cfg.camErrMeta);
                    });
            });
        }

        simButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var s = cfg.scenarios[btn.getAttribute(cfg.simAttr)];
                if (s) updateResultCard(s[0], s[1], s[2], s[3]);
            });
        });
    }

    bindScannerController({
        btnCamId: 'btnToggleWebcam',
        simAttr: 'data-sim-scan',
        videoId: 'realWebcamVideo',
        simViewId: 'simulatedViewfinder',
        cardId: 'scanResultCard',
        iconId: 'scanResultIcon',
        headingId: 'scanResultHeading',
        detailId: 'scanResultDetail',
        metaId: 'scanResultMeta',
        camErrDetail: 'No se pudo acceder a la cámara web del dispositivo.',
        camErrMeta: 'Verifique los permisos del navegador para usar el escáner QR.',
        scenarios: {
            present: ['present', 'ASISTENCIA REGISTRADA · PRESENTE', 'Ingeniería de Software (01S-2610-D1) · Prof. Elena Rivas · Aula B-204', '08:52:14 AM · Registrado dentro del margen de tolerancia (15 min)'],
            late: ['late', 'ASISTENCIA REGISTRADA · TARDANZA (LATE)', 'Ingeniería de Software (01S-2610-D1) · Prof. Elena Rivas · Aula B-204', '09:04:19 AM · Escaneo posterior a la tolerancia con sesión abierta'],
            duplicate: ['error', '409 · ASISTENCIA_YA_REGISTRADA', 'Tu asistencia ya fue registrada en esta sesión de clase.', 'El sistema impide registros duplicados mediante restricción única en PostgreSQL.'],
            expired: ['error', '401 · TOKEN_QR_EXPIRADO', 'El código QR ha vencido. Solicita que se actualice e intenta de nuevo.', 'Los códigos de aula rotan cada 30 s con vigencia máxima de 45 s.']
        }
    });

    // ── Seguridad estudiante (formulario de preguntas) ─────────────
    function bindSecurityQuestionsForm(cfg) {
        var secForm = document.getElementById(cfg.formId);
        if (!secForm) return;

        var q1 = document.getElementById(cfg.q1Id);
        var q2 = document.getElementById(cfg.q2Id);
        var a1 = document.getElementById(cfg.a1Id);
        var a2 = document.getElementById(cfg.a2Id);
        var c1 = document.getElementById(cfg.c1Id);
        var c2 = document.getElementById(cfg.c2Id);
        var secAlert = document.getElementById(cfg.alertId);
        var secSuccess = document.getElementById(cfg.successId);

        var updateCounter = function (input, badge) {
            if (!input || !badge) return false;
            var len = input.value.trim().length;
            var ok = len >= 4 && len <= 16;
            badge.textContent = ok
                ? '✓ ' + len + ' / 16 caracteres · ' + cfg.validSuffix
                : '✕ ' + len + ' / 16 caracteres · ' + cfg.invalidSuffix;
            badge.className = ok
                ? 'inline-flex self-start px-2.5 py-0.5 rounded bg-[#d1fae5] text-[#065f46] text-xs font-mono font-bold'
                : 'inline-flex self-start px-2.5 py-0.5 rounded bg-[#ffdad6] text-[#93000a] text-xs font-mono font-bold';
            return ok;
        };

        if (a1) a1.addEventListener('input', function () { updateCounter(a1, c1); });
        if (a2) a2.addEventListener('input', function () { updateCounter(a2, c2); });

        secForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (secAlert) secAlert.classList.add('hidden');
            if (secSuccess) secSuccess.classList.add('hidden');

            if (q1 && q2 && q1.value === q2.value) {
                if (secAlert) {
                    secAlert.textContent = cfg.dupMsg;
                    secAlert.classList.remove('hidden');
                }
                return;
            }

            var ok1 = updateCounter(a1, c1);
            var ok2 = updateCounter(a2, c2);
            if (!ok1 || !ok2) {
                if (secAlert) {
                    secAlert.textContent = cfg.lenMsg;
                    secAlert.classList.remove('hidden');
                }
                return;
            }

            if (secSuccess) {
                secSuccess.textContent = cfg.okMsg;
                secSuccess.classList.remove('hidden');
            }
        });
    }

    document.querySelectorAll('[data-toggle-input]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-toggle-input');
            var target = document.getElementById(targetId);
            if (!target) return;
            var showing = target.type === 'password';
            target.type = showing ? 'text' : 'password';
            btn.setAttribute('aria-pressed', showing ? 'true' : 'false');
            var num = targetId === 'secA1' ? '1' : '2';
            btn.setAttribute('aria-label', (showing ? 'Ocultar' : 'Mostrar') + ' respuesta ' + num);
            var eyeOpen = btn.querySelector('[data-eye-open]');
            var eyeOff = btn.querySelector('[data-eye-off]');
            if (eyeOpen) eyeOpen.classList.toggle('hidden', showing);
            if (eyeOff) eyeOff.classList.toggle('hidden', !showing);
        });
    });

    bindSecurityQuestionsForm({
        formId: 'securityQuestionsForm',
        q1Id: 'secQ1',
        q2Id: 'secQ2',
        a1Id: 'secA1',
        a2Id: 'secA2',
        c1Id: 'secA1Counter',
        c2Id: 'secA2Counter',
        alertId: 'secAlertBox',
        successId: 'secSuccessBox',
        validSuffix: 'Longitud válida (4–16)',
        invalidSuffix: 'Debe tener entre 4 y 16 caracteres',
        dupMsg: 'ERROR_VALIDACION: Debe seleccionar dos preguntas de seguridad diferentes.',
        lenMsg: 'ERROR_VALIDACION: Cada respuesta debe tener estrictamente entre 4 y 16 caracteres (RF-04).',
        okMsg: 'Preguntas de seguridad guardadas y encriptadas correctamente (PUT /api/auth/security-questions).'
    });

    // ── Coordinación: registro de docentes y control de periodos ──
    var coordTeacherDialog = document.getElementById('coordAddTeacherDialog');
    var coordTeacherForm = document.getElementById('coordAddTeacherForm');
    var coordTeachersBody = document.getElementById('coordTeachersBody');
    var coordTeacherCount = document.getElementById('coordTeacherCount');
    var coordTeacherFeedback = document.getElementById('coordTeacherFeedback');
    var coordOpenTeacherBtn = document.getElementById('coordAddTeacherButton');

    if (coordTeacherDialog && coordOpenTeacherBtn) {
        coordOpenTeacherBtn.addEventListener('click', function () {
            coordTeacherDialog.showModal();
        });

        ['coordCloseTeacherDialog', 'coordCancelTeacherDialog'].forEach(function (id) {
            var closeBtn = document.getElementById(id);
            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    coordTeacherDialog.close();
                });
            }
        });
    }

    if (coordTeacherForm && coordTeachersBody && coordTeacherFeedback) {
        coordTeacherForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!coordTeacherForm.reportValidity()) return;

            var nombre = document.getElementById('coordNewTeacherName').value.trim();
            var cedula = document.getElementById('coordNewTeacherId').value.trim();
            var correo = document.getElementById('coordNewTeacherEmail').value.trim();
            var area = document.getElementById('coordNewTeacherArea').value.trim();
            var cedulasExistentes = Array.from(coordTeachersBody.querySelectorAll('tr td:nth-child(2)'))
                .map(function (cell) { return cell.textContent.trim().toLowerCase(); });

            if (cedulasExistentes.includes(cedula.toLowerCase())) {
                coordTeacherFeedback.textContent = 'Ya existe un profesor registrado con esa cédula.';
                return;
            }

            var row = document.createElement('tr');
            [nombre, cedula, correo, area].forEach(function (value, index) {
                var cell = document.createElement(index === 0 ? 'th' : 'td');
                cell.textContent = value;
                cell.className = 'py-3 px-4';
                if (index === 0) {
                    cell.scope = 'row';
                    cell.classList.add('font-bold', 'text-unefa-navy');
                } else if (index === 1) {
                    cell.classList.add('font-mono', 'text-xs');
                }
                row.appendChild(cell);
            });

            coordTeachersBody.prepend(row);
            if (coordTeacherCount) {
                coordTeacherCount.textContent = String(Number(coordTeacherCount.textContent) + 1);
            }
            coordTeacherFeedback.textContent = 'Profesor añadido a la vista de demostración; no se guardó en un servidor.';
            coordTeacherForm.reset();
            coordTeacherDialog.close();
        });
    }

    var coordCurrentPeriodStatus = document.getElementById('coordCurrentPeriodStatus');
    var coordNextPeriodStatus = document.getElementById('coordNextPeriodStatus');
    var coordPeriodFeedback = document.getElementById('coordPeriodFeedback');
    var coordClosePeriodBtn = document.getElementById('coordClosePeriod');
    var coordOpenPeriodBtn = document.getElementById('coordOpenPeriod');

    function setCoordinatorPeriod(button, status, isOpen, feedback) {
        button.setAttribute('aria-pressed', isOpen ? 'true' : 'false');
        button.textContent = (isOpen ? 'Cerrar periodo ' : 'Abrir periodo ') + button.getAttribute('data-period');
        status.textContent = isOpen ? 'Abierto' : 'Cerrado';
        status.className = isOpen
            ? 'px-2.5 py-1 rounded-full bg-unefa-green/10 text-[#047857] text-xs font-extrabold'
            : 'px-2.5 py-1 rounded-full bg-bg-tertiary text-text-muted text-xs font-extrabold';
        feedback.textContent = 'Periodo ' + button.getAttribute('data-period') + ' ' + (isOpen ? 'abierto' : 'cerrado') + ' en esta demostración local; el cambio no se guardó en un servidor.';
    }

    if (coordCurrentPeriodStatus && coordNextPeriodStatus && coordPeriodFeedback && coordClosePeriodBtn && coordOpenPeriodBtn) {
        coordClosePeriodBtn.addEventListener('click', function () {
            var nextOpen = coordClosePeriodBtn.getAttribute('aria-pressed') !== 'true';
            if (nextOpen && coordOpenPeriodBtn.getAttribute('aria-pressed') === 'true') {
                coordPeriodFeedback.textContent = 'Cierra el periodo 2027-I antes de volver a abrir 2026-II.';
                return;
            }
            setCoordinatorPeriod(coordClosePeriodBtn, coordCurrentPeriodStatus, nextOpen, coordPeriodFeedback);
        });

        coordOpenPeriodBtn.addEventListener('click', function () {
            var nextOpen = coordOpenPeriodBtn.getAttribute('aria-pressed') !== 'true';
            if (nextOpen && coordClosePeriodBtn.getAttribute('aria-pressed') === 'true') {
                coordPeriodFeedback.textContent = 'Cierra el periodo 2026-II antes de abrir el siguiente.';
                return;
            }
            setCoordinatorPeriod(coordOpenPeriodBtn, coordNextPeriodStatus, nextOpen, coordPeriodFeedback);
        });
    }
})();