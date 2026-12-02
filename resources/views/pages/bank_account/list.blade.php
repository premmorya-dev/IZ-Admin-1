<x-default-layout>

    <style>
        .inv-page { --i1:#4f46e5; --ink:#0f172a; --text:#334155; --mut:#64748b; --faint:#94a3b8; --bd:#e8ebf3; --soft:#f8fafc; }

        /* toolbar */
        .inv-page .inv-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; margin:20px 0 14px; }
        .inv-page .inv-count { display:flex; align-items:baseline; gap:8px; min-width:0; }
        .inv-page .inv-count h3 { margin:0; font-size:18px; font-weight:700; letter-spacing:-.01em; color:var(--ink); }
        .inv-page .inv-count span { font-size:13px; font-weight:500; color:var(--mut); white-space:nowrap; }
        .inv-page .inv-toolbar-actions { display:flex; align-items:center; gap:8px; margin-left:auto; }
        .inv-page .inv-toolbar-actions .inv-bulk-btn { height:40px; }
        @media (max-width:767.98px) {
            .inv-page .inv-toolbar { flex-direction:column-reverse; align-items:stretch; gap:14px; }
            .inv-page .inv-count { width:100%; justify-content:space-between; align-items:center; }
            .inv-page .inv-toolbar-actions { width:100%; margin-left:0; }
            .inv-page .inv-toolbar-actions > *:last-child { flex:1; justify-content:center; }
        }

        /* buttons */
        .inv-page .inv-bulk-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 16px; border-radius:10px; border:1px solid var(--bd); background:#fff; font-size:13px; font-weight:600; color:var(--text); text-decoration:none; box-shadow:0 1px 2px rgba(15,23,42,.05); transition:.18s; white-space:nowrap; }
        .inv-page .inv-bulk-btn[hidden] { display:none !important; }
        .inv-page .inv-bulk-btn svg, .inv-page .inv-bulk-btn i { width:15px; height:15px; }
        .inv-page .inv-bulk-btn.danger { color:#be123c; }
        .inv-page .inv-bulk-btn.danger:hover { border-color:#fecdd3; background:#fff1f2; }

        .inv-page .inv-icon-btn { width:32px; height:32px; display:inline-grid; place-items:center; border-radius:9px; border:1px solid transparent; background:transparent; color:var(--faint); text-decoration:none; transition:.15s; }
        .inv-page .inv-icon-btn:hover { background:#eef2ff; color:var(--i1); }
        .inv-page .inv-icon-btn.del:hover { background:#fff1f2; color:#be123c; }
        .inv-page .inv-icon-btn.star:hover { background:#fffbeb; color:#d97706; }

        /* checkbox */
        .inv-page .form-check-input { flex:none; width:18px; height:18px; margin:0; border:1.5px solid #cbd5e1; border-radius:6px; background-color:#fff; cursor:pointer; transition:.15s; }
        .inv-page .form-check-input:checked { background-color:var(--i1); border-color:var(--i1); }
        .inv-page .form-check-input:focus { box-shadow:0 0 0 4px rgba(99,102,241,.18); border-color:var(--i1); }

        /* header */
        .inv-page .inv-head { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-bottom:12px; }
        .inv-page .inv-hcell { display:inline-flex; align-items:center; gap:6px; padding:7px 12px; border-radius:99px; border:1px solid var(--bd); background:#fff; font-size:12.5px; font-weight:600; color:var(--mut); line-height:1.2; }
        .inv-page .inv-hcell svg, .inv-page .inv-hcell > i { width:13px; height:13px; color:var(--faint); flex:none; }
        .inv-page .inv-hcell a { color:inherit; text-decoration:none; }
        .inv-page .inv-hcell a:hover, .inv-page .inv-hcell a.on { color:var(--i1); }
        .inv-page .inv-hcell.inv-hcheck { padding:7px 14px 7px 10px; gap:9px; }
        .inv-page .inv-selall { font-size:12.5px; font-weight:600; color:var(--text); }
        .inv-page .inv-hcell.inv-hactions { display:none; }

        /* row = card on mobile */
        .inv-page .inv-row { position:relative; display:grid; grid-template-columns:28px minmax(0,1fr) auto; grid-template-areas:"check main actions" ". acc acc" ". type status"; gap:12px; align-items:start; padding:16px; margin-bottom:12px; background:#fff; border:1px solid var(--bd); border-radius:18px; box-shadow:0 10px 28px -22px rgba(15,23,42,.28); transition:.18s; }
        .inv-page .inv-row:hover { border-color:#d6dcf5; box-shadow:0 14px 32px -20px rgba(79,70,229,.3); }
        .inv-page .inv-row:has(.selected:checked) { background:#f7f8ff; border-color:#c7d2fe; }
        .inv-page .inv-cell { min-width:0; }
        .inv-page .inv-check { grid-area:check; padding-top:2px; }
        .inv-page .inv-main { grid-area:main; }
        .inv-page .inv-iacc { grid-area:acc; }
        .inv-page .inv-itype { grid-area:type; }
        .inv-page .inv-istatus { grid-area:status; justify-self:end; }
        .inv-page .inv-actions { grid-area:actions; display:flex; justify-content:flex-end; gap:2px; }
        .inv-page .inv-label { display:block; margin-bottom:4px; font-size:11.5px; font-weight:600; color:var(--faint); }

        /* badges */
        .inv-page .inv-badge { display:inline-flex; align-items:center; gap:6px; padding:4px 11px; border-radius:99px; border:1px solid transparent; font-size:12px; font-weight:600; line-height:1.4; white-space:nowrap; }
        .inv-page .inv-badge::before { content:""; width:6px; height:6px; border-radius:50%; background:currentColor; }
        .inv-page .inv-badge.s-active { color:#047857; background:#ecfdf5; border-color:#a7f3d0; }
        .inv-page .inv-badge.s-deactive { color:#be123c; background:#fff1f2; border-color:#fecdd3; }
        .inv-page .inv-badge.s-type { color:#334155; background:#f1f5f9; border-color:#e2e8f0; text-transform:capitalize; }
        .inv-page .inv-badge.s-type::before { display:none; }
        .inv-page .inv-tag { display:inline-flex; align-items:center; gap:4px; margin-left:6px; padding:2px 8px; border-radius:99px; background:#eef2ff; border:1px solid #c7d2fe; font-size:10.5px; font-weight:700; color:#4338ca; vertical-align:middle; }

        /* name + avatar */
        .inv-page .inv-who { display:flex; align-items:center; gap:12px; min-width:0; }
        .inv-page .inv-who-text { min-width:0; }
        .inv-page .inv-avatar { flex:none; width:40px; height:40px; display:grid; place-items:center; border-radius:12px; font-size:15px; color:#4338ca; background:#eef2ff; border:1px solid #c7d2fe; }
        .inv-page .bank-name { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:15px; font-weight:700; color:var(--ink); text-decoration:none; }
        .inv-page .bank-name:hover { color:var(--i1); }
        .inv-page .inv-sub { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:12.5px; color:var(--mut); }

        /* account pill */
        .inv-page .inv-acc { display:inline-flex; flex-direction:column; gap:2px; max-width:100%; padding:6px 12px; border-radius:10px; border:1px solid var(--bd); background:var(--soft); }
        .inv-page .inv-acc b { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:13px; font-weight:600; color:var(--text); letter-spacing:.02em; }
        .inv-page .inv-acc small { font-size:11.5px; color:var(--mut); font-weight:500; }

        /* empty */
        .inv-page .inv-empty { display:flex; flex-direction:column; align-items:center; gap:6px; padding:56px 20px; text-align:center; background:#fff; border:1px dashed #d6dcf5; border-radius:22px; }
        .inv-page .inv-empty-ic { width:64px; height:64px; margin-bottom:8px; display:grid; place-items:center; border-radius:20px; font-size:24px; color:#fff; background:linear-gradient(135deg,var(--i1),#818cf8); box-shadow:0 16px 28px -14px rgba(79,70,229,.7); }
        .inv-page .inv-empty h4 { margin:0; font-size:17px; font-weight:700; color:var(--ink); }
        .inv-page .inv-empty p { margin:0 0 14px; max-width:360px; font-size:13.5px; color:var(--mut); }

        /* pagination */
        .inv-page .inv-pager { display:flex; flex-direction:column; align-items:center; gap:12px; margin-top:24px; }
        .inv-page .inv-pager p { margin:0; font-size:13px; font-weight:500; color:var(--mut); }
        .inv-page .inv-pager .pagination { display:flex; flex-wrap:wrap; justify-content:center; gap:6px; margin:0; padding:0; }
        .inv-page .inv-pager .page-link { min-width:36px; height:36px; padding:0 10px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--bd); border-radius:10px !important; background:#fff; font-size:13px; font-weight:600; color:var(--text) !important; box-shadow:none; transition:.15s; }
        .inv-page .inv-pager .page-link:hover { border-color:#c7d2fe; background:#eef2ff; color:var(--i1) !important; }
        .inv-page .inv-pager .page-item.active .page-link { border-color:transparent; background:linear-gradient(135deg,var(--i1),#6366f1); color:#fff !important; box-shadow:0 10px 18px -10px rgba(79,70,229,.75); }
        .inv-page .inv-pager .page-item.disabled .page-link { background:var(--soft); color:#cbd5e1 !important; }
        @media (min-width:768px) { .inv-page .inv-pager { flex-direction:row; justify-content:space-between; } }

        /* table layout (>=768px) */
        @media (min-width:768px) {
            .inv-page .inv-card { background:#fff; border:1px solid var(--bd); border-radius:20px; box-shadow:0 14px 36px -26px rgba(15,23,42,.3); }
            .inv-page .inv-head, .inv-page .inv-row { display:grid; grid-template-columns:44px minmax(0,1.7fr) minmax(0,1.5fr) minmax(0,.8fr) minmax(0,.8fr) auto; grid-template-areas:"check main acc type status actions"; gap:0 14px; align-items:center; padding:0 20px; }
            .inv-page .inv-head { height:50px; margin:0; border-bottom:1px solid var(--bd); border-radius:20px 20px 0 0; background:var(--soft); }
            .inv-page .inv-hcell { padding:0; gap:7px; border:0; border-radius:0; background:transparent; font-size:12px; font-weight:600; color:var(--mut); }
            .inv-page .inv-hcell.inv-hcheck { padding:0; grid-area:check; }
            .inv-page .inv-hcell.inv-hactions { display:inline-flex; justify-content:flex-end; min-width:108px; grid-area:actions; }
            .inv-page .inv-selall { display:none; }
            .inv-page .inv-hcell.h-main { grid-area:main; }
            .inv-page .inv-hcell.h-acc { grid-area:acc; }
            .inv-page .inv-hcell.h-type { grid-area:type; }
            .inv-page .inv-hcell.h-status { grid-area:status; }
            .inv-page .inv-row { min-height:72px; margin:0; padding-top:14px; padding-bottom:14px; border:0; border-bottom:1px solid #eef0f7; border-radius:0; box-shadow:none; }
            .inv-page .inv-row:last-child { border-bottom:0; border-radius:0 0 20px 20px; }
            .inv-page .inv-row:hover { background:#fafbff; border-color:#eef0f7; box-shadow:none; }
            .inv-page .inv-row:has(.selected:checked) { background:#f5f6ff; box-shadow:inset 3px 0 0 var(--i1); }
            .inv-page .inv-check { padding:0; }
            .inv-page .inv-label { display:none; }
            .inv-page .inv-istatus { justify-self:start; }
            .inv-page .inv-actions { min-width:108px; }
        }
    </style>

    <x-page-heading
        title="Manage Bank Accounts"
        description=""
        :breadcrumbs="[
        ['label' => 'Bank Accounts', 'url' => route('bank_account.list')]
    ]" />

    @php
    $hasAccounts = !empty($data['bank_accounts']) && count($data['bank_accounts']) > 0;

    $sortUrl = function ($col) {
        $dir = (request('sort') === $col && request('direction') === 'asc') ? 'desc' : 'asc';
        return request()->fullUrlWithQuery(['sort' => $col, 'direction' => $dir, 'page' => 1]);
    };
    $sortArrow = fn($col) => request('sort') === $col ? (request('direction') === 'asc' ? ' ↑' : ' ↓') : '';
    $sortOn = fn($col) => request('sort') === $col ? 'on' : '';
    @endphp

    <div class="inv-page">

        <!-- Toolbar -->
        <div class="inv-toolbar">
            <div class="inv-count">
                <h3>All Bank Accounts</h3>
                @if (!empty($data['totalRecords']))
                <span>{{ number_format($data['totalRecords']) }} total</span>
                @endif
            </div>

            <div class="inv-toolbar-actions">
                <a href="#" id="bulkDeleteBtn" title="Delete Selected" class="inv-bulk-btn danger" hidden>
                    <i data-lucide="trash-2"></i> Delete <span id="bulkCount"></span>
                </a>

                <x-invoice.saas-button class="new-bank btn btn-add-saas" icon="plus-circle"> Add New</x-invoice.saas-button>
            </div>
        </div>

        @if ($hasAccounts)
        <div class="inv-card">

            <!-- Header -->
            <div class="inv-head">
                <div class="inv-hcell inv-hcheck">
                    <input class="form-check-input checkbox-border-color" type="checkbox" id="selectAllBank">
                    <label for="selectAllBank" class="inv-selall mb-0"> Select All </label>
                </div>

                <div class="inv-hcell h-main"><i data-lucide="landmark"></i> <a class="{{ $sortOn('bank_name') }}" href="{{ $sortUrl('bank_name') }}">Bank{{ $sortArrow('bank_name') }}</a></div>
                <div class="inv-hcell h-acc"><i data-lucide="file-digit"></i> <a class="{{ $sortOn('ifsc_code') }}" href="{{ $sortUrl('ifsc_code') }}">Account / IFSC{{ $sortArrow('ifsc_code') }}</a></div>
                <div class="inv-hcell h-type"><i data-lucide="layers"></i> <a class="{{ $sortOn('account_type') }}" href="{{ $sortUrl('account_type') }}">Type{{ $sortArrow('account_type') }}</a></div>
                <div class="inv-hcell h-status"><i data-lucide="shield-check"></i> <a class="{{ $sortOn('status') }}" href="{{ $sortUrl('status') }}">Status{{ $sortArrow('status') }}</a></div>

                <div class="inv-hcell inv-hactions"><span>Action</span></div>
            </div>

            @foreach ($data['bank_accounts'] as $acc)

            <div class="inv-row">

                <div class="inv-cell inv-check">
                    <input class="form-check-input selected checkbox-border-color" type="checkbox" value="{{ $acc->bank_account_id }}">
                </div>

                <!-- Bank + holder -->
                <div class="inv-cell inv-main">
                    <div class="inv-who">
                        <span class="inv-avatar"><i class="fa-solid fa-building-columns"></i></span>
                        <div class="inv-who-text">
                            <a href="#" class="bank-name edit-bank"
                                data-id="{{ $acc->bank_account_id }}"
                                data-holder="{{ $acc->account_holder_name }}"
                                data-bank="{{ $acc->bank_name }}"
                                data-last4="{{ $acc->account_number_last4 }}"
                                data-ifsc="{{ $acc->ifsc_code }}"
                                data-branch="{{ $acc->branch_name }}"
                                data-type="{{ $acc->account_type }}"
                                data-status="{{ $acc->status ? 1 : 0 }}"
                                data-default="{{ $acc->is_default ? 1 : 0 }}"
                                title="{{ $acc->bank_name }}">{{ $acc->bank_name }}</a>
                            <span class="inv-sub">
                                {{ $acc->account_holder_name }}
                                @if ($acc->is_default)<span class="inv-tag"><i class="fa-solid fa-star"></i> Default</span>@endif
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Account + IFSC -->
                <div class="inv-cell inv-iacc">
                    <span class="inv-label">Account / IFSC</span>
                    <span class="inv-acc">
                        <b>{{ $acc->masked_account_number }}</b>
                        <small>{{ $acc->ifsc_code }}@if($acc->branch_name) · {{ $acc->branch_name }}@endif</small>
                    </span>
                </div>

                <!-- Type -->
                <div class="inv-cell inv-itype">
                    <span class="inv-label">Type</span>
                    <span class="inv-badge s-type">{{ str_replace('_', ' ', $acc->account_type) }}</span>
                </div>

                <!-- Status -->
                <div class="inv-cell inv-istatus">
                    <span class="inv-label">Status</span>
                    <span class="inv-badge {{ $acc->status ? 's-active' : 's-deactive' }}">{{ $acc->status ? 'Active' : 'De-Active' }}</span>
                </div>

                <!-- Actions -->
                <div class="inv-cell inv-actions">
                    @if ($acc->status && !$acc->is_default)
                    <a href="#" class="inv-icon-btn star set-default" data-id="{{ $acc->bank_account_id }}" title="Set as default"><i class="fa-regular fa-star"></i></a>
                    @endif
                    <a href="#" class="inv-icon-btn edit-bank"
                        data-id="{{ $acc->bank_account_id }}"
                        data-holder="{{ $acc->account_holder_name }}"
                        data-bank="{{ $acc->bank_name }}"
                        data-last4="{{ $acc->account_number_last4 }}"
                        data-ifsc="{{ $acc->ifsc_code }}"
                        data-branch="{{ $acc->branch_name }}"
                        data-type="{{ $acc->account_type }}"
                        data-status="{{ $acc->status ? 1 : 0 }}"
                        data-default="{{ $acc->is_default ? 1 : 0 }}"
                        title="Edit"><i class="fa-regular fa-pen-to-square"></i></a>
                    <a href="#" class="inv-icon-btn del deleteSingleBtn" data-id="{{ $acc->bank_account_id }}" title="Delete"><i class="fa-regular fa-trash-can"></i></a>
                </div>

            </div>
            @endforeach

        </div>
        @else
        <div class="inv-empty">
            <div class="inv-empty-ic"><i class="fa-solid fa-building-columns"></i></div>
            <h4>No bank accounts found</h4>
            <p>Add a bank account to show bank transfer details on your invoices.</p>
            <x-invoice.saas-button class="new-bank btn btn-add-saas" icon="plus-circle"> Add New</x-invoice.saas-button>
        </div>
        @endif

        @if($data['show_pagination'])
        <div class="inv-pager">
            <p>
                Showing {{ ($data['page'] - 1) * $data['perPage'] + 1 }}
                to {{ min($data['page'] * $data['perPage'], $data['totalRecords']) }}
                of {{ number_format($data['totalRecords']) }} results
            </p>

            <nav aria-label="Page navigation">
                <ul class="pagination mb-0">
                    @if ($data['page'] > 1)
                    <li class="page-item"><a class="page-link" href="{{ $data['pagination_url'] }}1" aria-label="First"><i class="bi bi-chevron-double-left"></i></a></li>
                    <li class="page-item"><a class="page-link" href="{{ $data['pagination_url'] }}{{ $data['page'] - 1 }}" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
                    @else
                    <li class="page-item disabled"><span class="page-link"><i class="bi bi-chevron-double-left"></i></span></li>
                    <li class="page-item disabled"><span class="page-link"><i class="bi bi-chevron-left"></i></span></li>
                    @endif

                    @if ($data['page'] > 3)
                    <li class="page-item disabled"><span class="page-link">...</span></li>
                    @endif

                    @for ($i = max(1, $data['page'] - 2); $i <= min($data['totalPages'], $data['page'] + 2); $i++)
                    <li class="page-item {{ $i == $data['page'] ? 'active' : '' }}">
                        <a href="{{ $data['pagination_url'] }}{{ $i }}" class="page-link">{{ $i }}</a>
                    </li>
                    @endfor

                    @if ($data['page'] < $data['totalPages'] - 2)
                    <li class="page-item disabled"><span class="page-link">...</span></li>
                    @endif

                    @if ($data['page'] < $data['totalPages'])
                    <li class="page-item"><a class="page-link" href="{{ $data['pagination_url'] }}{{ $data['page'] + 1 }}" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
                    <li class="page-item"><a class="page-link" href="{{ $data['pagination_url'] }}{{ $data['totalPages'] }}" aria-label="Last"><i class="bi bi-chevron-double-right"></i></a></li>
                    @else
                    <li class="page-item disabled"><span class="page-link"><i class="bi bi-chevron-right"></i></span></li>
                    <li class="page-item disabled"><span class="page-link"><i class="bi bi-chevron-double-right"></i></span></li>
                    @endif
                </ul>
            </nav>
        </div>
        @endif

    </div>

    <!-- Delete Confirm Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete the selected bank account(s)?
                    <div class="small text-muted mt-2">Jo accounts invoices me use hue hain, wo delete nahi balki De-Active honge.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Yes, Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add / Edit Bank Modal (single modal dono ke liye) -->
    <div class="modal fade" id="bank-modal" tabindex="-1" aria-labelledby="bankModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white rounded-top-3">
                    <h4 class="modal-title" id="bankModalLabel">Add Bank Account</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form id="bankForm" autocomplete="off">
                    @csrf
                    <div class="py-3 px-3">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Account Holder Name <span class="text-danger">*</span></label>
                            <input type="text" name="account_holder_name" class="form-control" maxlength="150" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Bank Name <span class="text-danger">*</span></label>
                            <input type="text" name="bank_name" class="form-control" maxlength="150" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Account Number <span class="text-danger" id="accReq">*</span></label>
                            <input type="text" name="account_number" id="accountNumber" class="form-control" inputmode="numeric" maxlength="18" placeholder="9-18 digits">
                            <div class="form-text d-none" id="accHelp"></div>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-semibold">IFSC Code <span class="text-danger">*</span></label>
                                <input type="text" name="ifsc_code" class="form-control text-uppercase" maxlength="11" placeholder="HDFC0001234" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-semibold">Branch</label>
                                <input type="text" name="branch_name" class="form-control" maxlength="150">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-semibold">Account Type</label>
                                <select name="account_type" class="form-select">
                                    <option value="current">Current</option>
                                    <option value="savings">Savings</option>
                                    <option value="cash_credit">Cash Credit</option>
                                    <option value="overdraft">Overdraft</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    <option value="1">Active</option>
                                    <option value="0">De-Active</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-check d-flex align-items-center gap-2">
                            <input class="form-check-input" type="checkbox" name="is_default" id="isDefault" value="1">
                            <label class="form-check-label" for="isDefault">Set as default account</label>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="saveBankBtn">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            const STORE_URL   = "{{ route('bank_account.store') }}";
            const UPDATE_URL  = "{{ route('bank_account.update', ['id' => '__ID__']) }}";
            const DEFAULT_URL = "{{ route('bank_account.default', ['id' => '__ID__']) }}";
            const DELETE_URL  = "{{ route('bank_account.destroy') }}";
            const CSRF        = "{{ csrf_token() }}";

            let editId = null;
            let deleteIds = [];

            function showError(xhr) {
                let msg = 'Something went wrong!';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                    } else if (xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                }
                Swal.fire({ icon: 'error', title: 'Oops!', html: msg });
            }

            function successAndReload(message) {
                Swal.fire({ icon: 'success', title: 'Done!', text: message, timer: 1400, showConfirmButton: false })
                    .then(() => location.reload());
                setTimeout(() => location.reload(), 1500);
            }

            /* ---------- Add ---------- */
            $(document).on('click', '.new-bank', function(e) {
                e.preventDefault();
                editId = null;
                $('#bankForm')[0].reset();
                $('#bankModalLabel').text('Add Bank Account');
                $('#accReq').show();
                $('#accHelp').addClass('d-none');
                $('#bank-modal').modal('show');
            });

            /* ---------- Edit ---------- */
            $(document).on('click', '.edit-bank', function(e) {
                e.preventDefault();
                const d = $(this).data();
                const f = $('#bankForm');

                editId = d.id;
                f[0].reset();
                f.find('[name=account_holder_name]').val(d.holder);
                f.find('[name=bank_name]').val(d.bank);
                f.find('[name=ifsc_code]').val(d.ifsc);
                f.find('[name=branch_name]').val(d.branch);
                f.find('[name=account_type]').val(d.type);
                f.find('[name=status]').val(String(d.status));
                f.find('#isDefault').prop('checked', Number(d.default) === 1);

                $('#accReq').hide();
                $('#accHelp').removeClass('d-none').text('Current: XXXXXX' + d.last4 + ' (change karna ho tabhi naya number daalein)');

                $('#bankModalLabel').text('Edit Bank Account');
                $('#bank-modal').modal('show');
            });

            /* ---------- Save ---------- */
            $('#saveBankBtn').on('click', function() {
                const $btn = $(this).prop('disabled', true);
                let payload = $('#bankForm').serialize();
                if (editId) payload += '&_method=PUT';

                $.ajax({
                    url: editId ? UPDATE_URL.replace('__ID__', encodeURIComponent(editId)) : STORE_URL,
                    method: 'POST',
                    data: payload,
                    success: function(res) {
                        $('#bank-modal').modal('hide');
                        successAndReload(res.message);
                    },
                    error: showError,
                    complete: function() { $btn.prop('disabled', false); }
                });
            });

            // IFSC uppercase, account number sirf digits
            $('[name=ifsc_code]').on('input', function() { this.value = this.value.toUpperCase(); });
            $('#accountNumber').on('input', function() { this.value = this.value.replace(/\D/g, ''); });

            /* ---------- Set default ---------- */
            $(document).on('click', '.set-default', function(e) {
                e.preventDefault();
                $.post(DEFAULT_URL.replace('__ID__', encodeURIComponent($(this).data('id'))), { _token: CSRF })
                    .done(res => successAndReload(res.message))
                    .fail(showError);
            });

            /* ---------- Bulk select ---------- */
            function syncBulk() {
                const $rows = $('.inv-row .selected');
                const count = $rows.filter(':checked').length;
                $('#bulkDeleteBtn').prop('hidden', count === 0);
                $('#bulkCount').text(count > 0 ? '(' + count + ')' : '');
                $('#selectAllBank').prop('checked', $rows.length > 0 && count === $rows.length);
            }

            $('#selectAllBank').on('change', function() {
                $('.inv-row .selected').prop('checked', this.checked);
                syncBulk();
            });
            $(document).on('change', '.inv-row .selected', syncBulk);
            syncBulk();

            $('#bulkDeleteBtn').on('click', function(e) {
                e.preventDefault();
                deleteIds = $('.inv-row .selected:checked').map(function() { return $(this).val(); }).get();
                if (deleteIds.length) $('#deleteConfirmModal').modal('show');
            });

            $(document).on('click', '.deleteSingleBtn', function(e) {
                e.preventDefault();
                deleteIds = [$(this).data('id')];
                $('#deleteConfirmModal').modal('show');
            });

            $('#confirmDeleteBtn').on('click', function() {
                $.ajax({
                    url: DELETE_URL,
                    method: 'POST',
                    data: { ids: deleteIds, _token: CSRF },
                    success: function(res) {
                        $('#deleteConfirmModal').modal('hide');
                        successAndReload(res.message);
                    },
                    error: function(xhr) {
                        $('#deleteConfirmModal').modal('hide');
                        showError(xhr);
                    }
                });
            });
        });
    </script>

</x-default-layout>