/**
 * TARHub Module 5 — Frontend UI/UX Prototype Interactions
 * Purely illustrative client-side preview behavior (no backend, DB, or API).
 */
(function () {
  'use strict';

  /* ------------------------------------------------------------------------
     Shared Prototype Toast Helper
     ------------------------------------------------------------------------ */
  function ensureToastContainer() {
    let container = document.getElementById('thToastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'thToastContainer';
      container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
      container.style.zIndex = '1080';
      document.body.appendChild(container);
    }
    return container;
  }

  window.showPrototypeToast = function (message, tone) {
    const container = ensureToastContainer();
    const toneClass =
      tone === 'success'
        ? 'text-bg-success'
        : tone === 'warning'
        ? 'text-bg-warning'
        : tone === 'danger'
        ? 'text-bg-danger'
        : 'text-bg-dark';

    const toastEl = document.createElement('div');
    toastEl.className = 'toast align-items-center border-0 shadow-lg ' + toneClass;
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');
    toastEl.innerHTML =
      '<div class="d-flex">' +
      '<div class="toast-body small fw-medium">' +
      '<i class="bi bi-info-circle me-2"></i>' +
      message +
      '</div>' +
      '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
      '</div>';

    container.appendChild(toastEl);
    const toast = new bootstrap.Toast(toastEl, { delay: 3400 });
    toast.show();
    toastEl.addEventListener('hidden.bs.toast', function () {
      toastEl.remove();
    });
  };

  /* ------------------------------------------------------------------------
     Generic Pill & Search Filtering (Reused across Module 5 Pages)
     ------------------------------------------------------------------------ */
  function initFilterControls() {
    const pillGroups = document.querySelectorAll('[data-filter-group]');
    pillGroups.forEach(function (group) {
      const targetSelector = group.getAttribute('data-filter-group');
      const searchInputId = group.getAttribute('data-search-input');
      const searchInput = searchInputId ? document.getElementById(searchInputId) : null;
      let activeFilter = 'all';

      function applyFilter() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const items = document.querySelectorAll(targetSelector);
        let visibleCount = 0;

        items.forEach(function (item) {
          const cats = (item.getAttribute('data-category') || '').toLowerCase().split(/\s+/);
          const text = item.textContent.toLowerCase();
          const matchCat = activeFilter === 'all' || cats.includes(activeFilter);
          const matchQuery = !query || text.includes(query);
          const show = matchCat && matchQuery;
          item.classList.toggle('d-none', !show);
          if (show) visibleCount += 1;
        });

        const emptyId = group.getAttribute('data-empty-state');
        if (emptyId) {
          const emptyEl = document.getElementById(emptyId);
          if (emptyEl) emptyEl.classList.toggle('d-none', visibleCount > 0);
        }
      }

      group.querySelectorAll('[data-filter-value]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          group.querySelectorAll('[data-filter-value]').forEach(function (b) {
            b.classList.remove('active');
          });
          btn.classList.add('active');
          activeFilter = btn.getAttribute('data-filter-value') || 'all';
          applyFilter();
        });
      });

      if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
      }
    });

    // Global navbar search filters page-level search input if present
    const globalSearch = document.getElementById('thGlobalSearch');
    if (globalSearch) {
      globalSearch.addEventListener('input', function () {
        const pageSearch = document.querySelector('[data-page-search]');
        if (pageSearch) {
          pageSearch.value = globalSearch.value;
          pageSearch.dispatchEvent(new Event('input', { bubbles: true }));
        }
      });
    }
  }

  /* ------------------------------------------------------------------------
     Interactive SVG Chart Hover Tooltips
     ------------------------------------------------------------------------ */
  function initChartTooltips() {
    document.querySelectorAll('.th-chart-box').forEach(function (box) {
      const tip = box.querySelector('.th-chart-tooltip');
      if (!tip) return;

      box.querySelectorAll('[data-chart-tip]').forEach(function (node) {
        node.style.cursor = 'pointer';
        node.addEventListener('mouseenter', function () {
          tip.textContent = node.getAttribute('data-chart-tip');
          const boxRect = box.getBoundingClientRect();
          const nodeRect = node.getBoundingClientRect();
          tip.style.left = nodeRect.left - boxRect.left + nodeRect.width / 2 + 'px';
          tip.style.top = nodeRect.top - boxRect.top + 'px';
          tip.classList.add('visible');
        });
        node.addEventListener('mouseleave', function () {
          tip.classList.remove('visible');
        });
      });
    });
  }

  /* ------------------------------------------------------------------------
     Prototype Action Triggers (Buttons & Demo Forms)
     ------------------------------------------------------------------------ */
  function initPrototypeActions() {
    document.querySelectorAll('[data-proto-toast]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        if (el.tagName === 'A' && el.getAttribute('href') === '#') e.preventDefault();
        window.showPrototypeToast(el.getAttribute('data-proto-toast'), el.getAttribute('data-proto-tone') || 'info');
      });
    });

    document.querySelectorAll('[data-proto-form]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        const modalEl = form.closest('.modal');
        if (modalEl) {
          const modalInstance = bootstrap.Modal.getInstance(modalEl);
          if (modalInstance) modalInstance.hide();
        }
        window.showPrototypeToast(
          form.getAttribute('data-proto-form') || 'UI Prototype Preview: Form layout validated (not persisted).',
          'success'
        );
        form.reset();
      });
    });
  }

  /* ------------------------------------------------------------------------
     Budget Allocation Page: Event Breakdown Modal
     ------------------------------------------------------------------------ */
  const BUDGET_DETAILS = {
    techfest: {
      title: 'TARUMT TechFest 2026',
      ref: 'BUD-2026-011 · Approved by DSA',
      date: '14 Nov 2026 · Dewan Tunku Abdul Rahman (DTAR)',
      allocated: 'RM 6,500.00',
      spent: 'RM 4,350.00',
      remaining: 'RM 2,150.00',
      items: [
        { name: 'Venue Setup, Stage & AV Equipment', alloc: 2400, spent: 1950 },
        { name: 'Catering & VIP Refreshments', alloc: 1800, spent: 1120 },
        { name: 'Prizes, Trophies & E-Certificates', alloc: 1300, spent: 800 },
        { name: 'Publicity Banners & Event Lanyards', alloc: 1000, spent: 480 }
      ]
    },
    hackathon: {
      title: 'Annual Coding Hackathon',
      ref: 'BUD-2026-014 · Approved by DSA',
      date: '28 Nov 2026 · Block K Auditorium',
      allocated: 'RM 5,200.00',
      spent: 'RM 4,620.00',
      remaining: 'RM 580.00',
      items: [
        { name: 'Cash Prizes & Sponsor Swag Kits', alloc: 2500, spent: 2500 },
        { name: '24-Hour Participant Meals & Coffee', alloc: 1700, spent: 1490 },
        { name: 'Cloud Credits & API Sandbox Vouchers', alloc: 600, spent: 420 },
        { name: 'Signage & Registration Desk Supplies', alloc: 400, spent: 210 }
      ]
    },
    career: {
      title: 'AI & FinTech Career Night',
      ref: 'BUD-2026-019 · Approved by Committee',
      date: '05 Dec 2026 · Bangunan Tun Tan Siew Sin',
      allocated: 'RM 3,800.00',
      spent: 'RM 1,920.00',
      remaining: 'RM 1,880.00',
      items: [
        { name: 'Industry Speaker Honorarium & Tokens', alloc: 1200, spent: 800 },
        { name: 'Networking Dinner & Hi-Tea', alloc: 1500, spent: 720 },
        { name: 'Booth Backdrop & Name Badges', alloc: 700, spent: 400 },
        { name: 'Contingency Buffer', alloc: 400, spent: 0 }
      ]
    },
    orientation: {
      title: 'Freshers Orientation Camp',
      ref: 'BUD-2026-005 · Completed Audit',
      date: '18 Oct 2026 · Main Campus & Sports Complex',
      allocated: 'RM 3,000.00',
      spent: 'RM 1,725.00',
      remaining: 'RM 1,275.00',
      items: [
        { name: 'Group T-Shirts & Welcome Packs', alloc: 1400, spent: 980 },
        { name: 'Lunch Packs & Hydration Stations', alloc: 1000, spent: 560 },
        { name: 'Ice-Breaking Props & First Aid Kit', alloc: 600, spent: 185 }
      ]
    }
  };

  function initBudgetDetailModal() {
    const modalEl = document.getElementById('budgetDetailModal');
    if (!modalEl) return;

    document.querySelectorAll('[data-budget-key]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const key = btn.getAttribute('data-budget-key');
        const data = BUDGET_DETAILS[key];
        if (!data) return;

        modalEl.querySelector('#bdTitle').textContent = data.title;
        modalEl.querySelector('#bdRef').textContent = data.ref;
        modalEl.querySelector('#bdDate').textContent = data.date;
        modalEl.querySelector('#bdAlloc').textContent = data.allocated;
        modalEl.querySelector('#bdSpent').textContent = data.spent;
        modalEl.querySelector('#bdRem').textContent = data.remaining;

        const listEl = modalEl.querySelector('#bdLines');
        listEl.innerHTML = data.items
          .map(function (line) {
            const pct = Math.min(100, Math.round((line.spent / line.alloc) * 100));
            const barTone = pct >= 90 ? 'coral' : pct >= 75 ? 'amber' : 'teal';
            const rem = (line.alloc - line.spent).toFixed(2);
            return (
              '<div class="mb-3">' +
              '<div class="d-flex justify-content-between align-items-baseline mb-1">' +
              '<span class="fw-semibold small">' + line.name + '</span>' +
              '<span class="small th-num text-muted">RM ' + line.spent.toFixed(2) + ' / RM ' + line.alloc.toFixed(2) + '</span>' +
              '</div>' +
              '<div class="th-progress mb-1">' +
              '<div class="th-progress-bar ' + barTone + '" style="width:' + pct + '%"></div>' +
              '</div>' +
              '<div class="d-flex justify-content-between small text-muted" style="font-size:0.74rem">' +
              '<span>' + pct + '% utilized</span>' +
              '<span>Remaining: <strong class="text-dark th-num">RM ' + rem + '</strong></span>' +
              '</div>' +
              '</div>'
            );
          })
          .join('');
      });
    });
  }

  /* ------------------------------------------------------------------------
     Sponsorship Page: Sponsor Detail Modal
     ------------------------------------------------------------------------ */
  const SPONSOR_DETAILS = {
    nexatech: {
      name: 'NexaTech Cloud Sdn. Bhd.',
      tier: 'Platinum Partner',
      contact: 'Mr. Jason Lim · Head of Campus Relations',
      email: 'jason.lim@nexatech.example.my',
      mou: 'MOU-2026-088 · Signed 02 Oct 2026',
      event: 'TARUMT TechFest 2026 & Hackathon',
      pledged: 'RM 6,000.00',
      paid: 'RM 6,000.00',
      status: 'Paid in Full',
      badge: 'success',
      notes: 'Includes keynote slot, main stage logo placement, and 2 recruitment booths at DTAR foyer.'
    },
    finpulse: {
      name: 'FinPulse Digital Malaysia',
      tier: 'Gold Partner',
      contact: 'Ms. Nurul Aina · Talent Acquisition Lead',
      email: 'aina.talent@finpulse.example.my',
      mou: 'MOU-2026-091 · Signed 15 Oct 2026',
      event: 'AI & FinTech Career Night',
      pledged: 'RM 4,500.00',
      paid: 'RM 2,500.00',
      status: 'Partial (55.6%)',
      badge: 'warning',
      notes: 'Tranche 1 (RM 2,500) received via DuitNow IBFT. Tranche 2 (RM 2,000) scheduled upon post-event impact summary.'
    },
    karya: {
      name: 'Karya Print & Merchandise',
      tier: 'Community Partner (In-Kind)',
      contact: 'Encik Hafizuddin · Operations Manager',
      email: 'orders@karyaprint.example.my',
      mou: 'MOU-2026-094 · Signed 20 Oct 2026',
      event: 'TARUMT TechFest 2026',
      pledged: 'RM 2,300.00 (In-Kind)',
      paid: 'RM 2,300.00 (Delivered)',
      status: 'In-Kind Fulfilled',
      badge: 'teal',
      notes: 'Supplied 300 printed event lanyards, 6 roll-up buntings, and committee polos in exchange for digital branding.'
    },
    bytecraft: {
      name: 'ByteCraft Solutions Bhd.',
      tier: 'Silver Partner',
      contact: 'Ms. Chloe Tan · Community Lead',
      email: 'chloe@bytecraft.example.my',
      mou: 'MOU-2026-102 · Invoiced 11 Nov 2026',
      event: 'Annual Coding Hackathon',
      pledged: 'RM 2,200.00',
      paid: 'RM 2,200.00',
      status: 'Paid in Full',
      badge: 'success',
      notes: 'Supports hackathon grand prize pool and 2 mentorship judges.'
    },
    velox: {
      name: 'Velox Broadband Campus',
      tier: 'Silver Partner',
      contact: 'Mr. Arvind Nair · Regional Marketing',
      email: 'arvind.n@velox.example.my',
      mou: 'MOU-2026-109 · Pending Invoice Settlement',
      event: 'Annual Coding Hackathon',
      pledged: 'RM 1,500.00',
      paid: 'RM 0.00',
      status: 'Pending Payment',
      badge: 'info',
      notes: 'Official invoice INV-SPN-019 issued. Finance team payment run slated for 08 Dec 2026.'
    }
  };

  function initSponsorDetailModal() {
    const modalEl = document.getElementById('sponsorDetailModal');
    if (!modalEl) return;

    document.querySelectorAll('[data-sponsor-key]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const data = SPONSOR_DETAILS[btn.getAttribute('data-sponsor-key')];
        if (!data) return;

        modalEl.querySelector('#spName').textContent = data.name;
        modalEl.querySelector('#spTier').textContent = data.tier;
        modalEl.querySelector('#spContact').textContent = data.contact;
        modalEl.querySelector('#spEmail').textContent = data.email;
        modalEl.querySelector('#spMou').textContent = data.mou;
        modalEl.querySelector('#spEvent').textContent = data.event;
        modalEl.querySelector('#spPledged').textContent = data.pledged;
        modalEl.querySelector('#spPaid').textContent = data.paid;
        modalEl.querySelector('#spNotes').textContent = data.notes;
        const badgeEl = modalEl.querySelector('#spStatusBadge');
        badgeEl.className = 'th-badge ' + data.badge;
        badgeEl.textContent = data.status;
      });
    });
  }

  /* ------------------------------------------------------------------------
     Expense Claims Split-Pane Workspace (Receipt Preview + Treasurer Review)
     ------------------------------------------------------------------------ */
  const DEMO_CLAIMS = {
    'CLM-2026-042': {
      id: 'CLM-2026-042',
      title: 'TechFest Committee & VIP Catering Deposit',
      claimant: 'Ahmad Danial Bin Roslan',
      studentId: '24WMR08142 · Logistics Lead',
      initials: 'AD',
      avatarBg: '#00798A',
      bank: 'Maybank · **** 4821',
      event: 'TARUMT TechFest 2026',
      category: 'Catering & Refreshments',
      submitted: '29 Nov 2026, 2:15 PM',
      amount: 680.0,
      beforeRem: 2150.0,
      status: 'Pending Review',
      badge: 'warning',
      fileName: 'inv_serimelati_catering_042.pdf (420 KB)',
      merchant: 'Seri Melati Campus Catering Sdn Bhd',
      merchantSub: 'Setapak Jaya, 53300 Kuala Lumpur · SST #W10-2004-32100',
      receiptNo: 'INV-SM-2026-8841',
      receiptDate: '28 Nov 2026',
      lines: [
        { desc: 'VIP Luncheon Bento Set (25 pax x RM 18.00)', amt: '450.00' },
        { desc: 'Mineral Water & Coffee Dispenser Package', amt: '150.00' },
        { desc: 'Campus Hall Delivery & Setup Fee', amt: '80.00' }
      ],
      note: '50% deposit paid upfront to confirm catering slot for DTAR VIP lounge.'
    },
    'CLM-2026-041': {
      id: 'CLM-2026-041',
      title: 'Hackathon Sound & HDMI Extension Cables',
      claimant: 'Chong Wei Xuan',
      studentId: '23WMR11094 · Technical Director',
      initials: 'WX',
      avatarBg: '#0F2942',
      bank: 'CIMB Bank · **** 7730',
      event: 'Annual Coding Hackathon',
      category: 'Venue & AV Equipment',
      submitted: '27 Nov 2026, 6:40 PM',
      amount: 318.5,
      beforeRem: 580.0,
      status: 'Pending Review',
      badge: 'warning',
      fileName: 'receipt_plaza_lowyat_tech.jpg (690 KB)',
      merchant: 'Lowyat Pro Audio & Cable Enterprise',
      merchantSub: 'Bukit Bintang, 55100 Kuala Lumpur',
      receiptNo: 'CS-992041',
      receiptDate: '26 Nov 2026',
      lines: [
        { desc: 'Heavy-Duty 15m HDMI 2.1 Cable (2 units)', amt: '178.00' },
        { desc: 'Surge Protected 6-Gang Power Strip (4 units)', amt: '140.50' }
      ],
      note: 'Urgent replacement needed for Block K Auditorium stage projector & team tables.'
    },
    'CLM-2026-039': {
      id: 'CLM-2026-039',
      title: 'Career Night Guest Speaker Appreciation Tokens',
      claimant: 'Priya Darshini Nair',
      studentId: '24WMR05319 · External Liaison',
      initials: 'PD',
      avatarBg: '#7A1D47',
      bank: 'Public Bank · **** 1904',
      event: 'AI & FinTech Career Night',
      category: 'Speaker Tokens',
      submitted: '25 Nov 2026, 11:05 AM',
      amount: 420.0,
      beforeRem: 1880.0,
      status: 'Approved',
      badge: 'teal',
      fileName: 'tarumt_coop_gift_receipt.pdf (310 KB)',
      merchant: 'TARUMT Campus Souvenir & Book Centre',
      merchantSub: 'Jalan Genting Kelang, Setapak, KL',
      receiptNo: 'TR-2026-3109',
      receiptDate: '24 Nov 2026',
      lines: [
        { desc: 'Crystal Plaque with Custom Engraving (3 pcs)', amt: '300.00' },
        { desc: 'TARUMT Executive Gift Box Packaging (3 pcs)', amt: '120.00' }
      ],
      note: 'Verified against speaker confirmation list. Ready for bank transfer batch.'
    },
    'CLM-2026-037': {
      id: 'CLM-2026-037',
      title: 'Emergency GrabExpress Banner Courier',
      claimant: 'Lim Jia Hao',
      studentId: '25WMR02910 · Publicity Comm',
      initials: 'JH',
      avatarBg: '#D97706',
      bank: 'Hong Leong · **** 6612',
      event: 'TARUMT TechFest 2026',
      category: 'Publicity & Printing',
      submitted: '22 Nov 2026, 4:50 PM',
      amount: 922.0,
      beforeRem: 2150.0,
      status: 'Clarification Needed',
      badge: 'danger',
      fileName: 'blur_screenshot_courier_037.png (185 KB)',
      merchant: 'Express Print & Same-Day Dispatch',
      merchantSub: 'Wangsa Maju, 53300 Kuala Lumpur',
      receiptNo: 'UNVERIFIED-IMG',
      receiptDate: '21 Nov 2026',
      lines: [
        { desc: 'Stage Backdrop Tarpaulin + Rush Print', amt: '850.00' },
        { desc: 'Same-Day Campus Courier Charge', amt: '72.00' }
      ],
      note: 'Uploaded screenshot lacks official supplier stamp & itemized tax invoice. Treasurer requested PDF invoice.'
    },
    'CLM-2026-034': {
      id: 'CLM-2026-034',
      title: 'Orientation First-Aid & Ice-Breaking Props',
      claimant: 'Siti Nurhaliza Aziz',
      studentId: '24WMR06411 · Welfare Exco',
      initials: 'SN',
      avatarBg: '#047857',
      bank: 'Bank Islam · **** 3305',
      event: 'Freshers Orientation Camp',
      category: 'Welfare & Props',
      submitted: '19 Oct 2026, 9:20 AM',
      amount: 185.0,
      beforeRem: 1460.0,
      status: 'Reimbursed',
      badge: 'success',
      fileName: 'watson_mrdiy_bundle_034.pdf (510 KB)',
      merchant: 'MR.DIY & Caring Pharmacy Setapak',
      merchantSub: 'Setapak Central Mall, Kuala Lumpur',
      receiptNo: 'MRD-88412 / CP-102',
      receiptDate: '18 Oct 2026',
      lines: [
        { desc: 'First-Aid Antiseptic, Bandages & Ice Packs', amt: '96.50' },
        { desc: 'Stationery, Markers & Game Props', amt: '88.50' }
      ],
      note: 'Reimbursed via DuitNow Ref #DN261021-8841 on 21 Oct 2026.'
    }
  };

  function initClaimsWorkspace() {
    const listContainer = document.getElementById('claimsQueueList');
    if (!listContainer) return;

    let selectedId = 'CLM-2026-042';
    const zoomBtn = document.getElementById('toggleReceiptZoom');
    const paperEl = document.getElementById('receiptPaperPreview');
    const modalPaperEl = document.getElementById('modalReceiptContent');

    function renderClaimDetail(claim) {
      if (!claim) return;
      selectedId = claim.id;

      document.getElementById('rcClaimId').textContent = claim.id;
      document.getElementById('rcTitle').textContent = claim.title;
      document.getElementById('rcAmount').textContent = 'RM ' + claim.amount.toFixed(2);
      document.getElementById('rcClaimant').textContent = claim.claimant;
      document.getElementById('rcStudentId').textContent = claim.studentId;
      document.getElementById('rcBank').textContent = claim.bank;
      document.getElementById('rcEvent').textContent = claim.event;
      document.getElementById('rcCategory').textContent = claim.category;
      document.getElementById('rcSubmitted').textContent = claim.submitted;
      document.getElementById('rcFileName').textContent = claim.fileName;
      document.getElementById('rcNote').textContent = claim.note;

      const avatarEl = document.getElementById('rcAvatar');
      avatarEl.textContent = claim.initials;
      avatarEl.style.backgroundColor = claim.avatarBg;

      const statusBadge = document.getElementById('rcStatusBadge');
      statusBadge.className = 'th-badge ' + claim.badge;
      statusBadge.textContent = claim.status;

      // Budget impact calculation
      const afterRem = claim.beforeRem - claim.amount;
      document.getElementById('rcBudgetBefore').textContent = 'RM ' + claim.beforeRem.toFixed(2);
      const afterEl = document.getElementById('rcBudgetAfter');
      afterEl.textContent = 'RM ' + afterRem.toFixed(2);
      afterEl.className = 'fw-bold th-num ' + (afterRem < 300 ? 'text-danger' : 'text-success');

      // Render crisp illustrative receipt document
      const receiptHtml =
        '<div class="text-center mb-2">' +
        '<div class="fw-bold text-uppercase" style="font-size:0.82rem;letter-spacing:0.04em">' + claim.merchant + '</div>' +
        '<div class="text-muted" style="font-size:0.68rem">' + claim.merchantSub + '</div>' +
        '</div>' +
        '<div class="th-receipt-divider"></div>' +
        '<div class="d-flex justify-content-between" style="font-size:0.7rem">' +
        '<span>Ref: <strong>' + claim.receiptNo + '</strong></span>' +
        '<span>Date: <strong>' + claim.receiptDate + '</strong></span>' +
        '</div>' +
        '<div class="th-receipt-divider"></div>' +
        claim.lines
          .map(function (l) {
            return (
              '<div class="d-flex justify-content-between gap-2 mb-1">' +
              '<span>' + l.desc + '</span>' +
              '<span class="th-num fw-semibold text-nowrap">RM ' + l.amt + '</span>' +
              '</div>'
            );
          })
          .join('') +
        '<div class="th-receipt-divider"></div>' +
        '<div class="d-flex justify-content-between align-items-center fw-bold" style="font-size:0.86rem">' +
        '<span>TOTAL PAID (MYR)</span>' +
        '<span class="th-num">RM ' + claim.amount.toFixed(2) + '</span>' +
        '</div>' +
        '<div class="mt-2 pt-2 border-top d-flex justify-content-between text-muted" style="font-size:0.65rem">' +
        '<span>Illustrative Receipt Preview</span>' +
        '<span>TARHub Module 5</span>' +
        '</div>';

      if (paperEl) paperEl.innerHTML = receiptHtml;
      if (modalPaperEl) modalPaperEl.innerHTML = receiptHtml;
    }

    listContainer.querySelectorAll('.th-claim-item').forEach(function (card) {
      card.addEventListener('click', function () {
        listContainer.querySelectorAll('.th-claim-item').forEach(function (c) {
          c.classList.remove('active');
        });
        card.classList.add('active');
        const id = card.getAttribute('data-claim-id');
        renderClaimDetail(DEMO_CLAIMS[id]);
      });
    });

    if (zoomBtn && paperEl) {
      zoomBtn.addEventListener('click', function () {
        paperEl.classList.toggle('zoomed');
        const zoomed = paperEl.classList.contains('zoomed');
        zoomBtn.innerHTML = zoomed
          ? '<i class="bi bi-zoom-out me-1"></i>Reset Zoom'
          : '<i class="bi bi-zoom-in me-1"></i>Zoom Receipt';
      });
    }

    // Treasurer Review Action Buttons (Visual Preview Update)
    document.querySelectorAll('[data-review-action]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const action = btn.getAttribute('data-review-action');
        const claim = DEMO_CLAIMS[selectedId];
        if (!claim) return;

        if (action === 'approve') {
          claim.status = 'Approved';
          claim.badge = 'teal';
        } else if (action === 'clarify') {
          claim.status = 'Clarification Needed';
          claim.badge = 'warning';
        } else if (action === 'reject') {
          claim.status = 'Rejected';
          claim.badge = 'danger';
        }

        renderClaimDetail(claim);

        // Update matching card badge in queue
        const queueCard = listContainer.querySelector('[data-claim-id="' + selectedId + '"]');
        if (queueCard) {
          const badge = queueCard.querySelector('.th-badge');
          if (badge) {
            badge.className = 'th-badge ' + claim.badge;
            badge.textContent = claim.status;
          }
        }

        window.showPrototypeToast(
          'UI Preview: ' + selectedId + ' marked as "' + claim.status + '" (visual prototype only).',
          action === 'approve' ? 'success' : action === 'clarify' ? 'warning' : 'danger'
        );
      });
    });

    // Initial render
    renderClaimDetail(DEMO_CLAIMS[selectedId]);
  }

  /* ------------------------------------------------------------------------
     Financial Reports / Reconciliation Event Switcher
     ------------------------------------------------------------------------ */
  const RECON_SCOPES = {
    consolidated: {
      label: 'All Semester Events (Consolidated · Sem 2 2026/27)',
      rev: 'RM 21,450.00',
      revSub: 'Sponsorships + Tickets + Society Grant',
      exp: 'RM 16,280.00',
      expSub: '18 verified claims & 4 vendor invoices',
      net: '+RM 5,170.00',
      margin: '24.1% Net Surplus',
      reconciled: '94%',
      recSub: '18 of 19 items matched with receipts',
      rows: [
        { section: 'Revenue', item: 'Corporate & Community Sponsorships (Cash)', budget: '12,000.00', actual: '10,700.00', variance: '-1,300.00', vClass: 'text-warning' },
        { section: 'Revenue', item: 'Participant Registration & Workshop Tickets', budget: '6,800.00', actual: '7,750.00', variance: '+950.00', vClass: 'text-success' },
        { section: 'Revenue', item: 'TARUMT Student Affairs Activity Grant', budget: '3,000.00', actual: '3,000.00', variance: '0.00', vClass: 'text-muted' },
        { section: 'Expense', item: 'Venue, Stage Setup & Audio-Visual', budget: '5,800.00', actual: '5,120.00', variance: '+680.00', vClass: 'text-success' },
        { section: 'Expense', item: 'F&B, Catering & Participant Meals', budget: '5,200.00', actual: '4,890.00', variance: '+310.00', vClass: 'text-success' },
        { section: 'Expense', item: 'Prizes, Certificates & Speaker Tokens', budget: '4,500.00', actual: '4,100.00', variance: '+400.00', vClass: 'text-success' },
        { section: 'Expense', item: 'Marketing, Printing & Contingency', budget: '3,000.00', actual: '2,170.00', variance: '+830.00', vClass: 'text-success' }
      ]
    },
    techfest: {
      label: 'TARUMT TechFest 2026 (14 Nov 2026 · DTAR Hall)',
      rev: 'RM 9,850.00',
      revSub: 'NexaTech + Karya + 240 Tickets',
      exp: 'RM 6,150.00',
      expSub: '6 claims reconciled · 1 awaiting clarification',
      net: '+RM 3,700.00',
      margin: '37.6% Net Surplus',
      reconciled: '86%',
      recSub: '6 of 7 items matched with receipts',
      rows: [
        { section: 'Revenue', item: 'Sponsorship Allocation (NexaTech Platinum)', budget: '4,000.00', actual: '4,000.00', variance: '0.00', vClass: 'text-muted' },
        { section: 'Revenue', item: 'Workshop & Expo Ticket Sales (240 pax)', budget: '3,600.00', actual: '4,350.00', variance: '+750.00', vClass: 'text-success' },
        { section: 'Revenue', item: 'Society Seed Allocation', budget: '1,500.00', actual: '1,500.00', variance: '0.00', vClass: 'text-muted' },
        { section: 'Expense', item: 'DTAR Stage, Lighting & AV Rental', budget: '2,400.00', actual: '1,950.00', variance: '+450.00', vClass: 'text-success' },
        { section: 'Expense', item: 'VIP & Committee Catering', budget: '1,800.00', actual: '1,800.00', variance: '0.00', vClass: 'text-muted' },
        { section: 'Expense', item: 'Awards, Trophies & Printing', budget: '2,300.00', actual: '2,400.00', variance: '-100.00', vClass: 'text-danger' }
      ]
    },
    hackathon: {
      label: 'Annual Coding Hackathon (28 Nov 2026 · Block K)',
      rev: 'RM 7,100.00',
      revSub: 'ByteCraft + NexaTech + Team Fees',
      exp: 'RM 5,420.00',
      expSub: 'All 5 reimbursement claims verified',
      net: '+RM 1,680.00',
      margin: '23.7% Net Surplus',
      reconciled: '100%',
      recSub: 'All items matched with official receipts',
      rows: [
        { section: 'Revenue', item: 'Sponsor Pool (ByteCraft + NexaTech + Velox)', budget: '5,700.00', actual: '4,200.00', variance: '-1,500.00', vClass: 'text-warning' },
        { section: 'Revenue', item: 'Team Registration Fees (58 Teams)', budget: '2,500.00', actual: '2,900.00', variance: '+400.00', vClass: 'text-success' },
        { section: 'Expense', item: 'Grand Prizes & Swag Packs', budget: '2,500.00', actual: '2,500.00', variance: '0.00', vClass: 'text-muted' },
        { section: 'Expense', item: '24-Hour Meals, Snacks & Beverages', budget: '1,700.00', actual: '1,890.00', variance: '-190.00', vClass: 'text-danger' },
        { section: 'Expense', item: 'Cloud Credits & AV Cables', budget: '1,000.00', actual: '1,030.00', variance: '-30.00', vClass: 'text-danger' }
      ]
    },
    orientation: {
      label: 'Freshers Orientation Camp (18 Oct 2026 · Completed)',
      rev: 'RM 4,500.00',
      revSub: 'Freshers Packs + Society Grant',
      exp: 'RM 4,710.00',
      expSub: 'Closed & audited by Staff Advisor',
      net: '-RM 210.00',
      margin: 'Deficit Covered by Reserve',
      reconciled: '100%',
      recSub: 'Fully reconciled & archived',
      rows: [
        { section: 'Revenue', item: 'Participant Camp Fees (100 Freshers)', budget: '3,000.00', actual: '3,000.00', variance: '0.00', vClass: 'text-muted' },
        { section: 'Revenue', item: 'TARUMT Orientation Grant', budget: '1,500.00', actual: '1,500.00', variance: '0.00', vClass: 'text-muted' },
        { section: 'Expense', item: 'Orientation T-Shirts & Welcome Kits', budget: '2,400.00', actual: '2,560.00', variance: '-160.00', vClass: 'text-danger' },
        { section: 'Expense', item: 'Catering, First-Aid & Logistics', budget: '2,000.00', actual: '2,150.00', variance: '-150.00', vClass: 'text-danger' }
      ]
    }
  };

  function initReconciliationSwitcher() {
    const scopeSelect = document.getElementById('reconScopeSelect');
    const tbody = document.getElementById('plStatementBody');
    if (!scopeSelect || !tbody) return;

    function updateReport(key) {
      const data = RECON_SCOPES[key] || RECON_SCOPES.consolidated;
      document.getElementById('rpScopeTitle').textContent = data.label;
      document.getElementById('rpRev').textContent = data.rev;
      document.getElementById('rpRevSub').textContent = data.revSub;
      document.getElementById('rpExp').textContent = data.exp;
      document.getElementById('rpExpSub').textContent = data.expSub;
      document.getElementById('rpNet').textContent = data.net;
      document.getElementById('rpMargin').textContent = data.margin;
      document.getElementById('rpRecPct').textContent = data.reconciled;
      document.getElementById('rpRecSub').textContent = data.recSub;

      const isDeficit = data.net.startsWith('-');
      const netEl = document.getElementById('rpNet');
      netEl.className = 'th-kpi-value th-num ' + (isDeficit ? 'text-danger' : 'text-success');

      tbody.innerHTML = data.rows
        .map(function (r) {
          const secBadge =
            r.section === 'Revenue'
              ? '<span class="th-badge teal">Revenue</span>'
              : '<span class="th-badge coral">Expense</span>';
          return (
            '<tr>' +
            '<td>' + secBadge + '</td>' +
            '<td class="fw-medium">' + r.item + '</td>' +
            '<td class="text-end th-num text-muted">RM ' + r.budget + '</td>' +
            '<td class="text-end th-num fw-semibold">RM ' + r.actual + '</td>' +
            '<td class="text-end th-num fw-semibold ' + r.vClass + '">' + r.variance + '</td>' +
            '</tr>'
          );
        })
        .join('');
    }

    scopeSelect.addEventListener('change', function () {
      updateReport(scopeSelect.value);
    });
    updateReport('consolidated');
  }

  document.addEventListener('DOMContentLoaded', function () {
    initFilterControls();
    initChartTooltips();
    initPrototypeActions();
    initBudgetDetailModal();
    initSponsorDetailModal();
    initClaimsWorkspace();
    initReconciliationSwitcher();
  });
})();
