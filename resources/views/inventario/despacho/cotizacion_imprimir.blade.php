<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cotización {{ $orden->numero_orden }} - {{ $empresa->nombre ?? 'Acerosal' }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #DD101E;
            --primary-dark: #0f172a;
            --accent: #f59e0b;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --bg-light: #f8fafc;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        body {
            background-color: #f1f5f9;
            color: var(--text-dark);
            font-size: 13px;
            line-height: 1.5;
        }

        /* BARRA SUPERIOR DE ACCIONES (SOLO PANTALLA) */
        .actions-bar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #0f172a;
            color: white;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .actions-bar .title {
            font-size: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .actions-bar .buttons {
            display: flex;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-print {
            background-color: #10b981;
            color: white;
        }
        .btn-print:hover { background-color: #059669; }

        .btn-close {
            background-color: #475569;
            color: white;
        }
        .btn-close:hover { background-color: #334155; }

        /* HOJA DE COTIZACIÓN */
        .page-container {
            max-width: 900px;
            margin: 25px auto;
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border);
        }

        /* HEADER DEL DOCUMENTO */
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 24px;
            border-bottom: 2px solid var(--primary);
            margin-bottom: 24px;
        }

        .company-info {
            flex: 1;
        }

        .company-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 6px;
        }

        .company-logo-img {
            max-height: 70px;
            max-width: 260px;
            object-fit: contain;
            display: block;
        }

        .company-tagline {
            font-size: 11px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .company-details {
            font-size: 11px;
            color: var(--text-muted);
            line-height: 1.6;
            margin-top: 6px;
        }

        .quote-box {
            text-align: right;
            min-width: 260px;
        }

        .quote-title {
            font-size: 24px;
            font-weight: 900;
            color: var(--primary-dark);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .quote-number {
            font-size: 16px;
            font-weight: 700;
            color: #d97706;
            margin-top: 2px;
        }

        .quote-meta {
            margin-top: 10px;
            font-size: 12px;
            color: var(--text-dark);
            background: var(--bg-light);
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px solid var(--border);
            display: inline-block;
            text-align: right;
        }

        .quote-meta div {
            margin-bottom: 3px;
        }

        /* TARJETAS DE CLIENTE Y VENDEDOR */
        .info-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .info-card {
            background: var(--bg-light);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 14px 16px;
        }

        .info-card-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--primary);
            border-bottom: 1px solid var(--border);
            padding-bottom: 6px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .info-row {
            display: flex;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .info-row .label {
            width: 100px;
            color: var(--text-muted);
            font-weight: 600;
            flex-shrink: 0;
        }

        .info-row .value {
            color: var(--text-dark);
            font-weight: 500;
            word-break: break-word;
        }

        /* TABLA DE PRODUCTOS */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 12px;
        }

        .items-table th {
            background-color: var(--primary);
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
            padding: 10px 8px;
            border: 1px solid var(--primary);
        }

        .items-table td {
            padding: 9px 8px;
            border: 1px solid var(--border);
            vertical-align: middle;
        }

        .items-table tbody tr:nth-child(even) {
            background-color: #fafbfd;
        }

        .items-table .text-center { text-align: center; }
        .items-table .text-end { text-align: right; }
        .items-table .text-start { text-align: left; }

        .prod-title {
            font-weight: 700;
            color: var(--primary-dark);
            font-size: 12px;
        }

        .prod-specs {
            color: #d97706;
            font-size: 11px;
            font-weight: 600;
        }

        .prod-sub {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* RESUMEN Y TOTALES */
        .summary-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 25px;
            margin-top: 15px;
        }

        .terms-box {
            font-size: 11px;
            color: var(--text-muted);
            line-height: 1.6;
            background: #fffdf5;
            border: 1px solid #fef3c7;
            border-radius: 6px;
            padding: 14px 16px;
        }

        .terms-box h6 {
            color: #92400e;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .terms-box ul {
            padding-left: 18px;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .totals-table td {
            padding: 8px 12px;
            border-bottom: 1px solid var(--border);
        }

        .totals-table .label {
            color: var(--text-muted);
            font-weight: 600;
            text-align: right;
        }

        .totals-table .value {
            text-align: right;
            font-weight: 700;
            color: var(--text-dark);
            width: 130px;
        }

        .totals-table .grand-total td {
            background-color: #f8fafc;
            border-top: 2px solid var(--primary);
            border-bottom: 2px solid var(--primary);
            font-size: 16px;
            font-weight: 900;
            color: var(--primary);
            padding: 12px;
        }

        /* SECCIÓN DE FIRMAS */
        .signatures {
            margin-top: 50px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            text-align: center;
        }

        .sign-line {
            border-top: 1px solid #94a3b8;
            padding-top: 8px;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        /* PIE DE PÁGINA */
        .doc-footer {
            margin-top: 35px;
            padding-top: 15px;
            border-top: 1px solid var(--border);
            text-align: center;
            font-size: 10px;
            color: var(--text-muted);
        }

        /* REGLAS DE IMPRESIÓN */
        @media print {
            html, body {
                height: auto !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                background: white !important;
                color: black !important;
                font-size: 11px;
                overflow: visible !important;
            }

            .actions-bar {
                display: none !important;
            }

            .page-container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                page-break-after: avoid !important;
                break-after: avoid !important;
            }

            .doc-header {
                padding-bottom: 14px !important;
                margin-bottom: 14px !important;
            }

            .info-section {
                margin-bottom: 16px !important;
            }

            .items-table {
                margin-bottom: 16px !important;
            }

            .summary-section {
                margin-bottom: 18px !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .signatures {
                margin-top: 30px !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .doc-footer {
                margin-top: 18px !important;
                padding-top: 10px !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .items-table th {
                background-color: #f1f5f9 !important;
                color: #0f172a !important;
                border: 1px solid #cbd5e1 !important;
            }

            .items-table td {
                border: 1px solid #cbd5e1 !important;
            }

            .items-table tbody tr:nth-child(even) {
                background-color: transparent !important;
            }

            .totals-table .grand-total td {
                background-color: #f1f5f9 !important;
                color: #000 !important;
            }

            .terms-box {
                background: transparent !important;
                border: 1px solid #cbd5e1 !important;
                color: #334155 !important;
            }

            @page {
                size: letter;
                margin: 1cm;
            }
        }
    </style>
</head>
<body>

    {{-- BARRA SUPERIOR (SOLO PANTALLA) --}}
    <div class="actions-bar">
        <div class="title">
            <i class="fa-solid fa-file-invoice-dollar" style="color: #f59e0b;"></i>
            <span>Cotización Valorizada #{{ $orden->numero_orden }}</span>
        </div>
        <div class="buttons">
            <button onclick="window.print()" class="btn btn-print">
                <i class="fa-solid fa-print"></i> Imprimir Cotización
            </button>
            <button onclick="window.close()" class="btn btn-close">
                <i class="fa-solid fa-xmark"></i> Cerrar
            </button>
        </div>
    </div>

    {{-- CONTENEDOR DE LA PÁGINA IMPRIMIBLE --}}
    <div class="page-container">

        {{-- ENCABEZADO --}}
        <div class="doc-header">
            <div class="company-info">
                <div class="company-brand">
                    @php
                        $idEmpresaLogo = intval($empresa->id_empresa ?? ($orden->id_empresa ?? session('idEmpresa')));
                        $rutaLogoCot = !empty($empresa->logo) ? $empresa->logo : (($idEmpresaLogo === 2) ? 'images/logo_empresa2.jpg' : 'images/logo.png');
                        $logoUrl = asset($rutaLogoCot);
                    @endphp
                    <img class="company-logo-img" src="{{ $logoUrl }}" alt="{{ $empresa->nombre ?? 'Acerosal' }}">
                </div>
                @if(empty($empresa) || ($empresa->id_empresa ?? 1) == 1 || (isset($empresa->nombre) && stripos($empresa->nombre, 'acero') !== false))
                    <div class="company-tagline">Calidad que se puede comprobar</div>
                @endif
                <div class="company-details">
                    <strong>{{ $empresa->razon_social ?? ($empresa->nombre ?? 'ACEROSAL S.A. DE C.V.') }}</strong><br>
                    @if(!empty($empresa->nit)) NIT: {{ $empresa->nit }} &nbsp;|&nbsp; @endif
                    @if(!empty($empresa->nrc)) NRC: {{ $empresa->nrc }}<br>@endif
                    @if(!empty($empresa->direccion)) {{ $empresa->direccion }}<br>@endif
                    @if(!empty($empresa->telefono)) Tel: {{ $empresa->telefono }} &nbsp;|&nbsp; @endif
                    @if(!empty($empresa->correo_contacto)) Correo: {{ $empresa->correo_contacto }} @endif
                </div>
            </div>

            <div class="quote-box">
                <div class="quote-title">COTIZACIÓN</div>
                <div class="quote-number"># {{ $orden->numero_orden }}</div>
                <div class="quote-meta">
                    <div><strong>Fecha:</strong> {{ \Carbon\Carbon::parse($orden->fecha)->format('d/m/Y') }}</div>
                    <div><strong>Vigencia:</strong> 8 Días</div>
                    <div><strong>Moneda:</strong> Dólares (USD $)</div>
                </div>
            </div>
        </div>

        {{-- DATOS DEL CLIENTE Y ASESOR --}}
        <div class="info-grid">
            <div class="info-card">
                <div class="info-card-title">
                    <i class="fa-solid fa-user"></i> Datos del Cliente
                </div>
                <div class="info-row">
                    <span class="label">Cliente:</span>
                    <span class="value"><strong>{{ $orden->cliente->nombre ?? 'Consumidor Final' }}</strong></span>
                </div>
                @if(!empty($orden->cliente->documento) || !empty($orden->cliente->nit))
                    <div class="info-row">
                        <span class="label">Doc / NIT:</span>
                        <span class="value">{{ $orden->cliente->documento ?? $orden->cliente->nit }}</span>
                    </div>
                @endif
                @if(!empty($orden->cliente->telefono))
                    <div class="info-row">
                        <span class="label">Teléfono:</span>
                        <span class="value">{{ $orden->cliente->telefono }}</span>
                    </div>
                @endif
                @if(!empty($orden->cliente->correo))
                    <div class="info-row">
                        <span class="label">Correo:</span>
                        <span class="value">{{ $orden->cliente->correo }}</span>
                    </div>
                @endif
                @if(!empty($orden->cliente->direccion))
                    <div class="info-row">
                        <span class="label">Dirección:</span>
                        <span class="value">{{ $orden->cliente->direccion }}</span>
                    </div>
                @endif
                @php
                    $tipoRaw = strtoupper(trim((string)($orden->cliente->tipo_contribuyente ?? 'O')));
                    $esGranContribuyente = in_array($tipoRaw, ['G', '1']);
                @endphp
                <div class="info-row">
                    <span class="label">Contribuyente:</span>
                    <span class="value">
                        @if($esGranContribuyente)
                            <span style="background-color: #DD101E; color: #ffffff; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 11px;">
                                <i class="fa-solid fa-building me-1"></i> Gran Contribuyente
                            </span>
                        @elseif(in_array($tipoRaw, ['M', '2']))
                            Mediano Contribuyente
                        @elseif(in_array($tipoRaw, ['P', '3']))
                            Pequeño Contribuyente
                        @else
                            Otros Contribuyentes
                        @endif
                    </span>
                </div>
            </div>

            <div class="info-card">
                <div class="info-card-title">
                    <i class="fa-solid fa-handshake"></i> Datos de la Oferta
                </div>
                <div class="info-row">
                    <span class="label">Asesor Comercial:</span>
                    <span class="value">{{ $orden->vendedor->nombre ?? 'Ventas' }} {{ $orden->vendedor->apellidos ?? '' }}</span>
                </div>
                <div class="info-row">
                    <span class="label">Condición:</span>
                    <span class="value">Precios sin IVA incluido</span>
                </div>
                <div class="info-row">
                    <span class="label">Estado:</span>
                    <span class="value"><strong>{{ $orden->estado }}</strong></span>
                </div>
            </div>
        </div>

        {{-- TABLA DE PRODUCTOS / ÍTEMS --}}
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 35px;" class="text-center">#</th>
                    <th style="width: 110px;" class="text-start">Calidad</th>
                    <th class="text-start">Descripción / Dimensiones</th>
                    <th style="width: 120px;" class="text-center">Cant. / Cortes</th>
                    <th style="width: 75px;" class="text-end">Metros</th>
                    <th style="width: 90px;" class="text-center">Precio unitario</th>
                    <th style="width: 100px;" class="text-end">Subtotal ($)</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalMetros = 0;
                    $totalLibras = 0;
                    $totalSubtotal = 0;

                    // Agrupación automática de cortes repetidos del mismo producto, lote y medida (aunque salgan de distintas piezas)
                    $detallesAgrupados = $orden->detalles->groupBy(function($item) {
                        $metros = number_format(floatval($item->cantidad_metros), 4, '.', '');
                        $medidaSol = trim($item->medida_solicitada ?? '');
                        $idLote = $item->id_lote ?? 0;
                        $idProd = $item->id_producto ?? 0;
                        $precio = number_format(floatval($item->precio_venta_sin_iva ?? 0), 2, '.', '');
                        return "{$idProd}_{$idLote}_{$metros}_{$medidaSol}_{$precio}";
                    })->map(function($grupo) {
                        $primer = $grupo->first();
                        $piezasCodigos = $grupo->map(fn($d) => $d->pieza->codigo ?? null)->filter()->unique()->values()->implode(', ');
                        return (object)[
                            'familia'           => $primer->familia,
                            'producto'          => $primer->producto,
                            'lote'              => $primer->lote,
                            'pieza'             => $primer->pieza,
                            'piezas_codigos'    => $piezasCodigos,
                            'cantidad_cortes'   => $grupo->count(),
                            'medida_unitaria'   => floatval($primer->cantidad_metros),
                            'merma_unitaria'    => floatval($primer->merma_metros ?? ($primer->producto->tolerancia ?? 0)),
                            'medida_solicitada' => $primer->medida_solicitada,
                            'cantidad_metros'   => $grupo->sum(fn($d) => floatval($d->cantidad_metros)),
                            'merma_metros'      => $grupo->sum(fn($d) => floatval($d->merma_metros ?? ($d->producto->tolerancia ?? 0))),
                            'cantidad_libras'   => $grupo->sum(fn($d) => floatval($d->cantidad_libras)),
                            'merma_libras'      => $grupo->sum(fn($d) => floatval($d->merma_libras ?? 0)),
                            'precio_venta_sin_iva' => floatval($primer->precio_venta_sin_iva),
                        ];
                    });
                @endphp

                @foreach($detallesAgrupados as $idx => $d)
                    @php
                        $metros = floatval($d->cantidad_metros);
                        $libras = floatval($d->cantidad_libras);
                        // Tomar primero el precio guardado en el detalle de la orden (ordenes_despacho_detalle.precio_venta_sin_iva)
                        $precioPorLibra = floatval($d->precio_venta_sin_iva ?? 0);
                        if ($precioPorLibra <= 0 && !empty($d->familia)) {
                            if (in_array(intval($orden->motivo_precio ?? 0), [1, 2]) && floatval($d->familia->precio_especial ?? 0) > 0) {
                                $precioPorLibra = floatval($d->familia->precio_especial);
                            } else {
                                $precioPorLibra = floatval($d->familia->precio_lista ?? 0);
                            }
                        }

                        $cantidadCortes = max(1, intval($d->cantidad_cortes));
                        $largoPedido = floatval($d->medida_unitaria > 0 ? $d->medida_unitaria : ($cantidadCortes > 0 ? $metros / $cantidadCortes : $metros));
                        $mermaPorCorte = floatval($d->merma_unitaria ?? ($d->producto->tolerancia ?? 0));
                        $largoConMerma = $largoPedido + $mermaPorCorte;

                        // Peso por metro del material (peso_lb_mts del producto)
                        $pesoPorMetro = floatval($d->producto->peso_lb_mts ?? 0);
                        if ($pesoPorMetro <= 0 && $metros > 0 && $libras > 0) {
                            $pesoPorMetro = $libras / $metros;
                        }

                        // Libras por corte (peso neto + merma de corte)
                        $librasPorCorte = $pesoPorMetro > 0
                            ? ($pesoPorMetro * $largoConMerma)
                            : (($libras + floatval($d->merma_libras ?? 0)) / $cantidadCortes);

                        // Cálculo del precio en cotización incluyendo la merma de corte:
                        // Precio por pieza = peso por metro × (largo pedido + merma por corte) × precio por libra
                        // Subtotal = peso por metro × (largo pedido + merma por corte) × precio por libra × cantidad de cortes
                        $subtotalFila = round($librasPorCorte * $precioPorLibra * $cantidadCortes, 2);
                        $precioPieza = $cantidadCortes > 0 ? round($librasPorCorte * $precioPorLibra, 2) : $subtotalFila;

                        $totalMetros += $metros;
                        $totalLibras += ($pesoPorMetro * $metros > 0 ? ($pesoPorMetro * $metros) : $libras);
                        $totalSubtotal += $subtotalFila;

                        $mm = floatval($d->producto->milimetros ?? 0);
                        $plg = $d->producto->pulgadas ?? '-';
                    @endphp
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $d->familia->nombre ?? 'N/A' }}</strong>
                        </td>
                        <td>
                            @if(!empty(trim($d->medida_solicitada ?? '')))
                                <div class="prod-title">{{ trim($d->medida_solicitada) }}</div>
                            @else
                                <div class="prod-title">{{ $d->producto->descripcion ?? 'Producto' }}</div>
                                @if($mm > 0 || ($plg && $plg != '-'))
                                    <span class="prod-specs">
                                        ({{ $mm > 0 ? $mm.' mm' : '' }}
                                        {{ ($mm > 0 && $plg != '-') ? ' / ' : '' }}
                                        {{ $plg != '-' ? $plg.' plg' : '' }})
                                    </span>
                                @endif
                            @endif
                        </td>
                        <td class="text-center">
                            @if($d->cantidad_cortes > 1)
                                <span style="display: inline-block; background-color: #DD101E; color: white; padding: 2px 7px; border-radius: 4px; font-weight: bold; font-size: 11px;">
                                    {{ $d->cantidad_cortes }} cortes
                                </span>
                                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">
                                    de {{ number_format($d->medida_unitaria, 4) }} m c/u
                                </div>
                            @else
                                <span style="font-weight: 600;">1 corte</span>
                                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">
                                    {{ number_format($d->medida_unitaria, 4) }} m
                                </div>
                            @endif
                        </td>
                        <td class="text-end fw-bold">{{ number_format($metros, 4) }}</td>
                        <td class="text-end" title="Peso/m: {{ $pesoPorMetro }} lb/m × ({{ number_format($largoPedido, 4) }} m + {{ number_format($mermaPorCorte, 4) }} m merma) = {{ number_format($librasPorCorte, 4) }} lb/corte × ${{ number_format($precioPorLibra, 2) }}/lb = ${{ number_format($librasPorCorte * $precioPorLibra, 4) }}">
                            ${{ number_format($precioPieza, 2) }}
                        </td>
                        <td class="text-end" title="{{ number_format($librasPorCorte, 4) }} lb/corte × ${{ number_format($precioPorLibra, 2) }}/lb × {{ $cantidadCortes }} cortes = ${{ number_format($librasPorCorte * $precioPorLibra * $cantidadCortes, 4) }}"><strong>${{ number_format($subtotalFila, 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- RESUMEN Y TOTALES --}}
        @php
            $tipoRaw = strtoupper(trim((string)($orden->cliente->tipo_contribuyente ?? 'O')));
            $esGranContribuyente = in_array($tipoRaw, ['G', '1']);

            // Los precios NO incluyen IVA: se agrega el 13% al subtotal.
            // Todo redondeado al centavo para que Subtotal + IVA = Total exacto.
            $totalSubtotal = round($totalSubtotal, 2);
            $iva = round($totalSubtotal * 0.13, 2);
            $subtotalConIva = round($totalSubtotal + $iva, 2);

            // Retención de IVA 1% (Art. 162 del Código Tributario de El Salvador)
            // Aplica cuando el cliente es Gran Contribuyente ('G') y la operación es >= $100.00 (sin IVA)
            $aplicaRetencion1 = ($esGranContribuyente && $totalSubtotal >= 100.00);
            $retencion1 = $aplicaRetencion1 ? round($totalSubtotal * 0.01, 2) : 0;
            $granTotal = $subtotalConIva - $retencion1;
        @endphp

        <div class="summary-grid">
            <div class="terms-box">
                <h6><i class="fa-solid fa-circle-info me-1"></i> Términos y Condiciones Comerciales</h6>
                <ul>
                    <li>Precios expresados en <strong>Dólares de los Estados Unidos de América (USD)</strong>.</li>
                    <li>Validez de la oferta: <strong>8 días calendario</strong> a partir de la fecha de emisión.</li>
                    <li>Disponibilidad de material sujeta a confirmación al momento de la orden.</li>
                    @if($aplicaRetencion1)
                        <li style="color: #DD101E; margin-top: 5px;">
                            <strong>Aviso Tributario (Art. 162 C.T.):</strong> Por su clasificación como <strong>Gran Contribuyente</strong>, aplica retención del <strong>1% de IVA</strong> en operaciones &ge; $100.00. El cliente emitirá Comprobante de Retención por dicho valor.
                        </li>
                    @elseif($esGranContribuyente)
                        <li style="color: #64748b; margin-top: 5px; font-size: 10.5px;">
                            <em>Nota fiscal: No aplica retención del 1% de IVA por ser una operación menor a $100.00 USD (Art. 162 C.T.).</em>
                        </li>
                    @endif
                    @if(!empty($orden->observaciones))
                        <li style="margin-top: 6px;"><strong>Observaciones:</strong> {{ $orden->observaciones }}</li>
                    @endif
                </ul>
            </div>

            <div>
                <table class="totals-table">
                    <tr>
                        <td class="label">Subtotal (Sin IVA):</td>
                        <td class="value">${{ number_format($totalSubtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="label">IVA (13%):</td>
                        <td class="value">${{ number_format($iva, 2) }}</td>
                    </tr>
                    @if($aplicaRetencion1)
                        <tr>
                            <td class="label" style="font-size: 11px; color: #64748b;">Subtotal con IVA:</td>
                            <td class="value" style="font-size: 11px; color: #64748b;">${{ number_format($subtotalConIva, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="label" style="color: #b91c1c; font-weight: 700;">
                                (-) Retención IVA 1% (Art. 162):
                            </td>
                            <td class="value" style="color: #b91c1c; font-weight: 700;">
                                -${{ number_format($retencion1, 2) }}
                            </td>
                        </tr>
                    @endif
                    <tr class="grand-total">
                        <td class="label" style="text-align: right;">
                            {{ $aplicaRetencion1 ? 'TOTAL A PAGAR:' : 'TOTAL COTIZADO:' }}
                        </td>
                        <td class="value">${{ number_format($granTotal, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- FIRMAS --}}
        <div class="signatures">
            <div>
                <div class="sign-line">
                    {{ $orden->vendedor->nombre ?? 'Asesor Comercial' }} {{ $orden->vendedor->apellidos ?? '' }}<br>
                    <span style="font-size: 9px; font-weight: normal; text-transform: none; color: #64748b;">Elaborado por ({{ $empresa->nombre ?? 'Acerosal' }})</span>
                </div>
            </div>
            <div>
                <div class="sign-line">
                    Aceptado por el Cliente<br>
                    <span style="font-size: 9px; font-weight: normal; text-transform: none; color: #64748b;">Firma y Sello de Conformidad</span>
                </div>
            </div>
        </div>

        {{-- PIE DE PÁGINA --}}
        <div class="doc-footer">
            Documento generado electrónicamente el {{ now()->format('d/m/Y H:i') }} — {{ $empresa->nombre ?? 'Acerosal' }} ERP
        </div>

    </div>

</body>
</html>
