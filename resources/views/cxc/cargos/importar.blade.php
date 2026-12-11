@extends('layouts.app')

@section('content')
<div class="erp-container" style="max-width: 1440px; margin: 0 auto; padding: 18px 20px 40px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
        <div>
            <h2 style="margin: 0; font-size: 24px; font-weight: 800; color: #0f172a;">
                <i class="fa-solid fa-file-excel" style="color: #059669;"></i> Carga Masiva de Saldos Iniciales (Excel / CSV)
            </h2>
            <p style="margin: 4px 0 0; color: #64748b; font-size: 13px;">
                Importe su cartera histórica factura por factura con validación previa, mapeo flexible de columnas y prevención de duplicados.
            </p>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('cxc.cargos.importar.plantilla') }}" class="btn-primary" style="text-decoration: none; background: #059669; padding: 9px 15px; font-weight: 700;">
                <i class="fa-solid fa-download"></i> Descargar Plantilla Excel
            </a>
            <a href="{{ route('cxc.cargos.create') }}" class="btn-secondary" style="text-decoration: none; padding: 9px 15px;">
                <i class="fa-solid fa-file-circle-plus"></i> Registro Individual
            </a>
            <a href="{{ route('cxc.index') }}" class="btn-secondary" style="text-decoration: none; padding: 9px 15px;">
                <i class="fa-solid fa-arrow-left"></i> Volver a Cartera
            </a>
        </div>
    </div>

    {{-- ALERTAS DE SESIÓN --}}
    @if(session('success'))
        <div style="background: #dcfce7; border: 1px solid #16a34a; color: #14532d; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 700;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #7f1d1d; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 700;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #7f1d1d; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- PASO 1: SUBIR ARCHIVO EXCEL / CSV --}}
    <div style="background: #0f172a; color: #e2e8f0; border: 1px solid #1e293b; border-radius: 12px; padding: 20px 22px; margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
            <h4 style="margin: 0; color: #38bdf8; font-size: 16px; font-weight: 800;">
                <i class="fa-solid fa-cloud-arrow-up"></i> Paso 1. Seleccionar archivo de cartera (.xlsx o .csv)
            </h4>
            @if($nombreArchivo)
                <span style="background: #1e293b; color: #4ade80; border: 1px solid #22c55e; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 700;">
                    <i class="fa-solid fa-file-check"></i> Archivo cargado: {{ $nombreArchivo }}
                </span>
            @endif
        </div>

        <form method="POST" action="{{ route('cxc.cargos.importar.previsualizar') }}" enctype="multipart/form-data"
              style="display: flex; gap: 14px; flex-wrap: wrap; align-items: flex-end;">
            @csrf
            <div style="flex: 2; min-width: 280px;">
                <label style="display: block; font-size: 12px; color: #cbd5e1; margin-bottom: 6px; font-weight: 700;">
                    Archivo Excel (.xlsx) o CSV (.csv) *
                </label>
                <input type="file" name="archivo" accept=".xlsx,.csv,.txt" required
                       style="width: 100%; padding: 9px 12px; background: #1e293b; color: #ffffff; border: 1px solid #475569; border-radius: 6px;">
            </div>

            <div style="flex: 1; min-width: 170px;">
                <label style="display: block; font-size: 12px; color: #cbd5e1; margin-bottom: 6px; font-weight: 700;">
                    Tipo Doc por Defecto
                </label>
                <select name="tipo_defecto" style="width: 100%; height: 42px; padding: 6px 10px; background: #1e293b; color: #ffffff; border: 1px solid #475569; border-radius: 6px;">
                    <option value="03">03 - Crédito Fiscal (CCF)</option>
                    <option value="01">01 - Factura (FE)</option>
                    <option value="11">11 - Exportación (FEX)</option>
                    <option value="06">06 - Nota de Débito (ND)</option>
                    <option value="INI">INI - Saldo Consolidado</option>
                </select>
            </div>

            <div style="flex: 1; min-width: 160px;">
                <label style="display: block; font-size: 12px; color: #cbd5e1; margin-bottom: 6px; font-weight: 700;">
                    Fecha de Corte (Respaldo)
                </label>
                <input type="date" name="fecha_corte" value="{{ now()->toDateString() }}"
                       style="width: 100%; height: 42px; padding: 6px 10px; background: #1e293b; color: #ffffff; border: 1px solid #475569; border-radius: 6px;">
            </div>

            <div>
                <button type="submit" class="btn-primary" style="height: 42px; padding: 0 22px; background: #2563eb; font-weight: 700;">
                    <i class="fa-solid fa-magnifying-glass-chart"></i> Analizar y Previsualizar
                </button>
            </div>
        </form>

        <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid #1e293b; font-size: 12px; color: #94a3b8; display: flex; gap: 18px; flex-wrap: wrap;">
            <span><i class="fa-solid fa-circle-info" style="color: #38bdf8;"></i> Puede subir <strong>nuestra plantilla</strong> o <strong>el Excel directo de su sistema anterior</strong>: detectaremos las columnas automáticamente y podrá ajustarlas antes de guardar.</span>
            <span><i class="fa-solid fa-shield-halved" style="color: #4ade80;"></i> Este paso <strong>no guarda nada</strong> en la base de datos hasta que confirme en el Paso 3.</span>
        </div>
    </div>

    {{-- PASO 2 Y 3: RESULTADO DE ANÁLISIS, MAPEO INTERACTIVO Y PREVISUALIZACIÓN --}}
    @if($analisis)
        @php
            $res = $analisis['resumen'];
            $opc = $analisis['opciones'];
            $mapeo = $analisis['mapeo'];
            $headers = $analisis['headers'];
        @endphp

        {{-- TARJETAS KPI DEL ARCHIVO --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 20px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #2563eb; border-radius: 10px; padding: 14px 16px;">
                <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Filas Analizadas</div>
                <div style="font-size: 26px; font-weight: 800; color: #0f172a; margin-top: 4px;">{{ number_format($res['total_filas']) }}</div>
                <div style="font-size: 12px; color: #64748b;">
                    Hoja: <strong>{{ $analisis['sheet_name'] }}</strong>
                    @if($res['omitidas_totales'] > 0)
                        · {{ $res['omitidas_totales'] }} fila(s) de total omitidas
                    @endif
                </div>
            </div>

            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #16a34a; border-radius: 10px; padding: 14px 16px;">
                <div style="font-size: 11px; font-weight: 700; color: #16a34a; text-transform: uppercase;">Válidas Listas para Cargar</div>
                <div style="font-size: 26px; font-weight: 800; color: #15803d; margin-top: 4px;">{{ number_format($res['validas']) }}</div>
                <div style="font-size: 12px; color: #0f172a; font-weight: 700;">
                    Saldo a cargar: ${{ number_format($res['saldo_pendiente_valido'], 2) }}
                </div>
            </div>

            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #f59e0b; border-radius: 10px; padding: 14px 16px;">
                <div style="font-size: 11px; font-weight: 700; color: #d97706; text-transform: uppercase;">Duplicadas (Se Omitirán)</div>
                <div style="font-size: 26px; font-weight: 800; color: #b45309; margin-top: 4px;">{{ number_format($res['duplicadas']) }}</div>
                <div style="font-size: 12px; color: #64748b;">Ya existen en cartera o repetidas en Excel</div>
            </div>

            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #dc2626; border-radius: 10px; padding: 14px 16px;">
                <div style="font-size: 11px; font-weight: 700; color: #dc2626; text-transform: uppercase;">Filas con Error</div>
                <div style="font-size: 26px; font-weight: 800; color: #b91c1c; margin-top: 4px;">{{ number_format($res['errores']) }}</div>
                <div style="font-size: 12px; color: #64748b;">
                    @if($res['clientes_nuevos_est'] > 0)
                        Clientes nuevos a crear: <strong>{{ $res['clientes_nuevos_est'] }}</strong>
                    @else
                        No se importarán hasta corregirse
                    @endif
                </div>
            </div>
        </div>

        {{-- PASO 2: AJUSTE DE HOJA, OPCIONES Y MAPEO DE COLUMNAS --}}
        <form id="formRevalidar" method="POST" action="{{ route('cxc.cargos.importar.previsualizar') }}"
              style="background: #0f172a; color: #e2e8f0; border: 1px solid #1e293b; border-radius: 12px; padding: 18px 20px; margin-bottom: 20px;">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="reset_mapeo" id="inResetMapeo" value="0">

            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                <h4 style="margin: 0; color: #fbbf24; font-size: 16px; font-weight: 800;">
                    <i class="fa-solid fa-sliders"></i> Paso 2. Verificar Mapeo de Columnas y Reglas de Carga
                </h4>
                <button type="submit" class="btn-primary" style="background: #0284c7; padding: 8px 18px; font-weight: 700;">
                    <i class="fa-solid fa-rotate"></i> Aplicar Ajustes y Re-validar
                </button>
            </div>

            {{-- Controles de hoja, fila encabezado y opciones --}}
            <div style="display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px solid #1e293b;">
                @if(count($analisis['sheets']) > 1)
                <div style="min-width: 190px; flex: 1;">
                    <label style="display: block; font-size: 11px; color: #94a3b8; margin-bottom: 4px;">Hoja de Excel</label>
                    <select name="sheet_index" onchange="document.getElementById('inResetMapeo').value='1'; this.form.submit();"
                            style="width: 100%; height: 38px; padding: 4px 8px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
                        @foreach($analisis['sheets'] as $sIdx => $sName)
                            <option value="{{ $sIdx }}" {{ (int)$analisis['sheet_index'] === (int)$sIdx ? 'selected' : '' }}>
                                {{ $sIdx + 1 }}. {{ $sName }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @else
                    <input type="hidden" name="sheet_index" value="{{ $analisis['sheet_index'] }}">
                @endif

                <div style="min-width: 150px;">
                    <label style="display: block; font-size: 11px; color: #94a3b8; margin-bottom: 4px;">Fila de Encabezados</label>
                    <select name="header_row" onchange="document.getElementById('inResetMapeo').value='1'; this.form.submit();"
                            style="width: 100%; height: 38px; padding: 4px 8px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
                        @for($h = 0; $h < 15; $h++)
                            <option value="{{ $h }}" {{ (int)$analisis['header_row'] === $h ? 'selected' : '' }}>
                                Fila {{ $h + 1 }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div style="min-width: 170px;">
                    <label style="display: block; font-size: 11px; color: #94a3b8; margin-bottom: 4px;">Tipo Doc por Defecto</label>
                    <select name="tipo_defecto" style="width: 100%; height: 38px; padding: 4px 8px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
                        <option value="03" {{ $opc['tipo_defecto'] === '03' ? 'selected' : '' }}>03 - CCF</option>
                        <option value="01" {{ $opc['tipo_defecto'] === '01' ? 'selected' : '' }}>01 - Factura</option>
                        <option value="11" {{ $opc['tipo_defecto'] === '11' ? 'selected' : '' }}>11 - Exportación</option>
                        <option value="06" {{ $opc['tipo_defecto'] === '06' ? 'selected' : '' }}>06 - Nota Débito</option>
                        <option value="INI" {{ $opc['tipo_defecto'] === 'INI' ? 'selected' : '' }}>INI - Consolidado</option>
                    </select>
                </div>

                <div style="min-width: 155px;">
                    <label style="display: block; font-size: 11px; color: #94a3b8; margin-bottom: 4px;">Fecha de Corte</label>
                    <input type="date" name="fecha_corte" value="{{ $opc['fecha_corte'] }}"
                           style="width: 100%; height: 38px; padding: 4px 8px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
                </div>
            </div>

            {{-- Opciones booleanas --}}
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 16px; font-size: 13px;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #f8fafc;">
                    <input type="hidden" name="omitir_duplicados" value="0">
                    <input type="checkbox" name="omitir_duplicados" value="1" {{ $opc['omitir_duplicados'] ? 'checked' : '' }} style="width: 16px; height: 16px;">
                    <span>Omitir documentos duplicados ya existentes en CxC</span>
                </label>

                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #fde68a;">
                    <input type="hidden" name="crear_clientes_faltantes" value="0">
                    <input type="checkbox" name="crear_clientes_faltantes" value="1" {{ $opc['crear_clientes_faltantes'] ? 'checked' : '' }} style="width: 16px; height: 16px;">
                    <span>Crear automáticamente clientes que no existan en el catálogo</span>
                </label>

                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #93c5fd;">
                    <input type="hidden" name="actualizar_credito_cliente" value="0">
                    <input type="checkbox" name="actualizar_credito_cliente" value="1" {{ $opc['actualizar_credito_cliente'] ? 'checked' : '' }} style="width: 16px; height: 16px;">
                    <span>Actualizar días y límite de crédito del cliente si el archivo los incluye</span>
                </label>
            </div>

            {{-- Grid de mapeo de columnas --}}
            <details {{ $res['errores'] > 0 ? 'open' : '' }}>
                <summary style="cursor: pointer; color: #38bdf8; font-weight: 700; font-size: 13px; margin-bottom: 10px;">
                    <i class="fa-solid fa-table-columns"></i> Ajustar asignación de columnas del archivo ({{ count($headers) }} columnas detectadas)
                </summary>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #334155;">
                    @foreach($camposDestino as $campoKey => $metaCampo)
                        <div style="background: #1e293b; border: 1px solid {{ $mapeo[$campoKey] !== null ? '#22c55e' : '#334155' }}; border-radius: 8px; padding: 8px 10px;">
                            <label style="display: block; font-size: 11px; font-weight: 700; color: {{ $metaCampo['requerido'] ? '#fde68a' : '#cbd5e1' }}; margin-bottom: 4px;">
                                {{ $metaCampo['label'] }} @if($metaCampo['requerido']) * @endif
                            </label>
                            <select name="mapeo[{{ $campoKey }}]"
                                    style="width: 100%; height: 34px; padding: 2px 6px; background: #0f172a; color: #fff; border: 1px solid #475569; border-radius: 4px; font-size: 12px;">
                                <option value="">-- No asignada --</option>
                                @foreach($headers as $colIdx => $colTitle)
                                    <option value="{{ $colIdx }}" {{ $mapeo[$campoKey] !== null && (int)$mapeo[$campoKey] === (int)$colIdx ? 'selected' : '' }}>
                                        Col {{ $colIdx + 1 }}: {{ \Illuminate\Support\Str::limit($colTitle, 32) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            </details>
        </form>

        {{-- PASO 3: BARRA DE CONFIRMACIÓN E IMPORTACIÓN --}}
        <div style="background: #ecfdf5; border: 2px solid #16a34a; border-radius: 12px; padding: 16px 20px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div>
                <div style="font-size: 16px; font-weight: 800; color: #14532d;">
                    <i class="fa-solid fa-check-double"></i> Paso 3. Confirmar Carga Masiva en Cuentas por Cobrar
                </div>
                <div style="font-size: 13px; color: #166534; margin-top: 3px;">
                    Se importarán <strong>{{ number_format($res['validas']) }} documento(s) válidos</strong> por un saldo total de
                    <strong>${{ number_format($res['saldo_pendiente_valido'], 2) }}</strong>
                    (Monto original: ${{ number_format($res['monto_original_valido'], 2) }}).
                    @if($res['errores'] > 0)
                        Las <strong>{{ $res['errores'] }} fila(s) con error</strong> serán omitidas automáticamente.
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('cxc.cargos.importar.confirmar') }}"
                  onsubmit="return confirm('¿Confirma importar {{ $res['validas'] }} documento(s) de saldo inicial por un total de ${{ number_format($res['saldo_pendiente_valido'], 2) }}? Esta acción registrará los documentos y su movimiento en el kárdex de cada cliente.');">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="sheet_index" value="{{ $analisis['sheet_index'] }}">
                <input type="hidden" name="header_row" value="{{ $analisis['header_row'] }}">
                <input type="hidden" name="tipo_defecto" value="{{ $opc['tipo_defecto'] }}">
                <input type="hidden" name="fecha_corte" value="{{ $opc['fecha_corte'] }}">
                <input type="hidden" name="omitir_duplicados" value="{{ $opc['omitir_duplicados'] ? '1' : '0' }}">
                <input type="hidden" name="crear_clientes_faltantes" value="{{ $opc['crear_clientes_faltantes'] ? '1' : '0' }}">
                <input type="hidden" name="actualizar_credito_cliente" value="{{ $opc['actualizar_credito_cliente'] ? '1' : '0' }}">
                @foreach($mapeo as $mk => $mv)
                    <input type="hidden" name="mapeo[{{ $mk }}]" value="{{ $mv !== null ? $mv : '' }}">
                @endforeach

                <button type="submit" class="btn-primary"
                        {{ $res['validas'] <= 0 ? 'disabled' : '' }}
                        style="padding: 12px 26px; font-size: 15px; font-weight: 800; background: {{ $res['validas'] > 0 ? '#15803d' : '#94a3b8' }}; cursor: {{ $res['validas'] > 0 ? 'pointer' : 'not-allowed' }};">
                    <i class="fa-solid fa-file-import"></i> Importar {{ number_format($res['validas']) }} Saldos Válidos
                </button>
            </form>
        </div>

        {{-- FILTROS RÁPIDOS DE LA TABLA DE PREVISUALIZACIÓN --}}
        <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; align-items: center;">
            <span style="font-size: 12px; font-weight: 700; color: #475569;">Ver filas:</span>
            <button type="button" class="btn-filtro-prev" data-estado="TODAS" onclick="filtrarPreview('TODAS', this)"
                    style="padding: 6px 14px; border-radius: 999px; border: 1px solid #2563eb; background: #2563eb; color: #fff; font-weight: 700; font-size: 12px; cursor: pointer;">
                Todas ({{ $res['total_filas'] }})
            </button>
            <button type="button" class="btn-filtro-prev" data-estado="VALIDA" onclick="filtrarPreview('VALIDA', this)"
                    style="padding: 6px 14px; border-radius: 999px; border: 1px solid #16a34a; background: #fff; color: #15803d; font-weight: 700; font-size: 12px; cursor: pointer;">
                Válidas ({{ $res['validas'] }})
            </button>
            <button type="button" class="btn-filtro-prev" data-estado="DUPLICADO" onclick="filtrarPreview('DUPLICADO', this)"
                    style="padding: 6px 14px; border-radius: 999px; border: 1px solid #d97706; background: #fff; color: #b45309; font-weight: 700; font-size: 12px; cursor: pointer;">
                Duplicadas ({{ $res['duplicadas'] }})
            </button>
            <button type="button" class="btn-filtro-prev" data-estado="ERROR" onclick="filtrarPreview('ERROR', this)"
                    style="padding: 6px 14px; border-radius: 999px; border: 1px solid #dc2626; background: #fff; color: #b91c1c; font-weight: 700; font-size: 12px; cursor: pointer;">
                Con Error ({{ $res['errores'] }})
            </button>
        </div>

        {{-- TABLA DE PREVISUALIZACIÓN (ALTO CONTRASTE SOBRE FONDO OSCURO .erp-table) --}}
        <div class="erp-table-container" style="overflow-x: auto;">
            <table class="erp-table" id="tablaPreviewImport" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="width: 55px; text-align: center;">Fila</th>
                        <th style="width: 110px; text-align: center;">Estado</th>
                        <th>Cliente</th>
                        <th>Documento</th>
                        <th style="text-align: center;">Emisión / Vence</th>
                        <th style="text-align: right;">Monto Original</th>
                        <th style="text-align: right;">Saldo Pendiente</th>
                        <th>Detalle / Validación</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($analisis['filas'] as $f)
                        <tr data-estado="{{ $f['estado'] }}">
                            <td style="text-align: center; color: #94a3b8; font-weight: 700;">#{{ $f['fila'] }}</td>

                            <td style="text-align: center;">
                                @if($f['estado'] === 'VALIDA')
                                    <span style="background: #14532d; color: #4ade80; border: 1px solid #22c55e; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 800;">
                                        VÁLIDA
                                    </span>
                                @elseif($f['estado'] === 'DUPLICADO')
                                    <span style="background: #78350f; color: #fde68a; border: 1px solid #f59e0b; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 800;">
                                        DUPLICADO
                                    </span>
                                @else
                                    <span style="background: #7f1d1d; color: #fecaca; border: 1px solid #ef4444; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 800;">
                                        ERROR
                                    </span>
                                @endif
                            </td>

                            <td>
                                <div style="font-weight: 700; color: #ffffff;">
                                    {{ $f['cliente_nombre'] ?: '---' }}
                                </div>
                                <div style="font-size: 11px; color: #cbd5e1; margin-top: 2px;">
                                    @if($f['cliente_codigo'])
                                        <span>Cód: <strong style="color: #38bdf8;">{{ $f['cliente_codigo'] }}</strong></span>
                                    @endif
                                    @if($f['cliente_nit_nrc'])
                                        <span> · Doc: {{ $f['cliente_nit_nrc'] }}</span>
                                    @endif
                                    @if($f['cliente_accion'] === 'CREAR_NUEVO')
                                        <span style="background: #1d4ed8; color: #dbeafe; padding: 1px 6px; border-radius: 4px; margin-left: 4px; font-weight: 700;">NUEVO</span>
                                    @elseif($f['cliente_id'])
                                        <span style="color: #4ade80; margin-left: 4px;">({{ str_replace('_', ' ', $f['cliente_accion']) }})</span>
                                    @endif
                                </div>
                            </td>

                            <td>
                                <div style="font-weight: 700; color: #38bdf8;">
                                    [{{ $f['tipo_dte'] }}] {{ $f['numero_documento'] ?: '(sin número)' }}
                                </div>
                                @if($f['dte_numero_control'])
                                    <div style="font-size: 11px; color: #94a3b8;">{{ $f['dte_numero_control'] }}</div>
                                @endif
                                @if($f['vendedor_nombre'])
                                    <div style="font-size: 11px; color: #cbd5e1;"><i class="fa-solid fa-user-tie"></i> {{ $f['vendedor_nombre'] }}</div>
                                @endif
                            </td>

                            <td style="text-align: center; font-size: 12px; color: #e2e8f0;">
                                <div>Emi: <strong>{{ $f['fecha_emision_fmt'] ?: '---' }}</strong></div>
                                <div style="color: #fbbf24;">Venc: <strong>{{ $f['fecha_venc_fmt'] ?: '---' }}</strong> ({{ (int)$f['dias_credito'] }}d)</div>
                            </td>

                            <td style="text-align: right; font-weight: 700; color: #e2e8f0;">
                                ${{ number_format($f['monto_original'], 2) }}
                            </td>

                            <td style="text-align: right; font-weight: 800; color: #4ade80; font-size: 14px;">
                                ${{ number_format($f['saldo_pendiente'], 2) }}
                            </td>

                            <td style="font-size: 12px;">
                                @foreach($f['errores'] as $eTxt)
                                    <div style="color: #f87171; font-weight: 700;"><i class="fa-solid fa-circle-xmark"></i> {{ $eTxt }}</div>
                                @endforeach
                                @if($f['motivo_duplicado'])
                                    <div style="color: #fbbf24; font-weight: 700;"><i class="fa-solid fa-copy"></i> {{ $f['motivo_duplicado'] }}</div>
                                @endif
                                @foreach($f['avisos'] as $aTxt)
                                    <div style="color: #93c5fd;"><i class="fa-solid fa-circle-info"></i> {{ $aTxt }}</div>
                                @endforeach
                                @if($f['observaciones'] && empty($f['errores']))
                                    <div style="color: #94a3b8; font-size: 11px;">{{ \Illuminate\Support\Str::limit($f['observaciones'], 70) }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 28px; color: #94a3b8;">
                                No se encontraron filas de datos debajo del encabezado seleccionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        {{-- GUÍA RÁPIDA CUANDO AÚN NO SE HA SUBIDO ARCHIVO --}}
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px 22px;">
            <h4 style="margin: 0 0 12px; color: #0f172a; font-size: 16px; font-weight: 800;">
                <i class="fa-solid fa-list-check" style="color: #2563eb;"></i> Columnas recomendadas para una carga sin errores
            </h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; font-size: 13px; color: #334155;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px;">
                    <div style="font-weight: 800; color: #0f172a; margin-bottom: 6px;">1. Identificación del Cliente</div>
                    <p style="margin: 0;">Incluya <strong>Código de Cliente</strong>, <strong>NIT/NRC</strong> o <strong>Nombre</strong>. La plantilla descargable ya trae en su segunda hoja su catálogo real de clientes activos.</p>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px;">
                    <div style="font-weight: 800; color: #0f172a; margin-bottom: 6px;">2. Documento y Fechas</div>
                    <p style="margin: 0;"><strong>Tipo</strong> (`03` CCF, `01` Factura, `11` FEX, `06` ND, `INI`), <strong>N° Factura</strong>, <strong>Fecha de Emisión</strong> y <strong>Fecha de Vencimiento</strong> (o días de crédito).</p>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px;">
                    <div style="font-weight: 800; color: #0f172a; margin-bottom: 6px;">3. Monto Original y Saldo Actual</div>
                    <p style="margin: 0;">Si una factura ya tuvo abonos previos, indique ambos montos y el sistema registrará automáticamente la diferencia como abonada (`PARCIAL`).</p>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
function filtrarPreview(estado, btn) {
    const filas = document.querySelectorAll('#tablaPreviewImport tbody tr[data-estado]');
    filas.forEach(tr => {
        if (estado === 'TODAS' || tr.dataset.estado === estado) {
            tr.style.display = '';
        } else {
            tr.style.display = 'none';
        }
    });

    document.querySelectorAll('.btn-filtro-prev').forEach(b => {
        b.style.background = '#fff';
        b.style.color = '#334155';
    });
    if (btn) {
        btn.style.background = '#2563eb';
        btn.style.color = '#fff';
    }
}
</script>
@endsection
