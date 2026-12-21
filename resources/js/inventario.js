document.addEventListener("DOMContentLoaded", () => {
    if (window.__inventarioAutomaticoInit) return;
    window.__inventarioAutomaticoInit = true;

    const listbox = document.getElementById("listboxCompras");
    const infoCompra = document.getElementById("infoCompra");
    const contenedorLotes = document.getElementById("contenedorLotes");
    const btnGuardar = document.getElementById("btnGuardarInventario");

    let currentCompraId = null;
    let lotes = {};
    let piezasVisuales = {}; // Grupos de piezas indexados por loteKey (id_compra_producto)
    let draftData = null; // Estado del borrador normalizado desde el servidor
    let idBorrador = null;

    // ============================
    // 1. SELECCIONAR COMPRA
    // ============================
    if (listbox) {
        listbox.addEventListener("change", async () => {
            currentCompraId = listbox.value;
            if (!currentCompraId) return;

            contenedorLotes.innerHTML = "<p>Cargando detalle...</p>";

            const res = await fetch(`/inventario/compra/${currentCompraId}/detalle`);
            const data = await res.json();

            if (!data.success) {
                alert(data.message);
                return;
            }

            // Mostrar información general de la compra
            infoCompra.innerHTML = `
                <div><strong>Factura:</strong> ${data.compra.Numero_Factura}</div>
                <div><strong>Proveedor:</strong> ${data.compra.Proveedor}</div>
                <div><strong>Empresa:</strong> ${data.compra.Empresa}</div>
                <div><strong>Emisión:</strong> ${data.compra.Fecha_EmisionF}</div>
                <div><strong>Ingreso:</strong> ${data.compra.Fecha_Ingreso}</div>
            `;

            // Resetear estructura en memoria
            lotes = {};
            piezasVisuales = {};
            contenedorLotes.innerHTML = "";
            draftData = data.borrador;
            idBorrador = data.id_borrador;

            const btnRestaurar = document.getElementById("btnRestaurarBorrador");
            if (draftData && btnRestaurar) {
                btnRestaurar.style.display = "flex";
            } else if (btnRestaurar) {
                btnRestaurar.style.display = "none";
            }

            // Contar apariciones locales por idProductos por si el backend no enviara Aparicion_Total
            const conteoProd = {};
            data.detalle.forEach(p => {
                conteoProd[p.idProductos] = (conteoProd[p.idProductos] || 0) + 1;
            });
            const indiceActualProd = {};

            // Generar una tarjeta independiente por cada renglón de compra_producto
            data.detalle.forEach((prod, index) => {
                indiceActualProd[prod.idProductos] = (indiceActualProd[prod.idProductos] || 0) + 1;
                const aparicionIndice = prod.Aparicion_Indice || indiceActualProd[prod.idProductos];
                const aparicionTotal = prod.Aparicion_Total || conteoProd[prod.idProductos] || 1;
                generarTarjeta(prod, index + 1, aparicionIndice, aparicionTotal);
            });
        });
    }

    // ============================
    // 2. GENERAR TARJETA DE LOTE (POR RENGLÓN DE COMPRA)
    // ============================
    function generarTarjeta(prod, correlativoFallback, aparicionIndice, aparicionTotal) {
        const loteKey = String(prod.loteKey || prod.idCompraProducto || `${prod.idProductos}_${aparicionIndice}`);
        const codigoLote = prod.Codigo_Lote_Sugerido || ("L" + String(correlativoFallback).padStart(5, "0"));
        const metrosTotales = parseFloat(prod.Cantidad_Total_Metros) || 0;
        const librasTotales = parseFloat(prod.Peso_Total_Libras) || 0;
        const relacionLbM = metrosTotales > 0 ? (librasTotales / metrosTotales) : 0;

        piezasVisuales[loteKey] = [];

        lotes[loteKey] = {
            Lote_Key: loteKey,
            Id_Compra_Producto: prod.idCompraProducto || null,
            Id_Productos: prod.idProductos,
            Codigo_Producto: prod.Codigo,
            Codigo: codigoLote,
            Fecha_Ingreso: new Date().toISOString().substring(0, 10),
            Peso_Total_Libras: librasTotales,
            Cantidad_Total_Metros: metrosTotales,
            Relacion_Cantidad_Peso: relacionLbM,
            Total_Piezas: 0,
            tieneError: false
        };

        // Etiqueta distintiva cuando una misma medida viene en 2 o más partidas/facturas de la compra
        let badgePartidaHtml = "";
        if (aparicionTotal > 1) {
            const kgTxt = prod.Peso_KG
                ? `${Number(prod.Peso_KG).toLocaleString("en-US", { maximumFractionDigits: 2 })} KG`
                : "";
            const precioEur = parseFloat(prod.Precio_KG_EUR) || 0;
            const precioUsd = parseFloat(prod.Precio_KG_USD) || 0;
            const precioTxt = precioEur > 0
                ? `€ ${precioEur.toFixed(2)}/kg`
                : (precioUsd > 0 ? `$ ${precioUsd.toFixed(2)}/kg` : "");
            const detallePartida = [kgTxt, precioTxt].filter(Boolean).join(" • ");

            badgePartidaHtml = `
                <span style="background: #064e3b; color: #34d399; padding: 2px 9px; border-radius: 4px; font-size: 0.75em; border: 1px solid #059669; font-weight: 700;">
                    PARTIDA ${aparicionIndice}/${aparicionTotal}${detallePartida ? " • " + detallePartida : ""}
                </span>
            `;
        }

        const html = `
        <div class="form-lote" data-key="${loteKey}" data-id="${prod.idProductos}" style="background-color: #1a1a1a; border: 1px solid #333; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <h4 style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin: 0 0 15px 0; color: #fff;">
                <span>${prod.Codigo} - ${prod.Descripcion}</span>

                <span style="display: inline-flex; flex-wrap: wrap; gap: 6px; margin-left: 6px;">
                    <span style="background: #1e3a8a; color: #60a5fa; padding: 2px 8px; border-radius: 4px; font-size: 0.75em; border: 1px solid #1e40af;">
                        ${prod.Milimetros} MM
                    </span>
                    <span style="background: #78350f; color: #fbbf24; padding: 2px 8px; border-radius: 4px; font-size: 0.75em; border: 1px solid #92400e;">
                        ${prod.Pulgadas} PULG
                    </span>
                    ${badgePartidaHtml}
                </span>
            </h4>

            <div class="grid-lote" style="background-color: #141414; border: 1px solid #333;">
                <div>
                    <label>Código de lote</label>
                    <input type="text" class="codigo-lote" data-key="${loteKey}" id="codigoLote_${loteKey}" value="${codigoLote}">
                </div>
                <div>
                    <label>Fecha ingreso</label>
                    <input type="date" id="fechaLote_${loteKey}" value="${lotes[loteKey].Fecha_Ingreso}" readonly>
                </div>
                <div>
                    <label>Total piezas</label>
                    <input type="text" id="total_${loteKey}" value="0" readonly>
                </div>
                <div>
                    <label>Peso total (lb)</label>
                    <input type="text" value="${librasTotales}" readonly>
                </div>
                <div>
                    <label>Metros totales</label>
                    <input type="text" value="${metrosTotales}" readonly>
                </div>
                <div>
                    <label>Relación lb/m</label>
                    <input type="text" value="${relacionLbM.toFixed(6)}" readonly>
                </div>
            </div>

            <div class="tabla-piezas-container">
                <h5>Piezas del lote</h5>
                <table class="tabla-piezas">
                    <thead>
                        <tr>
                            <th width="10%">Cant.</th>
                            <th width="20%">Rango Códigos</th>
                            <th width="20%">Longitud (m)</th>
                            <th width="20%">Peso Total (lb)</th>
                            <th width="10%">Acción</th>
                        </tr>
                    </thead>
                    <tbody id="tbody_${loteKey}"></tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Total</th>
                            <th id="totMet_${loteKey}">0.00</th>
                            <th id="totLb_${loteKey}">0.00</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
                <button type="button" class="btn-agregar-pieza" data-key="${loteKey}">
                    ➕ Agregar grupo de piezas
                </button>
            </div>
        </div>
        `;

        // Fallback únicamente si el servidor no envió Codigo_Lote_Sugerido
        if (!prod.Codigo_Lote_Sugerido) {
            const offset = Math.max(0, (aparicionIndice || 1) - 1);
            fetch(`/inventario/producto/${prod.idProductos}/siguiente-lote?offset=${offset}`)
                .then(res => res.json())
                .then(data => {
                    const inputReal = document.getElementById(`codigoLote_${loteKey}`);
                    if (inputReal && data.codigo) {
                        inputReal.value = data.codigo;
                        lotes[loteKey].Codigo = data.codigo;
                    }
                })
                .catch(() => {});
        }

        contenedorLotes.insertAdjacentHTML("beforeend", html);
    }

    // Sincronizar cambios manuales en el input "Código de lote"
    document.addEventListener("input", (e) => {
        if (e.target && e.target.classList && e.target.classList.contains("codigo-lote")) {
            const loteKey = e.target.dataset.key;
            if (loteKey && lotes[loteKey]) {
                lotes[loteKey].Codigo = e.target.value.trim();
            }
        }
    });

    // ============================
    // 3. AGREGAR / ELIMINAR PIEZAS POR LOTE
    // ============================
    document.addEventListener("click", (e) => {
        const btnAgregar = e.target.closest(".btn-agregar-pieza");
        if (btnAgregar) {
            const loteKey = btnAgregar.dataset.key;
            agregarPieza(loteKey);
            return;
        }

        const btnEliminar = e.target.closest(".btn-eliminar-pieza");
        if (btnEliminar) {
            const loteKey = btnEliminar.dataset.key;
            const index = parseInt(btnEliminar.dataset.index, 10);
            eliminarPieza(loteKey, index);
        }
    });

    function recalcularRangosVisuales(loteKey) {
        let acumulado = 0;
        (piezasVisuales[loteKey] || []).forEach(grupo => {
            const inicio = acumulado + 1;
            const fin = acumulado + grupo.Cantidad;
            acumulado = fin;
            grupo.CodigoVisual = grupo.Cantidad === 1
                ? `${String(inicio).padStart(3, "0")}`
                : `${String(inicio).padStart(3, "0")} - ${String(fin).padStart(3, "0")}`;
        });
    }

    function agregarPieza(loteKey) {
        if (!lotes[loteKey]) return;

        // 1. Preguntamos Cantidad
        const cantidadStr = prompt("¿Cuántas piezas de esta medida?", "1");
        if (!cantidadStr) return;

        const cantidad = parseInt(cantidadStr, 10);
        if (isNaN(cantidad) || cantidad <= 0) {
            alert("La cantidad debe ser mayor a 0");
            return;
        }

        // 2. Preguntamos Longitud
        const metrosStr = prompt(`Ingrese la longitud (metros) para estas ${cantidad} piezas:`);
        if (!metrosStr || isNaN(metrosStr)) return;

        const metrosUnitarios = parseFloat(metrosStr);
        if (metrosUnitarios <= 0) {
            alert("La longitud en metros debe ser mayor a 0");
            return;
        }

        const relacion = lotes[loteKey].Relacion_Cantidad_Peso;
        const pesoUnitario = relacion * metrosUnitarios;
        const pesoTotalGrupo = pesoUnitario * cantidad;

        piezasVisuales[loteKey].push({
            CodigoVisual: "",
            Cantidad: cantidad,
            MetrosUnitario: metrosUnitarios,
            PesoTotal: pesoTotalGrupo,
            PesoUnitario: pesoUnitario
        });

        recalcularRangosVisuales(loteKey);
        actualizarTabla(loteKey);
    }

    function eliminarPieza(loteKey, index) {
        if (!piezasVisuales[loteKey]) return;
        piezasVisuales[loteKey].splice(index, 1);
        recalcularRangosVisuales(loteKey);
        actualizarTabla(loteKey);
    }

    function actualizarTabla(loteKey) {
        const tbody = document.getElementById(`tbody_${loteKey}`);
        if (!tbody || !lotes[loteKey]) return;
        tbody.innerHTML = "";

        let totalMetGlobal = 0;
        let totalLbGlobal = 0;
        let conteoPiezasFisicas = 0;

        (piezasVisuales[loteKey] || []).forEach((p, i) => {
            const metrosTotalesFila = p.MetrosUnitario * p.Cantidad;

            totalMetGlobal += metrosTotalesFila;
            totalLbGlobal += p.PesoTotal;
            conteoPiezasFisicas += p.Cantidad;

            tbody.insertAdjacentHTML("beforeend", `
                <tr>
                    <td style="font-weight:bold; color:#4ade80;">${p.Cantidad}</td>
                    <td>${p.CodigoVisual}</td>
                    <td>${Number(p.MetrosUnitario).toFixed(4)}</td>
                    <td>${Number(p.PesoTotal).toFixed(4)}</td>
                    <td>
                        <button type="button" class="btn-eliminar-pieza" data-key="${loteKey}" data-index="${i}">❌</button>
                    </td>
                </tr>
            `);
        });

        // Totales visuales
        const celdaMetros = document.getElementById(`totMet_${loteKey}`);
        const celdaLibras = document.getElementById(`totLb_${loteKey}`);
        const inputTotalPiezas = document.getElementById(`total_${loteKey}`);

        if (celdaLibras) celdaLibras.textContent = totalLbGlobal.toFixed(4);
        if (inputTotalPiezas) inputTotalPiezas.value = conteoPiezasFisicas;
        lotes[loteKey].Total_Piezas = conteoPiezasFisicas;

        // Validación (Rojo/Naranja/Verde)
        const maxMetros = lotes[loteKey].Cantidad_Total_Metros;
        if (!celdaMetros) return;

        if (Math.abs(totalMetGlobal - maxMetros) > 0.05) {
            celdaMetros.style.fontWeight = "bold";
            const diferencia = totalMetGlobal - maxMetros;
            if (diferencia < 0) {
                celdaMetros.style.setProperty("color", "#f59e0b", "important"); // Naranja (Faltan)
                celdaMetros.textContent = `${totalMetGlobal.toFixed(4)} (Faltan: ${Math.abs(diferencia).toFixed(4)})`;
            } else {
                celdaMetros.style.setProperty("color", "#ff4444", "important"); // Rojo (Sobran)
                celdaMetros.textContent = `${totalMetGlobal.toFixed(4)} (Sobran: ${diferencia.toFixed(4)})`;
            }
            lotes[loteKey].tieneError = true;
        } else {
            celdaMetros.style.setProperty("color", "#4ade80", "important"); // Verde brillante
            celdaMetros.style.fontWeight = "bold";
            celdaMetros.textContent = totalMetGlobal.toFixed(4) + " ✔️";
            lotes[loteKey].tieneError = false;
        }
    }

    // ============================
    // 4. GUARDAR INVENTARIO
    // ============================
    if (btnGuardar) {
        btnGuardar.addEventListener("click", async () => {
            if (!currentCompraId) {
                alert("Seleccione una compra.");
                return;
            }

            // Sincronizar códigos de lote desde los inputs antes de validar
            for (const [loteKey, infoLote] of Object.entries(lotes)) {
                const inputCod = document.getElementById(`codigoLote_${loteKey}`);
                if (inputCod) {
                    infoLote.Codigo = inputCod.value.trim();
                }
            }

            // 1. Validaciones
            const hayErrores = Object.values(lotes).some(l => l.tieneError === true);
            if (hayErrores) {
                console.warn("⚠️ Hay lotes con diferencias de metros. Se guardará con el faltante/sobrante calculado.");
            }

            const lotesVacios = Object.values(lotes).some(l => l.Total_Piezas === 0);
            if (lotesVacios) {
                alert("⚠️ Todos los lotes deben tener piezas asignadas.");
                return;
            }

            // Validar que no haya dos lotes del mismo producto con el mismo código de lote
            const codigosPorProducto = {};
            for (const l of Object.values(lotes)) {
                const pid = String(l.Id_Productos);
                const codNorm = String(l.Codigo || "").trim().toUpperCase();
                if (!codNorm) {
                    alert(`⚠️ El producto ${l.Codigo_Producto} tiene un código de lote vacío.`);
                    return;
                }
                if (!codigosPorProducto[pid]) {
                    codigosPorProducto[pid] = new Set();
                }
                if (codigosPorProducto[pid].has(codNorm)) {
                    alert(`⚠️ El producto ${l.Codigo_Producto} tiene el código de lote "${l.Codigo}" repetido en más de una partida. Asigne códigos distintos (ej. L00002 y L00003).`);
                    return;
                }
                codigosPorProducto[pid].add(codNorm);
            }

            // 2. Preparación de piezas explotadas por loteKey
            const piezasParaEnviar = {};

            for (const [loteKey, grupos] of Object.entries(piezasVisuales)) {
                const infoLote = lotes[loteKey];
                if (!infoLote) continue;

                piezasParaEnviar[loteKey] = [];
                let contadorCorrelativo = 1;

                grupos.forEach(grupo => {
                    for (let i = 0; i < grupo.Cantidad; i++) {
                        const codigoCompleto = `${infoLote.Codigo_Producto}-${infoLote.Codigo}-${String(contadorCorrelativo).padStart(3, "0")}`;

                        piezasParaEnviar[loteKey].push({
                            Codigo: codigoCompleto,
                            Cantidad_Metros_Inicial: grupo.MetrosUnitario,
                            Peso_Libras_Inicial: grupo.PesoUnitario,
                        });

                        contadorCorrelativo++;
                    }
                });
            }

            // 3. Enviar lotes y piezas al servidor
            const formData = new FormData();
            formData.append("id_compra", currentCompraId);
            formData.append("lotes", JSON.stringify(Object.values(lotes)));
            formData.append("piezas", JSON.stringify(piezasParaEnviar));

            try {
                const res = await fetch("/inventario/automatico/guardar", {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: formData
                });

                const data = await res.json();

                if (data.success) {
                    if (typeof window.procesarCostosFinancieros === "function") {
                        window.procesarCostosFinancieros();
                    } else {
                        alert(data.message);
                        location.reload();
                    }
                } else {
                    alert(data.message || "Error al guardar");
                }
            } catch (error) {
                console.error(error);
                alert("Error de conexión al guardar.");
            }
        });
    }

    // ============================
    // 5. BORRADORES
    // ============================
    const btnGuardarBorrador = document.getElementById("btnGuardarBorrador");
    if (btnGuardarBorrador) {
        btnGuardarBorrador.addEventListener("click", async () => {
            if (!currentCompraId) {
                alert("Seleccione una compra primero.");
                return;
            }

            // Sincronizar códigos de lote editados manualmente
            for (const [loteKey, infoLote] of Object.entries(lotes)) {
                const inputCod = document.getElementById(`codigoLote_${loteKey}`);
                if (inputCod) {
                    infoLote.Codigo = inputCod.value.trim();
                }
            }

            try {
                btnGuardarBorrador.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';
                btnGuardarBorrador.disabled = true;

                const res = await fetch("/inventario/borrador/guardar", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": window.csrfToken
                    },
                    body: JSON.stringify({
                        id_compra: currentCompraId,
                        lotes: JSON.stringify(lotes),
                        piezasVisuales: JSON.stringify(piezasVisuales)
                    })
                });

                const data = await res.json();
                if (data.success) {
                    Swal.fire("¡Borrador guardado!", "Puedes continuar más tarde.", "success");
                    idBorrador = data.id_borrador;
                    draftData = {
                        version_esquema: 2,
                        lotes: JSON.parse(JSON.stringify(lotes)),
                        piezasVisuales: JSON.parse(JSON.stringify(piezasVisuales))
                    };
                } else {
                    Swal.fire("Error", data.message, "error");
                }
            } catch (err) {
                Swal.fire("Error", err.message, "error");
            } finally {
                btnGuardarBorrador.innerHTML = '<i class="fa-solid fa-file-lines"></i> Borrador';
                btnGuardarBorrador.disabled = false;
            }
        });
    }

    const btnRestaurarBorrador = document.getElementById("btnRestaurarBorrador");
    if (btnRestaurarBorrador) {
        btnRestaurarBorrador.addEventListener("click", () => {
            if (!draftData) return;

            Swal.fire({
                title: "¿Restaurar borrador?",
                text: "Se sobreescribirán las piezas que hayas agregado ahora.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#0ea5e9",
                cancelButtonColor: "#4b5563",
                confirmButtonText: "Sí, restaurar",
                background: "#1a1a1a",
                color: "#ddd"
            }).then((result) => {
                if (result.isConfirmed) {
                    const lotesGuardados = draftData.lotes || {};
                    const piezasGuardadas = draftData.piezasVisuales || {};

                    for (const [loteKey, loteActual] of Object.entries(lotes)) {
                        const lDraft = lotesGuardados[loteKey];
                        if (lDraft) {
                            if (lDraft.Codigo) {
                                loteActual.Codigo = lDraft.Codigo;
                                const inputCod = document.getElementById(`codigoLote_${loteKey}`);
                                if (inputCod) inputCod.value = lDraft.Codigo;
                            }
                            if (lDraft.Fecha_Ingreso) {
                                loteActual.Fecha_Ingreso = lDraft.Fecha_Ingreso;
                                const inputFecha = document.getElementById(`fechaLote_${loteKey}`);
                                if (inputFecha) inputFecha.value = lDraft.Fecha_Ingreso;
                            }
                        }

                        piezasVisuales[loteKey] = Array.isArray(piezasGuardadas[loteKey])
                            ? JSON.parse(JSON.stringify(piezasGuardadas[loteKey]))
                            : [];

                        recalcularRangosVisuales(loteKey);
                        actualizarTabla(loteKey);
                    }

                    btnRestaurarBorrador.style.display = "none";
                    Swal.fire({
                        title: "Restaurado",
                        text: "El borrador ha sido cargado con éxito.",
                        icon: "success",
                        background: "#1a1a1a",
                        color: "#ddd"
                    });
                }
            });
        });
    }
});
