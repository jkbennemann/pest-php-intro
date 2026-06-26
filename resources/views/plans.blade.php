<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hosting Plans</title>
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
            margin: 0; padding: 2rem 1rem; background: #0f172a; color: #e2e8f0;
        }
        h1 { text-align: center; font-size: 2rem; margin: 0 0 .25rem; }
        p.lede { text-align: center; color: #94a3b8; margin: 0 0 2rem; }
        .toggle { display: flex; justify-content: center; gap: .5rem; margin-bottom: 2.5rem; }
        .toggle button {
            border: 1px solid #334155; background: #1e293b; color: #cbd5e1;
            padding: .6rem 1.4rem; border-radius: 999px; cursor: pointer; font-size: .95rem;
        }
        .toggle button[aria-pressed="true"] { background: #2563eb; border-color: #2563eb; color: #fff; }
        .grid { display: grid; gap: 1.25rem; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); max-width: 900px; margin: 0 auto; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 16px; padding: 1.75rem; text-align: center; }
        .card h2 { margin: 0 0 .75rem; font-size: 1.3rem; }
        .price { font-size: 2.1rem; font-weight: 700; margin: .25rem 0; }
        .price .per { font-size: .9rem; font-weight: 400; color: #94a3b8; }
        .choose {
            display: inline-block; margin-top: 1.25rem; padding: .65rem 1.5rem;
            background: #2563eb; color: #fff; border: 0; border-radius: 10px;
            cursor: pointer; font-size: 1rem;
        }
        .choose:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <h1>Hosting Plans</h1>
    <p class="lede">Pick a plan — switch billing interval to see the price update.</p>

    <div class="toggle" role="group" aria-label="Billing interval">
        <button type="button" data-interval="monthly" aria-pressed="true">Monthly</button>
        <button type="button" data-interval="annual" aria-pressed="false">Annual</button>
    </div>

    <div class="grid">
        @foreach ($plans as $plan)
            <div class="card" data-plan="{{ $plan->slug }}">
                <h2>{{ $plan->name }}</h2>
                <div class="price"
                     data-monthly="{{ $plan->priceFor(\App\Billing\Interval::Monthly)->cents }}"
                     data-annual="{{ $plan->priceFor(\App\Billing\Interval::Annual)->cents }}">
                    <span class="amount">{{ $plan->priceFor(\App\Billing\Interval::Monthly)->format() }}</span>
                    <span class="per">/mo</span>
                </div>
                <button type="button" class="choose">Choose {{ $plan->name }}</button>
            </div>
        @endforeach
    </div>

    <script>
        const format = (cents) => '€' + (cents / 100).toLocaleString('en-IE', {
            minimumFractionDigits: 2, maximumFractionDigits: 2,
        });

        const buttons = document.querySelectorAll('.toggle button');
        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const interval = button.dataset.interval;
                buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === button)));

                document.querySelectorAll('.price').forEach((price) => {
                    const cents = Number(price.dataset[interval]);
                    price.querySelector('.amount').textContent = format(cents);
                    price.querySelector('.per').textContent = interval === 'annual' ? '/yr' : '/mo';
                });
            });
        });
    </script>
</body>
</html>
