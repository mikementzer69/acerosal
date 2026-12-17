<!-- BOTÓN PARA COLAPSAR -->


<button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fa-solid fa-bars"></i>
</button>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-scroll">
    <div class="sidebar-header">
        <span>Módulos</span>
    </div>

    @php
        $usuarioActual = auth()->check() ? auth()->user() : null;
        $idRol = $usuarioActual ? $usuarioActual->id_rol : null;
        $esVendedor = $usuarioActual ? $usuarioActual->esPerfilVendedor() : false;
        $esContador = $usuarioActual ? $usuarioActual->esContador() : false;
        $puedeVerCxc = $usuarioActual ? $usuarioActual->puedeAccederCxc() : false;
        $esSuperAdmin = $usuarioActual && (int)$usuarioActual->id_rol === 4;
        $esBodeguero = ($idRol == 2);
    @endphp

    <ul class="sidebar-menu">

        <!-- FORMULARIOS (Oculto para Bodeguero; Clientes visible para Admin, Vendedor y Contador) -->
        @if(!$esBodeguero)
        <li class="sidebar-section">
            <button class="sidebar-item" onclick="toggleSubmenu('formMenu')">
                <i class="fa-solid fa-file-pen"></i>
                <span class="item-text">Formularios</span>
                <i class="fa-solid fa-chevron-down arrow"></i>
            </button>

            <ul id="formMenu" class="sidebar-submenu">
                @if(!$esVendedor && !$esContador)
                    <li><a href="{{ route('empresa.lista') }}">Nueva Empresa</a></li>
                    <li><a href="{{ route('familia.lista') }}">Nueva Calidad</a></li>
                    <li><a href="{{ route('costo.lista') }}">Nuevo Costo</a></li>
                    <li><a href="{{ route('inventario.ubicaciones.index') }}">Nueva Ubicacion</a></li>
                    <li><a href="{{ route('producto.lista') }}">Nuevo Producto</a></li>

                    @if(auth()->check() && in_array((int)auth()->user()->id_rol, [1, 4], true))
                        <li><a href="{{ route('usuarios.index') }}">Nuevo Usuario</a></li>
                        <li><a href="{{ route('roles.index') }}">Nuevo Rol</a></li>
                    @endif
                @endif

                @if(!$esVendedor)
                    <li><a href="{{ route('proveedores.index') }}">Nuevo Proveedor</a></li>
                @endif

                {{-- Clientes: visible para Administrador, Contador y Vendedor --}}
                <li><a href="{{ route('clientes.index') }}">Nuevo Cliente</a></li>
            </ul>
        </li>
        @endif

        <!-- INVENTARIO -->
        <li class="sidebar-section">
            <button class="sidebar-item" onclick="toggleSubmenu('inventarioMenu')">
                <i class="fa-solid fa-boxes-stacked"></i>
                <span class="item-text">Inventario</span>
                <i class="fa-solid fa-chevron-down arrow"></i>
            </button>

            <ul id="inventarioMenu" class="sidebar-submenu">
                @if(!$esVendedor && !$esBodeguero && !$esContador)
                    <li>
                        <a href="{{ route('compras.index') }}">Nueva Compra</a>
                    </li>
                @endif

                {{-- Consulta de inventario: visible para Admin, Contador y Bodeguero --}}
                @if(!$esVendedor)
                    <li>
                        <a href="{{ route('inventario.inventario.productos.index') }}">Consulta de inventario</a>
                    </li>
                @endif

                @if(!$esVendedor && !$esBodeguero && !$esContador)
                    <li>
                        <a href="{{ route('inventario.automatico') }}">Ingreso a inventario</a>
                    </li>
                @endif

                {{-- Órdenes de despacho: visible para Admin, Vendedor y Bodeguero --}}
                @if(!$esContador)
                <li>
                    <a href="{{ route('inventario.despacho.index') }}">
                        Órdenes de despacho
                    </a>
                </li>
                @endif

                @if(!$esVendedor && !$esBodeguero && !$esContador)
                    <li>
                        <a href="{{ route('inventario.etiquetas.index') }}">
                            Etiquetas de Piezas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('inventario.inicial.index') }}" class="nav-link {{ request()->is('inventario/ajustes/inicial*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-boxes"></i>
                            <p>Inventario Inicial</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('inventario.ajuste.index') }}" class="nav-link {{ request()->is('inventario/ajustes/inicial*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-boxes"></i>
                            <p>Ajuste Inventario</p>
                        </a>
                    </li>
                @endif

                {{-- Kardex: visible para Admin, Contador y Bodeguero --}}
                @if(!$esVendedor)
                    <li class="nav-item">
                        <a href="{{ route('inventario.ajuste.kardex') }}" class="nav-link {{ request()->is('inventario/ajustes/kardex*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-boxes"></i>
                            <p>Kardex</p>
                        </a>
                    </li>
                @endif

                @if(!$esVendedor && !$esBodeguero && !$esContador)
                    <li>
                        <a href="{{ route('inventario.cierre.diario') }}">
                            Cierre diario
                        </a>
                    </li>
                @endif

                @if(!$esVendedor && !$esBodeguero)
                    <li>
                        <a href="{{ route('inventario.reportes.index') }}"
                           style="{{ request()->routeIs('inventario.reportes.*') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                            <i class="fa-solid fa-chart-bar"></i> Reportes de Inventario
                        </a>
                    </li>
                @endif
            </ul>
        </li>

        <!-- CONTABILIDAD (Oculto para Vendedores y Bodegueros) -->
        @if(!$esVendedor && !$esBodeguero)
        <li class="sidebar-section">
            <button class="sidebar-item" onclick="toggleSubmenu('ContabilidadMenu')">
                <i class="fa-solid fa-gear"></i>
                <span class="item-text">Contabilidad</span>
                <i class="fa-solid fa-chevron-down arrow"></i>
            </button>

            <ul id="ContabilidadMenu" class="sidebar-submenu">
                <li><a href="{{ route('cuentas.index')}}">Cuentas</a></li>
                <li><a href="{{ route('asientos.index') }}">Partidas</a></li>
                <li><a href="{{ route('mayorizacion.index') }}">Mayorizacion</a></li>
                <li><a href="{{ route('cierre.index') }}">Cierre</a></li>
            </ul>
        </li>
        @endif

        <!-- CUENTAS POR COBRAR, BANCOS Y CUENTAS POR PAGAR (Temporalmente exclusivo Superusuario id_rol = 4) -->
        @if($esSuperAdmin)
        @php
            $enCxc = request()->is('cxc*');
        @endphp
        <li class="sidebar-section">
            <button class="sidebar-item" onclick="toggleSubmenu('cxcMenu')">
                <i class="fa-solid fa-hand-holding-dollar"></i>
                <span class="item-text">Cuentas x Cobrar</span>
                <i class="fa-solid fa-chevron-down arrow {{ $enCxc ? 'rotate' : '' }}"></i>
            </button>

            <ul id="cxcMenu" class="sidebar-submenu {{ $enCxc ? 'open' : '' }}">
                <li>
                    <a href="{{ route('cxc.index') }}"
                       style="{{ request()->routeIs('cxc.index') || request()->routeIs('cxc.cuentas.*') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-wallet"></i> Cartera y Facturas
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxc.pagos.create') }}"
                       style="{{ request()->routeIs('cxc.pagos.create') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-cash-register"></i> Registrar Cobro
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxc.pagos.index') }}"
                       style="{{ request()->routeIs('cxc.pagos.index') || request()->routeIs('cxc.pagos.show') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-receipt"></i> Historial de Recibos
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxc.cargos.create') }}"
                       style="{{ request()->routeIs('cxc.cargos.create') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-file-circle-plus"></i> Saldos Iniciales / Cargos
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxc.cargos.importar') }}"
                       style="{{ request()->routeIs('cxc.cargos.importar*') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-file-excel"></i> Carga Masiva Saldos
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxc.reportes.estado_cuenta') }}"
                       style="{{ request()->routeIs('cxc.reportes.estado_cuenta*') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-address-card"></i> Estado de Cuenta
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxc.reportes.antiguedad') }}"
                       style="{{ request()->routeIs('cxc.reportes.antiguedad*') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-clock-rotate-left"></i> Antigüedad de Saldos
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxc.cash_flow.index') }}"
                       style="{{ request()->routeIs('cxc.cash_flow.*') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-chart-line"></i> Cash Flow y Alertas
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxc.promesas.index') }}"
                       style="{{ request()->routeIs('cxc.promesas.*') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-handshake"></i> Promesas de Pago
                    </a>
                </li>
            </ul>
        </li>

        <!-- BANCOS Y TESORERÍA (Contador y Administración) -->
        @php
            $enBancos = request()->is('bancos*');
        @endphp
        <li class="sidebar-section">
            <button class="sidebar-item" onclick="toggleSubmenu('bancosMenu')">
                <i class="fa-solid fa-building-columns"></i>
                <span class="item-text">Bancos y Tesorería</span>
                <i class="fa-solid fa-chevron-down arrow {{ $enBancos ? 'rotate' : '' }}"></i>
            </button>

            <ul id="bancosMenu" class="sidebar-submenu {{ $enBancos ? 'open' : '' }}">
                <li>
                    <a href="{{ route('bancos.index') }}"
                       style="{{ request()->routeIs('bancos.index') ? 'background: #059669; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-landmark"></i> Cuentas y Saldos
                    </a>
                </li>
                <li>
                    <a href="{{ route('bancos.movimientos.index') }}"
                       style="{{ request()->routeIs('bancos.movimientos.*') ? 'background: #059669; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-book-open"></i> Libro de Bancos
                    </a>
                </li>
                <li>
                    <a href="{{ route('bancos.remesas.index') }}"
                       style="{{ request()->routeIs('bancos.remesas.*') ? 'background: #059669; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-money-bill-transfer"></i> Remesas Caja &rarr; Banco
                    </a>
                </li>
                <li>
                    <a href="{{ route('bancos.conciliacion.index') }}"
                       style="{{ request()->routeIs('bancos.conciliacion.*') ? 'background: #059669; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-scale-balanced"></i> Conciliación Bancaria
                    </a>
                </li>
                <li>
                    <a href="{{ route('bancos.flujo_neto.index') }}"
                       style="{{ request()->routeIs('bancos.flujo_neto.*') ? 'background: #059669; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-water"></i> Flujo de Caja Neto 360°
                    </a>
                </li>
            </ul>
        </li>

        <!-- CUENTAS POR PAGAR (Contador y Administración) -->
        @php
            $enCxp = request()->is('cxp*');
        @endphp
        <li class="sidebar-section">
            <button class="sidebar-item" onclick="toggleSubmenu('cxpMenu')">
                <i class="fa-solid fa-file-invoice-dollar"></i>
                <span class="item-text">Cuentas x Pagar</span>
                <i class="fa-solid fa-chevron-down arrow {{ $enCxp ? 'rotate' : '' }}"></i>
            </button>

            <ul id="cxpMenu" class="sidebar-submenu {{ $enCxp ? 'open' : '' }}">
                <li>
                    <a href="{{ route('cxp.index') }}"
                       style="{{ request()->routeIs('cxp.index') ? 'background: #d97706; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-building-user"></i> Cartera Proveedores
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxp.pagos.create') }}"
                       style="{{ request()->routeIs('cxp.pagos.create') ? 'background: #d97706; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-money-check-dollar"></i> Registrar Pago / Egreso
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxp.pagos.index') }}"
                       style="{{ request()->routeIs('cxp.pagos.index') || request()->routeIs('cxp.pagos.show') ? 'background: #d97706; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-receipt"></i> Historial de Egresos
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxp.cargos.create') }}"
                       style="{{ request()->routeIs('cxp.cargos.*') ? 'background: #d97706; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-file-circle-plus"></i> Nueva Factura / Gasto
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxp.dte.importar') }}"
                       style="{{ request()->routeIs('cxp.dte.*') ? 'background: #d97706; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-file-code"></i> Importar JSON DTE
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxp.reportes.antiguedad') }}"
                       style="{{ request()->routeIs('cxp.reportes.antiguedad*') ? 'background: #d97706; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-clock-rotate-left"></i> Antigüedad CxP
                    </a>
                </li>
                <li>
                    <a href="{{ route('cxp.reportes.estado_cuenta') }}"
                       style="{{ request()->routeIs('cxp.reportes.estado_cuenta*') ? 'background: #d97706; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-address-card"></i> Estado Cta. Proveedor
                    </a>
                </li>
            </ul>
        </li>
        @endif

        <!-- IVA (Oculto para Bodegueros) -->
        @if(!$esBodeguero)
        @php
            $enIva = request()->is('iva/*');
            $enIvaReportes = request()->is('iva/reportes*');
            $enIvaCorrelativos = request()->is('iva/correlativos*');
            $enIvaEmisores = request()->is('iva/emisores*');
        @endphp
        <li class="sidebar-section">
            <button class="sidebar-item" onclick="toggleSubmenu('ivaMenu')">
                <i class="fa-solid fa-file-invoice-dollar"></i>
                <span class="item-text">IVA</span>
                <i class="fa-solid fa-chevron-down arrow {{ $enIva ? 'rotate' : '' }}"></i>
            </button>

            <ul id="ivaMenu" class="sidebar-submenu {{ $enIva ? 'open' : '' }}">
                <li>
                    <button type="button"
                            class="sidebar-subtoggle"
                            onclick="toggleSubmenu('ivaReportesMenu')"
                            style="width: calc(100% - 20px); margin: 6px 10px; padding: 10px 14px; background: #1e293b; color: #93c5fd; border: 1px solid #334155; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; cursor: pointer; font-size: 13px; font-weight: 700;">
                        <span><i class="fa-solid fa-chart-column" style="margin-right: 8px;"></i>Reportes</span>
                        <i class="fa-solid fa-chevron-down arrow {{ $enIvaReportes ? 'rotate' : '' }}"></i>
                    </button>

                    <ul id="ivaReportesMenu" class="sidebar-submenu {{ $enIvaReportes ? 'open' : '' }}" style="padding-left: 10px;">
                        <li>
                            <a href="{{ route('iva.reportes.ventas_diarias') }}"
                               style="{{ request()->routeIs('iva.reportes.ventas_diarias*') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                                <i class="fa-solid fa-receipt"></i> Ventas Diarias (DTE)
                            </a>
                        </li>
                        @if($puedeVerCxc)
                        <li>
                            <a href="{{ route('iva.reportes.libro_ventas') }}"
                               style="{{ request()->routeIs('iva.reportes.libro_ventas*') ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                                <i class="fa-solid fa-book-bookmark"></i> Libro de Ventas (MH)
                            </a>
                        </li>
                        @endif
                    </ul>
                </li>

                @if(!$esVendedor)
                <li>
                    <a href="{{ route('iva.correlativos.index') }}"
                       style="{{ $enIvaCorrelativos ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-list-ol"></i> Correlativos DTE
                    </a>
                </li>
                @endif

                @if(auth()->check() && (int)auth()->user()->id_rol === 4)
                <li>
                    <a href="{{ route('iva.emisores.index') }}"
                       style="{{ $enIvaEmisores ? 'background: #2563eb; color: #fff; font-weight: 700;' : '' }}">
                        <i class="fa-solid fa-building-shield"></i> Emisores DTE
                    </a>
                </li>
                @endif
            </ul>
        </li>
        @endif

    </ul>
  </div>
</aside>

<script>
function toggleSubmenu(id) {
    const submenu = document.getElementById(id);
    submenu.classList.toggle("open");

    const arrow = submenu.previousElementSibling.querySelector(".arrow");
    arrow.classList.toggle("rotate");
}

function toggleSidebar() {
    const sidebar = document.getElementById("sidebar");
    sidebar.classList.toggle("collapsed");

    document.querySelector(".content").classList.toggle("content-collapsed");
}
</script>

<script>
document.addEventListener("DOMContentLoaded", function() {

    // === Al cargar: abrir el submenu almacenado ===
    let openMenu = localStorage.getItem("sidebar_open");

    if (openMenu) {
        const submenu = document.getElementById(openMenu);
        if (submenu) {
            submenu.classList.add("open");
            submenu.previousElementSibling.querySelector(".arrow").classList.add("rotate");
        }
    }

    // === Guardar menú abierto cuando se hace clic ===
    document.querySelectorAll(".sidebar-item").forEach(item => {
        item.addEventListener("click", function() {
            let target = this.getAttribute("onclick").match(/'(.+)'/)[1];
            localStorage.setItem("sidebar_open", target);
        });
    });
});
</script>
