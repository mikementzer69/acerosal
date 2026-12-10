@if(isset($paginator) && $paginator instanceof \Illuminate\Pagination\LengthAwarePaginator && $paginator->total() > 0)
    <div class="cxc-pagination-bar">
        <div class="cxc-pagination-summary">
            Mostrando del <strong style="color: #ffffff;">{{ $paginator->firstItem() ?? 0 }}</strong>
            al <strong style="color: #ffffff;">{{ $paginator->lastItem() ?? 0 }}</strong>
            de un total de <strong style="color: #38bdf8;">{{ $paginator->total() }}</strong> {{ $etiqueta ?? 'registros' }}
        </div>
        @if($paginator->hasPages())
            <div class="erp-pagination" style="margin: 0;">
                {{ $paginator->withQueryString()->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>

    @once
    <style>
        .cxc-pagination-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 14px;
            margin-bottom: 18px;
            flex-wrap: wrap;
            gap: 14px;
            padding: 11px 18px;
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 10px;
        }
        .cxc-pagination-summary {
            color: #cbd5e1;
            font-size: 13px;
        }
        .erp-pagination nav {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .erp-pagination .pagination {
            display: flex;
            list-style: none;
            gap: 6px;
            padding: 0;
            margin: 0;
            align-items: center;
        }
        .erp-pagination .page-item {
            display: inline-block;
        }
        .erp-pagination .page-link {
            background-color: #1e293b !important;
            border: 1px solid #334155 !important;
            color: #e2e8f0 !important;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.86rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .erp-pagination .page-item.active .page-link {
            background-color: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: #ffffff !important;
            font-weight: 700;
            box-shadow: 0 0 8px rgba(59, 130, 246, 0.35);
        }
        .erp-pagination .page-item.disabled .page-link {
            background-color: #0f172a !important;
            border-color: #1e293b !important;
            color: #475569 !important;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .erp-pagination .page-link:hover:not(.disabled) {
            background-color: #334155 !important;
            color: #38bdf8 !important;
            border-color: #38bdf8 !important;
        }
        .erp-pagination .small.text-muted,
        .erp-pagination p {
            display: none !important;
        }
    </style>
    @endonce
@endif
