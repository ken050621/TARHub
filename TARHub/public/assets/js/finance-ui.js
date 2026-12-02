/**
 * TARHub Module 5 Treasury & Financial Governance — Live Frontend Controller
 *
 * Strictly backed by live PHP MVC / MySQL endpoints (zero hardcoded demo arrays).
 * Keeps the approved Meetup-inspired UI interactions intact while routing all
 * budgets, sponsorships, expense claims, receipt previews, reconciliation scopes,
 * and on-demand AES-256-GCM decryption requests through the backend APIs.
 *
 * @author Lee Kai Sheng
 */
(function () {
  'use strict';

  function baseUrl() {
    var b = typeof window.TARHUB_BASE_URL === 'string' ? window.TARHUB_BASE_URL : '';
    return b.replace(/\/+$/, '');
  }

  function appUrl(path) {
    if (!path) return baseUrl() || '/';
    var clean = path.charAt(0) === '/' ? path : '/' + path;
    return baseUrl() + clean;
  }

  function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function formatMyr(amount) {
    var num = Number(amount);
    if (Number.isNaN(num)) num = 0;
    var sign = num < 0 ? '-' : '';
    var absFormatted = Math.abs(num).toLocaleString('en-MY', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
    return sign + 'RM ' + absFormatted;
  }

  function readMetaCsrf() {
    if (typeof window.TARHUB_CSRF_TOKEN === 'string' && window.TARHUB_CSRF_TOKEN) {
      return window.TARHUB_CSRF_TOKEN;
    }
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  function readDecryptCsrf() {
    if (typeof window.TARHUB_CSRF_DECRYPT_TOKEN === 'string' && window.TARHUB_CSRF_DECRYPT_TOKEN) {
      return window.TARHUB_CSRF_DECRYPT_TOKEN;
    }
    return readMetaCsrf();
  }

  // ---------- Toast Notification Utility ----------
  function ensureToastContainer() {
    var container = document.getElementById('thToastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'thToastContainer';
      container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
      container.style.zIndex = '1090';
      document.body.appendChild(container);
    }
    return container;
  }

  window.showPrototypeToast = function showPrototypeToast(message, type) {
    if (typeof bootstrap === 'undefined' || !bootstrap.Toast) {
      window.alert(message);
      return;
    }
    var iconMap = {
      success: 'bi-check-circle-fill text-success',
      warning: 'bi-exclamation-triangle-fill text-warning',
      danger: 'bi-x-circle-fill text-danger',
      info: 'bi-info-circle-fill text-primary'
    };
    var iconClass = iconMap[type || 'info'] || iconMap.info;
    var container = ensureToastContainer();
    var toastEl = document.createElement('div');
    toastEl.className = 'toast th-toast align-items-center border-0 show';
    toastEl.setAttribute('role', 'alert');
    toastEl.innerHTML =
      '<div class="d-flex align-items-center p-3 gap-2">' +
        '<i class="bi ' + iconClass + ' fs-5"></i>' +
        '<div class="toast-body p-0 fw-semibold small text-dark">' + escapeHtml(message) + '</div>' +
        '<button type="button" class="btn-close ms-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
      '</div>';
    container.appendChild(toastEl);
    var instance = new bootstrap.Toast(toastEl, { delay: 4200 });
    toastEl.addEventListener('hidden.bs.toast', function () {
      toastEl.remove();
    });
    instance.show();
  };

  async function apiRequest(url, options) {
    var opts = Object.assign({
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      }
    }, options || {});

    if (options && options.headers) {
      opts.headers = Object.assign({}, opts.headers, options.headers);
    }

    var response = await fetch(url, opts);
    var data = null;
    try {
      data = await response.json();
    } catch (_) {
      data = null;
    }

    if (!response.ok) {
      var errMsg = (data && data.message)
        ? data.message
        : 'Request failed with HTTP ' + response.status + '.';
      throw new Error(errMsg);
    }
    return data || {};
  }

  // ---------- Unified Filter Pills & Search Controls ----------
  function initFilterControls() {
    var pillGroups = document.querySelectorAll('[data-filter-group]');
    pillGroups.forEach(function (group) {
      var targetSelector = group.getAttribute('data-filter-group');
      var searchInputId = group.getAttribute('data-search-input');
      var emptyStateId = group.getAttribute('data-empty-state');
      var activeFilter = 'all';

      function applyFilters() {
        var items = document.querySelectorAll(targetSelector);
        var qEl = searchInputId ? document.getElementById(searchInputId) : document.querySelector('[data-page-search]');
        var query = qEl ? qEl.value.trim().toLowerCase() : '';
        var visibleCount = 0;

        items.forEach(function (el) {
          var tags = (el.getAttribute('data-filter-tags') || el.getAttribute('data-category') || '').toLowerCase();
          var text = (el.getAttribute('data-search-text') || el.textContent || '').toLowerCase();
          var matchFilter = activeFilter === 'all' || tags.split(/\s+/).indexOf(activeFilter) !== -1;
          var matchSearch = !query || text.indexOf(query) !== -1;
          var show = matchFilter && matchSearch;
          el.classList.toggle('d-none', !show);
          if (show) visibleCount++;
        });

        if (emptyStateId) {
          var emptyEl = document.getElementById(emptyStateId);
          if (emptyEl) {
            emptyEl.classList.toggle('d-none', visibleCount > 0);
          }
        }
      }

      group.querySelectorAll('.th-filter-pill').forEach(function (pill) {
        pill.addEventListener('click', function () {
          group.querySelectorAll('.th-filter-pill').forEach(function (p) {
            p.classList.remove('active');
          });
          pill.classList.add('active');
          activeFilter = (pill.getAttribute('data-filter-value') || 'all').toLowerCase();
          applyFilters();
        });
      });

      var searchEl = searchInputId ? document.getElementById(searchInputId) : document.querySelector('[data-page-search]');
      if (searchEl) {
        searchEl.addEventListener('input', applyFilters);
      }

      // Sync global navbar search box when on the same page
      var topSearch = document.getElementById('globalSearchInput');
      if (topSearch && searchEl && topSearch !== searchEl) {
        topSearch.addEventListener('input', function () {
          searchEl.value = topSearch.value;
          applyFilters();
        });
      }
    });
  }

  // ---------- Interactive SVG Bar Chart Tooltips ----------
  function initChartTooltips() {
    var bars = document.querySelectorAll('.th-svg-bar[data-tip]');
    if (!bars.length) return;

    var tipEl = document.getElementById('thChartTooltip');
    if (!tipEl) {
      tipEl = document.createElement('div');
      tipEl.id = 'thChartTooltip';
      tipEl.className = 'position-fixed bg-dark text-white px-2 py-1 rounded small fw-semibold shadow-sm d-none';
      tipEl.style.pointerEvents = 'none';
      tipEl.style.zIndex = '1100';
      tipEl.style.fontSize = '.76rem';
      document.body.appendChild(tipEl);
    }

    bars.forEach(function (bar) {
      bar.addEventListener('mouseenter', function (ev) {
        var msg = bar.getAttribute('data-tip');
        if (!msg) return;
        tipEl.textContent = msg;
        tipEl.classList.remove('d-none');
        tipEl.style.left = (ev.clientX + 12) + 'px';
        tipEl.style.top = (ev.clientY - 28) + 'px';
      });
      bar.addEventListener('mousemove', function (ev) {
        tipEl.style.left = (ev.clientX + 12) + 'px';
        tipEl.style.top = (ev.clientY - 28) + 'px';
      });
      bar.addEventListener('mouseleave', function () {
        tipEl.classList.add('d-none');
      });
    });
  }

  // ---------- Page 2: Event Budgets ----------
  function initBudgetModule() {
    var detailModal = document.getElementById('budgetDetailModal');
    var bdLines = document.getElementById('bdLines');
    var updateForm = document.getElementById('budgetUpdateForm');
    var createForm = document.getElementById('createBudgetForm');
    var addRowBtn = document.getElementById('addEditCategoryRowBtn');

    function renderBudgetLineRow(idx, line) {
      var idVal = line && line.id ? String(line.id) : '';
      var nameVal = line && line.category_name ? String(line.category_name) : '';
      var allocVal = line && line.allocated_amount ? Number(line.allocated_amount).toFixed(2) : '0.00';
      var committedVal = line && line.committed_spend ? formatMyr(line.committed_spend) : 'RM 0.00';

      return (
        '<div class="row g-2 align-items-center p-2 rounded-3 bg-light bd-line-row">' +
          '<input type="hidden" name="line_items[' + idx + '][id]" value="' + escapeHtml(idVal) + '" />' +
          '<div class="col-md-5">' +
            '<input type="text" name="line_items[' + idx + '][category_name]" class="form-control form-control-sm" value="' + escapeHtml(nameVal) + '" placeholder="Category Name" required />' +
          '</div>' +
          '<div class="col-md-3">' +
            '<div class="input-group input-group-sm">' +
              '<span class="input-group-text">RM</span>' +
              '<input type="number" step="0.01" min="0" name="line_items[' + idx + '][allocated_amount]" class="form-control" value="' + escapeHtml(allocVal) + '" required />' +
            '</div>' +
          '</div>' +
          '<div class="col-md-4 small text-muted th-num">' +
            'Committed: <strong>' + escapeHtml(committedVal) + '</strong>' +
          '</div>' +
        '</div>'
      );
    }

    if (detailModal && bdLines) {
      detailModal.addEventListener('show.bs.modal', async function (event) {
        var trigger = event.relatedTarget;
        var budgetId = trigger ? trigger.getAttribute('data-budget-id') : null;
        if (!budgetId) return;

        document.getElementById('bdBudgetId').value = budgetId;
        bdLines.innerHTML = '<div class="text-muted small py-2">Loading live category allocations...</div>';

        try {
          var data = await apiRequest(appUrl('/budgets/' + encodeURIComponent(budgetId)));
          document.getElementById('bdRef').textContent = (data.budget_code || 'BUD') + ' · ' + (data.approval_ref || '');
          document.getElementById('bdTitle').textContent = data.event_title || 'Event Budget';
          document.getElementById('bdDate').textContent =
            (data.event_date || 'TBA') + ' · ' + (data.venue || 'Campus') + ' · Coordinator: ' + (data.coordinator_name || '-');
          document.getElementById('bdAlloc').textContent = formatMyr(data.allocated_amount);
          document.getElementById('bdSpent').textContent = formatMyr(data.committed_spend);
          document.getElementById('bdRem').textContent = formatMyr(data.remaining_amount);

          var allocInput = document.getElementById('bdEditAllocated');
          if (allocInput) allocInput.value = Number(data.allocated_amount || 0).toFixed(2);

          var statusSelect = document.getElementById('bdEditStatus');
          if (statusSelect && data.allocation_status) statusSelect.value = data.allocation_status;

          var lines = Array.isArray(data.line_items) ? data.line_items : [];
          if (!lines.length) {
            bdLines.innerHTML = renderBudgetLineRow(0, { id: '', category_name: 'General Event Expenses', allocated_amount: data.allocated_amount, committed_spend: '0.00' });
          } else {
            bdLines.innerHTML = lines.map(function (ln, idx) {
              return renderBudgetLineRow(idx, ln);
            }).join('');
          }
        } catch (err) {
          bdLines.innerHTML = '<div class="alert alert-danger small mb-0">' + escapeHtml(err.message) + '</div>';
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }

    if (addRowBtn && bdLines) {
      addRowBtn.addEventListener('click', function () {
        var nextIdx = bdLines.querySelectorAll('.bd-line-row').length;
        bdLines.insertAdjacentHTML('beforeend', renderBudgetLineRow(nextIdx, null));
      });
    }

    if (updateForm) {
      updateForm.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        var budgetId = document.getElementById('bdBudgetId').value;
        if (!budgetId) return;
        try {
          var formData = new FormData(updateForm);
          var res = await apiRequest(appUrl('/budgets/' + encodeURIComponent(budgetId) + '/update'), {
            method: 'POST',
            body: formData
          });
          window.showPrototypeToast(res.message || 'Budget updated successfully.', 'success');
          setTimeout(function () { window.location.reload(); }, 650);
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }

    if (createForm) {
      createForm.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        try {
          var formData = new FormData(createForm);
          var res = await apiRequest(appUrl('/budgets'), {
            method: 'POST',
            body: formData
          });
          window.showPrototypeToast(res.message || 'Event budget saved.', 'success');
          setTimeout(function () { window.location.reload(); }, 650);
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }
  }

  // ---------- Page 3: Sponsorships ----------
  function initSponsorshipModule() {
    var modalEl = document.getElementById('sponsorDetailModal');
    var createForm = document.getElementById('createSponsorForm');
    var payForm = document.getElementById('recordSponsorPaymentForm');
    var decryptBtn = document.getElementById('spDecryptBtn');
    var decryptedBox = document.getElementById('spDecryptedBox');
    var currentSponsorId = null;

    var statusDisplay = {
      paid: { cls: 'success', label: 'Paid in Full' },
      partial: { cls: 'warning', label: 'Partial' },
      pledged: { cls: 'coral', label: 'Pending' },
      in_kind_fulfilled: { cls: 'info', label: 'In-Kind Fulfilled' },
      cancelled: { cls: 'danger', label: 'Cancelled' }
    };

    function clearSensitivePreview() {
      if (decryptedBox) {
        decryptedBox.innerHTML = '';
        decryptedBox.classList.add('d-none');
      }
    }

    if (modalEl) {
      modalEl.addEventListener('hidden.bs.modal', clearSensitivePreview);
    }

    document.querySelectorAll('.open-sponsor-detail[data-sponsor-id]').forEach(function (btn) {
      btn.addEventListener('click', async function () {
        var sponsorId = btn.getAttribute('data-sponsor-id');
        if (!sponsorId) return;
        currentSponsorId = sponsorId;
        clearSensitivePreview();

        try {
          var data = await apiRequest(appUrl('/sponsorships/' + encodeURIComponent(sponsorId)));
          document.getElementById('spTier').textContent =
            String(data.tier || '').toUpperCase() + ' · ' + (data.contribution_type === 'in_kind' ? 'IN-KIND' : 'CASH');
          document.getElementById('spName').textContent = data.organization_name || '';
          document.getElementById('spMou').textContent = (data.mou_reference || '-') + ' (' + (data.sponsor_code || '') + ')';

          var st = statusDisplay[data.payment_status] || { cls: 'coral', label: data.payment_status || 'Pending' };
          var badge = document.getElementById('spStatusBadge');
          badge.className = 'th-badge ' + st.cls;
          badge.textContent = st.label;

          document.getElementById('spPledged').textContent = formatMyr(data.pledged_amount);
          document.getElementById('spPaid').textContent = formatMyr(data.received_amount);
          document.getElementById('spContact').textContent = data.liaison_name || '-';
          document.getElementById('spEmail').textContent = data.liaison_email_masked || '-';
          document.getElementById('spBank').textContent =
            ((data.bank_name || '') + ' ' + (data.bank_account_masked || 'Not recorded')).trim();
          document.getElementById('spEvent').textContent = data.event_title || 'General Society Pool';
          document.getElementById('spNotes').textContent = data.deliverables_notes || 'No deliverable remarks.';

          var decryptZone = document.getElementById('spDecryptZone');
          if (decryptZone) {
            decryptZone.classList.toggle('d-none', !data.has_encrypted_data);
          }
          if (decryptBtn) {
            decryptBtn.disabled = !data.can_decrypt;
            decryptBtn.title = data.can_decrypt ? 'Decrypt AES-256-GCM payload' : 'Treasurer session required to decrypt';
          }

          var payZone = document.getElementById('spPaymentZone');
          var showPayment = data.contribution_type === 'cash' && data.payment_status !== 'paid' && data.payment_status !== 'cancelled';
          if (payZone) {
            payZone.classList.toggle('d-none', !showPayment);
          }
          var payIdInput = document.getElementById('spPaymentSponsorId');
          if (payIdInput) payIdInput.value = String(data.id);

          if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
          }
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    });

    if (decryptBtn) {
      decryptBtn.addEventListener('click', async function () {
        if (!currentSponsorId) return;
        try {
          var body = new URLSearchParams();
          body.append('_csrf_token', readDecryptCsrf());
          var res = await apiRequest(appUrl('/sponsorships/' + encodeURIComponent(currentSponsorId) + '/decrypt'), {
            method: 'POST',
            body: body
          });
          var d = res.sensitive_details || {};
          decryptedBox.innerHTML =
            '<div><strong>Bank:</strong> ' + escapeHtml(res.bank_name || '-') + '</div>' +
            '<div><strong>Account Number:</strong> <span class="th-num fw-bold">' + escapeHtml(d.bank_account_number || '-') + '</span></div>' +
            '<div><strong>Liaison Email:</strong> ' + escapeHtml(d.liaison_email || '-') + '</div>' +
            '<div><strong>Liaison Phone:</strong> ' + escapeHtml(d.liaison_phone || '-') + '</div>';
          decryptedBox.classList.remove('d-none');
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }

    if (payForm) {
      payForm.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        var sponsorId = document.getElementById('spPaymentSponsorId').value;
        if (!sponsorId) return;
        try {
          var res = await apiRequest(appUrl('/sponsorships/' + encodeURIComponent(sponsorId) + '/payment'), {
            method: 'POST',
            body: new FormData(payForm)
          });
          window.showPrototypeToast(res.message || 'Cash inflow recorded.', 'success');
          setTimeout(function () { window.location.reload(); }, 650);
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }

    if (createForm) {
      createForm.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        try {
          var res = await apiRequest(appUrl('/sponsorships'), {
            method: 'POST',
            body: new FormData(createForm)
          });
          window.showPrototypeToast(res.message || 'Sponsorship record saved.', 'success');
          setTimeout(function () { window.location.reload(); }, 650);
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }
  }

  // ---------- Page 4: Expense Claims & Review Queue ----------
  function initClaimsModule() {
    var claimsJsonEl = document.getElementById('tarhubClaimsJson');
    var budgetLinesEl = document.getElementById('tarhubBudgetLinesJson');
    if (!claimsJsonEl) return;

    var claimsList = [];
    var budgetLinesMap = {};
    try {
      claimsList = JSON.parse(claimsJsonEl.textContent || '[]');
      budgetLinesMap = budgetLinesEl ? JSON.parse(budgetLinesEl.textContent || '{}') : {};
    } catch (_) {
      claimsList = [];
    }

    var claimsById = {};
    claimsList.forEach(function (c) {
      claimsById[String(c.id)] = c;
    });

    var activeItem = document.querySelector('.th-claim-item.active') || document.querySelector('.th-claim-item[data-claim-id]');
    var activeClaimId = activeItem ? activeItem.getAttribute('data-claim-id') : null;
    var activeReceiptIdx = 0;

    var statusMetaMap = {
      submitted: { cls: 'info', label: 'Submitted' },
      amendment_requested: { cls: 'warning', label: 'Amendment Requested' },
      approved: { cls: 'teal', label: 'Approved' },
      reimbursed: { cls: 'success', label: 'Reimbursed' },
      rejected: { cls: 'danger', label: 'Rejected' }
    };

    function computeInitials(name) {
      var parts = String(name || '').trim().split(/\s+/);
      var out = '';
      for (var i = 0; i < Math.min(2, parts.length); i++) {
        if (parts[i]) out += parts[i].charAt(0).toUpperCase();
      }
      return out || 'CL';
    }

    function renderReceiptBody(receipt, claim) {
      if (!receipt) {
        return '<div class="text-center text-muted py-4 small">No receipt uploaded for this claim yet.</div>';
      }
      if (receipt.is_demo_placeholder) {
        return (
          '<div class="text-center border-bottom pb-2 mb-2">' +
            '<span class="badge bg-info-subtle text-dark mb-2">Demo Seed Metadata Placeholder (No Physical Disk File)</span>' +
            '<div class="fw-bold">' + escapeHtml(receipt.merchant_name || 'Campus Supplier / Merchant') + '</div>' +
            '<div class="text-muted small">Invoice No: ' + escapeHtml(receipt.invoice_number || '-') + ' · Date: ' + escapeHtml(receipt.invoice_date || '-') + '</div>' +
          '</div>' +
          '<div class="d-flex justify-content-between small"><span>Original Filename:</span><span class="th-num">' + escapeHtml(receipt.original_filename || '-') + '</span></div>' +
          '<div class="d-flex justify-content-between small"><span>Declared Claim Total:</span><strong class="th-num">' + escapeHtml(formatMyr(claim.amount)) + '</strong></div>' +
          '<div class="small text-muted mt-2">Real receipt uploads go to protected `storage/receipts/` and stream via authorized `/receipts/{id}`.</div>'
        );
      }

      var fileUrl = appUrl(receipt.download_url);
      if (String(receipt.mime_type || '').indexOf('image/') === 0) {
        return '<img src="' + escapeHtml(fileUrl) + '" alt="Uploaded tax receipt" class="img-fluid rounded border d-block mx-auto" style="max-height:280px" />';
      }
      return '<iframe src="' + escapeHtml(fileUrl) + '" title="PDF Receipt Preview" style="width:100%;height:280px;border:1px solid #e2e8f0;border-radius:8px;background:#fff"></iframe>';
    }

    function selectReceipt(claim, idx) {
      var receipts = Array.isArray(claim.receipts) ? claim.receipts : [];
      activeReceiptIdx = (idx >= 0 && idx < receipts.length) ? idx : 0;
      var receipt = receipts[activeReceiptIdx] || null;

      var fileNameEl = document.getElementById('rcFileName');
      var typeBadgeEl = document.getElementById('rcReceiptTypeBadge');
      var dlLinkEl = document.getElementById('rcDownloadLink');
      var previewEl = document.getElementById('receiptPaperPreview');
      var tabsEl = document.getElementById('rcReceiptTabs');

      if (fileNameEl) {
        fileNameEl.textContent = receipt ? (receipt.original_filename || 'Receipt #' + receipt.id) : 'No supporting receipt attached';
      }
      if (typeBadgeEl) {
        typeBadgeEl.textContent = !receipt ? 'None' : (receipt.is_demo_placeholder ? 'Demo Placeholder' : 'Verified Upload');
      }
      if (dlLinkEl) {
        var hasFile = receipt && !receipt.is_demo_placeholder;
        dlLinkEl.classList.toggle('d-none', !hasFile);
        dlLinkEl.setAttribute('href', hasFile ? appUrl(receipt.download_url) : '#');
      }
      if (previewEl) {
        previewEl.innerHTML = renderReceiptBody(receipt, claim);
      }
      if (tabsEl) {
        if (receipts.length <= 1) {
          tabsEl.classList.add('d-none');
          tabsEl.innerHTML = '';
        } else {
          tabsEl.classList.remove('d-none');
          tabsEl.innerHTML = receipts.map(function (r, i) {
            return '<button type="button" class="btn btn-xs btn-sm ' + (i === activeReceiptIdx ? 'btn-primary' : 'btn-outline-secondary') + ' rc-receipt-tab" data-receipt-idx="' + i + '">Receipt #' + (i + 1) + '</button>';
          }).join('');
          tabsEl.querySelectorAll('.rc-receipt-tab').forEach(function (tabBtn) {
            tabBtn.addEventListener('click', function () {
              selectReceipt(claim, parseInt(tabBtn.getAttribute('data-receipt-idx') || '0', 10));
            });
          });
        }
      }
    }

    function renderClaimDetail(c) {
      if (!c) return;
      activeClaimId = String(c.id);
      var meta = statusMetaMap[c.status] || { cls: 'info', label: c.status_label || c.status };

      document.getElementById('rcClaimId').textContent = c.claim_code || '';
      var badge = document.getElementById('rcStatusBadge');
      badge.className = 'th-badge ' + meta.cls;
      badge.textContent = meta.label;

      var overrunBadge = document.getElementById('rcOverrunBadge');
      if (overrunBadge) overrunBadge.classList.toggle('d-none', !c.category_overrun_warning);

      var overrunAlert = document.getElementById('rcOverrunAlert');
      if (overrunAlert) overrunAlert.classList.toggle('d-none', !c.category_overrun_warning);

      document.getElementById('rcTitle').textContent = c.title || '';
      document.getElementById('rcSubmitted').textContent = 'Submitted ' + (c.submitted_at || '-');
      document.getElementById('rcAmount').textContent = formatMyr(c.amount);
      document.getElementById('rcAvatar').textContent = computeInitials(c.claimant_name);
      document.getElementById('rcClaimant').textContent = c.claimant_name || '';
      document.getElementById('rcStudentId').textContent = c.claimant_student_id || 'ID on file';
      document.getElementById('rcBank').textContent = ((c.payout_bank_name || 'Bank') + ' ' + (c.payout_account_masked || '-')).trim();

      var decryptBtn = document.getElementById('rcDecryptPayoutBtn');
      if (decryptBtn) decryptBtn.classList.toggle('d-none', !c.can_decrypt_payout);
      var decryptBox = document.getElementById('rcDecryptedPayoutBox');
      if (decryptBox) {
        decryptBox.innerHTML = '';
        decryptBox.classList.add('d-none');
      }

      document.getElementById('rcEvent').textContent = c.event_title || '';
      document.getElementById('rcCategory').textContent = c.category_label || '';

      var beforeNum = Number(c.budget_remaining_before || 0);
      var amtNum = Number(c.amount || 0);
      var afterNum = beforeNum - amtNum;
      document.getElementById('rcBudgetBefore').textContent = formatMyr(beforeNum);
      var afterEl = document.getElementById('rcBudgetAfter');
      afterEl.textContent = formatMyr(afterNum);
      afterEl.className = 'th-num ' + (afterNum < 0 ? 'text-danger' : 'text-success');

      document.getElementById('rcNote').textContent = c.claimant_note || '-';
      var trRow = document.getElementById('rcTreasurerRemarksRow');
      var trText = document.getElementById('rcTreasurerRemarks');
      if (trRow && trText) {
        trRow.classList.toggle('d-none', !c.treasurer_remarks);
        trText.textContent = c.treasurer_remarks || '';
      }

      selectReceipt(c, 0);

      var histEl = document.getElementById('rcHistoryTimeline');
      if (histEl) {
        var hist = Array.isArray(c.history) ? c.history : [];
        histEl.innerHTML = hist.map(function (h) {
          var rem = h.remarks ? ' · ' + escapeHtml(h.remarks) : '';
          return (
            '<div class="d-flex justify-content-between border-start border-2 border-primary ps-2 py-1">' +
              '<span><span class="fw-semibold">' + escapeHtml((h.from_status || 'new') + ' → ' + h.to_status) + '</span> ' +
              '<span class="text-muted">(' + escapeHtml(h.actor_role || '') + ')</span>' + rem + '</span>' +
              '<span class="text-muted th-num">' + escapeHtml(h.created_at || '') + '</span>' +
            '</div>'
          );
        }).join('');
      }

      var remarksWrap = document.getElementById('rcRemarksWrap');
      var reviewBtns = document.getElementById('rcReviewButtons');
      var reimburseZone = document.getElementById('rcReimburseZone');
      var resubmitForm = document.getElementById('resubmitClaimForm');
      var attachForm = document.getElementById('attachReceiptForm');
      var authHint = document.getElementById('rcAuthHint');

      if (remarksWrap) remarksWrap.classList.toggle('d-none', !(c.can_review || c.can_reimburse));
      if (reviewBtns) reviewBtns.classList.toggle('d-none', !c.can_review);
      if (reimburseZone) reimburseZone.classList.toggle('d-none', !c.can_reimburse);
      if (resubmitForm) resubmitForm.classList.toggle('d-none', !c.can_resubmit);
      if (attachForm) attachForm.classList.toggle('d-none', !c.can_upload_receipt);
      if (authHint) authHint.classList.toggle('d-none', Boolean(c.can_review || c.can_reimburse || c.can_resubmit));
    }

    document.querySelectorAll('.th-claim-item[data-claim-id]').forEach(function (item) {
      item.addEventListener('click', async function () {
        document.querySelectorAll('.th-claim-item').forEach(function (i) {
          i.classList.remove('active');
        });
        item.classList.add('active');
        var id = item.getAttribute('data-claim-id');
        if (claimsById[id]) {
          renderClaimDetail(claimsById[id]);
        }
        try {
          var fresh = await apiRequest(appUrl('/claims/' + encodeURIComponent(id)));
          if (fresh && fresh.claim) {
            claimsById[String(fresh.claim.id)] = fresh.claim;
            renderClaimDetail(fresh.claim);
          }
        } catch (_) {
          // Keep SSR hydrated claim if transient fetch fails
        }
      });
    });

    // Receipt zoom & fullscreen modal
    var zoomBtn = document.getElementById('toggleReceiptZoom');
    var receiptPaper = document.getElementById('receiptPaperPreview');
    var zoomed = false;
    if (zoomBtn && receiptPaper) {
      zoomBtn.addEventListener('click', function () {
        zoomed = !zoomed;
        receiptPaper.style.transform = zoomed ? 'scale(1.2)' : '';
        receiptPaper.style.transformOrigin = 'top center';
        zoomBtn.innerHTML = zoomed ? '<i class="bi bi-zoom-out me-1"></i>Reset Zoom' : '<i class="bi bi-zoom-in me-1"></i>Zoom 125%';
      });
    }

    var fullModal = document.getElementById('fullReceiptModal');
    if (fullModal && receiptPaper) {
      fullModal.addEventListener('show.bs.modal', function () {
        var modalBody = document.getElementById('modalReceiptContent');
        if (modalBody) {
          modalBody.innerHTML = '<div class="th-receipt-paper" style="max-width:680px">' + receiptPaper.innerHTML + '</div>';
        }
      });
    }

    // State transition buttons (Approve, Request Amendment, Reject, Reimburse)
    document.querySelectorAll('[data-claim-action]').forEach(function (btn) {
      btn.addEventListener('click', async function () {
        if (!activeClaimId) return;
        var action = btn.getAttribute('data-claim-action');
        var remarksInput = document.getElementById('rcActionRemarks');
        var remarks = remarksInput ? remarksInput.value.trim() : '';

        var body = new URLSearchParams();
        body.append('_csrf_token', readMetaCsrf());
        if (remarks) body.append('remarks', remarks);

        if (action === 'reimburse') {
          var chEl = document.getElementById('rcReimburseChannel');
          var refEl = document.getElementById('rcReimburseRef');
          body.append('payment_channel', chEl ? chEl.value : 'bank');
          body.append('external_reference', refEl ? refEl.value.trim() : '');
        }

        try {
          var res = await apiRequest(appUrl('/claims/' + encodeURIComponent(activeClaimId) + '/' + action), {
            method: 'POST',
            body: body
          });
          window.showPrototypeToast(res.message || 'Claim status updated.', 'success');
          setTimeout(function () {
            var c = claimsById[activeClaimId];
            var nextUrl = appUrl('/claims' + (c && c.claim_code ? '?claim=' + encodeURIComponent(c.claim_code) : ''));
            window.location.href = nextUrl;
          }, 650);
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    });

    // Treasurer Decrypt Payout Bank Account
    var decryptPayoutBtn = document.getElementById('rcDecryptPayoutBtn');
    if (decryptPayoutBtn) {
      decryptPayoutBtn.addEventListener('click', async function () {
        if (!activeClaimId) return;
        try {
          var body = new URLSearchParams();
          body.append('_csrf_token', readDecryptCsrf());
          var res = await apiRequest(appUrl('/claims/' + encodeURIComponent(activeClaimId) + '/decrypt-payout'), {
            method: 'POST',
            body: body
          });
          var box = document.getElementById('rcDecryptedPayoutBox');
          if (box) {
            box.innerHTML =
              '<strong>' + escapeHtml(res.bank_name || '') + ':</strong> ' +
              '<span class="th-num fw-bold">' + escapeHtml(res.account_number || '') + '</span>';
            box.classList.remove('d-none');
          }
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }

    // Dynamic Event -> Category Line Item selector in Submit Claim Modal
    var eventSelect = document.getElementById('claimEventSelect');
    var catSelect = document.getElementById('claimCategorySelect');
    if (eventSelect && catSelect) {
      eventSelect.addEventListener('change', function () {
        var eid = eventSelect.value;
        var items = budgetLinesMap[eid] || [];
        if (!eid) {
          catSelect.innerHTML = '<option value="">Select event first...</option>';
          return;
        }
        if (!items.length) {
          catSelect.innerHTML = '<option value="">General Event Category (No itemized split)</option>';
          return;
        }
        catSelect.innerHTML = '<option value="">Select category line item...</option>' +
          items.map(function (it) {
            return '<option value="' + escapeHtml(it.id) + '">' + escapeHtml(it.category_name + ' (' + formatMyr(it.allocated_amount) + ' cap)') + '</option>';
          }).join('');
      });
    }

    // Multipart Submit Claim Form
    var submitClaimForm = document.getElementById('submitClaimForm');
    if (submitClaimForm) {
      submitClaimForm.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        try {
          var res = await apiRequest(appUrl('/claims'), {
            method: 'POST',
            body: new FormData(submitClaimForm)
          });
          var toastType = res.category_overrun_warning ? 'warning' : 'success';
          window.showPrototypeToast(res.message || 'Claim submitted.', toastType);
          setTimeout(function () {
            window.location.href = appUrl('/claims' + (res.claim_code ? '?claim=' + encodeURIComponent(res.claim_code) : ''));
          }, 700);
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }

    // Multipart Resubmit Amended Claim Form
    var resubmitForm = document.getElementById('resubmitClaimForm');
    if (resubmitForm) {
      resubmitForm.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        if (!activeClaimId) return;
        try {
          var res = await apiRequest(appUrl('/claims/' + encodeURIComponent(activeClaimId) + '/resubmit'), {
            method: 'POST',
            body: new FormData(resubmitForm)
          });
          window.showPrototypeToast(res.message || 'Amended claim resubmitted.', 'success');
          setTimeout(function () { window.location.reload(); }, 650);
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }

    // Multipart Additional Receipt Upload Form
    var attachForm = document.getElementById('attachReceiptForm');
    if (attachForm) {
      attachForm.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        if (!activeClaimId) return;
        try {
          var res = await apiRequest(appUrl('/claims/' + encodeURIComponent(activeClaimId) + '/receipts'), {
            method: 'POST',
            body: new FormData(attachForm)
          });
          window.showPrototypeToast(res.message || 'Receipt uploaded.', 'success');
          setTimeout(function () { window.location.reload(); }, 650);
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }
  }

  // ---------- Page 5: Financial Reconciliation & Reports ----------
  function initReportsModule() {
    var scopeSelect = document.getElementById('reconScopeSelect');
    var signoffForm = document.getElementById('reportSignoffForm');

    function updateSvgBar(role, amount, maxVal) {
      var rect = document.querySelector('#rpSummarySvg rect[data-bar-role="' + role + '"]');
      if (!rect) return;
      var val = Math.max(0, Number(amount || 0));
      var h = Math.max(4, Math.min(145, Math.round((val / maxVal) * 145)));
      var y = 175 - h;
      rect.setAttribute('y', String(y));
      rect.setAttribute('height', String(h));
      var prefix = {
        rev: 'Verified Cash Revenue: ',
        out: 'Actual Cash Outflow: ',
        com: 'Total Committed Expense: ',
        net: 'Net Cash Surplus: '
      }[role] || '';
      rect.setAttribute('data-tip', prefix + formatMyr(amount));
    }

    if (scopeSelect) {
      scopeSelect.addEventListener('change', async function () {
        var scope = scopeSelect.value || 'consolidated';
        var exportBtn = document.getElementById('rpExportCsvBtn');
        var signoffInput = document.getElementById('signoffScopeInput');
        if (exportBtn) exportBtn.setAttribute('href', appUrl('/reports/export?scope=' + encodeURIComponent(scope)));
        if (signoffInput) signoffInput.value = scope;

        try {
          var res = await apiRequest(appUrl('/reports/scope/' + encodeURIComponent(scope)));
          var sr = res.scope_report || {};
          document.getElementById('rpRev').textContent = formatMyr(sr.actual_revenue);
          document.getElementById('rpRevSub').textContent =
            'Sponsorships ' + formatMyr(sr.sponsorship_cash) + ' + Grants ' + formatMyr(sr.grant_inflow);
          document.getElementById('rpExp').textContent = formatMyr(sr.actual_outflow);
          document.getElementById('rpExpSub').textContent =
            'Vendor ' + formatMyr(sr.direct_vendor_outflow) + ' + Reimbursed ' + formatMyr(sr.reimbursed_outflow);
          document.getElementById('rpNet').textContent = formatMyr(sr.net_cash_surplus);
          document.getElementById('rpMargin').textContent =
            'Unpaid Approved Claims: ' + formatMyr(sr.approved_unpaid_claims) + ' · Committed Surplus: ' + formatMyr(sr.net_committed_surplus);
          document.getElementById('rpRecPct').textContent = String(sr.receipt_pct || 0) + '%';
          document.getElementById('rpRecSub').textContent =
            (sr.verified_receipt_claims || 0) + ' of ' + (sr.non_rejected_claims || 0) + ' active claims (' +
            (sr.physical_receipt_claims || 0) + ' uploaded, ' + (sr.demo_receipt_claims || 0) + ' demo)';

          document.getElementById('rpScopeTitle').textContent = res.scope_label || scope;
          document.getElementById('rpReportRef').textContent = res.report_ref || '-';

          var auditBadge = document.getElementById('rpAuditBadge');
          if (auditBadge) {
            var aStatus = String(res.audit_status || 'draft');
            auditBadge.className = 'th-badge ' + (aStatus === 'advisor_endorsed' ? 'success' : 'warning');
            auditBadge.textContent = aStatus.replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
          }

          var m4MsgEl = document.getElementById('rpModule4Message');
          var m4TicketEl = document.getElementById('rpTicketRev');
          if (m4MsgEl && res.module4_status) m4MsgEl.textContent = res.module4_status.message || '';
          if (m4TicketEl) m4TicketEl.textContent = formatMyr(sr.ticket_revenue);

          var plBody = document.getElementById('plStatementBody');
          if (plBody) {
            var lines = Array.isArray(sr.statement_lines) ? sr.statement_lines : [];
            var rowsHtml = lines.map(function (line) {
              var bCell = (line.budget === '-' || line.budget === 'Pending') ? line.budget : formatMyr(line.budget);
              return (
                '<tr>' +
                  '<td class="small fw-semibold">' + escapeHtml(line.section) + '</td>' +
                  '<td>' + escapeHtml(line.label) + '</td>' +
                  '<td class="text-end th-num">' + escapeHtml(bCell) + '</td>' +
                  '<td class="text-end th-num fw-semibold">' + escapeHtml(formatMyr(line.actual)) + '</td>' +
                  '<td class="small text-muted">' + escapeHtml(line.note) + '</td>' +
                '</tr>'
              );
            }).join('');

            rowsHtml +=
              '<tr class="table-light fw-bold">' +
                '<td colspan="2">Total Actual Cash Outflow (Settled Ledger)</td>' +
                '<td class="text-end th-num">' + escapeHtml(formatMyr(sr.allocated_budget)) + '</td>' +
                '<td class="text-end th-num text-danger">' + escapeHtml(formatMyr(sr.actual_outflow)) + '</td>' +
                '<td class="small text-muted">Direct vendor outflows + reimbursed claims</td>' +
              '</tr>' +
              '<tr class="table-light fw-bold">' +
                '<td colspan="2">Total Committed Expense (Cash Outflow + Approved Unpaid)</td>' +
                '<td class="text-end th-num">-</td>' +
                '<td class="text-end th-num">' + escapeHtml(formatMyr(sr.total_committed_expense)) + '</td>' +
                '<td class="small text-muted">Excludes ' + escapeHtml(formatMyr(sr.pending_review_claims)) + ' still pending review</td>' +
              '</tr>' +
              '<tr class="table-success fw-bold">' +
                '<td colspan="2">Net Cash Surplus / (Deficit)</td>' +
                '<td class="text-end th-num">-</td>' +
                '<td class="text-end th-num">' + escapeHtml(formatMyr(sr.net_cash_surplus)) + '</td>' +
                '<td class="small text-muted">Committed Surplus after Approved Unpaid: ' + escapeHtml(formatMyr(sr.net_committed_surplus)) + '</td>' +
              '</tr>';
            plBody.innerHTML = rowsHtml;
          }

          var maxVal = Math.max(
            100,
            Number(sr.actual_revenue || 0),
            Number(sr.actual_outflow || 0),
            Number(sr.total_committed_expense || 0),
            Number(sr.net_cash_surplus || 0)
          );
          updateSvgBar('rev', sr.actual_revenue, maxVal);
          updateSvgBar('out', sr.actual_outflow, maxVal);
          updateSvgBar('com', sr.total_committed_expense, maxVal);
          updateSvgBar('net', sr.net_cash_surplus, maxVal);

          var sig = res.signoff;
          var roles = [
            ['Treasurer', sig ? sig.treasurer_name : null, sig ? sig.treasurer_at : null, 'Awaiting Treasurer'],
            ['President', sig ? sig.president_name : null, sig ? sig.president_at : null, 'Awaiting President'],
            ['Advisor', sig ? sig.advisor_name : null, sig ? sig.advisor_at : null, 'Awaiting Staff Advisor']
          ];
          roles.forEach(function (item) {
            var nEl = document.getElementById('sig' + item[0] + 'Name');
            var bEl = document.getElementById('sig' + item[0] + 'Badge');
            if (nEl) nEl.textContent = item[1] || 'Pending Endorsement';
            if (bEl) {
              bEl.innerHTML = item[2]
                ? '<span class="th-badge success">Signed · ' + escapeHtml(item[2]) + '</span>'
                : '<span class="th-badge warning">' + escapeHtml(item[3]) + '</span>';
            }
          });
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }

    if (signoffForm) {
      signoffForm.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        try {
          var res = await apiRequest(appUrl('/reports/signoff'), {
            method: 'POST',
            body: new FormData(signoffForm)
          });
          window.showPrototypeToast(res.message || 'Sign-off saved.', 'success');
          setTimeout(function () { window.location.reload(); }, 650);
        } catch (err) {
          window.showPrototypeToast(err.message, 'danger');
        }
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    initFilterControls();
    initChartTooltips();
    initBudgetModule();
    initSponsorshipModule();
    initClaimsModule();
    initReportsModule();
  });
})();
