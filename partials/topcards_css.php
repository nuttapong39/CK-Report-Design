<?php
/**
 * Shared CSS for "Top N Summary Cards" widget used on
 * OPD / Drug / IPD / Income dashboards.
 *
 * Usage — inside a dashboard page BEFORE requiring header.php:
 *   ob_start(); require __DIR__ . '/../../partials/topcards_css.php';
 *   $EXTRA_HEAD = ob_get_clean() . $EXTRA_HEAD;
 */
?>
<style>
  .dep-status-row {
    display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 20px;
  }
  @media (max-width: 991.98px) { .dep-status-row { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 575.98px) { .dep-status-row { grid-template-columns: 1fr; } }

  .dep-card {
    position: relative;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 14px;
    padding: 14px 16px;
    box-shadow: var(--card-shadow);
    overflow: hidden;
    transition: transform .22s cubic-bezier(.4,0,.2,1), box-shadow .22s;
    display: flex; align-items: center; gap: 12px;
  }
  .dep-card:hover { transform: translateY(-3px); box-shadow: var(--card-shadow-hover); }
  .dep-card::before {
    content: '';
    position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, var(--dep-c, #3b82f6), var(--dep-c2, #1d4ed8));
  }
  .dep-card .dep-ic {
    width: 46px; height: 46px; border-radius: 12px;
    background: linear-gradient(135deg, var(--dep-c, #3b82f6), var(--dep-c2, #1d4ed8));
    color: #fff;
    display: grid; place-items: center; flex-shrink: 0;
    box-shadow: 0 4px 10px -2px color-mix(in srgb, var(--dep-c, #3b82f6) 40%, transparent);
  }
  .dep-card .dep-ic .msi { font-size: 1.55rem; }
  .dep-card .dep-body { flex: 1; min-width: 0; }
  .dep-card .dep-rank {
    position: absolute; top: 8px; right: 12px;
    font-size: .72rem; font-weight: 700;
    color: var(--dep-c, #3b82f6); opacity: .8;
  }
  .dep-card .dep-name {
    font-size: .88rem; font-weight: 700;
    line-height: 1.2;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    color: var(--text);
  }
  .dep-card .dep-meta {
    font-size: .72rem; color: var(--muted); margin-top: 2px;
  }
  .dep-card .dep-value {
    font-size: 1.55rem; font-weight: 800; color: var(--text);
    line-height: 1.1; margin-top: 6px;
    font-variant-numeric: tabular-nums;
  }
  .dep-card .dep-value small { font-size: .62rem; color: var(--muted); font-weight: 500; margin-left: 4px; }
  .dep-card .dep-pct {
    display: inline-block; margin-top: 4px;
    background: color-mix(in srgb, var(--dep-c, #3b82f6) 12%, transparent);
    color: var(--dep-c, #3b82f6);
    padding: 1px 8px; border-radius: 10px;
    font-size: .68rem; font-weight: 700;
  }
  .dep-card.skeleton { pointer-events: none; }
  .dep-card.skeleton .dep-ic,
  .dep-card.skeleton .dep-name,
  .dep-card.skeleton .dep-value,
  .dep-card.skeleton .dep-meta {
    background: linear-gradient(90deg, var(--input-bg) 0%, var(--card-border) 50%, var(--input-bg) 100%);
    background-size: 200% 100%; animation: skel 1.4s ease-in-out infinite;
    color: transparent; border-radius: 6px;
  }
  @keyframes skel { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }

  /* Blinking warning badges (admit / current / hot) */
  .badge-warn {
    display: inline-flex; align-items: center; gap: 3px;
    color: #fff;
    padding: 2px 8px 2px 6px;
    border-radius: 10px;
    font-weight: 700; font-size: .68rem;
    letter-spacing: .04em; text-transform: uppercase;
    margin-left: 6px; vertical-align: middle;
    animation: blink-warn 1.4s ease-in-out infinite;
    box-shadow: 0 0 0 0 var(--warn-c, rgba(220,38,38,.55));
  }
  .badge-warn .msi { font-size: .8rem; }
  .badge-warn.red    { background: linear-gradient(135deg, #dc2626, #b91c1c); --warn-c: rgba(220,38,38,.55); }
  .badge-warn.green  { background: linear-gradient(135deg, #16a34a, #15803d); --warn-c: rgba(22,163,74,.55); }
  .badge-warn.orange { background: linear-gradient(135deg, #ea580c, #c2410c); --warn-c: rgba(234,88,12,.55); }
  @keyframes blink-warn {
    0%, 100% {
      transform: scale(1);
      box-shadow: 0 0 0 0 var(--warn-c);
      filter: brightness(1);
    }
    50% {
      transform: scale(1.06);
      box-shadow: 0 0 0 6px transparent;
      filter: brightness(1.15);
    }
  }
  /* Row highlight variants */
  tr.row-warn.red    td { background: rgba(220,38,38,.05) !important; }
  tr.row-warn.red    td:first-child { box-shadow: inset 3px 0 0 #dc2626; }
  tr.row-warn.green  td { background: rgba(22,163,74,.05) !important; }
  tr.row-warn.green  td:first-child { box-shadow: inset 3px 0 0 #16a34a; }
  tr.row-warn.orange td { background: rgba(234,88,12,.05) !important; }
  tr.row-warn.orange td:first-child { box-shadow: inset 3px 0 0 #ea580c; }

  /* Static status badges (no animation) — for neutral/positive states */
  .badge-status {
    display: inline-flex; align-items: center; gap: 3px;
    padding: 2px 8px 2px 6px;
    border-radius: 10px;
    font-weight: 700; font-size: .68rem;
    letter-spacing: .04em; text-transform: uppercase;
    margin-left: 6px; vertical-align: middle;
    border: 1px solid transparent;
  }
  .badge-status .msi { font-size: .8rem; }
  .badge-status.blue {
    background: rgba(59,130,246,.12); color: #1d4ed8;
    border-color: rgba(59,130,246,.25);
  }
  html[data-theme="dark"] .badge-status.blue { color: #93c5fd; background: rgba(59,130,246,.18); }
  .badge-status.slate {
    background: rgba(100,116,139,.12); color: #475569;
    border-color: rgba(100,116,139,.25);
  }
  html[data-theme="dark"] .badge-status.slate { color: #cbd5e1; background: rgba(148,163,184,.15); }
  .badge-status.emerald {
    background: rgba(16,185,129,.12); color: #047857;
    border-color: rgba(16,185,129,.25);
  }
  html[data-theme="dark"] .badge-status.emerald { color: #6ee7b7; background: rgba(16,185,129,.15); }
</style>
