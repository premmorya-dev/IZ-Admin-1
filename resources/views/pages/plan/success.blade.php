<x-default-layout>

    @php
        // Total actually paid = monthly price x number of months in the plan
        // (e.g. 299 x 12 = 3588 for the annual plan). Used for display AND tracking.
        $monthlyPrice = $plan->price;
        $months = floor($plan->duration_days / 30);
        $totalPrice = $monthlyPrice * $months;
    @endphp

    <script>
        // Fire the purchase conversion only ONCE per payment, so a page refresh
        // does not count the same payment again.
        window.izyFirstPurchase = true;
        (function () {
            var key = 'izy_purchase_' + @json((string) $payment_id);
            try {
                if (localStorage.getItem(key) === '1') {
                    window.izyFirstPurchase = false;
                } else {
                    localStorage.setItem(key, '1');
                }
            } catch (e) {}
        })();

        // for google ads
        window.dataLayer = window.dataLayer || [];

        if (window.izyFirstPurchase) {
            window.dataLayer.push({
                event: "purchase",
                value: @json(round($totalPrice, 2)),
                currency: "INR",
                transaction_id: @json((string) $payment_id),
                plan: @json($plan->name),
                billing_months: @json((int) $months)
            });
        }
    </script>

    <!-- Meta Pixel Code for pro.invoicezy.com (Subscription Payment Success) -->
    <script>
        ! function(f, b, e, v, n, t, s) {
            if (f.fbq) return;
            n = f.fbq = function() {
                n.callMethod ?
                    n.callMethod.apply(n, arguments) : n.queue.push(arguments)
            };
            if (!f._fbq) f._fbq = n;
            n.push = n;
            n.loaded = !0;
            n.version = '2.0';
            n.queue = [];
            t = b.createElement(e);
            t.async = !0;
            t.src = v;
            s = b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t, s)
        }(window, document, 'script',
            'https://connect.facebook.net/en_US/fbevents.js');

        fbq('init', '1004383331897465', {
            autoConfig: true,
            xfbml: true
        });
        fbq('set', 'autoConfig', 'true', 'invoicezy.com');
        fbq('set', 'autoConfig', 'true', 'pro.invoicezy.com');


        // 🔥 Subscription Payment Tracking (actual amount paid, once per payment)
        if (window.izyFirstPurchase) {
            fbq('track', 'Purchase', {
                value: @json(round($totalPrice, 2)),
                currency: 'INR',
                contents: [{
                    id: @json((string) $plan->plan_id),
                    name: @json($plan->name),
                    quantity: 1
                }],
                content_type: 'subscription',
                user_id: @json((string) Auth::id())
            }, {
                eventID: @json((string) $payment_id)
            });
        }
    </script>

    <noscript><img height="1" width="1" style="display:none"
            src="https://www.facebook.com/tr?id=1004383331897465&ev=Purchase&noscript=1" /></noscript>
    <style>
        .izy-success-wrap {
            min-height: 70vh;
            display: flex;
            align-items: center;
            padding: 3rem 0;
        }
        .izy-card {
            border: 0;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 25px 60px -20px rgba(79, 70, 229, .35);
            animation: izyRise .6s ease both;
        }
        .izy-hero {
            position: relative;
            padding: 2.75rem 1.5rem 3.5rem;
            color: #fff;
            text-align: center;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 55%, #06b6d4 100%);
            overflow: hidden;
        }
        .izy-hero::before,
        .izy-hero::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, .12);
        }
        .izy-hero::before { width: 220px; height: 220px; top: -90px; left: -70px; }
        .izy-hero::after  { width: 180px; height: 180px; bottom: -80px; right: -50px; }
        .izy-check {
            position: relative;
            z-index: 1;
            width: 84px;
            height: 84px;
            margin: 0 auto 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #fff;
            color: #16a34a;
            font-size: 2.8rem;
            box-shadow: 0 0 0 10px rgba(255, 255, 255, .22);
            animation: izyPop .6s .15s cubic-bezier(.2, 1.4, .4, 1) both;
        }
        .izy-hero h2 { position: relative; z-index: 1; font-weight: 700; margin-bottom: .35rem; }
        .izy-hero p  { position: relative; z-index: 1; margin: 0; opacity: .92; }
        .izy-body {
            position: relative;
            margin-top: -1.75rem;
            padding: 0 1.5rem 2rem;
        }
        .izy-amount {
            background: #fff;
            border-radius: 20px;
            padding: 1.25rem 1rem;
            text-align: center;
            box-shadow: 0 12px 30px -12px rgba(15, 23, 42, .25);
        }
        .izy-amount small {
            display: block;
            font-size: .75rem;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: #64748b;
        }
        .izy-amount strong {
            display: block;
            font-size: 2.2rem;
            line-height: 1.2;
            color: #0f172a;
        }
        .izy-plan-pill {
            display: inline-block;
            margin-top: .4rem;
            padding: .25rem .8rem;
            border-radius: 999px;
            font-size: .8rem;
            font-weight: 600;
            color: #4f46e5;
            background: #eef2ff;
        }
        .izy-rows { margin-top: 1.5rem; text-align: left; }
        .izy-row {
            display: flex;
            align-items: center;
            gap: .85rem;
            padding: .85rem 1rem;
            border-radius: 14px;
            background: #f8fafc;
            margin-bottom: .6rem;
        }
        .izy-row .ico {
            flex: 0 0 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #eef2ff;
            color: #4f46e5;
            font-size: 1.1rem;
        }
        .izy-row .lbl { font-size: .75rem; color: #64748b; }
        .izy-row .val { font-weight: 600; color: #0f172a; word-break: break-all; }
        .izy-cta {
            display: block;
            width: 100%;
            margin-top: 1.5rem;
            padding: .95rem 1rem;
            border: 0;
            border-radius: 14px;
            font-weight: 600;
            font-size: 1.05rem;
            color: #fff;
            text-decoration: none;
            background: linear-gradient(90deg, #4f46e5, #7c3aed);
            box-shadow: 0 12px 24px -10px rgba(79, 70, 229, .6);
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .izy-cta:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 16px 28px -10px rgba(79, 70, 229, .7); }
        .izy-note { margin-top: 1rem; font-size: .8rem; color: #94a3b8; }
        @keyframes izyRise { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: none; } }
        @keyframes izyPop  { from { opacity: 0; transform: scale(.4); } to { opacity: 1; transform: scale(1); } }
        @media (max-width: 480px) { .izy-amount strong { font-size: 1.9rem; } }
    </style>

    <div class="container izy-success-wrap">
        <div class="row justify-content-center w-100 mx-0">
            <div class="col-md-8 col-lg-6 col-xl-5">
                <div class="card izy-card">
                    <div class="izy-hero">
                        <div class="izy-check">
                            <i class="bi bi-check-lg"></i>
                        </div>
                        <h2>Payment Successful!</h2>
                        <p>Thank you for purchasing the <strong>{{ $plan->name }}</strong> subscription.</p>
                    </div>

                    <div class="izy-body text-center">
                        <div class="izy-amount">
                            <small>Amount Paid</small>
                            <strong>₹{{ number_format($totalPrice, 2) }}</strong>
                            <span class="izy-plan-pill">{{ $plan->name }}</span>
                        </div>

                        <div class="izy-rows">
                            <div class="izy-row">
                                <span class="ico"><i class="bi bi-receipt"></i></span>
                                <div>
                                    <div class="lbl">Transaction ID</div>
                                    <div class="val">{{ $payment_id }}</div>
                                </div>
                            </div>
                            <div class="izy-row">
                                <span class="ico"><i class="bi bi-calendar-check"></i></span>
                                <div>
                                    <div class="lbl">Valid from</div>
                                    <div class="val">{{ $data['plan_start'] }}</div>
                                </div>
                            </div>
                            <div class="izy-row">
                                <span class="ico"><i class="bi bi-calendar-event"></i></span>
                                <div>
                                    <div class="lbl">Valid until</div>
                                    <div class="val">{{ $data['plan_end'] }}</div>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('dashboard') }}" class="izy-cta">
                            Go to Dashboard &rarr;
                        </a>
                        <p class="izy-note mb-0">Keep your transaction ID for future reference.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-default-layout>