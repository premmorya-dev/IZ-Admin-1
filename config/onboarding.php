<?php

/*
|--------------------------------------------------------------------------
| InvoiceZy lifecycle email system
|--------------------------------------------------------------------------
| Stages (decided at SEND time, per user):
|   W = Day-1 welcome
|   A = no invoice created yet   -> nudge to create the first invoice
|   B = invoice created, no paid -> nudge to upgrade
|   C = paid plan                -> nudge to use more features
|
| Each stage has its own ordered list below. A user moves through the list
| of THEIR current stage, so changing stage never repeats or skips content.
|
| 'view' => 'emails.onboarding.generic' renders the entry's 'content' array.
| Any other view is a fully designed template. {first_name} works in subjects
| and in generic content.
*/

return [

    'enabled'  => env('ONBOARDING_ENABLED', true),
    'timezone' => env('ONBOARDING_TZ', 'Asia/Kolkata'),

    // Emails (days 2..30) are queued from this local hour onward.
    'send_hour' => (int) env('ONBOARDING_SEND_HOUR', 10),

    // Length of the journey, counted from registration day (day 1).
    'total_days' => 30,

    // Daily until this day, then every N days.
    // Default = daily for all 30 days. Recommended to A/B test: 7 and 2.
    'daily_until_day' => (int) env('ONBOARDING_DAILY_UNTIL', 30),
    'then_every_days' => (int) env('ONBOARDING_THEN_EVERY', 1),

    // What to do when a user has received every email of their stage:
    // 'cycle' = start that stage's list again, 'skip' = send nothing.
    'on_exhausted' => 'cycle',

    // Column on the users table holding the registration time.
    'registered_at_column' => 'created_at',

    // Hosts (besides APP_URL's host) whose links may be click-tracked.
    'allowed_hosts' => [
        // 'invoicezy.com',
        // 'pro.invoicezy.com',
    ],

    'emails' => [

        /* ------------------------------ Day 1 ------------------------------ */
        'welcome' => [
            'key'     => 'welcome',
            'subject' => 'Welcome to InvoiceZy, {first_name} 👋',
            'view'    => 'emails.onboarding.welcome',
        ],

        /* ---------------- Stage A: no invoice created yet ------------------ */
        'A' => [
            [
                'key'     => 'a_reminder',
                'subject' => '{first_name}, your first invoice is 2 minutes away',
                'view'    => 'emails.onboarding.first-invoice-reminder',
            ],
            [
                'key'     => 'a_gst_auto',
                'subject' => 'No more GST math, {first_name}',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'GST made easy',
                    'headline'   => 'Let InvoiceZy do the GST math',
                    'paragraphs' => [
                        'Pick a client, add your items and your CGST, SGST or IGST is calculated for you.',
                        'Your first GST-ready invoice takes less than 2 minutes.',
                    ],
                    'bullets'    => [
                        ['🧾', 'Auto CGST / SGST / IGST'],
                        ['🔎', 'HSN/SAC supported'],
                        ['📄', 'Clean PDF, ready to send'],
                    ],
                    'cta_label'  => 'Create My First Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_whatsapp',
                'subject' => 'Send your invoice on WhatsApp in one tap',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Faster payments',
                    'headline'   => 'Your client is already on WhatsApp',
                    'paragraphs' => [
                        'Create the invoice, tap share and it goes straight to your client on WhatsApp or email.',
                        'No downloading, no attaching, no waiting.',
                    ],
                    'cta_label'  => 'Create & Share an Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_late_payment',
                'subject' => '{first_name}, get paid on time with a proper invoice',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Get paid faster',
                    'headline'   => 'Late payments often start with a missing invoice',
                    'paragraphs' => [
                        'A clear, professional invoice with the right tax details gets your client to act sooner.',
                        'Send your first one today and see how quickly it moves.',
                    ],
                    'cta_label'  => 'Create Invoice Now',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_three_things',
                'subject' => 'All you need is 3 things',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Keep it simple',
                    'headline'   => 'Your first invoice needs just 3 things',
                    'bullets'    => [
                        ['👤', 'Your client\'s name'],
                        ['📦', 'What you are billing for'],
                        ['💰', 'The amount'],
                    ],
                    'paragraphs' => [
                        'We handle the numbering, tax and formatting.',
                    ],
                    'cta_label'  => 'Start Now',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_pdf',
                'subject' => 'A professional PDF in one click',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Look professional',
                    'headline'   => 'Every invoice becomes a clean PDF',
                    'paragraphs' => [
                        'Download it, print it or share it. It looks sharp every time, with no formatting work from you.',
                    ],
                    'cta_label'  => 'Make My First PDF Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_try_one',
                'subject' => '{first_name}, just try one invoice',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'No commitment',
                    'headline'   => 'Create one invoice and see how it feels',
                    'paragraphs' => [
                        'Most people tell us the hardest part was starting. It takes about 2 minutes.',
                        'Your account is already set up and waiting.',
                    ],
                    'cta_label'  => 'Create an Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_no_excel',
                'subject' => 'Still making invoices in Word or Excel?',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Work smarter',
                    'headline'   => 'Stop rebuilding the same invoice every time',
                    'bullets'    => [
                        ['🔁', 'Save clients and reuse them'],
                        ['🧮', 'Tax calculated automatically'],
                        ['📄', 'PDF in one click'],
                    ],
                    'paragraphs' => [
                        'Switch once and save hours every month.',
                    ],
                    'cta_label'  => 'Try InvoiceZy',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_help',
                'subject' => 'Stuck? Reply and we\'ll help you',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'We are here',
                    'headline'   => 'Need a hand with your first invoice?',
                    'paragraphs' => [
                        'Just reply to this email and a real person from our team will help you get it done today.',
                    ],
                    'cta_label'  => 'Create Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_checklist',
                'subject' => 'What every GST invoice should include',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Quick checklist',
                    'headline'   => 'Is your invoice complete?',
                    'bullets'    => [
                        ['🔢', 'Invoice number and date'],
                        ['🏢', 'GSTIN details where applicable'],
                        ['📊', 'HSN/SAC and tax breakup'],
                    ],
                    'paragraphs' => [
                        'InvoiceZy fills these in for you so nothing is missed.',
                    ],
                    'cta_label'  => 'Create a GST Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_branding',
                'subject' => 'Make your invoice look like your brand',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Your brand',
                    'headline'   => 'Add your logo, colors and signature',
                    'paragraphs' => [
                        'Every invoice you send is a chance to look professional. Set it up once and it applies everywhere.',
                    ],
                    'cta_label'  => 'Create My Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_recurring',
                'subject' => 'Billing the same client every month?',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Save time',
                    'headline'   => 'Retainer clients, fully automated',
                    'paragraphs' => [
                        'Create the invoice once, then set it to repeat. Start with your first invoice today.',
                    ],
                    'cta_label'  => 'Create First Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_reminders',
                'subject' => 'Let reminders chase payments for you',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Stop chasing',
                    'headline'   => 'Track dues and send reminders automatically',
                    'paragraphs' => [
                        'Once your invoice is out, InvoiceZy helps you keep track of what is due and who needs a nudge.',
                    ],
                    'cta_label'  => 'Send My First Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
            [
                'key'     => 'a_last_call',
                'subject' => 'Your account is waiting, {first_name}',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Still here',
                    'headline'   => 'Your InvoiceZy account is ready whenever you are',
                    'paragraphs' => [
                        'Two minutes is all it takes to send your first invoice. We would love to see you try it.',
                    ],
                    'cta_label'  => 'Create My First Invoice',
                    'cta_path'   => 'invoice/add',
                ],
            ],
        ],

        /* ----------- Stage B: invoice created, no paid plan yet ------------ */
        'B' => [
            [
                'key'     => 'b_congrats',
                'subject' => 'Nice work, {first_name}! Your first invoice is done 🎉',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'First invoice created',
                    'headline'   => 'You just did the hard part',
                    'paragraphs' => [
                        'Your first invoice is out. Ready for what comes next? Premium removes the limits so you can invoice as much as your business grows.',
                    ],
                    'bullets'    => [
                        ['♾️', 'Unlimited invoices and clients'],
                        ['📦', 'Inventory and payment tracking'],
                        ['🧾', '100% GST compliant'],
                    ],
                    'cta_label'  => 'See Premium',
                    'cta_path'   => 'billing/upgrade',
                ],
            ],
            [
                'key'     => 'b_premium_upgrade',
                'subject' => 'Unlimited invoicing for ₹10/day',
                'view'    => 'emails.onboarding.premium-upgrade',
            ],
            [
                'key'     => 'b_unlimited',
                'subject' => 'No caps on invoices or clients, {first_name}',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Premium',
                    'headline'   => 'Grow without hitting limits',
                    'paragraphs' => [
                        'With Premium there are no monthly caps on invoices and no limit on clients. Bill as much as you need.',
                    ],
                    'cta_label'  => 'Upgrade to Premium',
                    'cta_path'   => 'billing/upgrade',
                ],
            ],
            [
                'key'     => 'b_price',
                'subject' => 'Less than a cup of chai a day',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Simple pricing',
                    'headline'   => 'Everything in Premium for just ₹10/day',
                    'paragraphs' => [
                        'One transparent price. Cancel anytime. No hidden fees.',
                    ],
                    'cta_label'  => 'Upgrade to Premium',
                    'cta_path'   => 'billing/upgrade',
                ],
            ],
            [
                'key'     => 'b_inventory',
                'subject' => 'Track stock and payments in one place',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Premium',
                    'headline'   => 'Know your stock and your dues at a glance',
                    'paragraphs' => [
                        'Premium brings inventory and payment tracking together with your invoices, so nothing slips through.',
                    ],
                    'cta_label'  => 'Unlock Premium',
                    'cta_path'   => 'billing/upgrade',
                ],
            ],
            [
                'key'     => 'b_grow',
                'subject' => 'As your client list grows, {first_name}',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Built to scale',
                    'headline'   => 'More clients should never mean more hassle',
                    'paragraphs' => [
                        'Premium lets you add as many clients as you need and keep every invoice organised.',
                    ],
                    'cta_label'  => 'See Plans',
                    'cta_path'   => 'plan/all-plans',
                ],
            ],
            [
                'key'     => 'b_cancel_anytime',
                'subject' => 'Cancel anytime. No hidden fees.',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'No risk',
                    'headline'   => 'Try Premium with confidence',
                    'paragraphs' => [
                        'You stay in control. One transparent price, no surprise charges, and you can cancel anytime.',
                    ],
                    'cta_label'  => 'Upgrade to Premium',
                    'cta_path'   => 'billing/upgrade',
                ],
            ],
            [
                'key'     => 'b_help',
                'subject' => 'Not sure which plan fits you?',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'We can help',
                    'headline'   => 'Tell us how you invoice and we\'ll point you to the right plan',
                    'paragraphs' => [
                        'Just reply to this email. A real person will get back to you.',
                    ],
                    'cta_label'  => 'Compare Plans',
                    'cta_path'   => 'plan/all-plans',
                ],
            ],
            [
                'key'     => 'b_annual_discount',
                'subject' => '{first_name}, a thank-you offer on the Annual plan',
                'view'    => 'emails.onboarding.annual-discount',
            ],
        ],

        /* ------------------- Stage C: paid plan active --------------------- */
        'C' => [
            [
                'key'     => 'c_welcome_premium',
                'subject' => 'Welcome to Premium, {first_name}! Here\'s how to get the most',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Premium unlocked',
                    'headline'   => 'Thank you for upgrading 🎉',
                    'paragraphs' => [
                        'You now have unlimited invoices and clients, plus inventory and payment tracking. Over the next few days we will show you how to use it all.',
                    ],
                    'cta_label'  => 'Go to Dashboard',
                    'cta_path'   => 'dashboard',
                ],
            ],
            [
                'key'     => 'c_feature_spotlight',
                'subject' => '{first_name}, 3 InvoiceZy features worth 2 minutes',
                'view'    => 'emails.onboarding.feature-spotlight',
            ],
            [
                'key'     => 'c_pro_tips',
                'subject' => '{first_name}, 5 ways to cut your invoicing time',
                'view'    => 'emails.onboarding.pro-tips',
            ],
            [
                'key'     => 'c_recurring',
                'subject' => 'Automate your retainer clients',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Save time',
                    'headline'   => 'Set it once, invoice every month',
                    'paragraphs' => [
                        'If you bill the same client regularly, turn that invoice into a recurring one and let it run on its own.',
                    ],
                    'cta_label'  => 'Open Dashboard',
                    'cta_path'   => 'dashboard',
                ],
            ],
            [
                'key'     => 'c_reminders',
                'subject' => 'Let payment reminders do the chasing',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Get paid faster',
                    'headline'   => 'Turn on payment reminders',
                    'paragraphs' => [
                        'Stop following up by hand. Reminders go out automatically so your clients pay sooner.',
                    ],
                    'cta_label'  => 'Open Dashboard',
                    'cta_path'   => 'dashboard',
                ],
            ],
            [
                'key'     => 'c_inventory',
                'subject' => 'Keep stock and dues in one place',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Premium feature',
                    'headline'   => 'Track inventory and payments together',
                    'paragraphs' => [
                        'See your stock levels and what each client owes without switching tools.',
                    ],
                    'cta_label'  => 'Open Dashboard',
                    'cta_path'   => 'dashboard',
                ],
            ],
            [
                'key'     => 'c_branding',
                'subject' => 'Make every invoice look like yours',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Your brand',
                    'headline'   => 'Add your logo, colors and signature',
                    'paragraphs' => [
                        'Set up your branding once and every invoice carries it.',
                    ],
                    'cta_label'  => 'Set Up Branding',
                    'cta_path'   => 'settings/edit',
                ],
            ],
            [
                'key'     => 'c_whatsapp',
                'subject' => 'Send invoices on WhatsApp',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'Faster delivery',
                    'headline'   => 'Share any invoice in one tap',
                    'paragraphs' => [
                        'Send invoices straight to your client on WhatsApp or email, right from the invoice.',
                    ],
                    'cta_label'  => 'Open Dashboard',
                    'cta_path'   => 'dashboard',
                ],
            ],
            [
                'key'     => 'c_feedback',
                'subject' => 'How is InvoiceZy working for you, {first_name}?',
                'view'    => 'emails.onboarding.generic',
                'content' => [
                    'eyebrow'    => 'We would love to hear',
                    'headline'   => 'What would make InvoiceZy better for you?',
                    'paragraphs' => [
                        'Reply to this email with one thing you love and one thing you wish was better. We read every reply.',
                    ],
                    'cta_label'  => 'Go to Dashboard',
                    'cta_path'   => 'dashboard',
                ],
            ],
        ],
    ],
];
