@php
    $formatNumber = fn ($number) => rtrim(rtrim(number_format((float) $number, 2, '.', ','), '0'), '.');
    $discountHeadline = $voucher->free_delivery
        ? 'FREE DELIVERY'
        : ($voucher->discount_type === 'percentage'
            ? $formatNumber($voucher->discount_value).'% OFF'
            : $formatNumber($voucher->discount_value).' MMK OFF');
    $brandName = $profile->name ?? 'Restaurant';
    $brandInitial = strtoupper(substr($brandName, 0, 1));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $voucher->name }} — {{ $voucher->code }} | {{ $brandName }}</title>
        <style>
            @page {
                size: A4;
                margin: 8mm;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                background: #f4f1ea;
                color: #171717;
                font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .toolbar {
                max-width: 190mm;
                margin: 18px auto;
                padding: 14px 16px;
                border: 1px solid #e3ded2;
                border-radius: 18px;
                background: #ffffff;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
            }

            .toolbar-group {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 10px;
            }

            .btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                border-radius: 12px;
                border: 1px solid #dcd6c8;
                background: #ffffff;
                color: #171717;
                padding: 9px 14px;
                font-size: 13px;
                font-weight: 800;
                text-decoration: none;
                cursor: pointer;
            }

            .btn-primary {
                border-color: #171717;
                background: #171717;
                color: #ffd900;
            }

            .toolbar label {
                font-size: 12px;
                font-weight: 800;
                color: #666666;
            }

            .toolbar select {
                border-radius: 10px;
                border: 1px solid #dcd6c8;
                background: #fffdf8;
                padding: 8px 10px;
                font-size: 13px;
                font-weight: 700;
                color: #171717;
            }

            .warning {
                max-width: 190mm;
                margin: 0 auto 14px;
                padding: 10px 14px;
                border-radius: 12px;
                border: 1px solid rgba(255, 102, 95, 0.45);
                background: #fff2f1;
                color: #b42318;
                font-size: 12px;
                font-weight: 700;
            }

            .sheet {
                max-width: 190mm;
                margin: 0 auto 24px;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 7mm;
            }

            .coupon {
                position: relative;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                min-height: 86mm;
                border: 2px dashed #171717;
                border-radius: 18px;
                background: #ffffff;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .coupon::before,
            .coupon::after {
                content: "";
                position: absolute;
                top: 27mm;
                width: 18px;
                height: 18px;
                border-radius: 50%;
                background: #f4f1ea;
                border: 2px dashed #171717;
            }

            .coupon::before {
                left: -11px;
            }

            .coupon::after {
                right: -11px;
            }

            .coupon-top {
                display: flex;
                align-items: center;
                gap: 11px;
                padding: 13px 16px;
                background: #171717;
                color: #ffffff;
            }

            .brand-logo {
                width: 46px;
                height: 46px;
                flex: 0 0 46px;
                overflow: hidden;
                border-radius: 12px;
                border: 2px solid rgba(255, 255, 255, 0.25);
                background: #ffd900;
                color: #171717;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                font-weight: 800;
            }

            .brand-logo img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .brand-copy {
                min-width: 0;
            }

            .brand-kicker {
                margin: 0;
                color: #ffd900;
                font-size: 9px;
                font-weight: 800;
                letter-spacing: 0.12em;
                text-transform: uppercase;
            }

            .brand-name {
                margin: 2px 0 0;
                overflow: hidden;
                white-space: nowrap;
                text-overflow: ellipsis;
                font-size: 16px;
                font-weight: 800;
                line-height: 1.2;
            }

            .coupon-body {
                flex: 1;
                padding: 14px 16px 12px;
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .coupon-heading {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 10px;
            }

            .discount {
                margin: 0;
                color: #171717;
                font-size: 27px;
                font-weight: 800;
                letter-spacing: -0.03em;
                line-height: 1;
            }

            .voucher-name {
                margin: 5px 0 0;
                color: #5f5b52;
                font-size: 12px;
                font-weight: 700;
                line-height: 1.3;
            }

            .voucher-tag {
                flex: 0 0 auto;
                border-radius: 999px;
                border: 1px solid #ffd900;
                background: #fffbe6;
                padding: 4px 8px;
                color: #171717;
                font-size: 8px;
                font-weight: 800;
                letter-spacing: 0.08em;
                text-transform: uppercase;
            }

            .code-box {
                border: 1px solid #dcd6c8;
                border-radius: 12px;
                background: #fffdf8;
                padding: 9px 11px;
                text-align: center;
            }

            .code-label {
                display: block;
                color: #777777;
                font-size: 8px;
                font-weight: 800;
                letter-spacing: 0.14em;
                text-transform: uppercase;
            }

            .code-value {
                display: block;
                margin-top: 3px;
                color: #171717;
                font-family: "SFMono-Regular", Consolas, "Liberation Mono", monospace;
                font-size: 19px;
                font-weight: 800;
                letter-spacing: 0.08em;
                word-break: break-all;
            }

            .details {
                margin: 0;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 7px 10px;
            }

            .detail dt {
                margin: 0;
                color: #777777;
                font-size: 8px;
                font-weight: 800;
                letter-spacing: 0.08em;
                text-transform: uppercase;
            }

            .detail dd {
                margin: 2px 0 0;
                color: #171717;
                font-size: 11px;
                font-weight: 700;
                line-height: 1.25;
            }

            .coupon-footer {
                margin-top: auto;
                border-top: 1px dashed #cfc8b8;
                padding-top: 8px;
                display: flex;
                align-items: flex-end;
                justify-content: space-between;
                gap: 8px;
            }

            .coupon-footer p {
                margin: 0;
                color: #777777;
                font-size: 8px;
                line-height: 1.4;
            }

            .coupon-footer strong {
                color: #171717;
            }

            .huhu-mark {
                flex: 0 0 auto;
                color: #171717;
                font-size: 11px;
                font-weight: 800;
            }

            .huhu-mark span {
                color: #b88f00;
            }

            @media (max-width: 720px) {
                .sheet {
                    grid-template-columns: 1fr;
                }
            }

            @media print {
                body {
                    background: #ffffff;
                }

                .no-print {
                    display: none !important;
                }

                .sheet {
                    max-width: none;
                    margin: 0;
                }

                .coupon::before,
                .coupon::after {
                    background: #ffffff;
                }
            }
        </style>
    </head>
    <body>
        <div class="toolbar no-print">
            <div class="toolbar-group">
                <a href="{{ route('restaurant.pages.vouchers.index') }}" class="btn">&larr; Back to vouchers</a>
                <form method="GET" action="{{ route('restaurant.pages.vouchers.print', ['voucher' => $voucher->id]) }}" class="toolbar-group">
                    <label for="copies">Copies</label>
                    <select id="copies" name="copies" onchange="this.form.submit()">
                        @foreach ([1, 2, 4, 6, 8, 12] as $option)
                            <option value="{{ $option }}" @selected($copies === $option)>{{ $option }} {{ $option === 1 ? 'copy' : 'copies' }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="toolbar-group">
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    Print {{ $copies }} {{ $copies === 1 ? 'voucher' : 'vouchers' }}
                </button>
            </div>
        </div>

        @if (! $voucher->is_active)
            <div class="warning no-print" role="status">
                This voucher is inactive. Activate it in the restaurant panel before distributing printed copies.
            </div>
        @endif

        <main class="sheet" aria-label="Printable vouchers for {{ $brandName }}">
            @for ($copy = 0; $copy < $copies; $copy++)
                <article class="coupon">
                    <header class="coupon-top">
                        <div class="brand-logo">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $brandName }} logo" />
                            @else
                                {{ $brandInitial }}
                            @endif
                        </div>
                        <div class="brand-copy">
                            <p class="brand-kicker">Exclusive voucher</p>
                            <p class="brand-name">{{ $brandName }}</p>
                        </div>
                    </header>

                    <div class="coupon-body">
                        <div class="coupon-heading">
                            <div>
                                <p class="discount">{{ $discountHeadline }}</p>
                                <p class="voucher-name">{{ $voucher->name }}</p>
                            </div>
                            <span class="voucher-tag">HuHu Partner</span>
                        </div>

                        <div class="code-box">
                            <span class="code-label">Use this code at checkout</span>
                            <span class="code-value">{{ $voucher->code }}</span>
                        </div>

                        <dl class="details">
                            <div class="detail">
                                <dt>Minimum order</dt>
                                <dd>
                                    {{ (float) $voucher->minimum_order_amount > 0
                                        ? $formatNumber($voucher->minimum_order_amount).' MMK'
                                        : 'No minimum' }}
                                </dd>
                            </div>
                            <div class="detail">
                                <dt>Expires</dt>
                                <dd>{{ $voucher->expires_at?->format('M j, Y') ?? 'No expiry' }}</dd>
                            </div>
                            @if ($voucher->maximum_discount !== null)
                                <div class="detail">
                                    <dt>Maximum discount</dt>
                                    <dd>{{ $formatNumber($voucher->maximum_discount) }} MMK</dd>
                                </div>
                            @endif
                            <div class="detail">
                                <dt>Limit per customer</dt>
                                <dd>{{ $voucher->per_user_limit ?? 1 }} {{ ($voucher->per_user_limit ?? 1) === 1 ? 'use' : 'uses' }}</dd>
                            </div>
                        </dl>

                        <footer class="coupon-footer">
                            <p>
                                <strong>Order on HuHu</strong> and enter the code at checkout.<br />
                                Restaurant-funded offer. Cannot be exchanged for cash.
                            </p>
                            <div class="huhu-mark">Hu<span>Hu</span></div>
                        </footer>
                    </div>
                </article>
            @endfor
        </main>
    </body>
</html>
