<style>
    @page {
        margin: 26px 34px 56px 34px;
    }
    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 10.5px;
        color: #1e293b;
        line-height: 1.45;
    }
    .info-grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-bottom: 18px;
    }
    .info-box {
        width: 48%;
        vertical-align: top;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 10px 12px;
    }
    .info-spacer {
        width: 4%;
    }
    .info-label {
        font-size: 8.5px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: #ea580c;
        margin-bottom: 5px;
    }
    .info-title {
        font-size: 12px;
        font-weight: bold;
        color: #0f172a;
        margin-bottom: 3px;
    }
    .meta-table {
        width: 100%;
        border-collapse: collapse;
    }
    .meta-table td {
        padding: 2px 0;
        font-size: 10px;
    }
    .meta-table td.label {
        color: #64748b;
        width: 44%;
    }
    .meta-table td.val {
        color: #0f172a;
        font-weight: bold;
        text-align: right;
    }
    .status-pill {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 3px;
        font-size: 8.5px;
        font-weight: bold;
        text-transform: uppercase;
        background: #fff7ed;
        color: #c2410c;
        border: 1px solid #fdba74;
    }
    table.items {
        width: 100%;
        border-collapse: collapse;
        margin-top: 6px;
    }
    table.items th {
        background: #0f172a;
        color: #ffffff;
        font-size: 9px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 9px 10px;
        text-align: left;
        border: 1px solid #0f172a;
    }
    table.items td {
        padding: 8px 10px;
        border-bottom: 1px solid #e2e8f0;
        border-left: 1px solid #f1f5f9;
        border-right: 1px solid #f1f5f9;
    }
    table.items tbody tr:nth-child(even) {
        background: #f8fafc;
    }
    .right {
        text-align: right !important;
    }
    .totals-wrap {
        width: 100%;
        margin-top: 16px;
    }
    .totals {
        width: 44%;
        margin-left: auto;
        border-collapse: collapse;
        border: 1px solid #e2e8f0;
    }
    .totals td {
        padding: 6px 10px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 10px;
    }
    .totals tr.grand td {
        background: #0f172a;
        color: #ffffff;
        font-weight: bold;
        font-size: 11px;
        border-bottom: none;
    }
    .totals tr.balance td {
        background: #fff7ed;
        color: #c2410c;
        font-weight: bold;
        font-size: 11px;
        border-top: 2px solid #f97316;
        border-bottom: none;
    }
    .callout {
        margin-top: 18px;
        background: #f8fafc;
        border-left: 3px solid #f97316;
        padding: 9px 12px;
        font-size: 9.5px;
        color: #334155;
    }
    .callout strong {
        color: #0f172a;
        display: block;
        margin-bottom: 3px;
        font-size: 9px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .pdf-footer {
        position: fixed;
        bottom: -38px;
        left: 0;
        right: 0;
        border-top: 2px solid #f97316;
        padding-top: 6px;
        font-size: 8.5px;
        color: #64748b;
        text-align: center;
    }
</style>
