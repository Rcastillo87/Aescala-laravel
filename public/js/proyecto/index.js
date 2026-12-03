let csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

function cambiarEstado(itemId, estadoActual) {
    let selectedEstado = estadoActual;

    Swal.fire({
        title: '⚠️ Cambiar Estado',
        text: "Selecciona un nuevo estado para el proyecto.",
        icon: 'warning',
        input: 'select',
        inputOptions: window.estadosProyecto,
        inputValue: estadoActual,
        showCancelButton: true,
        confirmButtonText: 'Guardar',
        cancelButtonText: 'Cancelar',
        didOpen: () => {
            const swalContainer = Swal.getPopup();

            const label = document.createElement('label');
            label.textContent = 'Ingrese fecha de entrega del Proyecto';
            label.className = 'swal2-label mt-2 text-center';
            label.style.display = 'none';

            const fechaInput = document.createElement('input');
            fechaInput.type = 'date';
            fechaInput.id = 'fechaDua';
            fechaInput.className = 'swal2-input mt-1';
            fechaInput.style.display = 'none';

            swalContainer.appendChild(label);
            swalContainer.appendChild(fechaInput);

            const select = swalContainer.querySelector('select');
            select.addEventListener('change', (e) => {
                selectedEstado = parseInt(e.target.value);
                const mostrar = selectedEstado === 3;
                label.style.display = mostrar ? 'block' : 'none';
                fechaInput.style.display = mostrar ? 'block' : 'none';
            });
        },
        preConfirm: async () => {
            const fechaDua = document.getElementById('fechaDua')?.value;

            if (selectedEstado === 3 && !fechaDua) {
                Swal.showValidationMessage('Debes ingresar una fecha de entrega.');
                return false;
            }

            // 🔥 NUEVA VALIDACIÓN: Confirmación adicional para estado 6
            if (selectedEstado === 6) {
                const confirmDelete = await Swal.fire({
                    title: '¿Eliminar firma del contrato?',
                    text: "Este proceso eliminará la firma asociada al proyecto. ¿Seguro que desea continuar?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, borrar firma',
                    cancelButtonText: 'Cancelar'
                });

                if (!confirmDelete.isConfirmed) {
                    return false; // Evita enviar
                }
            }

            return fetch(`editStatus/${itemId}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    estado: selectedEstado,
                    fecha_dua: selectedEstado === 3 ? fechaDua : null
                })
            })
            .then(response => {
                if (!response.ok) throw new Error('Error en la solicitud');
                return response.json();
            })
            .catch(error => {
                Swal.showValidationMessage(`Error: ${error.message}`);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: '¡Estado actualizado!',
                text: 'El estado se cambió correctamente.',
                icon: 'success',
                confirmButtonText: 'Aceptar'
            }).then(() => location.reload());
        }
    });
}

async function formIdProyecto(id) {
    document.getElementById('id_proyecto').value = id;
    document.getElementById('id').value = null;
    document.getElementById('TextModalTarea').textContent = 'Crear Tarea';
}

async function editTarea(id) {
    document.getElementById('idFecFinReal').classList.add('hidden');
    document.getElementById('fec_fin_real').value = '';
    return fetch(`editTarea/${id}`, {
        method: 'get',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) throw new Error('Error en la solicitud');
        return response.json();
    })
    .then(data => {
        console.log('Datos recibidos:', data.data); // Verifica los datos

        // Abre el modal
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'my-modal' }));

        // Establece los valores de los campos
        document.getElementById('TextModalTarea').textContent = 'Editar Tarea';
        document.getElementById('id_proyecto').value = data.data.id_proyecto;
        document.getElementById('id').value = data.data.id;
        document.getElementById('descripccion').value = data.data.descripccion;
        document.getElementById('dias_trabajo').value = data.data.dias_trabajo;
        document.getElementById('fec_inicio').value = data.data.fecIni;
        document.getElementById('id_user').value  = data.data.id_user;
        document.getElementById('id_tarea_tipo').value  = data.data.id_tarea_tipo;
        document.getElementById('id_tarea_estado').value  = data.data.id_tarea_estado;
        document.getElementById('fec_fin').value = data.data.fec_fin;
        if( (data.data.id_tarea_estado == 3) && (data.data.fec_fin_real)){
            document.getElementById('idFecFinReal').classList.remove('hidden');
            document.getElementById('fec_fin_real').value = data.data.fec_fin_real.split(' ')[0];
        }
    })
    .catch(error => {
        Swal.showValidationMessage(`Error: ${error.message}`);
    });
}

async function deleteTarea(id) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: "¿Deseas eliminar esta tarea con todos sus avaces?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'No, cancelar',
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const response = await fetch(`deleteTarea/?id=${id}`, {
                    method: "DELETE",
                    headers: {
                        "X-CSRF-TOKEN": csrfToken,
                        "Content-Type": "application/json"
                    }
                });

                const data = await response.json();

                if (data.status) {
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'tarea-modal' }));
                    Swal.fire({
                        title: "Eliminado",
                        text: "Item eliminado correctamente.",
                        icon: "success",
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire("Error", data.message || "No se pudo eliminar la data.", "error");
                }
            } catch (error) {
                Swal.fire("Error", "Ocurrió un problema al procesar la solicitud.", "error");
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    // Elementos del DOM
    const conFechaDiseInput = document.getElementById('conFechaDise');
    const checkboxFechaDise = document.getElementById('checkboxFechaDise');

    function toggleFields2() {
        if (checkboxFechaDise.checked) {
            conFechaDiseInput.value = 1;
        } else {
            conFechaDiseInput.value = 0;
        }
    }

    // Event listener para el checkbox
    checkboxFechaDise.addEventListener('change', toggleFields2);

    // Inicializar el estado
    toggleFields2();
});

async function openAvance(page = 1, id) {
    try {
        const response = await fetch(`listAvances/?page=${page}&id=${id}`, {
            method: "GET",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                "Content-Type": "application/json"
            }
        });
        const data = await response.json();
        document.getElementById('id_tarea_avance').value = id;
        tableAvances(data.data);
    } catch (error) {
        Swal.fire("Error", "No se pudo consultar la data.", "error");
    }
}

function tableAvances(data) {
    const contenedor = document.getElementById('avanceList');

    if (!data || data.length === 0) {
        contenedor.innerHTML = `
            <div class="p-4 mb-4 text-sm text-blue-800 rounded-lg bg-blue-50">
                No hay datos para mostrar
            </div>
        `;
        return;
    }

    // Mapear colores para cada tarea
    const colores = [
        'bg-blue-500', 'bg-green-500', 'bg-purple-500',
        'bg-yellow-500', 'bg-red-500', 'bg-indigo-500',
        'bg-pink-500', 'bg-teal-500', 'bg-orange-500',
        'bg-cyan-500', 'bg-lime-500', 'bg-amber-500',
        'bg-emerald-500', 'bg-violet-500', 'bg-fuchsia-500'
    ];

    let html = `
        <div class="max-w-4xl mx-auto">
    `;

    data.forEach((tarea, index) => {
        const color = colores[index % colores.length];
        const colorClaro = color.replace('500', '200');
        const colorMedio = color.replace('500', '400');
        const colorOscuro = color;

        // Usar el estado proporcionado por la API
        const estadoHTML = tarea.estado
            ? tarea.estado.replace('span-yellow', 'px-3 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800')
            : '<span class="px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800">Estado no definido</span>';

        html += `
            <div class="mb-10">
                <div class="flex flex-wrap items-center mb-4 gap-2">
                    <div class="flex-1 flex items-center gap-2 flex-wrap">
                        <div class="${color} w-4 h-4 rounded-full"></div>
                        <h2 class="text-xl font-semibold text-gray-800">${tarea.nombre_tarea}</h2>
                        <span class="text-sm text-gray-500">${tarea.fech_ini} - ${tarea.fech_fin}</span>
                        ${estadoHTML}
                    </div>
                    <div class="ml-auto">
                        <button onclick="deleteTarea(${tarea.id})" class="px-3 py-1 text-white bg-red-500 rounded-lg hover:bg-red-600 cursor-pointer">
                            Eliminar
                        </button>
                    </div>
                </div>
        `;

        if (tarea.avances && tarea.avances.length > 0) {
            html += `
                <ol class="relative border-l border-gray-200 ml-2">
            `;

            tarea.avances.forEach((avance, avanceIndex) => {
                const avanceColor = avanceIndex % 3 === 0 ? colorClaro :
                                  avanceIndex % 3 === 1 ? colorMedio : colorOscuro;

                html += `
                    <li class="mb-4 ml-6 group">
                        <div class="absolute w-3 h-3 ${avanceColor} rounded-full mt-1.5 -left-1.5 border border-white"></div>
                        <div class="flex justify-between items-start">
                            <p class="text-base font-normal text-gray-800 mt-1 flex-1">${avance.avance}</p>
                            <button onclick="confirmDelete(${avance.id})" class="px-3 py-1 text-white bg-red-500 rounded-lg hover:bg-red-600 cursor-pointer">
                                Eliminar
                            </button>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Actualizado:
                            ${new Date(avance.updatedAt).getFullYear()}-${String(new Date(avance.updatedAt).getMonth() + 1).padStart(2, '0')}-${String(new Date(avance.updatedAt).getDate()).padStart(2, '0')} ${String(new Date(avance.updatedAt).getHours()).padStart(2, '0')}:${String(new Date(avance.updatedAt).getMinutes()).padStart(2, '0')}
                        </p>
                    </li>
                `;
            });

            html += `
                </ol>
            `;
        } else {
            html += `
                <div class="ml-6 p-4 text-sm text-gray-500 italic">
                    No hay avances registrados para esta tarea
                </div>
            `;
        }

        html += `
            </div>
        `;
    });

    html += `
        </div>
    `;

    contenedor.innerHTML = html;
}

function confirmDelete(id) {
    Swal.fire({
        title: "¿Estás seguro?",
        text: "Esta acción no se puede deshacer.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        cancelButtonColor: "#3085d6",
        confirmButtonText: "Sí, eliminar",
        cancelButtonText: "Cancelar"
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const response = await fetch(`deleteAvance/?id=${id}`, {
                    method: "delete",
                    headers: {
                        "X-CSRF-TOKEN": csrfToken,
                        "Content-Type": "application/json"
                    }
                });
                const data = await response.json();
                if( data.status){
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'avance-modal' }));
                    Swal.fire({
                        title: "Eliminado",
                        text: "El avance ha sido eliminado correctamente.",
                        icon: "success",
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire("Error", "No se pudo eliminar la data.", "error");
                }
            } catch (error) {
                Swal.fire("Error", "No se pudo eliminar la data.", "error");
            }
        }
    });
}

async function listaDespachos(id, botonProyecto) {
    try {
        // Actualizar encabezado del modal
        document.getElementById('despachoProyecto').textContent =
            botonProyecto.dataset.proyecto || 'Sin nombre';

        document.getElementById('despachoCliente').textContent =
            botonProyecto.dataset.cliente || 'No registrado';

        document.getElementById('despachoResidente').textContent =
            botonProyecto.dataset.residente || 'No asignado';

        document.getElementById('despachoObraBlanca').textContent =
            botonProyecto.dataset.obraBlanca || 'No asignado';

        document.getElementById('despachoCarpinteria').textContent =
            botonProyecto.dataset.carpinteria || 'No asignado';

        // Consulta original de despachos
        const response = await fetch(`listaDespachos/?id=${id}`, {
            method: "GET",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                "Content-Type": "application/json"
            }
        });

        const data = await response.json();
        await renderDespachos(data.data, id);

    } catch (error) {
        Swal.fire("Error", "No se pudo consultar la data.", "error");
    }
}

document.getElementById('botonDescarga').addEventListener('click', function() {
    const id = this.getAttribute('data-id');
    const url = `pdfDespachos?id=${id}`;
    window.open(url, '_blank');
});

async function renderDespachos(despachos, id) {

    const container = document.getElementById('listaDespachos');
    container.innerHTML = '';

    const boton = document.getElementById('botonDescarga');

    // Manejo cuando no hay despachos
    if (!despachos || despachos.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8 col-span-1 md:col-span-2">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h3 class="mt-2 text-lg font-medium text-gray-900">No hay despachos registrados</h3>
                <p class="mt-1 text-gray-500">No se encontraron despachos para mostrar.</p>
            </div>
        `;
        boton.removeAttribute('data-id');
        boton.classList.add('hidden');
        document.getElementById('totalFacturado').innerHTML = '';
        return;
    }
    
    boton.setAttribute('data-id', id);
    boton.classList.remove('hidden');

    let total_fact = 0;
    const subtotalesPorTipo = new Map();
    
    despachos.forEach(despacho => {
        // Validamos si el bloque es una devolución o un despacho
        const esDevolucion = despacho.spanEstado.includes('Devolucion');

        const card = document.createElement('div');
        card.className = 'w-full max-w-full';

        card.innerHTML = `
            <div class="bg-white border border-gray-200 rounded-lg shadow p-2">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h2 class="text-lg font-semibold">Código: ${despacho.codigo}</h2>
                        <p class="text-gray-500 text-sm">${despacho.createdAt}</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="pdfDespacho?codigo=${despacho.codigo}&id=${id}" class="mt-2 tooltip">
                            <svg class="w-8 h-8" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 15v2a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3v-2m-8 1V4m0 12-4-4m4 4 4-4"></path>
                            </svg>
                            <span class="tooltiptext">Descarga Despacho</span>
                        </a>
                        <div>
                            <p class="text-sm font-semibold">${despacho.nombre_completo}</p>
                            <div class="estado-container">${despacho.spanEstado}</div>
                        </div>
                    </div>
                </div>

                <div class="mb-1">
                    <h3 class="font-medium mb-2">Materiales:</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-500">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2">Material</th>
                                    <th class="px-3 py-2">Cantidad</th>
                                    <th class="px-3 py-2">Valor Unitario</th>
                                    <th class="px-3 py-2">Se Cobra</th>
                                    <th class="px-3 py-2">Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Items se insertarán aquí -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            `;

        container.appendChild(card);

        // Renderizar items (Usamos querySelector en la card para evitar conflictos de ID con el mismo código)
        const tbody = card.querySelector('tbody');
        let suma = 0;
        
        despacho.items.forEach(item => {
            const row = document.createElement('tr');
            row.className = 'bg-white border-b';
            row.innerHTML = `
                <td class="px-3 py-2">${item.nombre_material}</td>
                <td class="px-3 py-2">${item.cantidad}</td>
                <td class="px-3 py-2">$ ${item.valor_unidad.toLocaleString()}</td>
                <td class="px-3 py-2 tipo-container">${item.isCobro}</td>
                <td class="px-3 py-2 tipo-container">${item.spanTipo}</td>
            `;

            const subtotalItem =
                Number(item.cantidad || 0) * Number(item.valor_unidad || 0);

            suma += subtotalItem;

            // Agrupar por tipo de material
            const tipoKey =
                item.tipo_material !== null &&
                item.tipo_material !== undefined &&
                item.tipo_material !== ''
                    ? String(item.tipo_material)
                    : 'sin_tipo';

            const nombreTipo = item.nombre_tipo || 'Sin tipo';

            const subtotalActual = subtotalesPorTipo.get(tipoKey) || {
                nombre: nombreTipo,
                total: 0
            };

            // Las devoluciones descuentan del subtotal correspondiente
            subtotalActual.total += esDevolucion
                ? -subtotalItem
                : subtotalItem;

            subtotalesPorTipo.set(tipoKey, subtotalActual);

            tbody.appendChild(row);
        });

        // FILA DEL SUBTOTAL DEL BLOQUE
        const row = document.createElement('tr');
        row.className = 'bg-white border-b font-bold text-md';
        row.innerHTML = `
            <td class="px-3 py-2 ${esDevolucion ? 'text-green-600' : 'text-red-500'}">Total ${esDevolucion ? 'Devolución' : 'Despacho'}: </td>
            <td colspan="4" class="px-3 py-2 ${esDevolucion ? 'text-green-600' : 'text-black'}">$ ${suma.toLocaleString()}</td>
        `;
        tbody.appendChild(row);

        // LOGICA DE SUMA O RESTA AL TOTAL GENERAL
        if (esDevolucion) {
            total_fact -= suma;
        } else {
            total_fact += suma;
        }
    });

    // MOSTRAR TOTAL NETO Y SUBTOTALES POR TIPO
    const txtotalFacturado = document.getElementById('totalFacturado');

    const htmlSubtotales = Array.from(subtotalesPorTipo.values())
        .map(tipo => `
            <div class="flex justify-between items-center border-t py-2">
                <span class="font-medium text-gray-700">
                    Subtotal ${tipo.nombre}:
                </span>
                <span class="font-semibold text-gray-800">
                    $ ${tipo.total.toLocaleString()}
                </span>
            </div>
        `).join('');

    const htmlfacturado = `
        <div class="bg-white border border-gray-200 rounded-lg shadow p-3 w-full">
            <h2 class="text-lg font-semibold text-gray-800 text-center mb-2">
                Total Neto Facturado:
                <span class="text-blue-700">
                    $ ${total_fact.toLocaleString()}
                </span>
            </h2>

            <div class="mt-2">
                ${htmlSubtotales || '<p class="text-gray-500 text-center">Sin registros por tipo</p>'}
            </div>
        </div>
    `;

    txtotalFacturado.innerHTML = htmlfacturado;
}

document.querySelectorAll('[data-accordion-target]').forEach(button => {
    const targetId = button.getAttribute('data-accordion-target');
    const target = document.querySelector(targetId);
    const icon = button.querySelector('[data-accordion-icon]');

    button.addEventListener('click', () => {
        // Alternar visibilidad del contenido
        target.classList.toggle('hidden');

        // Alternar atributo aria-expanded
        const isExpanded = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', !isExpanded);

        // Rotar el ícono
        icon.classList.toggle('rotate-180');
    });
});

async function listComparativo(id) {
    try {
        const response = await fetch(`listComparativo/?id=${id}`, {
            method: "GET",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                "Content-Type": "application/json"
            }
        });
        const data = await response.json();

        if (data.data.length === 0) {
            window.dataGrafica = '';
            document.getElementById('listaComparativoEmpy').classList.remove('hidden');
            document.getElementById('listaComparativo').classList.add('hidden');
        } else {
            window.dataGrafica = data.data;
            tableComparativo(data.data);
            renderGraficaComparativa(data.data, 1);
            document.getElementById('listaComparativoEmpy').classList.add('hidden');
            document.getElementById('listaComparativo').classList.remove('hidden');
        }

    } catch (error) {
        Swal.fire("Error", "No se pudo consultar la data.", "error");
    }
}

function tableComparativo(data) {
    const serviceList = document.getElementById('tableComparativo');
    const noDataMessage = document.getElementById('noDataMessageComparativo');

    serviceList.innerHTML = '';
    let total = 0;
    if (data && data.length > 0) {
        data.forEach(service => {
            total += service.subtotal;
            const fila = document.createElement("tr");
            fila.innerHTML = `
                <td class="py-2 truncate max-w-xs text-center bg-transparent border-b dark:border-white/40 shadow-transparent">${service.id_material}</td>
                <td class="py-2 truncate max-w-xs text-center bg-transparent border-b dark:border-white/40 shadow-transparent">${service.nombre_material.toLowerCase()}</td>
                <td class="py-2 truncate max-w-xs text-center bg-transparent border-b dark:border-white/40 shadow-transparent">${service.desp_cantidad}</td>
                <td class="py-2 truncate max-w-xs text-center bg-transparent border-b dark:border-white/40 shadow-transparent">${formatCurrency(service.desp_valor)}</td>
                <td class="py-2 truncate max-w-xs text-center bg-transparent border-b dark:border-white/40 shadow-transparent">${service.cot_cantidad}</td>
                <td class="py-2 truncate max-w-xs text-center bg-transparent border-b dark:border-white/40 shadow-transparent">${formatCurrency(service.cot_valor)}</td>
            `;
            serviceList.appendChild(fila);
        });

        noDataMessage.classList.add('hidden');
    } else {
        noDataMessage.classList.remove('hidden');
    }
}

//Renderizar gráfica
function renderGraficaComparativa(data, tipo) {
    const labels = data.map(item => item.nombre_material);
    const cantidadDespachada = data.map(item => parseFloat(item.desp_cantidad) || 0);
    const cantidadCotizada = data.map(item => parseFloat(item.cot_cantidad) || 0);
    const valorDespachado = data.map(item => parseFloat(item.desp_valor) || 0);
    const valorCotizado = data.map(item => parseFloat(item.cot_valor) || 0);

    const datosEntrega = tipo == 1 ? cantidadDespachada : valorDespachado;
    const datosCotizados = tipo == 1 ? cantidadCotizada : valorCotizado;
    const titulo = tipo == 1 ? 'Materiales x Cantidades' : 'Materiales x Valor';

    if (chart) chart.destroy();

    const ctx = document.getElementById('graficaComparativa').getContext('2d');
    chart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [
          {
            label: 'Material Entregado',
            data: datosEntrega,
            borderColor: 'rgba(250, 128, 114, 2)',
            backgroundColor: 'rgba(250, 128, 114, 0.4)',
            stack: 'combined',
            type: 'bar'
          },
          {
            label: 'Material Cotizado',
            data: datosCotizados,
            borderColor: 'rgba(124, 252, 0, 0.8)',
            backgroundColor: 'rgba(124, 252, 0, 2)',
            stack: 'combined'
          }
        ]
      },
      options: {
        responsive: true,
        devicePixelRatio: 2,
        plugins: {
          title: {
            display: true,
            text: titulo
          }
        },
        scales: {
          y: {
            stacked: false
          }
        }
      }
    });

}

let chart;

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('tipoGrafico').addEventListener('change', function () {
      if (window.dataGrafica) {
        renderGraficaComparativa(window.dataGrafica, this.value);
      }
    });
});

document.addEventListener("DOMContentLoaded", () => {
    const btnbeginProyec = document.querySelectorAll(".beginProyec");
    const form = document.getElementById("formBeginProyec");


    btnbeginProyec.forEach(btn => {
        btn.addEventListener("click", () => {
            const proyecto = JSON.parse(btn.getAttribute("data-beginProyec"));
            console.log(proyecto);
            let departamentos = window.departamentos;
            let txCui = departamentos[proyecto.departamento]['departamento'] + ' - ' + departamentos[proyecto.departamento]['ciudades'][proyecto.ciudad];
            document.getElementById("txNombreProyec").textContent = proyecto.nombre_proyecto ?? '';
            document.getElementById("txUbicacion").textContent = txCui;
            document.getElementById("txDireccion").textContent = proyecto.direccion ?? '';
            document.getElementById("txContacto").textContent = proyecto.nombre_cliente ?? '';
            document.getElementById("txDocumento").textContent =
                (window.tipoDoc?.[proyecto.tipo_doc_cliente] ?? "N/A") +
                ": " +
                (proyecto.cedula_cliente ?? "N/A");
            document.getElementById("txTelefono").textContent = proyecto.telefono_cliente ?? '';
            document.getElementById("txAreaPrivada").textContent = proyecto.area_privada ?? '';
            document.getElementById("txDiasProyecto").textContent = proyecto.dias_trabajo;

            document.getElementById("id_user_proy").value = proyecto.id_user;
            document.getElementById("id_user_obra_blanca").value = proyecto.id_user_obra_blanca;
            document.getElementById("id_user_diseno").value = proyecto.id_user_diseno;

            document.getElementById("observacion").textContent = proyecto.observacion ?? '';
            document.getElementById("ubicacion").value = proyecto.ubicacion ?? '';

            document.getElementById("fec_inicio_begin").value = proyecto.fec_inicio?.split('T')[0] ?? '';

            // 🔹 Campos ocultos obligatorios
            document.getElementById("id_proyecto_begin").value = proyecto.id ?? '';
            document.getElementById("conFechaDise").value = 0;
            document.getElementById("checkboxFechaDise").checked = false;
            document.getElementById("user_carpinteria_begin").value = proyecto.user_carpinteria ?? '';
        });
    });

    form.addEventListener("submit", function(e) {
        e.preventDefault();

        Swal.fire({
            title: '¿Iniciar proyecto?',
            text: "Se guardará la información del formulario.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, iniciar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
});

async function descargarExcelDespachos(id = '') {
    const btn = event.currentTarget;
    btn.disabled = true;

    Swal.fire({
        title: 'Generando reporte',
        html: `
            <div class="flex flex-col items-center gap-3">
                <svg class="animate-spin h-8 w-8 text-green-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10"
                        stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span class="text-sm text-gray-600">Por favor espera…</span>
            </div>
        `,
        allowOutsideClick: false,
        showConfirmButton: false
    });

    try {

        const route = id ? `excelDespachoProyecto/${id}` : 'excelDespachosGeneral';
        const response = await fetch(route, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.message || 'Error al generar el archivo');
        }

        const blob = await response.blob();

        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = id ? 'excelDespachosProyecto.xlsx' : 'excelDespachosGeneral.xlsx';
        document.body.appendChild(a);
        a.click();
        a.remove();
        window.URL.revokeObjectURL(url);

        Swal.fire({
            icon: 'success',
            title: 'Reporte generado',
            timer: 1500,
            showConfirmButton: false
        });

    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: error.message
        });
    } finally {
        btn.disabled = false;
    }
}

/**
 * calendario-proyecto.js
 * Modal de calendario por proyecto — formato mensual.
 */

// ─── Fix TomSelect: proteger inicialización ────────────────────────────
// Evita el error "Cannot read properties of null (reading 'tomselect')"
// cuando el elemento no existe en la página actual.
document.addEventListener('DOMContentLoaded', function () {
    if (typeof TomSelect !== 'undefined') {
        const origTomSelect = TomSelect;
        window.TomSelect = function (selector, options) {
            const el = typeof selector === 'string'
                ? document.querySelector(selector)
                : selector;
            if (!el) return;
            return new origTomSelect(el, options);
        };
        Object.assign(window.TomSelect, origTomSelect);
        window.TomSelect.prototype = origTomSelect.prototype;
    }
});

// ─── Estado ────────────────────────────────────────────────────────────
let _cpIdProy    = null;
let _cpModalOpen = false;

// ─── Abrir modal ───────────────────────────────────────────────────────
function abrirCalendarioProy(idProyecto) {
    _cpIdProy    = idProyecto;
    _cpModalOpen = true;

    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'calendario-modal' }));
    _cpMostrarLoader(true);
    _cpLimpiarContenido();

    fetch(`calendarioProyecto?id_proyecto=${idProyecto}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => _cpRenderizar(data))
    .catch(() => {
        Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudieron cargar los datos del proyecto.' });
        _cpCerrarModal();
    })
    .finally(() => _cpMostrarLoader(false));
}

// ─── Cerrar modal ──────────────────────────────────────────────────────
function _cpCerrarModal() {
    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'calendario-modal' }));
    _cpModalOpen = false;
    _cpIdProy    = null;
}

// ─── Sincronizar estado cuando Alpine cierra con Esc ──────────────────
window.addEventListener('close-modal', (e) => {
    if (e.detail !== 'calendario-modal') return;
    _cpModalOpen = false;
    _cpIdProy    = null;
});

// ─── Renderizar completo ───────────────────────────────────────────────
function _cpRenderizar(data) {
    document.getElementById('cp-nombre-proy').textContent  = data.nombre;
    document.getElementById('cp-cliente-proy').textContent = data.cliente ? `Cliente: ${data.cliente}` : '';
    document.getElementById('cp-fec-inicio').textContent   = _cpFechaLegible(data.fec_inicio);
    document.getElementById('cp-fec-fin-est').textContent  = _cpFechaLegible(data.fec_fin_est);
    document.getElementById('cp-dias-trabajo').textContent = data.dias_trabajo;

    document.getElementById('cp-leyenda').classList.remove('hidden');

    const contenedor = document.getElementById('cp-meses-contenedor');
    contenedor.innerHTML = '';

    // Conteo global para resumen
    const conteoGlobal = { laborable: 0, sabado: 0, domingo: 0, festivo: 0, no_laboral_global: 0, no_laborado: 0 };

    data.meses.forEach(mes => {
        conteoGlobal.laborable       += mes.dias.filter(d => d.tipo === 'laborable').length;
        conteoGlobal.sabado          += mes.dias.filter(d => d.tipo === 'sabado').length;
        conteoGlobal.domingo         += mes.dias.filter(d => d.tipo === 'domingo').length;
        conteoGlobal.festivo         += mes.dias.filter(d => d.tipo === 'festivo').length;
        conteoGlobal.no_laboral_global += mes.dias.filter(d => d.tipo === 'no_laboral_global').length;
        conteoGlobal.no_laborado     += mes.dias.filter(d => d.tipo === 'no_laborado').length;

        contenedor.appendChild(_cpRenderMes(mes));
    });

    _cpActualizarResumen(conteoGlobal);
    document.getElementById('cp-resumen').classList.remove('hidden');
}

// ─── Renderizar un mes ─────────────────────────────────────────────────
function _cpRenderMes(mes) {
    const wrapper = document.createElement('div');
    wrapper.className = 'cp-mes-wrapper';

    // Cabecera del mes
    const header = document.createElement('div');
    header.className   = 'cp-mes-header';
    header.textContent = mes.nombre;
    wrapper.appendChild(header);

    // Cabecera días semana
    const diasSemana = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'];
    const headerGrid = document.createElement('div');
    headerGrid.className = 'cp-semana-header';
    diasSemana.forEach(d => {
        const span = document.createElement('div');
        span.className   = 'cp-header-day';
        span.textContent = d;
        headerGrid.appendChild(span);
    });
    wrapper.appendChild(headerGrid);

    // Grilla
    const grid = document.createElement('div');
    grid.className = 'cp-grid';

    // Celdas vacías de offset
    for (let i = 0; i < mes.offset; i++) {
        const empty = document.createElement('div');
        empty.className = 'cp-day cp-empty';
        grid.appendChild(empty);
    }

    mes.dias.forEach(d => {
        grid.appendChild(_cpCrearCelda(d));
    });

    wrapper.appendChild(grid);
    return wrapper;
}

// ─── Crear celda de día ────────────────────────────────────────────────
function _cpCrearCelda(d) {
    const cell = document.createElement('div');

    // Clases base: tipo + estado
    cell.className = `cp-day cp-tipo-${d.tipo} cp-estado-${d.estado}`;

    // Número
    const num = document.createElement('span');
    num.className   = 'cp-day-num';
    num.textContent = d.day;
    cell.appendChild(num);

    // Nombre del día
    const nombre = document.createElement('span');
    nombre.className   = 'cp-day-name';
    nombre.textContent = d.dayName;
    cell.appendChild(nombre);

    // Etiqueta descriptiva
    const etiqueta = d.noLaboradoDetalle || d.festivoName || null;
    if (etiqueta) {
        const lbl = document.createElement('span');
        lbl.className   = 'cp-day-label';
        lbl.textContent = etiqueta;
        cell.appendChild(lbl);
    }

    // Botón marcar no laborado (pasado o hoy, editable, no ya marcado)
    if (d.editable) {

        const btn = document.createElement('button');
        btn.type = 'button';

        if (d.noLaborado) {

            btn.className = 'cp-btn-marcar text-red-600';
            btn.textContent = '🗑 Quitar';

            btn.onclick = (e) => {

                e.stopPropagation();

                _cpEliminarNoLaborado(d.date);
            };

        } else {

            btn.className = 'cp-btn-marcar';
            btn.textContent = '＋ No laborado';

            btn.onclick = (e) => {

                e.stopPropagation();

                _cpConfirmarNoLaborado(d.date, d.dayName);
            };
        }

        cell.appendChild(btn);
    }

    return cell;
}

// ─── Resumen pie ───────────────────────────────────────────────────────
function _cpActualizarResumen(c) {
    const sabMedia = c.sabado > 0 ? (c.sabado / 2) : 0;
    document.getElementById('cp-res-laborable').textContent     = c.laborable + (sabMedia > 0 ? ` + ${sabMedia}` : '');
    document.getElementById('cp-res-sabado').textContent        = c.sabado;
    document.getElementById('cp-res-domingo').textContent       = c.domingo;
    document.getElementById('cp-res-festivo').textContent       = c.festivo;
    document.getElementById('cp-res-no-lab-global').textContent = c.no_laboral_global;
    document.getElementById('cp-res-no-laborado').textContent   = c.no_laborado;

    document.getElementById('cp-row-no-lab-global').classList.toggle('hidden', c.no_laboral_global === 0);
    document.getElementById('cp-row-no-laborado').classList.toggle('hidden', c.no_laborado === 0);
}

// ─── Confirmar y guardar día no laborado ──────────────────────────────
function _cpConfirmarNoLaborado(fechaInicial, nombreDia) {

    Swal.fire({

        title: 'Registrar rango no laborado',

        html: `

            <div style="text-align:left;font-size:.9rem;">

                <label style="font-weight:600;">Fecha inicio</label>

                <input
                    type="date"
                    id="cp-fecha-inicio"
                    value="${fechaInicial}"
                    style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;margin-bottom:10px;"
                >

                <label style="font-weight:600;">Fecha fin</label>

                <input
                    type="date"
                    id="cp-fecha-fin"
                    value="${fechaInicial}"
                    style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;margin-bottom:12px;"
                >

                <label style="font-weight:600;">Motivo</label>

                <textarea
                    id="cp-swal-detalle"
                    maxlength="500"
                    placeholder="Describe el motivo"
                    style="width:100%;min-height:100px;padding:10px;border:1px solid #d1d5db;border-radius:8px;"
                ></textarea>

            </div>

        `,

        icon: 'question',

        showCancelButton: true,

        confirmButtonText: 'Guardar',

        cancelButtonText: 'Cancelar',

        confirmButtonColor: '#d97706',

        preConfirm: () => {

            const fechaInicio = document.getElementById('cp-fecha-inicio').value;
            const fechaFin    = document.getElementById('cp-fecha-fin').value;
            const detalle     = document.getElementById('cp-swal-detalle').value.trim();

            if (!fechaInicio || !fechaFin) {

                Swal.showValidationMessage('Debe seleccionar el rango.');

                return false;
            }

            if (fechaFin < fechaInicio) {

                Swal.showValidationMessage('La fecha fin no puede ser menor.');

                return false;
            }

            if (!detalle) {

                Swal.showValidationMessage('El motivo es obligatorio.');

                return false;
            }

            return {
                fecha_inicio: fechaInicio,
                fecha_fin: fechaFin,
                detalle
            };
        }

    }).then(result => {

        if (!result.isConfirmed) return;

        Swal.fire({
            title: 'Guardando...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading()
        });

        fetch('saveDiaNoLaborado', {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
            },

            body: JSON.stringify({
                id_proyecto: _cpIdProy,
                fecha_inicio: result.value.fecha_inicio,
                fecha_fin: result.value.fecha_fin,
                detalle: result.value.detalle
            }),

        })
        .then(async r => {

            const json = await r.json();

            if (!r.ok) {
                throw new Error(json.error || 'Error al guardar.');
            }

            return json;
        })
        .then(json => {

            Swal.fire({
                icon: 'success',
                title: '¡Guardado!',
                html: `
                    ${json.dias_guardados} días registrados.<br>
                    <small>Nueva fecha fin: <b>${_cpFechaLegible(json.nueva_fecha_fin)}</b></small>
                `,
                timer: 3000,
                showConfirmButton: false,
            }).then(() => {
                window.location.reload();
            });

        })
        .catch(err => {

            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message
            });

        });

    });
}

// ─── borra dia no laborado  ───────────────────────────────────────────────────────────
function _cpEliminarNoLaborado(fecha) {

    Swal.fire({

        title: '¿Quitar día no laborado?',

        text: _cpFechaLegible(fecha),

        icon: 'warning',

        showCancelButton: true,

        confirmButtonText: 'Sí, quitar',

        cancelButtonText: 'Cancelar',

        confirmButtonColor: '#dc2626',

    }).then(result => {

        if (!result.isConfirmed) return;

        fetch('deleteDiaNoLaborado', {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
            },

            body: JSON.stringify({
                id_proyecto: _cpIdProy,
                dia: fecha
            })

        })
        .then(async r => {

            const json = await r.json();

            if (!r.ok) {
                throw new Error(json.error || 'Error');
            }

            return json;
        })
        .then(() => {

            Swal.fire({
                icon: 'success',
                title: 'Eliminado',
                timer: 1800,
                showConfirmButton: false
            }).then(() => {
                window.location.reload();
            });

        })
        .catch(err => {

            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message
            });

        });

    });
}

// ─── Helpers ───────────────────────────────────────────────────────────
function _cpMostrarLoader(show) {
    const el = document.getElementById('cp-loading');
    if (el) el.style.display = show ? 'flex' : 'none';
}

function _cpLimpiarContenido() {
    const c = document.getElementById('cp-meses-contenedor');
    if (c) c.innerHTML = '';
    document.getElementById('cp-leyenda')?.classList.add('hidden');
    document.getElementById('cp-resumen')?.classList.add('hidden');
}

const _MESES_CP = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                    'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

function _cpFechaLegible(dateStr) {
    if (!dateStr) return '—';
    const [y, m, d] = dateStr.split('-').map(Number);
    return `${d} de ${_MESES_CP[m]} de ${y}`;
}

function exportarModalAPdf() {
    const nombreProyecto = document.getElementById('cp-nombre-proy')?.innerText.trim() || 'Proyecto';
    const fecInicio      = document.getElementById('cp-fec-inicio')?.innerText.trim()  || '—';
    const fecFinEst      = document.getElementById('cp-fec-fin-est')?.innerText.trim() || '—';
    const diasTrabajo    = document.getElementById('cp-dias-trabajo')?.innerText.trim()|| '—';
    const fechaExport    = new Date().toLocaleDateString('es-CO', { year:'numeric', month:'long', day:'numeric' });

    // Crear wrapper temporal que el @media print va a mostrar
    const wrapper = document.createElement('div');
    wrapper.id = 'pdf-print-wrapper';
    wrapper.style.display = 'none'; // oculto en pantalla, visible solo al imprimir

    const cfg = window.AESCALA_CONFIG || {};

    // En el header del PDF:
    wrapper.innerHTML = `
        <div id="pdf-print-header">
            <img src="${cfg.logo || '/img/logo.png'}" alt="${cfg.razon || 'AESCALA'}">
            <div id="pdf-print-header-info">
                <strong>${cfg.razon }</strong>
                NIT: ${cfg.nit || '—'} &nbsp;|&nbsp; ${cfg.tel || ''}<br>
                ${cfg.direccion || ''} &nbsp;|&nbsp; ${cfg.ciudad || ''}<br>
                Proyecto: <b style="color:#E8450A;">${nombreProyecto}</b> &nbsp;|&nbsp; ${fechaExport}
            </div>
        </div>
    `;

    // Mover el panel del modal al wrapper (temporalmente)
    const panel = document.getElementById('cal-proy-panel');
    const panelParent = panel.parentNode;
    const panelNextSibling = panel.nextSibling;

    wrapper.appendChild(panel);
    document.body.appendChild(wrapper);

    // Imprimir
    window.print();

    // Restaurar el panel a su lugar original después de imprimir
    const afterPrint = () => {
        panelParent.insertBefore(panel, panelNextSibling);
        document.body.removeChild(wrapper);
        window.removeEventListener('afterprint', afterPrint);
    };

    window.addEventListener('afterprint', afterPrint);
}

function abrirOtrosiFirmados(otrosiList, nombreProyecto) {
    const titulo = document.getElementById('otrosiModalTitle');
    const lista  = document.getElementById('otrosiModalList');

    titulo.textContent = 'Otrosí Firmados — ' + (nombreProyecto || '');
    lista.innerHTML = '';

    if (!otrosiList || otrosiList.length === 0) {
        lista.innerHTML = `
            <div class="text-center py-6 text-gray-400">
                <p class="text-sm">No hay otrosí firmados.</p>
            </div>
        `;
    } else {
        otrosiList.forEach(o => {
            const fecha = o.fecha_firma ? String(o.fecha_firma).split(' ')[0] : '--';
            const btn = document.createElement('a');
            btn.href = o.urlPdf;
            btn.target = '_blank';
            btn.rel = 'noopener';
            btn.className = 'flex items-center justify-between gap-3 w-full px-4 py-3 rounded-lg bg-slate-700 hover:bg-slate-800 text-white transition-colors shadow-sm';
            btn.innerHTML = `
                <span class="flex items-center gap-2">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 7h1v12a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h11.5M7 14h6m-6 3h6m0-10h.5m-.5 3h.5M7 7h3v3H7V7Z"/>
                    </svg>
                    <span class="font-medium">Otrosí N° ${o.numero}</span>
                </span>
                <span class="text-xs opacity-90">${fecha}</span>
            `;
            lista.appendChild(btn);
        });
    }

    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'otrosiFirmados-modal' }));
}