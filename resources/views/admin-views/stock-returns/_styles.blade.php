{{-- تنسيق مشترك لصفحتي طلبات إرجاع البضاعة، بنفس لغة بقية صفحات اللوحة. --}}
<style>
    .sr-page {
        direction: rtl;
        background: linear-gradient(135deg, rgba(17, 36, 90, .05), rgba(245, 158, 11, .08)), #f4f8fb;
        min-height: calc(100vh - 4rem);
        padding: 2rem 0 2.5rem;
        color: #102a43;
    }
    .sr-shell { display: flex; flex-direction: column; gap: 1.15rem; }

    .sr-hero, .sr-card {
        border: 1px solid #d9e6f2;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 14px 32px rgba(15, 23, 42, .08);
    }
    .sr-hero {
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: 1rem;
        padding: 1.4rem 1.6rem;
        background: linear-gradient(135deg, #111857, #1d4ed8);
        color: #fff;
    }
    .sr-hero h1 {
        display: flex; align-items: center; gap: .75rem;
        margin: 0; color: #fff; font-size: 1.6rem; font-weight: 900;
    }
    .sr-hero h1 .sr-icon {
        width: 3rem; height: 3rem; border-radius: 10px;
        display: inline-flex; align-items: center; justify-content: center;
        background: rgba(255, 255, 255, .14); font-size: 1.4rem;
    }
    .sr-hero p { margin: .35rem 0 0; color: rgba(255, 255, 255, .78); font-weight: 600; }

    .sr-pill {
        display: inline-flex; align-items: center; gap: .4rem;
        padding: .45rem 1rem; border-radius: 999px;
        font-weight: 800; font-size: .85rem; white-space: nowrap;
    }
    .sr-pill--pending  { background: #fef3c7; color: #92400e; }
    .sr-pill--approved { background: #d1fae5; color: #065f46; }
    .sr-pill--rejected { background: #fee2e2; color: #991b1b; }
    .sr-pill--light    { background: #facc15; color: #111857; }

    .sr-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem; }
    .sr-stat { padding: 1.1rem 1.25rem; }
    .sr-stat small { display: block; color: #627d98; font-weight: 700; margin-bottom: .3rem; }
    .sr-stat strong { font-size: 1.6rem; font-weight: 900; color: #111857; }
    .sr-stat--pending strong  { color: #b45309; }
    .sr-stat--approved strong { color: #047857; }
    .sr-stat--rejected strong { color: #b91c1c; }

    .sr-card-head {
        display: flex; align-items: center; justify-content: space-between; gap: .75rem;
        padding: 1rem 1.35rem; border-bottom: 1px solid #e6eef6;
    }
    .sr-card-head h2 { margin: 0; font-size: 1.05rem; font-weight: 900; color: #111857; }
    .sr-card-body { padding: 1.35rem; }

    .sr-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
    .sr-meta-item {
        padding: .9rem 1rem; border-radius: 10px;
        background: #f7fafc; border: 1px solid #edf2f7;
    }
    .sr-meta-item small { display: block; color: #627d98; font-weight: 700; margin-bottom: .25rem; }
    .sr-meta-item span { font-weight: 800; color: #102a43; }

    .sr-note {
        margin-top: 1rem; padding: 1rem 1.1rem; border-radius: 10px;
        background: #eff6ff; border-inline-start: 4px solid #1d4ed8;
        line-height: 1.9; font-weight: 600;
    }
    .sr-note small { display: block; color: #1d4ed8; font-weight: 800; margin-bottom: .2rem; }
    .sr-note--admin { background: #f0fdf4; border-color: #059669; }
    .sr-note--admin small { color: #059669; }

    .sr-table-wrap { overflow-x: auto; }
    .sr-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
    .sr-table th {
        background: #f1f5f9; color: #334e68; font-weight: 800; font-size: .88rem;
        padding: .85rem 1rem; text-align: right; white-space: nowrap;
    }
    .sr-table td { padding: .9rem 1rem; border-top: 1px solid #edf2f7; vertical-align: middle; }
    .sr-table tbody tr:hover { background: #f8fbff; }
    .sr-table tfoot td { background: #f8fafc; font-weight: 900; color: #111857; }
    .sr-qty {
        display: inline-block; min-width: 3.2rem; text-align: center;
        padding: .3rem .7rem; border-radius: 8px;
        background: #e0e7ff; color: #3730a3; font-weight: 900;
    }
    .sr-code { font-family: monospace; color: #627d98; font-weight: 700; }
    .sr-seller { display: flex; align-items: center; gap: .65rem; font-weight: 800; }
    .sr-avatar {
        width: 2.3rem; height: 2.3rem; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        background: linear-gradient(135deg, #1d4ed8, #111857); color: #fff;
        font-weight: 900; font-size: .9rem; flex-shrink: 0;
    }

    .sr-info {
        display: flex; gap: .6rem; align-items: flex-start;
        padding: .9rem 1.1rem; border-radius: 10px;
        background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-weight: 700;
    }
    .sr-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; margin-top: 1rem; }
    .sr-action { padding: 1.1rem; border-radius: 12px; border: 1px solid #e6eef6; background: #fbfdff; }
    .sr-action label { font-weight: 800; color: #334e68; }
    .sr-action textarea { border-radius: 10px; resize: vertical; }
    .sr-action--approve { border-color: #a7f3d0; background: #f0fdf9; }
    .sr-action--reject  { border-color: #fecaca; background: #fff7f7; }

    .sr-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: .45rem;
        border: 0; border-radius: 10px; padding: .7rem 1.2rem;
        font-weight: 800; transition: transform .15s ease, box-shadow .15s ease;
        text-decoration: none !important;
    }
    .sr-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 18px rgba(15, 23, 42, .12); }
    .sr-btn--approve { background: #059669; color: #fff; width: 100%; }
    .sr-btn--reject  { background: #dc2626; color: #fff; width: 100%; }
    .sr-btn--ghost   { background: #fff; color: #111857; border: 1px solid #c7d6e6; }
    .sr-btn--view    { background: #eef2ff; color: #3730a3; padding: .45rem .9rem; font-size: .85rem; }
    .sr-btn--hero    { background: rgba(255, 255, 255, .14); color: #fff; }

    .sr-empty { text-align: center; padding: 3rem 1rem; color: #829ab1; font-weight: 700; }
    .sr-empty i { font-size: 2.6rem; display: block; margin-bottom: .6rem; color: #bcccdc; }
    .sr-row-pending { background: #fffdf5; }

    @media (max-width: 575px) {
        .sr-hero h1 { font-size: 1.25rem; }
        .sr-card-body { padding: 1rem; }
    }
</style>
