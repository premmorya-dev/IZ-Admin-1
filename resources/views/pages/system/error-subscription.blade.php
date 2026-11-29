<x-default-layout>

    <style>
        .izy-up-wrap { padding: 2.5rem 0 4rem; }
        .izy-up-card {
            max-width: 760px;
            margin: 0 auto;
            border-radius: 28px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 30px 70px -25px rgba(79, 70, 229, .4);
            animation: izyUpRise .55s ease both;
        }

        /* ---- Top: what happened ---- */
        .izy-up-hero {
            position: relative;
            padding: 2.75rem 1.5rem 3.25rem;
            text-align: center;
            color: #fff;
            overflow: hidden;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 55%, #06b6d4 100%);
        }
        .izy-up-hero::before,
        .izy-up-hero::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, .12);
        }
        .izy-up-hero::before { width: 240px; height: 240px; top: -100px; left: -80px; }
        .izy-up-hero::after  { width: 200px; height: 200px; bottom: -90px; right: -60px; }
        .izy-up-lock {
            position: relative; z-index: 1;
            width: 76px; height: 76px;
            margin: 0 auto 1rem;
            display: flex; align-items: center; justify-content: center;
            border-radius: 22px;
            background: rgba(255, 255, 255, .18);
            border: 1px solid rgba(255, 255, 255, .35);
            backdrop-filter: blur(6px);
            font-size: 2.1rem;
            animation: izyUpPop .6s .15s cubic-bezier(.2, 1.4, .4, 1) both;
        }
        .izy-up-hero h2 { position: relative; z-index: 1; font-weight: 700; margin-bottom: .5rem; }
        /* ---- Controller message (only rendered when session('msg') exists) ---- */
        .izy-up-notice {
            position: relative; z-index: 2;
            display: flex; gap: .9rem; align-items: flex-start;
            margin: -1.75rem 1.5rem 0;
            padding: 1rem 1.1rem;
            border-radius: 18px;
            background: #fff;
            border: 1px solid #fde68a;
            border-left: 6px solid #f59e0b;
            box-shadow: 0 16px 34px -16px rgba(245, 158, 11, .55);
            animation: izyUpRise .55s .2s ease both;
        }
        .izy-up-notice .n-ico {
            flex: 0 0 42px; height: 42px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 12px;
            background: #fffbeb; color: #d97706; font-size: 1.25rem;
        }
        .izy-up-notice .n-lbl {
            display: block;
            font-size: .7rem; font-weight: 700;
            letter-spacing: .1em; text-transform: uppercase;
            color: #b45309;
        }
        .izy-up-notice .n-txt {
            margin: .15rem 0 0;
            font-size: .98rem; font-weight: 600;
            line-height: 1.45; color: #0f172a;
        }
        .izy-up-notice + .izy-up-body { padding-top: 1.5rem; }

        /* ---- Middle: why upgrade ---- */
        .izy-up-body { padding: 2rem 1.5rem 2.25rem; }
        .izy-up-title { text-align: center; font-weight: 700; color: #0f172a; margin-bottom: .35rem; }
        .izy-up-sub { text-align: center; color: #64748b; margin-bottom: 1.5rem; }
        .izy-up-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: .75rem;
        }
        .izy-up-feat {
            display: flex; gap: .8rem; align-items: flex-start;
            padding: .95rem 1rem;
            border-radius: 16px;
            background: #f8fafc;
            border: 1px solid #eef2f7;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .izy-up-feat:hover { transform: translateY(-2px); box-shadow: 0 10px 22px -14px rgba(79, 70, 229, .5); }
        .izy-up-feat .ico {
            flex: 0 0 40px; height: 40px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 12px;
            background: #eef2ff; color: #4f46e5; font-size: 1.15rem;
        }
        .izy-up-feat strong { display: block; font-size: .95rem; color: #0f172a; }
        .izy-up-feat span { font-size: .8rem; color: #64748b; line-height: 1.35; display: block; }

        /* ---- Price + CTA ---- */
        .izy-up-price {
            margin-top: 1.5rem;
            padding: 1.5rem 1.25rem;
            border-radius: 22px;
            text-align: center;
            color: #fff;
            background: linear-gradient(135deg, #1e1b4b, #312e81);
            box-shadow: 0 18px 36px -18px rgba(49, 46, 129, .8);
        }
        .izy-up-price .tag {
            display: inline-block;
            padding: .2rem .75rem;
            border-radius: 999px;
            font-size: .72rem;
            letter-spacing: .08em;
            text-transform: uppercase;
            font-weight: 700;
            color: #1e1b4b;
            background: #fde68a;
        }
        .izy-up-price .amt { margin: .6rem 0 .1rem; font-size: 2.6rem; font-weight: 800; line-height: 1.1; }
        .izy-up-price .amt small { font-size: 1rem; font-weight: 500; opacity: .8; }
        .izy-up-price .hint { font-size: .85rem; opacity: .85; margin: 0; }
        .izy-up-price .perday { margin-top: .5rem; font-size: .9rem; color: #c7d2fe; }
        .izy-up-cta {
            display: block; width: 100%;
            margin-top: 1.25rem;
            padding: 1rem;
            border: 0; border-radius: 14px;
            font-size: 1.1rem; font-weight: 700;
            color: #1e1b4b; text-decoration: none;
            background: linear-gradient(90deg, #fde68a, #fbbf24);
            box-shadow: 0 14px 28px -12px rgba(251, 191, 36, .7);
            transition: transform .15s ease, box-shadow .15s ease;
            animation: izyUpPulse 2.4s ease-in-out infinite;
        }
        .izy-up-cta:hover { color: #1e1b4b; transform: translateY(-2px); }
        .izy-up-trust {
            display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem 1.25rem;
            margin-top: 1rem; font-size: .8rem; color: #94a3b8;
        }
        .izy-up-trust i { color: #22c55e; margin-right: .3rem; }
        .izy-up-back { display: block; text-align: center; margin-top: 1rem; font-size: .85rem; color: #94a3b8; text-decoration: none; }
        .izy-up-back:hover { color: #64748b; }

        @keyframes izyUpRise { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: none; } }
        @keyframes izyUpPop  { from { opacity: 0; transform: scale(.5); } to { opacity: 1; transform: scale(1); } }
        @keyframes izyUpPulse {
            0%, 100% { box-shadow: 0 14px 28px -12px rgba(251, 191, 36, .7); }
            50%      { box-shadow: 0 14px 34px -6px rgba(251, 191, 36, 1); }
        }
        @media (max-width: 575px) {
            .izy-up-grid { grid-template-columns: 1fr; }
            .izy-up-price .amt { font-size: 2.2rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .izy-up-card, .izy-up-lock, .izy-up-cta { animation: none; }
        }
    </style>

    <div class="container izy-up-wrap">
        <div class="izy-up-card">

            <div class="izy-up-hero">
                <div class="izy-up-lock"><i class="bi bi-lock-fill fs-3 text-white"></i></div>
                <h2>This is a Premium feature</h2>
            </div>

            @if (session('msg'))
                <div class="izy-up-notice" role="alert">
                    <span class="n-ico"><i class="bi bi-exclamation-circle-fill"></i></span>
                    <div>
                        <span class="n-lbl">Heads up</span>
                        <p class="n-txt">{{ session('msg') }}</p>
                    </div>
                </div>
            @endif

            <div class="izy-up-body">
                <h4 class="izy-up-title">Upgrade and get paid faster</h4>
                <p class="izy-up-sub">One plan unlocks everything you need to run your invoicing professionally.</p>

                <div class="izy-up-grid">
                    <div class="izy-up-feat">
                        <span class="ico"><i class="bi bi-patch-check-fill"></i></span>
                        <div>
                            <strong>GST-compliant invoices</strong>
                            <span>Correct the first time, every time.</span>
                        </div>
                    </div>
                    <div class="izy-up-feat">
                        <span class="ico"><i class="bi bi-qr-code-scan"></i></span>
                        <div>
                            <strong>UPI payment details</strong>
                            <span>Let clients pay you in one scan.</span>
                        </div>
                    </div>
                    <div class="izy-up-feat">
                        <span class="ico"><i class="bi bi-arrow-repeat"></i></span>
                        <div>
                            <strong>Recurring invoices</strong>
                            <span>Set once, bill automatically.</span>
                        </div>
                    </div>
                    <div class="izy-up-feat">
                        <span class="ico"><i class="bi bi-cloud-check-fill"></i></span>
                        <div>
                            <strong>Everything saved in the cloud</strong>
                            <span>Reuse clients, open on any device.</span>
                        </div>
                    </div>
                </div>

                <div class="izy-up-price">
                    <span class="tag">Best value</span>
                    {{-- Update these numbers if your plan price changes --}}
                    <div class="amt">₹299 <small>/ month</small></div>
                    <p class="hint">Billed annually at ₹3,588</p>
                    <p class="perday">That's less than ₹10 a day for stress-free invoicing.</p>

                    <a href="{{ route('plan.upgrade') }}" class="izy-up-cta">
                        <i class="bi bi-gem me-2 text-white fs-3 fw-bold"></i> Unlock Premium Now
                    </a>
                </div>

                <div class="izy-up-trust">
                    <span><i class="bi bi-shield-lock-fill"></i>Secure checkout</span>
                    <span><i class="bi bi-lightning-charge-fill"></i>Start using it right away</span>
                    <span><i class="bi bi-receipt"></i>Invoice for your purchase</span>
                </div>

                <a href="{{ route('dashboard') }}" class="izy-up-back">Maybe later, back to dashboard</a>
            </div>

        </div>
    </div>
</x-default-layout>