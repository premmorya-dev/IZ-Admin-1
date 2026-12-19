<x-default-layout>

    <script>
        // gtag shim: if GA is loaded through GTM, gtag() is not a global function.
        window.dataLayer = window.dataLayer || [];
        window.gtag = window.gtag || function() {
            window.dataLayer.push(arguments);
        };
        // One CSRF token + one helper to open every popup (client / edit client / tax / discount)
        const IZ_CSRF = "{{ csrf_token() }}";

        // o: { url, type, data, body (selector), modal (selector), onShown }
        function loadPopup(o) {
            $.ajax({
                url: o.url,
                type: o.type || 'GET',
                data: o.data || {},
                headers: {
                    'X-CSRF-TOKEN': IZ_CSRF
                }
            }).done(function(html) {
                $(o.body).html(html);
                $(o.modal).off('shown.bs.modal.lp');
                if (o.onShown) $(o.modal).one('shown.bs.modal.lp', o.onShown);
                $(o.modal).modal('show');
            }).fail(function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Could not open the form',
                    text: 'Please check your internet and try again.',
                    confirmButtonText: 'OK'
                });
            });
        }

        // Start Choices.js on selects inside a popup (only once per select)
        function initChoicesIn(scope, ids) {
            if (!window.Choices) return;
            ids.forEach(function(id) {
                const el = document.querySelector(scope + ' ' + id);
                if (!el || el.closest('.choices')) return;
                new Choices(el, {
                    searchEnabled: true,
                    itemSelectText: '',
                    shouldSort: false
                });
            });
        }
    </script>

    @if( !empty($data['registration']) && $data['registration'] == 'success')
    <script>
        // [ADS] Sign-up event: fire only ONCE per user.
        // A page refresh (or back button) on this "registration=success" page must not count a second sign-up in Google Ads.
        (function() {
            var k = 'iz_signup_fired_{{ auth()->id() }}';
            var seen = false;
            try {
                seen = !!localStorage.getItem(k);
            } catch (e) {}
            try {
                seen = seen || !!sessionStorage.getItem(k);
            } catch (e) {}
            if (seen) return;
            try {
                localStorage.setItem(k, String(Date.now()));
            } catch (e) {}
            try {
                sessionStorage.setItem(k, '1');
            } catch (e) {}
            gtag('event', 'user_registered_create_invoice_page');
        })();
    </script>

    @endif

    <script>
        // ======================================================================
        // GA4 tracking - Add Invoice page (ADMIN domain)
        // All events use the "admin_" prefix (to keep them apart from frontend events)
        //
        //   admin_inv_funnel  -> main funnel, param "step"
        //       01_page_view, 02_guide_done, 03_client_start, 04_client_done,
        //       05_item_added, 06_item_filled, 07_save_click,
        //       08_validation_error,
        //       09_invoice_created  -> the user's FIRST invoice ONLY  (= Google Ads conversion)
        //       09b_invoice_repeat  -> every later invoice (never a conversion)
        //       10_abandon
        //
        //   admin_inv_action  -> all other small actions, param "action"
        //
        // Register these in GA4 Admin -> Custom definitions (event-scoped):
        //   step, action, last_step, fields, method, guide, is_new_user,
        //   send_status, secs_on_page, is_first_invoice, first_source,
        //   invoice_value, invoice_currency
        // ======================================================================
        window.IzTrack = (function() {
            const PREFIX = 'admin_';
            const IS_NEW_USER = {{ (!empty($data['registration']) && $data['registration'] == 'success') ? 1 : 0 }};
            const startedAt = Date.now();
            const sentOnce = {};
            let lastStep = '';
            let finished = false; // invoice created / redirecting -> do not send abandon
            let paused = false; // events are off while a draft is being restored

            // [ADS] "first invoice" detection
            const UID = '{{ auth()->id() }}';
            // Optional: send $data['invoices_count'] (number of invoices this user had BEFORE this page) from the controller
            const PAGE_INVOICE_COUNT = @json(isset($data['invoices_count']) ? (int) $data['invoices_count'] : null);
            const FIRST_KEY = 'iz_first_invoice_sent_' + UID;

            function secs() {
                return Math.round((Date.now() - startedAt) / 1000);
            }

            // ---- Direct GA4 sender (without GTM) ----
            const GA_ID = 'G-E0NH65K8GD';
            // 'direct' = send straight to GA4 | 'gtm' = only push to dataLayer (the GTM tag sends it)
            const SEND_VIA = 'gtm';

            function getCookie(n) {
                const m = document.cookie.match('(?:^|; )' + n + '=([^;]*)');
                return m ? decodeURIComponent(m[1]) : '';
            }

            function gaIds() {
                const ga = getCookie('_ga').split('.'); // GA1.1.<a>.<b>
                const cid = ga.length >= 4 ? ga[2] + '.' + ga[3] : '';
                const sc = getCookie('_ga_' + GA_ID.replace('G-', ''));
                let sid = '',
                    cnt = '1';
                if (sc) {
                    if (sc.indexOf('GS2') === 0) { // GS2.1.s<sid>$o<count>$...
                        const m = sc.match(/s(\d+)\$o(\d+)/);
                        if (m) {
                            sid = m[1];
                            cnt = m[2];
                        }
                    } else { // GS1.1.<sid>.<count>....
                        const a = sc.split('.');
                        sid = a[2] || '';
                        cnt = a[3] || '1';
                    }
                }
                return {
                    cid: cid,
                    sid: sid,
                    cnt: cnt
                };
            }

            function directSend(eventName, p) {
                const i = gaIds();
                if (!i.cid) return false; // cookie not created yet -> fallback
                const e = encodeURIComponent;
                const q = ['v=2', 'tid=' + GA_ID, 'cid=' + e(i.cid), 'en=' + e(eventName),
                    'dl=' + e(location.href), 'dt=' + e(document.title), '_et=1'
                ];
                if (i.sid) q.push('sid=' + i.sid, 'sct=' + i.cnt, 'seg=1');
                if (p.debug_mode) q.push('_dbg=1');
                Object.keys(p).forEach(function(k) {
                    const v = p[k];
                    if (v === undefined || v === null || v === '' || k === 'debug_mode' || k === 'transport_type') return;
                    if (k === 'currency') {
                        q.push('cu=' + e(v));
                    } else if (typeof v === 'number') {
                        q.push('epn.' + k + '=' + v);
                    } else {
                        q.push('ep.' + k + '=' + e(String(v)));
                    }
                });
                const url = 'https://www.google-analytics.com/g/collect?' + q.join('&');
                if (navigator.sendBeacon) {
                    navigator.sendBeacon(url);
                } else {
                    (new Image()).src = url;
                }
                return true;
            }

            // common sender: adds the prefix and common params to every event
            function send(name, params, beacon) {
                const p = Object.assign({
                    is_new_user: IS_NEW_USER,
                    page_name: 'add_invoice'
                }, params || {});
                if (beacon) p.transport_type = 'beacon';
                // DebugView testing: run  localStorage.izDebug='1'  in the console
                try {
                    if (localStorage.getItem('izDebug') === '1') p.debug_mode = true;
                } catch (e) {}
                try {
                    if (SEND_VIA === 'gtm' || !directSend(PREFIX + name, p)) {
                        window.dataLayer = window.dataLayer || [];
                        window.dataLayer.push(Object.assign({
                            event: PREFIX + name
                        }, p));
                    }
                } catch (e) {}
            }

            // funnel step (default: only once per page load)
            function funnel(step, params, opts) {
                opts = opts || {};
                if (paused && !opts.force) return;
                if (!opts.repeat) {
                    if (sentOnce['f:' + step]) return;
                    sentOnce['f:' + step] = true;
                }
                if (step > lastStep && step !== '08_validation_error' && step !== '10_abandon') {
                    lastStep = step;
                }
                send('inv_funnel', Object.assign({
                    step: step,
                    secs_on_page: secs()
                }, params || {}), opts.beacon);
            }

            // secondary action  (opts: { once: true } only the first time)
            function action(name, params, opts) {
                opts = opts || {};
                if (paused && !opts.force) return;
                if (opts.once) {
                    if (sentOnce['a:' + name]) return;
                    sentOnce['a:' + name] = true;
                }
                send('inv_action', Object.assign({
                    action: name
                }, params || {}), opts.beacon);
            }

            // look at the current form state and send pending funnel steps (safe because of de-duplication)
            function check(source) {
                if (paused) return;
                const p = source ? {
                    method: source
                } : {};

                const cid = document.getElementById('client_id');
                if (cid && cid.value) {
                    funnel('03_client_start', p);
                    funnel('04_client_done', p);
                }

                const rows = document.querySelectorAll('#form-container [data-item-id]');

                // step 05 only when the user has really typed something in an item row
                const touched = Array.prototype.some.call(rows, function(r) {
                    const n = r.querySelector('.add-items');
                    const rt = r.querySelector('.rate');
                    return (n && n.value.trim()) || (rt && rt.value);
                });
                if (touched) funnel('05_item_added', p);

                const filled = Array.prototype.some.call(rows, function(r) {
                    const n = r.querySelector('.add-items');
                    const q = r.querySelector('.quantity');
                    const rt = r.querySelector('.rate');
                    return n && n.value.trim() &&
                        q && parseFloat(q.value) > 0 &&
                        rt && parseFloat(rt.value) > 0;
                });
                if (filled) funnel('06_item_filled', p);
            }

            function abandon() {
                if (finished || sentOnce['f:10_abandon'] || !lastStep) return;
                funnel('10_abandon', {
                    last_step: lastStep
                }, {
                    beacon: true,
                    force: true
                });
            }

            // ------------------------------------------------------------------
            // [ADS] Invoice saved. Decides "first invoice or not" and sends the right step.
            //
            //   First invoice  -> step 09_invoice_created  (the ONLY step used as Google Ads conversion)
            //   Later invoices -> step 09b_invoice_repeat  (never a conversion)
            //
            // Who decides "first"? (best source first)
            //   1) server:  response.is_first_invoice  (sent by invoice.store)  <- most reliable
            //   2) page:    $data['invoices_count'] === 0  (sent by the controller when this page loaded)
            //   3) browser only: nothing from the server -> first time this browser sends it
            // On top of that, a per-user browser flag blocks a second "first" event
            // (covers refresh, back button, double response, 2 tabs in the same browser).
            // ------------------------------------------------------------------
            function isTrue(v) {
                return v === true || v === 1 || v === '1' || v === 'true';
            }

            function invoiceCreated(response, params) {
                // never twice in one page load (double click, double response)
                if (sentOnce['invoice_created']) return;
                sentOnce['invoice_created'] = true;
                finished = true;

                let first = true;
                let source = 'browser';

                if (response && typeof response.is_first_invoice !== 'undefined' && response.is_first_invoice !== null) {
                    first = isTrue(response.is_first_invoice);
                    source = 'server';
                } else if (PAGE_INVOICE_COUNT !== null) {
                    first = PAGE_INVOICE_COUNT === 0;
                    source = 'page';
                }

                // browser flag: this user already sent a "first invoice" event from this browser -> not first
                try {
                    if (first && localStorage.getItem(FIRST_KEY)) {
                        first = false;
                        source += '+flag';
                    }
                } catch (e) {}

                funnel(first ? '09_invoice_created' : '09b_invoice_repeat', Object.assign({
                    is_first_invoice: first ? 1 : 0,
                    first_source: source
                }, params || {}), {
                    beacon: true,
                    force: true
                });

                if (first) {
                    try {
                        localStorage.setItem(FIRST_KEY, String(Date.now()));
                    } catch (e) {}
                }
            }

            document.addEventListener('DOMContentLoaded', function() {
                funnel('01_page_view');
            });
            window.addEventListener('pagehide', abandon);

            return {
                funnel: funnel,
                action: action,
                check: check,
                abandon: abandon,
                invoiceCreated: invoiceCreated,
                finish: function() {
                    finished = true;
                },
                pause: function(v) {
                    paused = !!v;
                }
            };
        })();
    </script>

    <link href="{{ asset('assets/css/is.css') }}" rel="stylesheet">

    <style>
        /* ==========================================================================
           Invoice add - premium SaaS look (scoped to .ie-page)
           Desktop: form (left) + sticky summary (right)  |  Mobile: single column
           Order of cards: 1 Client, 2 Items, 3 Dates and options, Notes
           ========================================================================== */
        .ie-page {
            --i1: #4f46e5;
            --i2: #7c3aed;
            --ink: #0f172a;
            --text: #334155;
            --mut: #64748b;
            --faint: #94a3b8;
            --bd: #e8ebf3;
            --soft: #f8fafc;
            margin-top: 4px;
        }

        /* ---------- layout ---------- */
        .ie-page .ie-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            grid-template-areas: "bill" "items" "opts" "sum" "notes";
            gap: 16px;
            align-items: start;
        }

        .ie-page .ie-area-bill { grid-area: bill; }
        .ie-page .ie-area-opts { grid-area: opts; }
        .ie-page .ie-area-items { grid-area: items; }
        .ie-page .ie-area-notes { grid-area: notes; }
        .ie-page .ie-area-sum { grid-area: sum; }

        @media (min-width: 1200px) {
            .ie-page .ie-grid {
                grid-template-columns: minmax(0, 1fr) 356px;
                grid-template-areas:
                    "bill  sum"
                    "items sum"
                    "opts  sum"
                    "notes sum";
            }

            .ie-page .ie-area-sum {
                position: sticky;
                top: 96px;
            }
        }

        /* ---------- "what to do next" strip ---------- */
        .ie-page .ie-next {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            padding: 11px 16px;
            border: 1px solid #c7d2fe;
            border-radius: 14px;
            background: #eef2ff;
            font-size: 13.5px;
            font-weight: 600;
            color: #3730a3;
        }

        .ie-page .ie-next i,
        .ie-page .ie-next svg { flex: none; width: 18px; height: 18px; }
        .ie-page .ie-next.is-done { border-color: #a7f3d0; background: #ecfdf5; color: #065f46; }

        /* ---------- help boxes (client + items) ---------- */
        .ie-page .ie-help {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 16px;
            padding: 14px 16px;
            border: 1px dashed #c7d2fe;
            border-radius: 14px;
            background: #f7f8ff;
        }

        .ie-page .ie-help-text { min-width: 0; flex: 1; }
        .ie-page .ie-help-text b { display: block; font-size: 14px; font-weight: 700; color: var(--ink); }
        .ie-page .ie-help-text span { display: block; margin-top: 2px; font-size: 12.5px; line-height: 1.45; color: var(--mut); }
        .ie-page .ie-help .btn { flex: none; white-space: nowrap; font-weight: 600; }
        .ie-page .ie-help.is-alert { border-style: solid; border-color: #fda4af; background: #fff1f2; }

        /* gentle pulse on the "New Client" button so a new user sees it */
        @keyframes iePulse {
            0% { box-shadow: 0 0 0 0 rgba(79, 70, 229, .45); }
            70% { box-shadow: 0 0 0 10px rgba(79, 70, 229, 0); }
            100% { box-shadow: 0 0 0 0 rgba(79, 70, 229, 0); }
        }

        .ie-page #client-help .new-client { animation: iePulse 2s ease-out 3; }

        @media (max-width: 575.98px) {
            .ie-page .ie-help { flex-direction: column; align-items: stretch; text-align: center; }
        }

        /* ---------- "no client / no item found" box inside the search list ---------- */
        .ie-noclient {
            padding: 16px;
            text-align: center;
            border: 1px solid #c7d2fe;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 14px 32px -18px rgba(79, 70, 229, .35);
        }

        .ie-noclient-t { font-size: 13.5px; font-weight: 700; color: #0f172a; word-break: break-word; }
        .ie-noclient-s { margin: 4px 0 12px; font-size: 12.5px; line-height: 1.45; color: #64748b; }

        /* small hint under an item row: tells which field is still missing */
        .ie-page .ie-rowhint {
            display: none;
            margin-top: 10px;
            padding: 7px 12px;
            border-radius: 10px;
            background: #fffbeb;
            border: 1px dashed #fcd34d;
            font-size: 12.5px;
            font-weight: 600;
            color: #92400e;
        }

        .ie-page .ie-rowhint.is-visible { display: block; }

        /* ---------- card ---------- */
        .ie-page .ie-card {
            background: #fff;
            border: 1px solid var(--bd);
            border-radius: 18px;
            box-shadow: 0 10px 28px -22px rgba(15, 23, 42, .28);
        }

        .ie-page .ie-card-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-bottom: 1px solid #eef0f7;
        }

        .ie-page .ie-card-ic {
            flex: none;
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            color: var(--i1);
            background: #eef2ff;
        }

        .ie-page .ie-card-ic svg,
        .ie-page .ie-card-ic i { width: 17px; height: 17px; }

        .ie-page .ie-card-title { min-width: 0; flex: 1; }
        .ie-page .ie-card-title h3 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: -.01em;
            color: var(--ink);
        }
        .ie-page .ie-card-title p { margin: 1px 0 0; font-size: 12.5px; color: var(--mut); }
        .ie-page .ie-req { color: #e11d48; margin-left: 2px; }

        .ie-page .ie-card-body { padding: 18px; }

        @media (max-width: 575.98px) {
            .ie-page .ie-card-head { padding: 12px 14px; flex-wrap: wrap; }
            .ie-page .ie-card-body { padding: 14px; }
        }

        /* ---------- form controls ---------- */
        .ie-page .form-label,
        .ie-page .ie-lbl {
            display: block;
            margin-bottom: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text);
        }

        .ie-page .ie-lbl { font-size: 11.5px; color: var(--faint); margin-bottom: 5px; }

        .ie-page .form-control,
        .ie-page .form-select {
            min-height: 40px;
            padding: 8px 12px;
            border: 1px solid var(--bd);
            border-radius: 10px;
            background-color: #fff;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--ink);
            box-shadow: none;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }

        .ie-page .form-select { padding-right: 34px; }
        .ie-page textarea.form-control { min-height: 0; }
        .ie-page .form-control::placeholder { color: var(--faint); font-weight: 400; }

        .ie-page .form-control:focus,
        .ie-page .form-select:focus {
            border-color: var(--i1);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, .14);
        }

        .ie-page .input-group > .form-select:not(:last-child) { border-top-right-radius: 0; border-bottom-right-radius: 0; }
        .ie-page .input-group > .input-group-text {
            min-height: 40px;
            padding: 0 12px;
            border: 1px solid var(--bd);
            border-left: 0;
            border-radius: 0 10px 10px 0;
            background: var(--soft);
            font-size: 12px;
            font-weight: 600;
            color: var(--mut);
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .ie-page .form-check-input:checked {
            background-color: var(--i1);
            border-color: var(--i1);
        }

        .ie-page .form-check-input:focus { box-shadow: 0 0 0 4px rgba(99, 102, 241, .18); border-color: var(--i1); }

        /* select2 / flatpickr */
        .ie-page .select2-container { width: 100% !important; }
        .ie-page .select2-container--default .select2-selection--single {
            height: 40px;
            border: 1px solid var(--bd);
            border-radius: 10px;
        }
        .ie-page .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; padding-left: 12px; font-size: 13.5px; color: var(--ink); }
        .ie-page .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; }
        .ie-page .select2-container--default.select2-container--focus .select2-selection--single { border-color: var(--i1); }

        /* summernote */
        .ie-page .note-editor.note-frame {
            border: 1px solid var(--bd);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: none;
        }
        .ie-page .note-editor .note-toolbar { background: var(--soft); border-bottom: 1px solid var(--bd); padding: 4px 6px; }
        .ie-page .note-editor .note-editing-area .note-editable { font-size: 13.5px; color: var(--ink); }
        .ie-page .note-editor.note-frame.focused,
        .ie-page .note-editor.note-frame:focus-within { border-color: var(--i1); box-shadow: 0 0 0 4px rgba(99, 102, 241, .12); }

        /* ---------- bank details ---------- */
        .ie-page .ie-bank {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px dashed var(--bd);
        }

        .ie-page .ie-bank-toggle {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid var(--bd);
            border-radius: 14px;
            background: var(--soft);
            transition: border-color .18s, background .18s;
        }

        .ie-page .ie-bank-toggle:has(#useBankToggle:checked) {
            border-color: #c7d2fe;
            background: #f7f8ff;
        }

        .ie-page .ie-bank-ic {
            flex: none;
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            color: var(--i1);
            background: #eef2ff;
        }

        .ie-page .ie-bank-ic svg,
        .ie-page .ie-bank-ic i { width: 17px; height: 17px; }

        .ie-page .ie-bank-text { min-width: 0; flex: 1; }
        .ie-page .ie-bank-text b { display: block; font-size: 13.5px; font-weight: 700; color: var(--ink); }
        .ie-page .ie-bank-text small { display: block; margin-top: 1px; font-size: 12px; line-height: 1.35; color: var(--mut); }

        .ie-page .ie-bank-toggle .form-check-input {
            flex: none;
            margin: 0;
            width: 2.5em;
            height: 1.3em;
            cursor: pointer;
        }

        .ie-page .ie-bank-body { display: none; margin-top: 12px; }
        .ie-page .ie-bank-body.is-open { display: block; }

        .ie-page .ie-bank-card {
            display: none;
            margin-top: 12px;
            padding: 14px;
            border: 1px solid var(--bd);
            border-radius: 14px;
            background: #fff;
        }

        .ie-page .ie-bank-card.is-visible { display: block; }

        .ie-page .ie-bank-card-head {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            min-width: 0;
        }

        .ie-page .ie-bank-card-head .ie-bank-ic { width: 36px; height: 36px; }
        .ie-page .ie-bank-card-head strong {
            display: block;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 14px;
            font-weight: 700;
            color: var(--ink);
        }

        .ie-page .ie-bank-tag {
            margin-left: auto;
            flex: none;
            display: none;
            align-items: center;
            gap: 4px;
            padding: 2px 9px;
            border-radius: 99px;
            border: 1px solid #c7d2fe;
            background: #eef2ff;
            font-size: 10.5px;
            font-weight: 700;
            color: #4338ca;
        }

        .ie-page .ie-bank-tag.is-visible { display: inline-flex; }

        .ie-page .ie-bank-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
        }

        @media (min-width: 576px) {
            .ie-page .ie-bank-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        .ie-page .ie-bank-grid div { min-width: 0; }
        .ie-page .ie-bank-grid span {
            display: block;
            margin-bottom: 2px;
            font-size: 11px;
            font-weight: 600;
            color: var(--faint);
        }

        .ie-page .ie-bank-grid b {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
        }

        .ie-page .ie-bank-grid b.mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            letter-spacing: .02em;
        }

        .ie-page .ie-bank-note {
            margin-top: 10px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 12px;
            line-height: 1.4;
            color: var(--mut);
        }

        .ie-page .ie-bank-note svg,
        .ie-page .ie-bank-note i { flex: none; width: 14px; height: 14px; margin-top: 1px; color: var(--faint); }

        .ie-page .ie-bank-empty {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px;
            border: 1px dashed #d6dcf5;
            border-radius: 14px;
            background: #fff;
            font-size: 13px;
            color: var(--mut);
        }

        .ie-page .ie-bank-empty a {
            flex: none;
            margin-left: auto;
            padding: 7px 14px;
            border-radius: 10px;
            background: #eef2ff;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--i1);
            text-decoration: none;
            white-space: nowrap;
        }

        .ie-page .ie-bank-empty a:hover { background: #e0e7ff; }

        @media (max-width: 575.98px) {
            .ie-page .ie-bank-empty { flex-direction: column; align-items: stretch; text-align: center; }
            .ie-page .ie-bank-empty a { margin-left: 0; text-align: center; }
        }

        /* ---------- state hint ---------- */
        .ie-page .ie-state-hint {
            margin: 4px 0 8px;
            padding: 10px 12px;
            border: 1px dashed #fcd34d;
            border-radius: 12px;
            background: #fffbeb;
            font-size: 12px;
            line-height: 1.5;
            color: #92400e;
        }

        .ie-page .ie-state-hint a { font-weight: 600; color: #b45309; text-decoration: underline; }

        /* ---------- item cards ---------- */
        .ie-page .ie-items { display: flex; flex-direction: column; gap: 12px; }
        .ie-page .ie-items { counter-reset: itm; }

        .ie-page .ie-item {
            position: relative;
            z-index: 0;
            container-type: inline-size;
            counter-increment: itm;
            padding: 12px 14px 14px;
            background: var(--soft);
            border: 1px solid var(--bd);
            border-radius: 16px;
            transition: border-color .18s, background .18s, box-shadow .18s;
        }

        .ie-page .ie-item:hover { border-color: #d6dcf5; background: #fbfbff; }
        .ie-page .ie-item:focus-within { z-index: 20; border-color: #c7d2fe; background: #fff; box-shadow: 0 14px 32px -22px rgba(79, 70, 229, .35); }

        .ie-page .ie-item-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }

        .ie-page .ie-item-no {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--text);
        }

        .ie-page .ie-item-no::before {
            content: counter(itm);
            display: grid;
            place-items: center;
            min-width: 22px;
            height: 22px;
            padding: 0 6px;
            border-radius: 7px;
            font-size: 11.5px;
            color: var(--i1);
            background: #eef2ff;
        }

        .ie-page .ie-item-tools { display: inline-flex; align-items: center; gap: 6px; }

        .ie-page .ie-desc-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 30px;
            padding: 0 11px;
            border: 1px solid var(--bd);
            border-radius: 9px;
            background: #fff;
            font-size: 12px;
            font-weight: 600;
            color: var(--mut);
            transition: .16s;
        }

        .ie-page .ie-desc-toggle svg,
        .ie-page .ie-desc-toggle i { width: 13px; height: 13px; }
        .ie-page .ie-desc-toggle:hover,
        .ie-page .ie-desc-toggle.is-open { border-color: #c7d2fe; background: #eef2ff; color: var(--i1); }

        .ie-page .ie-item .remove-item-btn {
            position: static !important;
            inset: auto !important;
            transform: none !important;
            display: inline-grid;
            place-items: center;
            width: 30px;
            height: 30px;
            padding: 0;
            border: 1px solid var(--bd);
            border-radius: 9px;
            background: #fff;
            color: var(--faint);
            transition: .16s;
        }

        .ie-page .ie-item .remove-item-btn svg,
        .ie-page .ie-item .remove-item-btn i { width: 14px; height: 14px; }
        .ie-page .ie-item .remove-item-btn:hover { border-color: #fecdd3; background: #fff1f2; color: #be123c; }

        .ie-page .ie-item-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 10px;
        }

        .ie-page .f-name { grid-column: 1 / -1; position: relative; }
        .ie-page .f-hsn,
        .ie-page .f-qty,
        .ie-page .f-rate { grid-column: span 2; }
        .ie-page .f-disc,
        .ie-page .f-tax,
        .ie-page .f-amt { grid-column: 1 / -1; }

        @container (min-width: 520px) {
            .ie-page .ie-item-grid { grid-template-columns: repeat(12, minmax(0, 1fr)); }
            .ie-page .f-name { grid-column: span 5; }
            .ie-page .f-hsn { grid-column: span 2; }
            .ie-page .f-qty { grid-column: span 2; }
            .ie-page .f-rate { grid-column: span 3; }
            .ie-page .f-disc { grid-column: span 5; }
            .ie-page .f-tax { grid-column: span 4; }
            .ie-page .f-amt { grid-column: span 3; }
        }

        .ie-page .ie-item .amount {
            font-weight: 700;
            color: var(--ink);
            background: #fff;
            font-variant-numeric: tabular-nums;
        }

        .ie-page .ie-item-desc { display: none; margin-top: 10px; }
        .ie-page .ie-item-desc.is-open { display: block; }

        /* inventory suggestions */
        .ie-page .ie-suggest {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            z-index: 40;
            max-height: 260px;
            overflow-y: auto;
            border: 1px solid var(--bd);
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 18px 38px -16px rgba(15, 23, 42, .3);
        }

        .ie-page .ie-suggest:empty { display: none !important; }

        .ie-page .ie-suggest .list-group-item {
            padding: 10px 14px;
            border: 0;
            border-bottom: 1px solid #eef0f7;
            font-size: 13px;
            color: var(--text);
            cursor: pointer;
        }

        .ie-page .ie-suggest .list-group-item:last-child { border-bottom: 0; }
        .ie-page .ie-suggest .list-group-item:hover { background: #f5f6ff; color: var(--i1); }

        .ie-page .ie-add { margin-top: 12px; }

        /* ---------- notes / terms tabs ---------- */
        .ie-page .ie-tabs {
            display: inline-flex;
            gap: 4px;
            padding: 4px;
            border: 1px solid var(--bd);
            border-radius: 12px;
            background: var(--soft);
        }

        .ie-page .ie-tab {
            padding: 6px 14px;
            border: 0;
            border-radius: 9px;
            background: transparent;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--mut);
            transition: .15s;
        }

        .ie-page .ie-tab:hover { color: var(--i1); }
        .ie-page .ie-tab.is-active { background: #fff; color: var(--i1); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
        .ie-page .ie-pane { display: none; }
        .ie-page .ie-pane.is-active { display: block; }

        /* ---------- summary ---------- */
        .ie-page .ie-sum-body { padding: 8px 18px 4px; }

        .ie-page .ie-sum-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 0;
            border-bottom: 1px dashed var(--bd);
            font-size: 13.5px;
            font-weight: 500;
            color: var(--mut);
        }

        .ie-page .ie-sum-row:last-child { border-bottom: 0; }
        .ie-page .ie-sum-row strong {
            font-weight: 600;
            color: var(--ink);
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .ie-page .ie-sum-due {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 10px 12px 12px;
            padding: 16px 18px;
            border-radius: 14px;
            color: #fff;
            background: linear-gradient(135deg, #059669, #10b981);
            box-shadow: 0 18px 30px -16px rgba(5, 150, 105, .7);
        }

        .ie-page .ie-sum-due span { font-size: 13px; font-weight: 600; color: rgba(255, 255, 255, .82); }
        .ie-page .ie-sum-due small { display: block; margin-top: 2px; font-size: 11.5px; font-weight: 500; color: rgba(255, 255, 255, .78); }
        .ie-page .ie-sum-due strong {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -.02em;
            font-variant-numeric: tabular-nums;
            word-break: break-all;
            text-align: right;
        }

        /* ---------- item colours ---------- */
        .ie-page .ie-item .amount {
            color: #047857;
            background: #ecfdf5;
            border-color: #a7f3d0;
            font-weight: 700;
        }

        .ie-page .ie-item .input-group-text.discount-amount { color: #e11d48; background: #fff1f2; }
        .ie-page .ie-item .input-group-text.tax-amount { color: #0369a1; background: #f0f9ff; }

        /* ---------- detailed summary ---------- */
        .ie-page .ie-sum-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin: 12px 0 4px;
        }

        .ie-page .ie-sum-meta div {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 12px;
            border: 1px solid var(--bd);
            border-radius: 12px;
            background: var(--soft);
            font-size: 12px;
            font-weight: 600;
            color: var(--mut);
        }

        .ie-page .ie-sum-meta strong { font-size: 14px; font-weight: 700; color: var(--ink); }

        .ie-page .ie-sum-lbl { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .ie-page .ie-sum-lbl b { display: block; font-size: 13.5px; font-weight: 600; color: var(--text); }
        .ie-page .ie-sum-lbl small { display: block; margin-top: 1px; font-size: 11.5px; font-weight: 500; line-height: 1.35; color: var(--faint); }

        .ie-page .ie-op {
            flex: none;
            width: 24px;
            height: 24px;
            display: grid;
            place-items: center;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            color: var(--mut);
            background: #f1f5f9;
        }

        .ie-page .ie-sum-row.is-child { padding: 8px 0 8px 34px; }
        .ie-page .ie-sum-row.is-child .ie-sum-lbl b { font-size: 12.5px; font-weight: 600; }

        .ie-page .ie-sum-row.s-discount .ie-op { color: #e11d48; background: #fff1f2; }
        .ie-page .ie-sum-row.s-discount strong { color: #e11d48; }

        .ie-page .ie-sum-row.s-taxable .ie-op { color: var(--i1); background: #eef2ff; }
        .ie-page .ie-sum-row.s-taxable strong { color: var(--i1); }

        .ie-page .ie-sum-row.s-tax .ie-op { color: #0369a1; background: #e0f2fe; }
        .ie-page .ie-sum-row.s-tax strong { color: #0284c7; }

        .ie-page .ie-sum-row.s-grand { border-top: 1px solid var(--bd); border-bottom: 1px dashed var(--bd); }
        .ie-page .ie-sum-row.s-grand .ie-op { color: #047857; background: #ecfdf5; }
        .ie-page .ie-sum-row.s-grand .ie-sum-lbl b { font-weight: 700; color: var(--ink); }
        .ie-page .ie-sum-row.s-grand strong { font-size: 16px; font-weight: 700; color: #059669; }

        .ie-page .ie-sum-row.s-round.is-plus .ie-op { color: #047857; background: #ecfdf5; }
        .ie-page .ie-sum-row.s-round.is-plus strong { color: #059669; }
        .ie-page .ie-sum-row.s-round.is-minus .ie-op { color: #e11d48; background: #fff1f2; }
        .ie-page .ie-sum-row.s-round.is-minus strong { color: #e11d48; }

        .ie-page .ie-sum-words {
            margin: 0 12px 12px;
            padding: 10px 14px;
            border: 1px dashed #a7f3d0;
            border-radius: 12px;
            background: #ecfdf5;
        }

        .ie-page .ie-sum-words span { display: block; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #059669; }
        .ie-page .ie-sum-words b { display: block; margin-top: 2px; font-size: 13px; font-weight: 600; line-height: 1.45; color: #065f46; }

        /* draft autosave indicator */
        #draft-status {
            display: inline-flex;
            align-items: center;
            font-size: 12px;
            font-weight: 500;
            color: #64748b;
            white-space: nowrap;
        }

        #draft-status:empty { display: none; }

        #draft-status::before {
            content: "";
            width: 7px;
            height: 7px;
            margin-right: 6px;
            border-radius: 50%;
            background: #10b981;
        }

        /* ==========================================================================
           POPUPS (modals): same size rules for every popup, scrolls inside, mobile friendly
           ========================================================================== */
        .modal .modal-dialog { margin: 1rem auto; }

        .modal .modal-content {
            display: flex;
            flex-direction: column;
            max-height: calc(100vh - 2rem);
            max-height: calc(100dvh - 2rem);
            border: 0;
            border-radius: 18px;
            overflow: hidden;
        }

        .modal .modal-header { flex: none; }
        .modal .modal-header.bg-primary { background: linear-gradient(135deg, #4f46e5, #7c3aed) !important; }

        /* the body of each popup (client-modal-body, item-modal-body, ...) scrolls inside the popup */
        .modal .modal-content > [class*="-modal-body"],
        .modal .modal-content > .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
        }

        /* the popup forms bring their own save bar: make sure it sticks to the bottom of the popup, not the screen */
        .modal [class*="sticky-actions"] {
            position: sticky !important;
            bottom: 0;
            left: auto;
            right: auto;
            width: auto;
            z-index: 5;
        }

        /* empty footers took space for nothing */
        .modal .modal-footer:empty { display: none; }

        @media (max-width: 575.98px) {
            .modal .modal-dialog { margin: .5rem; max-width: none; }
            .modal .modal-content { max-height: calc(100vh - 1rem); max-height: calc(100dvh - 1rem); border-radius: 16px; }
            .modal .modal-header { padding: .75rem 1rem; }
            .modal .modal-header .modal-title { font-size: 1.1rem; }
            .modal .modal-content > [class*="-modal-body"] { padding-left: .75rem !important; padding-right: .75rem !important; }
        }

        @media (prefers-reduced-motion: reduce) {
            .ie-page * { transition: none !important; animation: none !important; }
        }
    </style>

    <x-page-heading
        title="Add Invoice"
        description=""
        :breadcrumbs="[
        ['label' => 'Invoices', 'url' => route('invoice.list')],
        ['label' => 'Add Invoice']
    ]" />

    @php
    // Bank details (to show on the invoice)
    $bankAccounts = $data['bank_accounts'] ?? [];
    $oldBankId = old('bank_account_id', '');
    $showBank = old('show_bank_details', 'N') === 'Y';

    // Number of clients this user already has (optional: send $data['clients_count'] from the controller)
    $clientsCount = $data['clients_count'] ?? null;

    // Route that returns the "Add Item" popup form.
    $itemAddUrl = \Illuminate\Support\Facades\Route::has('item.add') ? route('item.add') : '';
    @endphp

    <form action="#" id="invoice-generate" method="POST">
        @csrf


        <div class="page-header-fixed iz-actionbar mb-3">

            <a href="{{ route('invoice.list') }}" class="iz-bar-back" title="Back to invoices">
                <i data-lucide="arrow-left"></i> <span>Back</span>
            </a>

            <div class="iz-bar-right">

                <!-- Draft autosave indicator -->
                <small id="draft-status" class="me-2"></small>

                <div class="iz-bar-primary">
                    @include('pages/invoice/actions.create_invoice_action')
                </div>

            </div>
        </div>


        <div class="ie-page">

            <!-- Tells the user what to do next -->
            <div id="next-step" class="ie-next" role="status" aria-live="polite">
                <i data-lucide="info"></i>
                <span id="next-step-text">Step 1: Choose a client, or add a new one.</span>
            </div>

            <!-- Fallback: for errors whose field is not on the page -->
            <div id="form-error-summary" class="alert alert-danger d-none mb-3"></div>

            <div class="ie-grid">

                <!-- 1. Client & addresses -->
                <section class="ie-card ie-area-bill">
                    <div class="ie-card-head">
                        <span class="ie-card-ic"><i data-lucide="users"></i></span>
                        <div class="ie-card-title">
                            <h3>Step 1: Who is this invoice for?</h3>
                            <p>Choose a client you already saved, or add a new one</p>
                        </div>
                    </div>
                    <div class="ie-card-body">

                        <!-- Help box: hides itself after a client is chosen -->
                        <div id="client-help" class="ie-help">
                            <div class="ie-help-text">
                                @if($clientsCount === 0)
                                <b>You have no clients yet. Add your first client.</b>
                                <span>A client is the person or business you are sending this invoice to. You only need to add them once.</span>
                                @else
                                <b>Type a name to search your clients.</b>
                                <span>Cannot find the client? Click "New Client" to add them. You only need to do this once.</span>
                                @endif
                            </div>
                            <button type="button" class="btn btn-primary btn-sm new-client">
                                {{ $clientsCount === 0 ? '+ Add your first client' : '+ New Client' }}
                            </button>
                        </div>

                        <div class="row">
                            <x-invoice.header :data="$data" />

                            <!-- From Address Section -->
                            <x-invoice.address-section :setting="$data['setting']" />
                        </div>
                    </div>
                </section>

                <!-- 3. Schedule & options -->
                <section class="ie-card ie-area-opts">
                    <div class="ie-card-head">
                        <span class="ie-card-ic"><i data-lucide="calendar"></i></span>
                        <div class="ie-card-title">
                            <h3>Step 3: Dates and options</h3>
                            <p>Optional. You can leave these as they are.</p>
                        </div>
                    </div>
                    <div class="ie-card-body">
                        <div class="row g-3">

                            <div class="col-lg-6 col-md-6">
                                <x-date
                                    id="invoice_date"
                                    name="invoice_date"
                                    label="Invoice Date"
                                    icon="calendar-event"
                                    placeholder="Select invoice issue date"
                                    required />
                            </div>

                            <div class="col-lg-6 col-md-6">
                                <x-date
                                    id="due_date"
                                    name="due_date"
                                    label="Due Date"
                                    icon="calendar-check"
                                    placeholder="Select invoice due date"
                                    required />
                            </div>

                        </div>

                        <div class="row mt-1">
                            <x-invoice.setting-switch />
                            <x-invoice.recurring-invoice />
                        </div>

                        <!-- UPI Dropdown (Hidden by default) -->
                        <div id="upiDropdownWrapper" class="mt-3" style="display: none;">
                            <label for="upi_id" class="form-label">Select UPI</label>
                            <select id="upi_id" name="upi_id" class="form-select">
                                <option value="">Please Select</option>
                                @foreach($data['upi_payment_id'] as $upi_payment)
                                <option value="{{ $upi_payment->upi_id }}" {{ old('upi_id', setting('default_upi_id') ) == $upi_payment->upi_log_id ? 'selected' : '' }}>
                                    Name: {{ $upi_payment->upi_name }} | Id: {{ $upi_payment->upi_id }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Bank Transfer Details -->
                        <div class="ie-bank" id="bank-section">

                            <div class="ie-bank-toggle">
                                <span class="ie-bank-ic"><i data-lucide="landmark"></i></span>
                                <div class="ie-bank-text">
                                    <b>Bank transfer details</b>
                                    <small>Show your bank account on this invoice so clients can pay by bank transfer</small>
                                </div>
                                <div class="form-check form-switch p-0 m-0">
                                    <input type="hidden" name="show_bank_details" value="N">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                        id="useBankToggle" name="show_bank_details" value="Y"
                                        {{ $showBank ? 'checked' : '' }}>
                                </div>
                            </div>

                            <div id="bankWrapper" class="ie-bank-body {{ $showBank ? 'is-open' : '' }}">

                                @if (count($bankAccounts) > 0)

                                <label for="bank_account_id" class="form-label">Select bank account</label>
                                <select id="bank_account_id" name="bank_account_id" class="form-select" {{ $showBank ? '' : 'disabled' }}>
                                    <option value="">Please Select</option>
                                    @foreach ($bankAccounts as $bank)
                                    <option value="{{ $bank->bank_account_id }}"
                                        data-bank="{{ $bank->bank_name }}"
                                        data-holder="{{ $bank->account_holder_name }}"
                                        data-last4="{{ $bank->account_number_last4 }}"
                                        data-ifsc="{{ $bank->ifsc_code }}"
                                        data-branch="{{ $bank->branch_name }}"
                                        data-default="{{ $bank->is_default ? 1 : 0 }}"
                                        {{ (string) $oldBankId === (string) $bank->bank_account_id ? 'selected' : '' }}>
                                        {{ $bank->bank_name }} - XXXXXX{{ $bank->account_number_last4 }}{{ $bank->is_default ? ' (Default)' : '' }}
                                    </option>
                                    @endforeach
                                </select>

                                <!-- Selected bank preview -->
                                <div class="ie-bank-card" id="bankCard">
                                    <div class="ie-bank-card-head">
                                        <span class="ie-bank-ic"><i data-lucide="building-2"></i></span>
                                        <strong id="bc-bank">-</strong>
                                        <span class="ie-bank-tag" id="bc-default"><i data-lucide="star"></i> Default</span>
                                    </div>
                                    <div class="ie-bank-grid">
                                        <div><span>Account holder</span><b id="bc-holder">-</b></div>
                                        <div><span>Account number</span><b class="mono" id="bc-acc">-</b></div>
                                        <div><span>IFSC code</span><b class="mono" id="bc-ifsc">-</b></div>
                                        <div><span>Branch</span><b id="bc-branch">-</b></div>
                                    </div>
                                    <div class="ie-bank-note">
                                        <i data-lucide="info"></i>
                                        <span>Full account number will be printed on the invoice. Details are saved with this invoice, so later changes to the bank account will not affect it.</span>
                                    </div>
                                </div>

                                @else

                                <div class="ie-bank-empty">
                                    <i data-lucide="landmark"></i>
                                    <span>No bank account added yet. Add one to show it on your invoices.</span>
                                    <a href="{{ route('bank_account.list') }}" target="_blank" rel="noopener">+ Add bank account</a>
                                </div>

                                @endif

                            </div>
                        </div>
                    </div>
                </section>

                <!-- 2. Items -->
                <section class="ie-card ie-area-items">
                    <div class="ie-card-head">
                        <span class="ie-card-ic"><i data-lucide="package"></i></span>
                        <div class="ie-card-title">
                            <h3>Step 2: What are you charging for? <span class="ie-req">*</span></h3>
                            <p>Type the item name, quantity and rate. Or search your saved items.</p>
                        </div>
                    </div>
                    <div class="ie-card-body">

                        <!-- Help box: hides itself after one item has a name, quantity and rate -->
                        <div id="item-help" class="ie-help">
                            <div class="ie-help-text">
                                <b>Add the product or service you are billing for.</b>
                                <span>1) Type the item name (it can be anything, like "Website design"). 2) Enter the quantity. 3) Enter the rate, which is the price of one. Saved items fill the price for you.</span>
                            </div>
                        </div>

                        <div id="form-container" class="ie-items"></div>

                        <div class="ie-add">
                            <x-invoice.add-item-button
                                id="add-item-btn"
                                text="Add Another Item"
                                onclick="addItemRow()" />
                        </div>

                        <input type="hidden" name="hidden_sub_total" value="" id="hidden_sub_total">
                        <input type="hidden" name="hidden_total_discount" value="" id="hidden_total_discount">

                        <input type="hidden" name="hidden_total_taxable" value="" id="hidden_total_taxable">
                        <input type="hidden" name="hidden_total_cgst" value="" id="hidden_total_cgst">
                        <input type="hidden" name="hidden_total_sgst" value="" id="hidden_total_sgst">
                        <input type="hidden" name="hidden_total_igst" value="" id="hidden_total_igst">

                        <input type="hidden" name="hidden_total_tax" value="" id="hidden_total_tax">
                        <input type="hidden" name="hidden_grand_total" value="" id="hidden_grand_total">
                        <input type="hidden" name="hidden_round_off" value="" id="hidden_round_off">
                        <input type="hidden" name="hidden_total_due" value="" id="hidden_total_due">
                    </div>
                </section>

                <!-- 4. Notes & terms -->
                <section class="ie-card ie-area-notes">
                    <div class="ie-card-head">
                        <span class="ie-card-ic"><i data-lucide="file-text"></i></span>
                        <div class="ie-card-title">
                            <h3>Notes and Terms</h3>
                            <p>Optional. Shown on the invoice.</p>
                        </div>
                        <div class="ie-tabs" role="tablist">
                            <button type="button" class="ie-tab is-active" data-target="#notes-section" role="tab" aria-selected="true">Notes</button>
                            <button type="button" class="ie-tab" data-target="#terms-section" role="tab" aria-selected="false">Terms</button>
                        </div>
                    </div>
                    <div class="ie-card-body">
                        <div class="ie-pane is-active bg-blue" id="notes-section">
                            <label for="id_invoice_notes" class="form-label visually-hidden">Notes:</label>
                            <textarea name="notes" id="id_invoice_notes" class="form-control" placeholder="Enter Notes">{{ old('notes', setting('notes') ) }}</textarea>
                        </div>

                        <div class="ie-pane bg-blue" id="terms-section">
                            <label for="id_invoice_terms" class="form-label visually-hidden">Terms and Conditions:</label>
                            <textarea name="terms" id="id_invoice_terms" class="form-control" placeholder="Enter Terms">{{ old('terms', setting('terms') ) }}</textarea>
                        </div>
                    </div>
                </section>

                <!-- Summary (sticky on desktop) -->
                <aside class="ie-area-sum">
                    <div class="ie-card">
                        <div class="ie-card-head">
                            <span class="ie-card-ic"><i data-lucide="receipt"></i></span>
                            <div class="ie-card-title">
                                <h3>Summary</h3>
                                <p>Step by step: how your total is calculated</p>
                            </div>
                        </div>

                        <div class="ie-sum-body">

                            <div class="ie-sum-meta">
                                <div><span>Items</span><strong id="sum-items">0</strong></div>
                                <div><span>Total qty</span><strong id="sum-qty">0</strong></div>
                            </div>

                            <div class="ie-sum-row s-subtotal">
                                <div class="ie-sum-lbl"><span class="ie-op">Σ</span>
                                    <div><b>Subtotal</b><small>Qty × Rate of all items, before discount</small></div>
                                </div>
                                <strong id="subtotal">$0.00</strong>
                            </div>

                            <div class="ie-sum-row s-discount">
                                <div class="ie-sum-lbl"><span class="ie-op">−</span>
                                    <div><b>Total Discount</b><small>Sum of discount given on every item</small></div>
                                </div>
                                <strong id="total-discount">−$0.00</strong>
                            </div>

                            <div class="ie-sum-row s-taxable">
                                <div class="ie-sum-lbl"><span class="ie-op">=</span>
                                    <div><b>Taxable Value</b><small>Subtotal − Total Discount (tax is charged on this)</small></div>
                                </div>
                                <strong id="total-taxable">$0.00</strong>
                            </div>

                            <div class="ie-sum-row s-tax is-child same-state-class d-none">
                                <div class="ie-sum-lbl">
                                    <div><b>CGST</b><small>Half of the tax, on Taxable Value</small></div>
                                </div>
                                <strong id="total-cgst">$0.00</strong>
                            </div>

                            <div class="ie-sum-row s-tax is-child same-state-class d-none">
                                <div class="ie-sum-lbl">
                                    <div><b>SGST</b><small>Other half of the tax, on Taxable Value</small></div>
                                </div>
                                <strong id="total-sgst">$0.00</strong>
                            </div>

                            <div class="ie-sum-row s-tax is-child diffrent-state-class d-none">
                                <div class="ie-sum-lbl">
                                    <div><b>IGST</b><small>Full tax on Taxable Value (client in another state)</small></div>
                                </div>
                                <strong id="total-igst">$0.00</strong>
                            </div>

                            <div id="state-hint" class="ie-state-hint d-none"></div>

                            <div class="ie-sum-row s-tax">
                                <div class="ie-sum-lbl"><span class="ie-op">+</span>
                                    <div><b>Total Tax</b><small>CGST + SGST (or IGST)</small></div>
                                </div>
                                <strong id="total-tax">$0.00</strong>
                            </div>

                            <div class="ie-sum-row s-grand">
                                <div class="ie-sum-lbl"><span class="ie-op">=</span>
                                    <div><b>Grand Total</b><small>Taxable Value + Total Tax</small></div>
                                </div>
                                <strong id="grand-total">$0.00</strong>
                            </div>

                            <div class="ie-sum-row s-round" id="round-off-row">
                                <div class="ie-sum-lbl"><span class="ie-op">±</span>
                                    <div><b>Round off</b><small id="round-off-note">No rounding needed</small></div>
                                </div>
                                <strong id="round-off">$0.00</strong>
                            </div>

                        </div>

                        <div class="ie-sum-due">
                            <div>
                                <span>Total due</span>
                                <small>Grand Total ± Round off</small>
                            </div>
                            <strong id="remaining-balance">$0.00</strong>
                        </div>

                        <div class="ie-sum-words">
                            <span>Total due in words</span>
                            <b id="total-words">Zero Only</b>
                        </div>
                    </div>
                </aside>

            </div>
        </div>

        <!-- Invoice Mode Modal (stays inside the form because its radio is submitted) -->
        <div class="modal fade" id="invoiceModeModal" tabindex="-1" aria-labelledby="invoiceModeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="invoiceModeModalLabel">Select Invoice Mode</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="invoice_mode" id="auto_mode" value="auto" checked>
                            <label class="form-check-label" for="auto_mode">Auto</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="invoice_mode" id="custom_mode" value="custom">
                            <label class="form-check-label" for="custom_mode">Custom</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </form>


    <!-- Popups. They are moved to <body> by the script below, so they always open on top of everything. -->

    <!-- Add Client Model -->
    <div class="modal fade js-body-modal" id="client-modal" tabindex="-1" aria-labelledby="clientModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title" id="clientModalLabel">Add Client</h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="client-modal-body py-3 px-3"></div>
            </div>
        </div>
    </div>

    <!-- Edit Client Model -->
    <div class="modal fade js-body-modal" id="editClient-modal" tabindex="-1" aria-labelledby="editClientModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title" id="editClientModalLabel">Edit Client</h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="editClient-modal-body py-3 px-3"></div>
            </div>
        </div>
    </div>

    <!-- Add Tax Model -->
    <div class="modal fade js-body-modal" id="tax-modal" tabindex="-1" aria-labelledby="taxModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title" id="taxModalLabel">Add Tax</h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="tax-modal-body py-3 px-3"></div>
            </div>
        </div>
    </div>

    <!-- Add Discount Model -->
    <div class="modal fade js-body-modal" id="discount-modal" tabindex="-1" aria-labelledby="discountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title" id="discountModalLabel">Add Discount</h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="discount-modal-body py-3 px-3"></div>
            </div>
        </div>
    </div>

    <!-- Add Item Model -->
    <div class="modal fade js-body-modal" id="item-modal" tabindex="-1" aria-labelledby="itemModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title" id="itemModalLabel">Add Item</h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="item-modal-body py-3 px-3"></div>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
    <link rel="stylesheet" href="https://unpkg.com/intro.js/minified/introjs.min.css" />

    <!-- Bootstrap JS: loaded only if the layout has not loaded it already (loading it twice breaks popups) -->
    <script>
        if (!window.bootstrap) {
            document.write('<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"><\/script>');
        }
    </script>
    <script src="https://unpkg.com/intro.js/minified/intro.min.js"></script>

    <script>
        // Move the popups to <body>: inside the page layout they can end up under the dark backdrop (cannot click)
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.js-body-modal').forEach(function(m) {
                document.body.appendChild(m);
            });
            if (window.lucide) lucide.createIcons();
        });

        // Clean popup contents when they close, so two forms never share the same field ids
        $(document).on('hidden.bs.modal', '#editClient-modal', function() {
            $('.editClient-modal-body').empty();
        });
        $(document).on('hidden.bs.modal', '#tax-modal', function() {
            $('.tax-modal-body').empty();
        });
        $(document).on('hidden.bs.modal', '#discount-modal', function() {
            $('.discount-modal-body').empty();
        });
        // Several popups can be stacked: keep the page scrollable after one closes
        $(document).on('hidden.bs.modal', '.modal', function() {
            if ($('.modal.show').length) $('body').addClass('modal-open');
        });

        // Enter key must never submit (and reload) the invoice form
        $(document).on('submit', '#invoice-generate', function(e) {
            e.preventDefault();
        });
    </script>

    <script>
        var onboarding_status = "{{ setting('invoice_onboarding') }}";
        document.addEventListener("DOMContentLoaded", function() {

            if (onboarding_status == 'N') {
                Swal.fire({
                    title: "Welcome to InvoiceZy!",
                    text: "Let us show you how to create your first invoice. It takes less than a minute.",
                    icon: "info",
                    confirmButtonText: "Show Me How",
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then(() => {
                    startInvoiceOnboarding();
                });
            }

        });


        function startInvoiceOnboarding() {
            let guideCompleted = false;

            // Short guide (5 steps). A long guide makes new users leave.
            const tour = introJs().setOptions({
                steps: [{
                        element: '#client',
                        intro: 'Step 1: Choose who this invoice is for. Type the client name, email or mobile number to search.'
                    },
                    {
                        element: '#client-help .new-client',
                        intro: 'No clients yet? Click here to add your first client. You only need to do this once.'
                    },
                    {
                        element: '#add-item-btn',
                        intro: 'Step 2: Add what you are charging for. Enter the item name, quantity and rate.'
                    },
                    {
                        element: '#due_date',
                        intro: 'Step 3 (optional): Choose the date by which your client should pay.'
                    },
                    {
                        element: '#action-btn',
                        intro: 'When you are done, click here to save the invoice or send it to your client.'
                    }
                ],

                showProgress: true,
                showBullets: false,
                nextLabel: 'Next',
                prevLabel: 'Back',
                doneLabel: 'Got it',
                exitOnOverlayClick: false,
                highlightClass: 'intro-highlight'
            });

            function guideStepNo() {
                const i = (typeof tour.currentStep === 'function') ? tour.currentStep() : tour._currentStep;
                return (typeof i === 'number') ? i + 1 : 0;
            }

            tour.onbeforechange(function(targetElement) {
                IzTrack.action('guide_step', {
                    guide_step: guideStepNo()
                });
            }).oncomplete(function() {
                guideCompleted = true;
                IzTrack.funnel('02_guide_done', {
                    guide: 'complete'
                });
                updateOnboardingStatus();
            }).onexit(function() {
                if (!guideCompleted) {
                    IzTrack.funnel('02_guide_done', {
                        guide: 'exit',
                        guide_step: guideStepNo()
                    });
                }
            });

            IzTrack.action('guide_start', {}, {
                once: true
            });

            tour.start();
        }

        function updateOnboardingStatus() {
            $.ajax({
                url: "{{ route('settings.user.onboarding') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    onboarding_update: "invoice_onboarding"
                },
                success: function(response) {
                    console.log("Onboarding status updated in DB");
                }
            });
        }
    </script>


    <script>
        // ---- Edit client popup ----
        $(document).on('click', '.edit-client', function(e) {
            e.preventDefault();
            $('.client-modal-body').empty();
            $('.editClient-modal-body').empty();

            loadPopup({
                url: "{{ route('client.edit') }}",
                type: 'POST',
                data: {
                    client_code: $(this).attr('client-code')
                },
                body: '.editClient-modal-body',
                modal: '#editClient-modal',
                onShown: function() {
                    initChoicesIn('#editClient-modal', ['#id_country_id', '#id_state_id', '#id_currency_code', '#id_shipping_state_id', '#id_shipping_country_id']);

                    // notes / terms editors exist only if the edit form has them
                    ['#id_notes', '#id_terms'].forEach(function(sel) {
                        const $el = $('#editClient-modal ' + sel);
                        if ($el.length && !$el.next('.note-editor').length) {
                            $el.summernote({
                                placeholder: sel === '#id_notes' ? 'Enter notes...' : 'Enter terms...',
                                height: 120,
                                toolbar: [
                                    ['style', ['bold', 'italic', 'underline']],
                                    ['para', ['ul', 'ol', 'paragraph']],
                                    ['insert', ['link']],
                                    ['view', ['codeview']]
                                ]
                            });
                        }
                    });
                }
            });
        });
    </script>

    <script>
        // ---- Discount / Tax dropdowns: "Add New" opens a popup ----
        $(document).on("change", ".discount-select", function() {
            if ($(this).val() === "new") {
                IzTrack.action('discount_new_click');
                $(this).val("0");
                $('.discount-modal-body').empty();
                loadPopup({
                    url: "{{ route('discount.add') }}",
                    type: 'GET',
                    body: '.discount-modal-body',
                    modal: '#discount-modal'
                });
            } else {
                calculateInvoice();
            }
        });

        $(document).on("change", ".tax-select", function() {
            if ($(this).val() === "new") {
                IzTrack.action('tax_new_click');
                $(this).val("0");
                $('.tax-modal-body').empty();
                loadPopup({
                    url: "{{ route('tax.add') }}",
                    type: 'GET',
                    body: '.tax-modal-body',
                    modal: '#tax-modal'
                });
            } else {
                calculateInvoice();
            }
        });

        // ---- Add new client popup ----
        $(document).on('click', '.new-client', function(e) {
            e.preventDefault();

            IzTrack.funnel('03_client_start', {
                method: 'new'
            });
            IzTrack.action('client_modal_open');

            // never keep an old edit form in the page (it has the same field ids)
            $('.editClient-modal-body').empty();

            loadPopup({
                url: "{{ route('client.add') }}",
                type: 'POST',
                data: {
                    client_id: 0
                },
                body: '.client-modal-body',
                modal: '#client-modal',
                onShown: function() {
                    initChoicesIn('#client-modal', ['#id_country_id', '#id_state_id', '#id_currency_code', '#id_shipping_country_id', '#id_shipping_state_id']);

                    // If the user came from "Add as new client" in the search list, fill the name they typed
                    if (window.prefillClientName) {
                        $('#client-modal #id_client_name').val(window.prefillClientName).trigger('input');
                        window.prefillClientName = '';
                    }
                }
            });
        });

        // Add Client popup closed -> if a client is set, funnel 04 (new), otherwise the user left it empty
        $(document).on('hidden.bs.modal', '#client-modal', function() {
            if ($('#client_id').val()) {
                IzTrack.funnel('04_client_done', {
                    method: 'new'
                });
            } else {
                IzTrack.action('client_modal_closed_empty');
            }
            $('.client-modal-body').empty();
            if (typeof updateNextStep === 'function') updateNextStep();
            setTimeout(function() {
                if (typeof enrichNewClient === 'function') enrichNewClient();
            }, 400);
        });
    </script>

    <script>
        $(document).ready(function() {
            $('#is_recurring').on('change', function(e) {
                if (this.checked) {
                    $('#recurringOptions').slideDown();
                } else {
                    $('#recurringOptions').slideUp();
                }

                if (e.originalEvent) {
                    IzTrack.action('recurring_toggle', {
                        on: this.checked ? 1 : 0
                    });
                }
            });

            $('#frequency').on('change', function() {
                const value = $(this).val();

                $('#monthlyDay').hide();
                $('#weeklyDay').hide();
                $('#yearlySection').hide();

                if (value === 'monthly') {
                    $('#monthlyDay').fadeIn();
                } else if (value === 'weekly') {
                    $('#weeklyDay').fadeIn();
                } else if (value === 'yearly') {
                    $('#yearlySection').fadeIn();
                }
            });

            if ($('#is_recurring').is(':checked')) {
                $('#recurringOptions').show();
                $('#frequency').trigger('change');
            }
        });
    </script>


    <script>
        function toggleInvoiceMode(elem) {
            const input = document.getElementById('invoice_number');
            if (elem.checked) {
                input.removeAttribute('readonly');
                input.placeholder = "Enter manually";
                input.focus();
            } else {
                input.setAttribute('readonly', true);
                input.value = '';
                input.placeholder = "Auto-generated";
            }
        }
    </script>

    <script>
        $(document).ready(function() {

            function generateInvoiceNumber() {
                let invoice_number = "{{ $data['invoice_number'] }}";

                return invoice_number;
            }

            function updateInvoiceField() {
                const isCustom = $("#invoiceModeSwitch").is(":checked");

                if (isCustom) {
                    let prefix = "{{ setting('invoice_prefix') }}";
                    $("#invoice_number")
                        .val(prefix)
                        .prop("readonly", false)
                        .removeClass("bg-light")
                        .attr("placeholder", "Enter manually");
                } else {
                    let autoValue = generateInvoiceNumber();
                    $("#invoice_number")
                        .val(autoValue)
                        .prop("readonly", false)
                        .addClass("bg-light")
                        .attr("placeholder", "Auto-generated");
                }

                $("#invoice_number").fadeOut(200).fadeIn(400);
            }

            $("#invoiceModeSwitch").change(function(e) {
                updateInvoiceField();

                if (e.originalEvent) {
                    IzTrack.action('custom_number_toggle', {
                        on: this.checked ? 1 : 0
                    });
                }
            });

            updateInvoiceField();
        });
    </script>





    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggle = document.getElementById('useUpiToggle');
            const dropdown = document.getElementById('upiDropdownWrapper');
            if (!toggle || !dropdown) return;

            function updateDropdownVisibility() {
                if (toggle.checked) {
                    dropdown.style.display = 'block';
                    dropdown.classList.add('animate__animated', 'animate__fadeIn');
                } else {
                    dropdown.style.display = 'none';
                    dropdown.classList.remove('animate__animated', 'animate__fadeIn');
                }
            }

            setTimeout(() => {
                updateDropdownVisibility();
            }, 500); // small delay

            toggle.addEventListener('change', updateDropdownVisibility);

            toggle.addEventListener('change', function(e) {
                if (e.isTrusted) {
                    IzTrack.action('upi_toggle', {
                        on: toggle.checked ? 1 : 0
                    });
                }
            });
        });
    </script>



    <script>
        $(document).ready(function() {
            var upi = "{{ setting('upi_id_status') == 'Y'  ? 1 : 0 }}";

            if (upi == '1') {
                $('#useUpiToggle').prop('checked', true);
            }
            $('#template_id, #upi_id, #currency_code').select2({
                placeholder: "Please select",
                allowClear: true
            });

            $('#template_id').on('select2:select', function() {
                IzTrack.action('template_change');
            });

            $('#currency_code').on('select2:select', function() {
                IzTrack.action('currency_change', {
                    currency: ($(this).val() || '').toString().toUpperCase()
                });
            });
        });
    </script>


    <script>
        // ---- Bank transfer details: toggle + dropdown + preview ----
        (function() {
            function renderBankPreview() {
                const $sel = $('#bank_account_id');
                if (!$sel.length) return;

                const $opt = $sel.find('option:selected');
                const on = $('#useBankToggle').is(':checked');

                if (!on || !$sel.val()) {
                    $('#bankCard').removeClass('is-visible');
                    return;
                }

                $('#bc-bank').text($opt.data('bank') || '-');
                $('#bc-holder').text($opt.data('holder') || '-');
                $('#bc-acc').text('XXXXXX' + ($opt.data('last4') || ''));
                $('#bc-ifsc').text($opt.data('ifsc') || '-');
                $('#bc-branch').text($opt.data('branch') || '-');
                $('#bc-default').toggleClass('is-visible', Number($opt.data('default')) === 1);
                $('#bankCard').addClass('is-visible');

                if (window.lucide) lucide.createIcons();
            }

            function syncBank() {
                const on = $('#useBankToggle').is(':checked');
                const $sel = $('#bank_account_id');

                $('#bankWrapper').toggleClass('is-open', on);

                if ($sel.length) {
                    // a disabled select is not submitted -> bank_account_id will be blank
                    $sel.prop('disabled', !on);

                    // when turned ON, select the default account automatically
                    if (on && !$sel.val()) {
                        const def = $sel.find('option[data-default="1"]').val();
                        if (def) $sel.val(def);
                    }
                }

                if (!on) {
                    $sel.removeClass('is-invalid');
                    $('#bankWrapper > .error').remove();
                }

                renderBankPreview();
            }

            $(document).on('change', '#useBankToggle', function(e) {
                syncBank();

                if (e.originalEvent) {
                    IzTrack.action('bank_toggle', {
                        on: this.checked ? 1 : 0,
                        has_bank: $('#bank_account_id').length ? 1 : 0
                    });
                }
            });
            $(document).on('change', '#bank_account_id', function() {
                $(this).removeClass('is-invalid');
                $('#bankWrapper > .error').remove();
                renderBankPreview();
            });

            $(document).on('click', '.ie-bank-empty a', function() {
                IzTrack.action('bank_add_click');
            });

            $(document).ready(syncBank);
        })();
    </script>


    <script>
        // Notes / Terms tabs + item description toggle (UI only)
        $(document).on('click', '.ie-tab', function() {
            $('.ie-tab').removeClass('is-active').attr('aria-selected', 'false');
            $(this).addClass('is-active').attr('aria-selected', 'true');
            $('.ie-pane').removeClass('is-active');
            $($(this).data('target')).addClass('is-active');
        });

        $(document).on('click', '.ie-desc-toggle', function() {
            $(this).toggleClass('is-open');
            $(this).closest('.ie-item').find('.ie-item-desc').toggleClass('is-open');
        });
    </script>

    <script>
        // Small helpers to escape text before putting it into HTML
        function escHtml(s) {
            return $('<div>').text(s === null || s === undefined ? '' : String(s)).html();
        }

        function escAttr(s) {
            return escHtml(s).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        // ---- Validation errors: each error is shown under its own field ----
        // Laravel key "item.1.name"  ->  [name="item[1][name]"]
        function fieldSelector(field) {
            const p = field.split('.');
            return '[name="' + p[0] + p.slice(1).map(function(k) {
                return '[' + k + ']';
            }).join('') + '"]';
        }

        function showFieldError(field, message) {
            const html = '<div class="text-danger error small mt-1">' + message + '</div>';

            // notes / terms are in different tabs -> open the tab that has the error
            if (field === 'notes') $('.ie-tab[data-target="#notes-section"]').trigger('click');
            if (field === 'terms') $('.ie-tab[data-target="#terms-section"]').trigger('click');

            // visible field first; if there is none, use the hidden field (like client_id)
            const $all = $(fieldSelector(field));
            let $f = $all.not('[type="hidden"]').first();
            if (!$f.length) $f = $all.first();

            if ($f.length) {
                $f.addClass('is-invalid');

                if ($f.hasClass('select2-hidden-accessible')) {
                    $f.next('.select2-container').after(html);
                } else if ($f.next('.note-editor').length) { // summernote
                    $f.next('.note-editor').after(html);
                } else if ($f.closest('.input-group').length) {
                    $f.closest('.input-group').after(html);
                } else {
                    $f.after(html);
                }
                return;
            }

            // ---- the field is not on the page at all ----
            if (field === 'bank_account_id') {
                $('#bankWrapper').addClass('is-open').append(html);
            } else if (field === 'item' || field.indexOf('item.') === 0) {
                $('#form-container').after(html);
            } else {
                // never lose an error -> show it at the top of the page
                $('#form-error-summary').removeClass('d-none').append('<div>' + message + '</div>');
            }
        }

        // [GA] Laravel error keys -> short unique list ("item.1.name" -> "item.name")
        function gaErrorFields(errors) {
            const out = [];
            Object.keys(errors || {}).forEach(function(k) {
                const f = k.replace(/\.\d+(?=\.|$)/g, '');
                if (out.indexOf(f) === -1) out.push(f);
            });
            return out.join(',').slice(0, 100);
        }

        // [GA] count items: from inventory vs typed manually
        function gaItemCounts() {
            const $rows = $('#form-container [data-item-id]');
            const inventory = $rows.filter(function() {
                return !!$(this).find('input[type="hidden"][name$="[item_id]"]').val();
            }).length;
            return {
                items: $rows.length,
                items_inventory: inventory,
                items_manual: $rows.length - inventory
            };
        }

        // ---- Show a chosen client on the page (used for search results AND for a client just created) ----
        function applyClient(client) {
            let addressHTML = '';

            if (client.company_name) {
                addressHTML += escHtml(client.company_name) + '<br>';
            } else {
                addressHTML += escHtml(client.client_name) + '<br>';
            }
            if (client.address_1) addressHTML += escHtml(client.address_1) + '<br>';
            if (client.address_2) addressHTML += escHtml(client.address_2) + '<br>';
            if (client.city) addressHTML += escHtml(client.city) + ' ';
            if (client.state_name) addressHTML += escHtml(client.state_name) + ' ';
            if (client.country_name) addressHTML += escHtml(client.country_name) + ' ';
            if (client.zip) addressHTML += escHtml(client.zip);

            $('#client').val(client.client_name);
            $('#client_id').val(client.id);
            $('#client_state_id').val(client.state_id === null || client.state_id === undefined ? '' : client.state_id);
            window.currentClientCode = client.client_code || '';
            $('#clientList').hide();

            // Edit button (always added, so a client you just created can be edited too)
            let edit_client = `<button type="button" client-code="${escAttr(client.client_code)}" title="Edit client" class="edit-client btn btn-primary btn-sm rounded-circle d-flex align-items-center justify-content-center 
                   position-absolute shadow" style="width: 36px; height: 36px; bottom: 10px; right: 10px;">
        <i class="bi bi-pencil-fill"></i>
    </button>`;

            $('#clientAddress').html(addressHTML + edit_client).show();

            if (client.currency_code) $('#currency_code').val(client.currency_code).trigger('change');

            $('#clientSearchBox').hide();
            $('.change-client').show();
            $('.new-client').hide();

            if (typeof calculateInvoice === 'function') calculateInvoice();
            updateNextStep();
        }

        // A client created in the "Add Client" popup: load its details once, so the Edit button works too.
        const enrichTried = {};

        function enrichNewClient() {
            const id = $('#client_id').val();
            if (!id || $('#clientAddress .edit-client').attr('client-code') || enrichTried[id]) return;

            const q = ($('#client').val() || '').trim();
            if (q.length < 2) return; // try again on the next check

            enrichTried[id] = true;

            $.ajax({
                url: '{{ route("client.search") }}',
                method: 'GET',
                data: {
                    query: q
                },
                success: function(list) {
                    const c = (list || []).find(function(x) {
                        return String(x.client_id) === String(id);
                    });
                    if (!c) return;
                    applyClient(Object.assign({}, c, {
                        id: c.client_id
                    }));
                }
            });
        }

        // ---- State rule ----
        // Same state  -> CGST + SGST.  Different state -> IGST.
        // If the client has NO state, we treat it as the same state (CGST + SGST).
        function isSameStateInvoice() {
            const clientState = $('#client_state_id').val();
            if (!clientState) return true;
            return $('#user_state_id').val() == clientState;
        }

        function updateStateHint() {
            const $h = $('#state-hint');
            const show = !!$('#client_id').val() && !$('#client_state_id').val();

            if (!show) {
                $h.addClass('d-none').empty();
                return;
            }
            if ($h.hasClass('d-none')) {
                $h.removeClass('d-none').html(
                    '<b>This client has no state.</b> Tax is shown as CGST + SGST (same state). ' +
                    'If the client is in another state, ' +
                    '<a href="javascript:void(0);" class="edit-client" client-code="' + escAttr(window.currentClientCode || $('#clientAddress .edit-client').attr('client-code') || '') + '">edit the client and choose the state</a>' +
                    ' to charge IGST.'
                );
            }
        }

        // ---- "What to do next" strip + help boxes + item hints ----
        function itemState() {
            // returns: 'none' (no item typed), 'partial' (named but qty/rate missing), 'ready' (one item complete)
            let named = false;
            let ready = false;
            $('#form-container [data-item-id]').each(function() {
                const n = ($(this).find('.add-items').val() || '').trim();
                const q = parseFloat($(this).find('.quantity').val());
                const r = parseFloat($(this).find('.rate').val());
                if (n) named = true;
                if (n && q > 0 && r > 0) ready = true;
            });
            return ready ? 'ready' : (named ? 'partial' : 'none');
        }

        function hasFilledItem() {
            return itemState() === 'ready';
        }

        // small yellow hint under an item row, telling which field is missing
        function updateItemHints() {
            $('#form-container [data-item-id]').each(function() {
                const $r = $(this);
                const n = ($r.find('.add-items').val() || '').trim();
                const rateRaw = $r.find('.rate').val();
                const q = parseFloat($r.find('.quantity').val());
                const r = parseFloat(rateRaw);
                let msg = '';

                if (!n && rateRaw) msg = 'Type the item name.';
                else if (n && !(r > 0)) msg = 'Now enter the rate (the price of one).';
                else if (n && !(q > 0)) msg = 'Enter the quantity (at least 1).';

                $r.find('.ie-rowhint').text(msg).toggleClass('is-visible', !!msg);
            });
        }

        function updateNextStep() {
            const hasClient = !!$('#client_id').val();
            const items = itemState();
            const $box = $('#next-step');
            let msg;
            let done = false;

            if (!hasClient) {
                msg = 'Step 1: Choose a client, or click "New Client" to add one.';
            } else if (items === 'none') {
                msg = 'Step 2: Type what you are charging for (the item name).';
            } else if (items === 'partial') {
                msg = 'Step 2: Now enter the quantity and the rate for your item.';
            } else {
                msg = 'All set. Click Save to create your invoice.';
                done = true;
            }

            $('#next-step-text').text(msg);
            $box.toggleClass('is-done', done);

            // client help box is only needed until a client is chosen
            $('#client-help').toggleClass('d-none', hasClient);
            if (hasClient) $('#client-help').removeClass('is-alert');

            // item help box is only needed until one item is complete
            $('#item-help').toggleClass('d-none', items === 'ready');

            updateItemHints();
            enrichNewClient();
            updateStateHint();
        }

        // Tell the user clearly that a client is needed
        function showClientNeeded() {
            $('#client-help').removeClass('d-none').addClass('is-alert');
            $('#client-help .ie-help-text b').text('Please choose a client first.');
            $('#client-help .ie-help-text span').text('Search for an existing client, or click the button to add a new one.');
            $('html, body').animate({
                scrollTop: Math.max($('#client-help').offset().top - 140, 0)
            }, 300);
        }

        let gaSaveAttempts = 0;

        // [ADS] Save lock: one save at a time. A double click must never create two invoices
        // (and must never send the conversion twice). After a successful save it stays locked (the page redirects).
        let invoiceSaving = false;
        let invoiceSavedOk = false;

        document.addEventListener("DOMContentLoaded", function() {

            $('.change-client').hide();
            $('.new-client').show();

            // Make the search box say clearly what to do
            $('#client').attr('placeholder', 'Type a client name to search, or click New Client');

            $('#id_invoice_notes').summernote({
                placeholder: 'Enter notes...',
                height: 110,
                toolbar: [
                    ['style', ['bold', 'italic', 'underline']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['link']],
                    ['view', ['codeview']]
                ]
            });

            $('#id_invoice_terms').summernote({
                placeholder: 'Enter terms...',
                height: 110,
                toolbar: [
                    ['style', ['bold', 'italic', 'underline']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['link']],
                    ['view', ['codeview']]
                ]
            });


            $('.save-invoice').on('click', function(e) {
                e.preventDefault();

                // [ADS] already saving, or already saved -> ignore this click
                if (invoiceSaving || invoiceSavedOk) return;

                $('#send_status').val($(this).attr('send-status'))

                // [GA] funnel 07 -> save click (every attempt)
                gaSaveAttempts++;
                IzTrack.funnel('07_save_click', Object.assign({
                    send_status: $(this).attr('send-status') || '',
                    has_client: $('#client_id').val() ? 1 : 0,
                    attempt: gaSaveAttempts
                }, gaItemCounts()), {
                    repeat: true
                });

                // ---- Quick checks before sending to the server (friendly messages, no waiting) ----
                $('.error').remove();
                $('.is-invalid').removeClass('is-invalid');
                $('#form-error-summary').addClass('d-none').empty();

                if (!$('#client_id').val()) {
                    IzTrack.funnel('08_validation_error', {
                        fields: 'client_id',
                        attempt: gaSaveAttempts
                    }, {
                        repeat: true
                    });
                    showClientNeeded();
                    return;
                }

                const hasItemName = $('#form-container [data-item-id] .add-items').filter(function() {
                    return $(this).val().trim() !== '';
                }).length > 0;

                if (!hasItemName) {
                    IzTrack.funnel('08_validation_error', {
                        fields: 'item',
                        attempt: gaSaveAttempts
                    }, {
                        repeat: true
                    });
                    showFieldError('item', 'Please add at least one item. Enter the item name, quantity and rate.');
                    $('html, body').animate({
                        scrollTop: Math.max($('#form-container').offset().top - 140, 0)
                    }, 300);
                    $('#form-container [data-item-id] .add-items').first().trigger('focus');
                    return;
                }

                let formData = new FormData(document.getElementById('invoice-generate'));

                formData.append('notes', $('#id_invoice_notes').summernote('code'));
                formData.append('terms', $('#id_invoice_terms').summernote('code'));

                Swal.fire({
                    title: "Processing...",
                    text: "Please wait while we prepare your invoice.",
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                invoiceSaving = true; // [ADS] lock until the server answers

                $.ajax({
                    url: "{{ route('invoice.store') }}",
                    type: "POST",
                    dataType: "json",
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    beforeSend: function() {
                        $('.error').remove();
                        $('.is-invalid').removeClass('is-invalid');
                        $('#form-error-summary').addClass('d-none').empty();
                    },
                    complete: function() {
                        // [ADS] unlock so the user can fix errors and save again; stays locked after a successful save
                        if (!invoiceSavedOk) invoiceSaving = false;
                    },
                    success: function(response) {
                        Swal.close();

                        if (response.error == 1) {
                            IzTrack.funnel('08_validation_error', {
                                fields: gaErrorFields(response.errors),
                                attempt: gaSaveAttempts
                            }, {
                                repeat: true
                            });

                            $.each(response.errors, function(field, messages) {
                                showFieldError(field, messages[0]);
                            });

                            // scroll to the first visible error
                            const $firstErr = $('#form-error-summary:not(.d-none), .is-invalid, .error').filter(':visible').first();
                            if ($firstErr.length) {
                                $('html, body').animate({
                                    scrollTop: Math.max($firstErr.offset().top - 140, 0)
                                }, 300);
                            }

                            if (response.errors && response.errors.item && response.errors.item[0]) {
                                Swal.fire({
                                    icon: "error",
                                    title: "Items are missing",
                                    text: "Please enter the item name, quantity and rate.",
                                    toast: true,
                                    position: "center",
                                    confirmButtonText: "OK"

                                });
                            } else {
                                Swal.fire({
                                    icon: "warning",
                                    title: "Please check the form",
                                    text: "Fix the fields marked in red and try again.",
                                    toast: true,
                                    position: "center",
                                    showConfirmButton: false,
                                    timer: 3000
                                });
                            }



                        } else if (response.error == 0) {
                            // [ADS] Invoice saved. Lock the page first, so nothing can send a second conversion.
                            invoiceSavedOk = true;

                            // [GA] First invoice of this user  -> step 09_invoice_created  (the ONLY Google Ads conversion)
                            //      Any later invoice           -> step 09b_invoice_repeat   (never a conversion)
                            // The invoice amount goes in invoice_value (NOT in "value"), so Google Ads does not
                            // take a customer's invoice amount as your revenue.
                            IzTrack.invoiceCreated(response, Object.assign({
                                invoice_value: parseFloat($('#hidden_total_due').val()) || 0,
                                invoice_currency: ($('#currency_code').val() || 'INR').toString().toUpperCase(),
                                send_status: $('#send_status').val() || '',
                                attempts: gaSaveAttempts
                            }, gaItemCounts()));

                            // Invoice saved successfully -> remove the autosaved draft
                            if (typeof clearInvoiceDraft === 'function') clearInvoiceDraft();

                            $('#invoice-download').show();
                            $('#invoice-download').attr('href', response.download_url);

                            Swal.fire({
                                icon: "success",
                                title: "Your invoice is ready!",
                                text: response.message,
                                toast: false,
                                position: "center",
                                showConfirmButton: false,
                                timer: 2000
                            }).then(function() {
                                window.location.href = "{{ route('invoice.list') }}";
                            });



                        } else if (response.error == 2) {
                            IzTrack.action('stock_error');

                            Swal.fire({
                                icon: "error",
                                title: "Stock Unavailable!",
                                text: response.message,
                                toast: false,
                                position: "center",
                                showConfirmButton: true,
                                confirmButtonText: "OK",
                                allowOutsideClick: false
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.close();

                        if (xhr.status === 403 && xhr.responseJSON?.redirect) {
                            IzTrack.finish();
                            IzTrack.action('limit_redirect', {}, {
                                beacon: true
                            });
                            window.location.href = xhr.responseJSON.redirect;
                        } else {
                            IzTrack.action('save_failed', {
                                status: xhr.status || 0
                            });
                            console.error("Error:", xhr.responseText);

                            Swal.fire({
                                icon: "error",
                                title: "Could not save the invoice",
                                text: "Something went wrong. Please check your internet and try again.",
                                confirmButtonText: "OK"
                            });
                        }
                    }
                });
            });

            // first run + keep the strip up to date (also catches a client added from the popup)
            updateNextStep();
            setInterval(updateNextStep, 1500);
            $(document).on('input change', '#invoice-generate :input', updateNextStep);
        });
    </script>

    <script>
        $(document).ready(function() {
            let clientSearchTimer = null;
            let clientSearchSeq = 0;

            // Search while the user types (small delay so we do not call the server on every key)
            $('#client').on('input keyup', function() {
                const query = $(this).val().trim();

                clearTimeout(clientSearchTimer);

                if (query.length < 2) {
                    $('#clientList').hide();
                    return;
                }

                clientSearchTimer = setTimeout(function() {
                    runClientSearch(query);
                }, 250);
            });

            function runClientSearch(query) {
                IzTrack.funnel('03_client_start', {
                    method: 'search'
                });

                const seq = ++clientSearchSeq;

                $.ajax({
                    url: '{{ route("client.search") }}',
                    method: 'GET',
                    data: {
                        query: query
                    },
                    success: function(data) {
                        // ignore an old answer if the user has typed something newer
                        if (seq !== clientSearchSeq) return;

                        if (data.length > 0) {
                            let html = '<div class="p-2 rounded shadow-sm border" style="max-height:400px; overflow-y:auto; background-color:#f8f9fa;">';

                            data.forEach(function(client) {
                                html += `
                <a href="javascript:void(0);" class="list-group-item list-group-item-action mb-2 rounded shadow-sm p-3 select-client"
                   data-id="${escAttr(client.client_id)}"
                   data-client_code="${escAttr(client.client_code)}"
                   data-company_name="${escAttr(client.company_name ?? '')}"
                   data-client_name="${escAttr(client.client_name ?? '')}"
                   data-address_1="${escAttr(client.address_1 ?? '')}"
                   data-address_2="${escAttr(client.address_2 ?? '')}"
                   data-city="${escAttr(client.city ?? '')}"
                   data-state_name="${escAttr(client.state_name ?? '')}"
                   data-state_id="${escAttr(client.state_id ?? '')}"
                   data-country_name="${escAttr(client.country_name ?? '')}"
                   data-currency_code="${escAttr(client.currency_code ?? '')}"
                   data-notes="${escAttr(client.notes ?? '')}"
                   data-terms="${escAttr(client.terms ?? '')}"
                   data-zip="${escAttr(client.zip ?? '')}"
                   data-email="${escAttr(client.email ?? '')}"
                   data-phone="${escAttr(client.phone ?? '')}"
                   style="cursor:pointer; transition: all 0.2s ease-in-out;">

                   <div class="d-flex justify-content-between align-items-center">
                       <div>
                           <h6 class="mb-1 fw-bold text-primary">
                                <i class="bi bi-person-circle me-1"></i> ${escHtml(client.client_name ?? '')}
                            </h6>

                            <p class="mb-1 text-dark small fw-semibold">
                                <i class="bi bi-buildings me-1"></i>
                                ${escHtml(client.company_name || 'N/A')}
                            </p>
                           <p class="mb-0 text-muted small">
                               <i class="bi bi-geo-alt me-1"></i> ${escHtml(client.address_1 ?? '')}, ${escHtml(client.city ?? '')}
                           </p>
                           <p class="mb-0 text-muted small">
                               <i class="bi bi-envelope me-1"></i> ${escHtml(client.email ?? 'N/A')}
                           </p>
                           <p class="mb-0 text-muted small">
                               <i class="bi bi-telephone me-1"></i> ${escHtml(client.phone ?? 'N/A')}
                           </p>
                       </div>
                       <span class="badge bg-success rounded-pill align-self-start">${escHtml(client.currency_code ?? '')}</span>
                   </div>
                </a>`;
                            });

                            html += '</div>';
                            $('#clientList').html(html).show();
                        } else {
                            // No client found: show a clear next step (add this name as a new client)
                            $('#clientList').html(`
                <div class="ie-noclient">
                    <div class="ie-noclient-t">No client found for "${escHtml(query)}"</div>
                    <div class="ie-noclient-s">Add them as a new client. It takes less than a minute, and you only do it once.</div>
                    <button type="button" class="btn btn-primary btn-sm new-client-from-search" data-name="${escAttr(query)}">
                        + Add "${escHtml(query)}" as a new client
                    </button>
                </div>`).show();

                            IzTrack.action('client_no_result', {}, {
                                once: true
                            });
                        }
                    }

                });
            }

            // "Add as new client" button inside the search list
            $(document).on('click', '.new-client-from-search', function() {
                window.prefillClientName = $(this).data('name') || '';
                IzTrack.action('client_add_from_search');
                $('#clientList').hide();
                $('#client-help .new-client, .new-client').first().trigger('click');
            });

            // Select client
            $(document).on('click', '#clientList a.select-client, #clientList a', function(e) {
                e.preventDefault();

                applyClient($(this).data());

                IzTrack.funnel('04_client_done', {
                    method: 'existing'
                });
            });

            // Change client
            $('.change-client').on('click', function(e) {
                $('#client').val('');
                $('#client_id').val('');
                $('#client_state_id').val('');
                $('#clientAddress').hide().html('');
                $('#clientList').hide();
                $('#clientSearchBox').show();
                $('.change-client').hide();
                $('.new-client').show();

                IzTrack.action('client_change');

                updateNextStep();
            });

            $(document).click(function(e) {
                if (!$(e.target).closest('#client, #clientList').length) {
                    $('#clientList').hide();
                }
            });
        });
    </script>



    <script>
        flatpickr("#invoice_date", {
            enableTime: false,
            dateFormat: "Y-m-d", // Format: 2025-04-17
            time_24hr: true,
            defaultDate: "today"
        });

        flatpickr("#due_date", {
            enableTime: false,
            dateFormat: "Y-m-d", // Format: 2025-04-17
            time_24hr: true,
            defaultDate: "today"
        });
    </script>




    <script>
        const discountOptions = `{!! collect($data['discounts'])->map(function($d) {
        return "<option value='" . $d->percent . "' discount-id='" . $d->discount_id . "'>" . e($d->name) . " (" . $d->percent . "%)</option>";
    })
    ->prepend("<option value='0'>No Discount</option>")   // first option at top
    ->push("<option value='new'>➕ Add New Discount</option>") // last option at bottom
    ->implode('') !!}`;
    </script>


    <script>
        const taxOptions = `{!! collect($data['taxes'])->map(function($t) {
        return "<option value='" . $t->percent . "' tax-id='" . $t->tax_id . "'>" . e($t->name) . " (" . $t->percent . "%)</option>";
    })
    ->prepend("<option value='0'>No Tax</option>")   // Top option
    ->push("<option value='new'>➕ Add New Tax</option>") // Bottom option
    ->implode('') !!}`;
    </script>

    <script>
        const currencies = @json($data['currencies']);
        const currencySymbols = Object.fromEntries(
            currencies.map(cur => [cur.currency_code, cur.currency_symbol])
        );


        var itemCount = 0;
        let currencySymbol = '$'; // Default currency

        $(document).ready(function() {
            $(document).on("change", '#currency_code', function(e) {
                let symbol = currencySymbols[this.value] || '$';
                currencySymbol = symbol;
                calculateInvoice();
            });

            let symbol = currencySymbols[$('#currency_code').val()] || '$';
            currencySymbol = symbol;
            calculateInvoice();
        });

        // silent = true when the page adds the first empty row by itself (no GA event)
        function addItemRow(silent) {
            silent = (silent === true);
            itemCount++;
            const formContainer = document.getElementById('form-container');

            const itemRow = document.createElement('div');
            itemRow.classList.add('ie-item');
            itemRow.setAttribute('data-item-id', itemCount);

            itemRow.innerHTML = `
      <div class="ie-item-head">
        <span class="ie-item-no"></span>
        <div class="ie-item-tools">
          <button type="button" class="ie-desc-toggle" title="Add or hide description">
            <i data-lucide="align-left"></i><span>Description</span>
          </button>
          <button type="button" class="remove-item-btn" onclick="removeRow(this)" title="Remove Item">
            <i data-lucide="x"></i>
          </button>
        </div>
      </div>

      <div class="ie-item-grid">

        <div class="f-name">
          <label class="ie-lbl" for="item-${itemCount}">Item name</label>
          <input type="text"
                 name="item[${itemCount}][name]"
                 class="form-control form-control-sm add-items"
                 autocomplete="off"
                 id="item-${itemCount}"
                 item-id="${itemCount}"
                 placeholder="Type item name, or search your saved items"
                 title="Choose a saved item to fill in the price, tax and discount automatically, or type the item yourself.">
          <div id="item-list-${itemCount}" class="list-group ie-suggest"></div>
        </div>

        <div class="f-hsn">
          <label class="ie-lbl">HSN/SAC</label>
          <input type="text" name="item[${itemCount}][hsn]" placeholder="Optional" oninput="calculateInvoice()" class="form-control form-control-sm hsn">
        </div>

        <div class="f-qty">
          <label class="ie-lbl">Quantity</label>
          <input type="number" inputmode="decimal" min="0" step="any" name="item[${itemCount}][quantity]" value="1" placeholder="Quantity" oninput="calculateInvoice()" class="form-control form-control-sm quantity">
        </div>

        <div class="f-rate">
          <label class="ie-lbl">Rate (price of one)</label>
          <input type="number" inputmode="decimal" min="0" step="any" name="item[${itemCount}][rate]" placeholder="e.g. 1500" oninput="calculateInvoice()" class="form-control form-control-sm rate">
        </div>

        <div class="f-disc">
          <label class="ie-lbl">Discount</label>
          <div class="input-group input-group-sm w-100">
            <select name="item[${itemCount}][discount]" class="form-select discount-select flex-grow-1">
              ${discountOptions}
            </select>
            <span class="input-group-text discount-amount">−${currencySymbol}0.00</span>
          </div>
        </div>

        <div class="f-tax">
          <label class="ie-lbl">Tax</label>
          <div class="input-group input-group-sm w-100">
            <select name="item[${itemCount}][tax]" class="form-select tax-select flex-grow-1">
              ${taxOptions}
            </select>
            <span class="input-group-text tax-amount">+${currencySymbol}0.00</span>
          </div>
        </div>

        <div class="f-amt">
          <label class="ie-lbl">Amount</label>
          <input type="text" name="item[${itemCount}][amount]" placeholder="Amount" class="form-control form-control-sm amount" readonly>
        </div>

      </div>

      <div class="ie-rowhint" role="status"></div>

      <div class="ie-item-desc">
        <textarea
          class="id_description form-control form-control-sm"
          name="item[${itemCount}][description]"
          placeholder="Item Description"
          rows="2"></textarea>
      </div>
    `;

            formContainer.appendChild(itemRow);
            if (window.lucide) lucide.createIcons();

            $(itemRow).find('.id_description').summernote({
                placeholder: 'Enter Description...',
                height: 90,
                toolbar: [
                    ['style', ['bold', 'italic', 'underline']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['view', ['codeview']]
                ]
            });

            calculateInvoice();

            // [GA] funnel 05 -> item added by the user (not for the automatic first row, and paused while a draft is restored)
            if (!silent) {
                IzTrack.funnel('05_item_added', {
                    method: 'button'
                });
            }
        }

        // Show the first item row right away, so the user sees where to type
        document.addEventListener('DOMContentLoaded', function() {
            if (!document.querySelector('#form-container [data-item-id]')) {
                addItemRow(true);
            }
        });


        // ---- amount in words (Indian system for INR / ₹, international otherwise) ----
        const W_ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        const W_TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        const W_CURRENCY = {
            INR: ['Rupees', 'Paise'],
            USD: ['Dollars', 'Cents'],
            EUR: ['Euros', 'Cents'],
            GBP: ['Pounds', 'Pence'],
            AED: ['Dirhams', 'Fils'],
            AUD: ['Australian Dollars', 'Cents'],
            CAD: ['Canadian Dollars', 'Cents']
        };

        function wordsBelow1000(n) {
            let s = '';
            if (n >= 100) {
                s += W_ONES[Math.floor(n / 100)] + ' Hundred';
                n %= 100;
                if (n) s += ' ';
            }
            if (n >= 20) {
                s += W_TENS[Math.floor(n / 10)];
                if (n % 10) s += ' ' + W_ONES[n % 10];
            } else if (n > 0) {
                s += W_ONES[n];
            }
            return s;
        }

        function intToWords(n, indian) {
            if (n === 0) return 'Zero';
            const units = indian ? [
                [10000000, 'Crore'],
                [100000, 'Lakh'],
                [1000, 'Thousand']
            ] : [
                [1000000000, 'Billion'],
                [1000000, 'Million'],
                [1000, 'Thousand']
            ];
            const parts = [];
            units.forEach(([value, label]) => {
                if (n >= value) {
                    parts.push(intToWords(Math.floor(n / value), indian) + ' ' + label);
                    n %= value;
                }
            });
            if (n > 0) parts.push(wordsBelow1000(n));
            return parts.join(' ');
        }

        function amountInWords(amount) {
            const code = ($('#currency_code').val() || '').toString().toUpperCase();
            const indian = code === 'INR' || currencySymbol === '₹';
            const names = W_CURRENCY[code] || (indian ? W_CURRENCY.INR : [code, '']);

            const abs = Math.abs(amount);
            let whole = Math.floor(abs + 1e-9);
            let minor = Math.round((abs - whole) * 100);
            if (minor >= 100) {
                whole += 1;
                minor = 0;
            }

            let text = intToWords(whole, indian);
            if (names[0]) text += ' ' + names[0];
            if (minor > 0 && names[1]) text += ' and ' + intToWords(minor, indian) + ' ' + names[1];
            text += ' Only';

            return (amount < 0 ? 'Minus ' : '') + text;
        }

        function calculateInvoice() {
            let subtotal = 0;
            let totalDiscount = 0;
            let totalTax = 0;

            let total_cgstAmount = 0;
            let total_sgstAmount = 0;
            let total_igstAmount = 0;
            let total_taxable = 0;

            // CGST+SGST or IGST rows: decided once (also correct when there are no items)
            const isSameState = isSameStateInvoice();
            $('.same-state-class').toggleClass('d-none', !isSameState);
            $('.diffrent-state-class').toggleClass('d-none', isSameState);

            const items = document.querySelectorAll('[data-item-id]');
            items.forEach((item) => {
                const quantity = parseFloat(item.querySelector('.quantity').value || 0);
                const rate = parseFloat(item.querySelector('.rate').value || 0);
                const discountPercent = parseFloat(item.querySelector('.discount-select').value || 0);
                const taxPercent = parseFloat(item.querySelector('.tax-select').value || 0);

                const base = quantity * rate;
                const discount = (discountPercent / 100) * base;
                const taxable = base - discount;

                let cgstPercent = 0;
                let sgstPercent = 0;
                let igstPercent = 0;

                if (isSameState) {
                    cgstPercent = taxPercent / 2;
                    sgstPercent = taxPercent / 2;
                } else {
                    igstPercent = taxPercent;
                }

                let cgstAmount = (taxable * cgstPercent) / 100;
                let sgstAmount = (taxable * sgstPercent) / 100;
                let igstAmount = (taxable * igstPercent) / 100;


                const tax = (taxPercent / 100) * (base - discount);
                const amount = base - discount + tax;

                const discountSpan = item.querySelector('.discount-amount');
                const taxSpan = item.querySelector('.tax-amount');
                if (discountSpan) discountSpan.innerText = `−${currencySymbol}${discount.toFixed(2)}`;
                if (taxSpan) taxSpan.innerText = `+${currencySymbol}${tax.toFixed(2)}`;

                item.querySelector('.amount').value = `${currencySymbol}${amount.toFixed(2)}`;

                subtotal += base;
                totalDiscount += discount;
                totalTax += tax;

                total_taxable += taxable;
                total_cgstAmount += cgstAmount;
                total_sgstAmount += sgstAmount;
                total_igstAmount += igstAmount;

            });

            const fmt = (n) => `${currencySymbol}${n.toFixed(2)}`;

            let totalQty = 0;
            document.querySelectorAll('[data-item-id] .quantity').forEach((q) => {
                totalQty += parseFloat(q.value || 0);
            });
            document.getElementById('sum-items').innerText = items.length;
            document.getElementById('sum-qty').innerText = Number.isInteger(totalQty) ? totalQty : totalQty.toFixed(2);

            document.getElementById('subtotal').innerText = fmt(subtotal);
            document.getElementById('total-discount').innerText = `−${fmt(totalDiscount)}`;
            document.getElementById('total-taxable').innerText = fmt(total_taxable);

            document.getElementById('total-cgst').innerText = fmt(total_cgstAmount);
            document.getElementById('total-sgst').innerText = fmt(total_sgstAmount);
            document.getElementById('total-igst').innerText = fmt(total_igstAmount);

            document.getElementById('total-tax').innerText = fmt(totalTax);
            const grandTotal = subtotal - totalDiscount + totalTax;
            document.getElementById('grand-total').innerText = fmt(grandTotal);

            let roundedTotal = Math.round(grandTotal);

            let roundOff = (roundedTotal - grandTotal).toFixed(2);
            const roundOffNum = parseFloat(roundOff);

            const roundEl = document.getElementById('round-off');
            const roundRow = document.getElementById('round-off-row');
            const roundNote = document.getElementById('round-off-note');
            roundRow.classList.remove('is-plus', 'is-minus');

            if (roundOffNum > 0) {
                roundEl.innerText = `+${fmt(roundOffNum)}`;
                roundRow.classList.add('is-plus');
                roundNote.innerText = 'Added to reach the nearest whole amount';
            } else if (roundOffNum < 0) {
                roundEl.innerText = `−${fmt(Math.abs(roundOffNum))}`;
                roundRow.classList.add('is-minus');
                roundNote.innerText = 'Subtracted to reach the nearest whole amount';
            } else {
                roundEl.innerText = fmt(0);
                roundNote.innerText = 'No rounding needed';
            }

            // Total due = Grand Total ± Round off
            const remainingBalance = roundedTotal;
            document.getElementById('remaining-balance').innerText = fmt(remainingBalance);
            document.getElementById('total-words').innerText = amountInWords(remainingBalance);


            $("#hidden_sub_total").val(subtotal.toFixed(2));
            $("#hidden_total_discount").val(totalDiscount.toFixed(2));

            $("#hidden_total_taxable").val(total_taxable.toFixed(2));
            $("#hidden_total_cgst").val(total_cgstAmount.toFixed(2));
            $("#hidden_total_sgst").val(total_sgstAmount.toFixed(2));
            $("#hidden_total_igst").val(total_igstAmount.toFixed(2));

            $("#hidden_total_tax").val(totalTax.toFixed(2));
            $("#hidden_grand_total").val(grandTotal.toFixed(2));
            $("#hidden_total_due").val(remainingBalance.toFixed(2));
            $("#hidden_round_off").val(roundOff);


        }

        function removeRow(button) {
            const itemBlock = button.closest('[data-item-id]');
            if (itemBlock) itemBlock.remove();

            // never leave the page without an item row
            if (!document.querySelector('#form-container [data-item-id]')) addItemRow(true);

            calculateInvoice();
            if (typeof updateNextStep === 'function') updateNextStep();

            IzTrack.action('item_remove');
        }

        // [GA] funnel 06 -> an item has name + qty + rate filled
        let gaItemCheckTimer = null;
        $(document).on('input change', '#form-container .add-items, #form-container .quantity, #form-container .rate', function() {
            clearTimeout(gaItemCheckTimer);
            gaItemCheckTimer = setTimeout(function() {
                IzTrack.check();
            }, 800);
        });
    </script>


    <script>
        function validateInputNumber(input) {
            if (input.value < 0) {
                input.value = 0;
            }
        }
    </script>




    <script>
        // Inventory search (suggestions dropdown per item row)
        const itemAddUrl = @json($itemAddUrl);
        $(document).on('keyup', '.add-items', function() {

            let query = $(this).val();
            const row_id = $(this).attr('item-id');

            if (query.length > 1) {
                $.ajax({
                    url: "{{ route('item.search') }}",
                    method: "GET",
                    data: {
                        query: query
                    },
                    success: function(data) {
                        // ignore an old answer if the user has typed something newer
                        if ($('#item-' + row_id).val() !== query) return;

                        const hasResults = $('<div>').html(data).find('.select-item').length > 0;

                        if (hasResults) {
                            $('#item-list-' + row_id).fadeIn().html(data);
                        } else {
                            // No saved item found: tell the user what to do next
                            $('#item-list-' + row_id).html(`
                <div class="ie-noclient">
                    <div class="ie-noclient-t">No saved item found for "${escHtml(query)}"</div>
                    <div class="ie-noclient-s">No problem. You can use it as a new item. Just enter the quantity and rate.</div>
                    <button type="button" class="btn btn-primary btn-sm use-new-item" data-row="${escAttr(row_id)}">
                        Use "${escHtml(query)}" as a new item
                    </button>
                    ${itemAddUrl ? `<div class="mt-2"><button type="button" class="btn btn-outline-primary btn-sm save-new-item" data-row="${escAttr(row_id)}" data-name="${escAttr(query)}">
                        Save "${escHtml(query)}" to my items
                    </button></div>` : ''}
                </div>`).fadeIn();

                            IzTrack.action('item_no_result', {}, {
                                once: true
                            });
                        }
                    }
                });
            } else {
                $('#item-list-' + row_id).fadeOut();
            }

        });

        // "Use as a new item": close the list and move to the Rate field
        $(document).on('click', '.use-new-item', function() {
            const row = $(this).data('row');
            $('#item-list-' + row).fadeOut().empty();
            const $r = $('#item-' + row).closest('[data-item-id]');
            IzTrack.action('item_add_from_search');
            $r.find('.rate').trigger('focus');
            updateNextStep();
        });

        // Fill one item row from an item object (saved item, or an item just saved in the popup)
        // d: { item_id, item_name, hsn_sac, unit_price, tax_id, discount_id, description }
        function fillRowFromItem(rowIdx, d) {
            const $row = $(`#item-${rowIdx}`).closest('[data-item-id]');
            if (!$row.length) return;

            $(`#item-${rowIdx}`).val(d.item_name);
            $(`#item-list-${rowIdx}`).fadeOut().empty();

            $row.find('.id_description').summernote('code', d.description || '');
            if (d.description) {
                $row.find('.ie-item-desc').addClass('is-open');
                $row.find('.ie-desc-toggle').addClass('is-open');
            }
            $row.find('.hsn').val(d.hsn_sac);
            $row.find('.quantity').val(1);
            $row.find('.rate').val(d.unit_price).trigger('input');

            $row.find('.tax-select option[tax-id="' + d.tax_id + '"]').prop('selected', true);
            $row.find('.tax-select').trigger('change');

            $row.find('.discount-select option[discount-id="' + d.discount_id + '"]').prop('selected', true);
            $row.find('.discount-select').trigger('change');

            // Submit the actual DB item_id via hidden input
            if (d.item_id) {
                if ($(`#hidden-item-id-${rowIdx}`).length === 0) {
                    $(`<input type="hidden" name="item[${rowIdx}][item_id]" id="hidden-item-id-${rowIdx}" value="${escAttr(d.item_id)}">`).appendTo($row);
                } else {
                    $(`#hidden-item-id-${rowIdx}`).val(d.item_id);
                }
            }

            calculateInvoice();
            updateNextStep();

            IzTrack.action('item_from_inventory');
            IzTrack.check();
        }

        $(document).on('click', '.select-item', function(e) {
            e.preventDefault();
            const rowIdx = $(this).closest('.list-group').attr('id').replace('item-list-', '');
            fillRowFromItem(rowIdx, $(this).data());
        });

        // "Save to my items": open the Add Item popup with the typed name
        $(document).on('click', '.save-new-item', function() {
            window.itemModalRow = $(this).data('row');
            window.prefillItemName = $(this).data('name') || '';
            $('#item-list-' + window.itemModalRow).fadeOut().empty();

            IzTrack.action('item_modal_open');

            const showItemPopup = function(html) {
                $('.item-modal-body').html(html);
                $('#item-modal').off('shown.bs.modal.lp').one('shown.bs.modal.lp', function() {
                    const $n = $('#item-modal #id_item_name');
                    if (window.prefillItemName && $n.length) $n.val(window.prefillItemName).trigger('input');
                    window.prefillItemName = '';
                });
                $('#item-modal').modal('show');
            };

            const failItemPopup = function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Could not open the form',
                    text: 'Please check your internet and try again.',
                    confirmButtonText: 'OK'
                });
            };

            $.ajax({
                url: itemAddUrl,
                type: 'GET',
                headers: {
                    'X-CSRF-TOKEN': IZ_CSRF
                }
            }).done(showItemPopup).fail(function() {
                // some routes only accept POST
                $.ajax({
                    url: itemAddUrl,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': IZ_CSRF
                    }
                }).done(showItemPopup).fail(failItemPopup);
            });
        });

        // Called by the Add Item popup after the item is saved: put the new item into the row that asked for it
        window.onItemSavedFromInvoice = function(saved) {
            const row = saved.row;
            $('#item-modal').modal('hide');

            const manual = function() {
                fillRowFromItem(row, {
                    item_id: '',
                    item_name: saved.name,
                    hsn_sac: saved.hsn,
                    unit_price: saved.price,
                    tax_id: saved.tax_id,
                    discount_id: saved.discount_id,
                    description: saved.description
                });
            };

            // Find the saved item so the row is linked to it (needed for the stock check)
            $.ajax({
                url: "{{ route('item.search') }}",
                method: 'GET',
                data: {
                    query: saved.name
                }
            }).done(function(html) {
                const $m = $('<div>').html(html).find('.select-item').filter(function() {
                    return String($(this).data('item_name')) === String(saved.name);
                }).first();

                if ($m.length) fillRowFromItem(row, $m.data());
                else manual();
            }).fail(manual);
        };

        $(document).on('hidden.bs.modal', '#item-modal', function() {
            window.itemModalRow = null;
            $('.item-modal-body').empty();
        });

        // Click outside any suggestions list -> close them
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.ie-suggest, .add-items').length) {
                $('.ie-suggest').fadeOut();
            }
        });
    </script>


    <script>
        // ======================================================================
        // Invoice draft autosave (localStorage)
        // ======================================================================
        (function() {
            const DRAFT_KEY = 'invoicezy_add_invoice_draft_v1_{{ auth()->id() }}';
            const DRAFT_TTL = 7 * 24 * 60 * 60 * 1000; // draft expires after 7 days
            let restoring = false;
            let lastSaved = '';
            let timer = null;

            // summernote returns <p><br></p> when empty -> treat as empty string
            const cleanHtml = (h) => (!h || h === '<p><br></p>' || h === '<br>') ? '' : h;

            function collectItems() {
                return $('#form-container [data-item-id]').map(function() {
                    const $r = $(this);
                    return {
                        name: $r.find('.add-items').val() || '',
                        hsn: $r.find('.hsn').val() || '',
                        qty: $r.find('.quantity').val() || '',
                        rate: $r.find('.rate').val() || '',
                        discount: $r.find('.discount-select').val() || '0',
                        discount_id: $r.find('.discount-select option:selected').attr('discount-id') || '',
                        tax: $r.find('.tax-select').val() || '0',
                        tax_id: $r.find('.tax-select option:selected').attr('tax-id') || '',
                        description: cleanHtml($r.find('.id_description').summernote('code')),
                        item_id: $r.find('input[type="hidden"][name$="[item_id]"]').val() || ''
                    };
                }).get();
            }

            function collectRecurring() {
                const out = {};
                $('#recurringOptions :input').each(function() {
                    const key = this.name || this.id;
                    if (!key) return;
                    out[key] = (this.type === 'checkbox' || this.type === 'radio') ? this.checked : $(this).val();
                });
                return out;
            }

            function collectDraft() {
                return {
                    ts: Date.now(),
                    client: {
                        text: $('#client').val() || '',
                        id: $('#client_id').val() || '',
                        state_id: $('#client_state_id').val() || '',
                        address_html: $('#clientAddress').is(':visible') ? $('#clientAddress').html() : ''
                    },
                    currency_code: $('#currency_code').val() || '',
                    template_id: $('#template_id').val() || '',
                    invoice_date: $('#invoice_date').val() || '',
                    due_date: $('#due_date').val() || '',
                    custom_mode: $('#invoiceModeSwitch').is(':checked'),
                    invoice_number: $('#invoiceModeSwitch').is(':checked') ? ($('#invoice_number').val() || '') : '',
                    use_upi: $('#useUpiToggle').is(':checked'),
                    upi_id: $('#upi_id').val() || '',
                    use_bank: $('#useBankToggle').is(':checked'),
                    bank_account_id: $('#bank_account_id').val() || '',
                    recurring: collectRecurring(),
                    notes: cleanHtml($('#id_invoice_notes').summernote('code')),
                    terms: cleanHtml($('#id_invoice_terms').summernote('code')),
                    items: collectItems()
                };
            }

            // only save when the user has actually entered something meaningful
            function isMeaningful(d) {
                return !!(d.client && d.client.id) ||
                    (d.items || []).some(function(i) {
                        return i.name || i.rate || i.description;
                    });
            }

            function setStatus(text) {
                $('#draft-status').text(text);
            }

            function saveDraftNow() {
                if (restoring) return;
                try {
                    const d = collectDraft();
                    if (!isMeaningful(d)) {
                        localStorage.removeItem(DRAFT_KEY);
                        lastSaved = '';
                        setStatus('');
                        return;
                    }
                    const json = JSON.stringify(Object.assign({}, d, {
                        ts: 0
                    })); // compare without timestamp
                    if (json === lastSaved) return; // nothing changed
                    lastSaved = json;
                    localStorage.setItem(DRAFT_KEY, JSON.stringify(d));
                    setStatus('Draft saved ' + new Date().toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit'
                    }));
                } catch (e) {
                    console.warn('Draft save failed', e); // storage full / private mode
                }
            }

            function scheduleSave() {
                clearTimeout(timer);
                timer = setTimeout(saveDraftNow, 500);
            }

            // called after the invoice is saved successfully
            window.clearInvoiceDraft = function() {
                clearTimeout(timer);
                restoring = true; // block any further autosave
                try {
                    localStorage.removeItem(DRAFT_KEY);
                } catch (e) {}
            };

            function restoreDraft(d) {
                restoring = true;
                IzTrack.pause(true); // [GA] no events while restoring
                try {
                    // client
                    if (d.client && d.client.id) {
                        $('#client').val(d.client.text);
                        $('#client_id').val(d.client.id);
                        $('#client_state_id').val(d.client.state_id);
                        $('#clientAddress').html(d.client.address_html).show();
                        $('#clientSearchBox').hide();
                        $('.change-client').show();
                        $('.new-client').hide();
                    }

                    if (d.currency_code) $('#currency_code').val(d.currency_code).trigger('change');
                    if (d.template_id) $('#template_id').val(d.template_id).trigger('change');

                    // dates (flatpickr)
                    ['invoice_date', 'due_date'].forEach(function(id) {
                        const el = document.getElementById(id);
                        if (el && d[id]) {
                            if (el._flatpickr) el._flatpickr.setDate(d[id], true);
                            else el.value = d[id];
                        }
                    });

                    // invoice number: the auto number is NOT restored (it could be old), only custom numbers
                    if (d.custom_mode) {
                        $('#invoiceModeSwitch').prop('checked', true).trigger('change');
                        setTimeout(function() {
                            $('#invoice_number').val(d.invoice_number);
                        }, 650);
                    }

                    // UPI
                    if (d.use_upi) {
                        $('#useUpiToggle').prop('checked', true).trigger('change');
                        if (d.upi_id) $('#upi_id').val(d.upi_id).trigger('change');
                    }

                    // Bank transfer details (selected only if that account is still active)
                    if (d.use_bank && $('#useBankToggle').length) {
                        $('#useBankToggle').prop('checked', true).trigger('change');
                        if (d.bank_account_id && $('#bank_account_id option[value="' + d.bank_account_id + '"]').length) {
                            $('#bank_account_id').val(d.bank_account_id).trigger('change');
                        }
                    }

                    // recurring options
                    if (d.recurring) {
                        $('#recurringOptions :input').each(function() {
                            const key = this.name || this.id;
                            if (!key || !(key in d.recurring)) return;
                            if (this.type === 'checkbox' || this.type === 'radio') this.checked = !!d.recurring[key];
                            else $(this).val(d.recurring[key]);
                        });
                        if (d.recurring.is_recurring) $('#is_recurring').prop('checked', true).trigger('change');
                        $('#frequency').trigger('change');
                    }

                    // notes / terms
                    if (d.notes) $('#id_invoice_notes').summernote('code', d.notes);
                    if (d.terms) $('#id_invoice_terms').summernote('code', d.terms);

                    // items: remove the empty row that the page added, then add the saved items
                    if ((d.items || []).length) {
                        $('#form-container').empty();
                    }

                    (d.items || []).forEach(function(it) {
                        addItemRow(true);
                        const $r = $('#form-container [data-item-id]').last();
                        const idx = $r.attr('data-item-id');

                        $r.find('.add-items').val(it.name);
                        $r.find('.hsn').val(it.hsn);
                        $r.find('.quantity').val(it.qty);
                        $r.find('.rate').val(it.rate);

                        if (it.discount_id) $r.find('.discount-select option[discount-id="' + it.discount_id + '"]').prop('selected', true);
                        else $r.find('.discount-select').val(it.discount);

                        if (it.tax_id) $r.find('.tax-select option[tax-id="' + it.tax_id + '"]').prop('selected', true);
                        else $r.find('.tax-select').val(it.tax);

                        if (it.description) {
                            $r.find('.id_description').summernote('code', it.description);
                            $r.find('.ie-item-desc, .ie-desc-toggle').addClass('is-open');
                        }

                        // keep the inventory item link (needed for the stock check)
                        if (it.item_id) {
                            $('<input type="hidden" name="item[' + idx + '][item_id]" id="hidden-item-id-' + idx + '" value="' + it.item_id + '">').appendTo($r);
                        }
                    });

                    calculateInvoice();
                } catch (e) {
                    console.error('Draft restore failed', e);
                } finally {
                    setTimeout(function() {
                        restoring = false;
                        lastSaved = '';
                        saveDraftNow();

                        IzTrack.pause(false);
                        IzTrack.check('draft');

                        if (typeof updateNextStep === 'function') updateNextStep();
                    }, 900);
                }
            }

            function loadDraft() {
                let raw = null;
                try {
                    raw = localStorage.getItem(DRAFT_KEY);
                } catch (e) {
                    return null;
                }
                if (!raw) return null;
                try {
                    const d = JSON.parse(raw);
                    if (!d.ts || Date.now() - d.ts > DRAFT_TTL || !isMeaningful(d)) {
                        localStorage.removeItem(DRAFT_KEY);
                        return null;
                    }
                    return d;
                } catch (e) {
                    localStorage.removeItem(DRAFT_KEY);
                    return null;
                }
            }

            $(window).on('load', function() {
                const draft = loadDraft();

                // don't clash with the first-time onboarding popup
                if (draft && onboarding_status != 'N') {
                    setTimeout(function() {
                        const when = new Date(draft.ts).toLocaleString([], {
                            day: '2-digit',
                            month: 'short',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                        Swal.fire({
                            icon: 'question',
                            title: 'Continue your last invoice?',
                            text: 'You have an unfinished invoice from ' + when + '. Do you want to continue with it?',
                            showDenyButton: true,
                            confirmButtonText: 'Yes, Continue',
                            denyButtonText: 'No, Start New',
                            allowOutsideClick: false
                        }).then(function(res) {
                            if (res.isConfirmed) {
                                IzTrack.action('draft_restored', {
                                    items: (draft.items || []).length
                                });
                                restoreDraft(draft);
                            } else {
                                IzTrack.action('draft_discarded');
                                try {
                                    localStorage.removeItem(DRAFT_KEY);
                                } catch (e) {}
                            }
                        });
                    }, 600);
                }

                // autosave triggers
                $(document).on('input change keyup', '#invoice-generate :input', scheduleSave);
                $(document).on('summernote.change', '.id_description, #id_invoice_notes, #id_invoice_terms', scheduleSave);
                $(document).on('click', '#clientList a, .change-client, .remove-item-btn, #add-item-btn, .select-item', function() {
                    setTimeout(scheduleSave, 300);
                });

                // safety net: check every 4 seconds (writes only if something changed)
                setInterval(saveDraftNow, 4000);

                // browser close / tab switch / mobile app going to background
                document.addEventListener('visibilitychange', function() {
                    if (document.visibilityState === 'hidden') saveDraftNow();
                });
                window.addEventListener('pagehide', saveDraftNow);
            });
        })();
    </script>


</x-default-layout>