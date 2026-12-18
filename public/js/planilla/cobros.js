document.addEventListener("DOMContentLoaded", () => {

    const form = document.getElementById("formSaveCobros");
    if (!form) return;

    const cobroItems = form.querySelectorAll('.cobro-item');

    cobroItems.forEach(item => {
        const tipo = item.dataset.tipo;
        const idx  = item.dataset.idx;

        // Skip items sin UI de forma_pago (tipos 1, 4 o es_contratista tipo 5)
        const formaInputs = item.querySelectorAll('.forma-pago-input');
        if (!formaInputs.length) return;

        const formaHidden    = item.querySelector('.forma-pago-hidden');
        const confirmWrapper = item.querySelector('.confirm-wrapper');
        const confirmHidden  = item.querySelector('.confirm-hidden');
        const fecha2Wrap     = item.querySelector('.fecha-2-wrap');
        const fecha2Input    = item.querySelector('.fecha-2-input');

        const itemName = `cobros[${tipo}][${idx}]`;

        // ---- Forma de pago change -> update confirm options ----
        formaInputs.forEach(radio => {
            radio.addEventListener('change', () => {
                const val = Number(radio.value);
                formaHidden.value = val;
                updateConfirmOptions(val);
                // Reset fecha_2 si conf cambia
                if (confirmHidden.value !== '50' && fecha2Input) {
                    fecha2Input.value = '';
                    if (fecha2Wrap) fecha2Wrap.classList.add('hidden');
                }
            });
        });

        function updateConfirmOptions(formaVal) {
            if (!confirmWrapper) return;

            if (formaVal === 0) {
                confirmWrapper.innerHTML = '<span class="h-10 flex items-center px-2 text-xs text-gray-400 italic">—</span>';
                confirmHidden.value = 0;
                return;
            }

            let html = '<div class="confirm-group flex w-full overflow-hidden rounded-lg border border-gray-300" role="radiogroup">';
            if (formaVal === 100) {
                html += `
                    <label class="relative border-l border-gray-200 first:border-l-0 flex-1 cursor-pointer">
                        <input type="radio" class="peer sr-only confirm-input" name="${itemName}[confirmacion]" value="100">
                        <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">Aceptar 100%</span>
                    </label>
                    <label class="relative border-l border-gray-200 flex-1 cursor-pointer">
                        <input type="radio" class="peer sr-only confirm-input" name="${itemName}[confirmacion]" value="50">
                        <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">Bajar a 50%</span>
                    </label>
                `;
            } else if (formaVal === 50) {
                html += `
                    <label class="relative flex-1 cursor-pointer">
                        <input type="radio" class="peer sr-only confirm-input" name="${itemName}[confirmacion]" value="50">
                        <span class="flex h-10 items-center justify-center text-xs font-medium text-gray-600 peer-checked:bg-[#242e68] peer-checked:text-white">Aceptar 50%</span>
                    </label>
                `;
            }
            html += '</div>';
            confirmWrapper.innerHTML = html;
            confirmHidden.value = 0;

            // Bind confirm radios
            confirmWrapper.querySelectorAll('.confirm-input').forEach(cradio => {
                cradio.addEventListener('change', () => {
                    confirmHidden.value = cradio.value;
                    updateFechaVisibility(Number(cradio.value));
                });
            });

            // hide fecha_2 initially
            if (fecha2Wrap) fecha2Wrap.classList.add('hidden');
        }

        function updateFechaVisibility(confVal) {
            if (!fecha2Wrap) return;
            if (confVal === 50) {
                fecha2Wrap.classList.remove('hidden');
                if (fecha2Input) fecha2Input.disabled = false;
            } else {
                fecha2Wrap.classList.add('hidden');
                if (fecha2Input) {
                    fecha2Input.value = '';
                    fecha2Input.disabled = true;
                }
            }
        }
    });

    // ---- Validación antes de enviar ----
    form.addEventListener("submit", (e) => {
        const detener = (titulo, mensaje, icono = "error") => {
            e.preventDefault();
            e.stopImmediatePropagation();
            Swal.fire(titulo, mensaje, icono);
        };

        const habilitados = form.querySelectorAll('[name^="cobros["]:not(:disabled)');
        if (habilitados.length === 0) {
            return detener("Sin cambios", "No hay campos habilitados para guardar.", "info");
        }
    }, true);

    FormManager.init(form, {
        confirmText: "Se guardarán los cobros del proyecto.",
        acepAlertText: "Sí, guardar",
        loadingText: "Guardando cobros...",
        autoRedirect: true,
    });
});