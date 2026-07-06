    </div><!-- /.content-inner -->
  </main><!-- /#ckh-content -->
</div><!-- /#ckh-main -->

<script src="<?= defined('CK_ROOT_PREFIX') ? CK_ROOT_PREFIX : '' ?>assets/lib/bootstrap.bundle.min.js"></script>

<?php if (!empty($EXTRA_FOOTER)) echo $EXTRA_FOOTER; ?>

<script>
/* ===== Sidebar toggle (mobile: overlay, desktop: hide/show) ===== */
function ckhToggleSidebar() {
  const isDesktop = window.innerWidth >= 992;
  if (isDesktop) {
    const hidden = document.documentElement.classList.toggle('ckh-sidebar-hidden');
    localStorage.setItem('ckh-sidebar-hidden', hidden ? '1' : '');
    /* Let Chart.js re-fit after CSS transition ends */
    setTimeout(() => window.dispatchEvent(new Event('resize')), 320);
  } else {
    document.getElementById('ckh-sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show');
  }
}
function ckhCloseSidebar() {
  document.getElementById('ckh-sidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('show');
}
/* On resize crossing the breakpoint, drop mobile classes */
window.addEventListener('resize', () => {
  if (window.innerWidth >= 992) {
    document.getElementById('ckh-sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
  }
});

/* ===== Live clock (Thai format) ===== */
(function () {
  const dateEl = document.getElementById('tbDate');
  const timeEl = document.getElementById('tbTime');
  if (!dateEl || !timeEl) return;

  const thDays = ['อาทิตย์','จันทร์','อังคาร','พุธ','พฤหัสบดี','ศุกร์','เสาร์'];
  const thMonths = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
                    'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];

  function tick() {
    const now = new Date();
    const day = thDays[now.getDay()];
    const d   = now.getDate();
    const m   = thMonths[now.getMonth()];
    const y   = now.getFullYear() + 543;
    const hh  = String(now.getHours()).padStart(2,'0');
    const mm  = String(now.getMinutes()).padStart(2,'0');
    const ss  = String(now.getSeconds()).padStart(2,'0');
    dateEl.textContent = `${day}ที่ ${d} ${m} พ.ศ. ${y}`;
    timeEl.textContent = `เวลา ${hh}:${mm}:${ss} น.`;
  }
  tick();
  setInterval(tick, 1000);
})();

/* ===== Theme toggle (Light ↔ Dark) ===== */
(function () {
  const btn  = document.getElementById('themeToggleBtn');
  const icon = document.getElementById('themeToggleIcon');
  if (!btn) return;

  function apply(theme) {
    if (theme === 'dark') {
      document.documentElement.setAttribute('data-theme', 'dark');
      icon.textContent = 'light_mode';
    } else {
      document.documentElement.removeAttribute('data-theme');
      icon.textContent = 'dark_mode';
    }
  }
  apply(localStorage.getItem('ckh-theme') || 'light');

  btn.addEventListener('click', function () {
    const cur = localStorage.getItem('ckh-theme') || 'light';
    const next = cur === 'dark' ? 'light' : 'dark';
    localStorage.setItem('ckh-theme', next);
    apply(next);
  });
})();

/* ===== Keyboard shortcut: Escape closes sidebar ===== */
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') ckhCloseSidebar();
});
</script>
</body>
</html>
