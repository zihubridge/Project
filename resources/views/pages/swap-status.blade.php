@extends('layout.master')

@section('title', 'Exchange Status')
@section('description', 'Live status of your ZihuBridge cross-chain swap.')
@section('robots', 'noindex, nofollow')

@section('content')
<main class="min-h-screen text-ink antialiased py-12 md:py-20 px-4 sm:px-6 lg:px-8"
    id="swapStatusPage"
    data-swap-uuid="{{ $order->swap_uuid }}">
    <div class="max-w-4xl mx-auto space-y-6">

        <!-- Top Header Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-surface border border-line rounded-2xl p-6 ">
            <div>
                <div class="flex items-center gap-2 text-xs text-ink-3">
                    <span class="font-heading font-medium">Swap Order UUID:</span>
                    <code id="swapUuidText" class="text-ink font-mono font-medium">{{ $order->swap_uuid }}</code>
                    <button type="button" data-copy-target="#swapUuidText" class="text-ink-3 hover:text-ink cursor-pointer" title="Copy Swap UUID">
                        <x-icon name="copy" :size="16" />
                    </button>
                </div>
                <h1 id="swapStatusHeading" class="text-xl md:text-2xl font-heading font-semibold text-ink mt-1.5">
                    {{ $order->statusEnum()->label() }}
                </h1>
            </div>

            <div class="flex items-center gap-3">
                <span id="swapStatusPill" class="px-3 py-1 rounded text-xs font-heading font-semibold uppercase tracking-wider bg-field text-ink-1 border border-line-2">
                    {{ $order->status }}
                </span>
                <a href="{{ route('contact') }}" class="text-xs font-heading font-medium px-3.5 py-1.5 rounded-full bg-surface-2 hover:bg-brand hover:text-white hover:border-brand border border-line-2 text-ink-2 transition">
                    Need Help?
                </a>
            </div>
        </div>

        <!-- Amounts Summary Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-6 rounded-2xl bg-surface border border-line ">
                <div class="text-xs font-heading font-semibold uppercase tracking-wider text-ink-3">Deposit Asset</div>
                <div class="text-2xl font-heading font-semibold text-ink mt-1.5">
                    <span id="orderAmountIn">{{ rtrim(rtrim((string) $order->amount_in, '0'), '.') }}</span>
                    <span>{{ $order->sourceAsset->symbol }}</span>
                </div>
                <div class="text-xs text-ink-2 mt-1">
                    Network: <span class="text-ink font-medium">{{ $order->sourceNetwork->display_name }}</span>
                </div>
                <div class="text-xs text-ink-3 mt-3 break-all font-mono bg-surface-2 p-2.5 rounded border border-line">
                    <span class="text-ink-4 block text-[11px] uppercase tracking-wider font-sans mb-0.5">Refund Address:</span>
                    {{ $order->refund_address }}
                </div>
            </div>

            <div class="p-6 rounded-2xl bg-surface border border-line ">
                <div class="text-xs font-heading font-semibold uppercase tracking-wider text-ink-3">Receiving Asset</div>
                <div class="text-2xl font-heading font-semibold text-ok mt-1.5">
                    <span id="orderAmountOut">
                        {{ rtrim(rtrim((string) ($order->actual_amount_out ?? $order->expected_amount_out), '0'), '.') }}
                    </span>
                    <span>{{ $order->destinationAsset->symbol }}</span>
                </div>
                <div class="text-xs text-ink-2 mt-1">
                    Network: <span class="text-ink font-medium">{{ $order->destinationNetwork->display_name }}</span>
                    <span class="ml-2 text-ink-4 tabular-nums">(Min: {{ rtrim(rtrim((string) $order->min_amount_out, '0'), '.') }})</span>
                </div>
                <div class="text-xs text-ink-3 mt-3 break-all font-mono bg-surface-2 p-2.5 rounded border border-line">
                    <div class="flex items-center justify-between mb-0.5">
                        <span class="text-ink-4 block text-[11px] uppercase tracking-wider font-sans">Recipient Address:</span>
                        <button type="button" data-copy-target="#recipientAddressText"
                            class="text-ink-2 hover:text-ink text-[11px] font-sans inline-flex items-center gap-1 cursor-pointer">
                            <x-icon name="copy" :size="16" />
                            <span>Copy</span>
                        </button>
                    </div>
                    <span id="recipientAddressText">{{ $order->recipient_address }}</span>
                    @if($order->recipient_memo)
                        <span class="block text-amber-300 font-semibold mt-1">Memo/Tag: {{ $order->recipient_memo }}</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Deposit Instructions & Non-Custodial Wallet Action Card -->
        <div id="depositInstructionsCard" class="{{ $order->status === 'DEPOSIT_PENDING' ? '' : 'hidden' }} bg-surface border border-line-2 rounded-2xl p-6 sm:p-8 space-y-6 ">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">
                <div>
                    <h2 class="text-lg font-heading font-semibold text-ink">Send Deposit to Execute Intent</h2>
                    <p class="text-xs text-ink-2 mt-0.5">
                        Transfer the exact amount of <strong class="text-ink">{{ $order->sourceAsset->symbol }}</strong> on <strong class="text-ink">{{ $order->sourceNetwork->display_name }}</strong> before quote expiration.
                    </p>
                </div>
                <div class="text-left sm:text-right shrink-0">
                    <span class="text-xs text-ink-3 block font-heading font-medium">Quote Window:</span>
                    <div id="depositCountdownTimer" class="text-base tabular-nums font-bold text-amber-300">--:--</div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                <!-- QR Code Box -->
                <div class="md:col-span-4 flex flex-col items-center justify-center bg-surface-2 p-4 rounded-2xl border border-line">
                    <img id="depositQrImage"
                        src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($order->deposit_address) }}"
                        alt="Deposit Address QR"
                        class="w-40 h-40 object-contain rounded" />
                    <span class="text-[11px] text-ink-3 font-heading font-medium mt-2">Scan in Wallet App</span>
                </div>

                <!-- Address, Memo & Wallet Sign Controls -->
                <div class="md:col-span-8 space-y-4">
                    <div>
                        <label class="block text-xs font-heading font-semibold uppercase tracking-wider text-ink-2 mb-1.5">
                            Intent Deposit Address ({{ $order->sourceNetwork->display_name }})
                        </label>
                        <div class="flex items-center gap-2 bg-surface-2 border border-line-2 rounded-lg p-3">
                            <code id="depositAddressValue" class="text-xs md:text-sm text-ink font-mono break-all flex-1">{{ $order->deposit_address }}</code>
                            <button type="button" data-copy-target="#depositAddressValue"
                                class="px-3 py-1.5 rounded-xl bg-brand hover:bg-brand-hover text-xs font-heading font-medium text-white cursor-pointer transition">
                                Copy
                            </button>
                        </div>
                    </div>

                    @if($order->deposit_memo)
                    <div class="p-4 rounded-lg bg-amber-500/10 border border-amber-500/25">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-heading font-semibold uppercase tracking-wider text-amber-200">
                                Mandatory Deposit Memo / Destination Tag
                            </span>
                            <button type="button" data-copy-target="#depositMemoValue"
                                class="px-2.5 py-1 rounded-full bg-amber-500/20 hover:bg-amber-400 text-xs text-amber-200 font-heading font-medium cursor-pointer transition">
                                Copy Memo
                            </button>
                        </div>
                        <code id="depositMemoValue" class="block text-base font-mono font-bold text-amber-200 mt-1">{{ $order->deposit_memo }}</code>
                        <p class="text-[11px] text-amber-300 mt-1">
                            You MUST include this Memo / Destination Tag when broadcasting your deposit on {{ $order->sourceNetwork->display_name }}.
                        </p>
                    </div>
                    @endif

                    <!-- One-Click Connected Wallet Sign & Send -->
                    <div class="pt-2 flex flex-col sm:flex-row gap-3">
                        <button id="payWithConnectedWalletBtn" type="button"
                            class="flex-1 py-3 px-4 rounded-xl bg-brand hover:bg-brand-hover text-xs md:text-sm font-heading font-semibold text-white transition cursor-pointer flex items-center justify-center gap-2">
                            <x-icon name="wallet" :size="18" />
                            <span>Send Deposit with Connected Wallet</span>
                        </button>
                    </div>
                    <p id="walletPaymentFeedback" class="hidden text-xs rounded-lg p-2.5"></p>
                </div>
            </div>

            <!-- Manual Deposit Transaction Hash Submission -->
            <div class="pt-5 border-t border-line">
                <label for="manualTxHashInput" class="block text-xs font-heading font-semibold uppercase tracking-wider text-ink-2 mb-1.5">
                    Sent manually from an external wallet? Paste origin transaction hash:
                </label>
                <form id="submitDepositTxForm" class="flex flex-col sm:flex-row gap-2">
                    <input id="manualTxHashInput" type="text"
                        value="{{ $order->source_tx_hash }}"
                        placeholder="Paste origin transaction hash (0x... or chain txid)"
                        class="flex-1 bg-surface-2 border border-line-2 rounded-lg px-3.5 py-2.5 text-xs md:text-sm text-ink font-mono placeholder:font-sans placeholder-ink-4 focus:outline-none focus:border-brand transition" />
                    <button type="submit"
                        class="px-5 py-2.5 rounded-full bg-field hover:bg-brand hover:text-white hover:border-brand border border-line-2 text-xs md:text-sm font-heading font-semibold text-ink transition cursor-pointer">
                        Submit Tx Hash
                    </button>
                </form>
                <p id="submitTxFeedback" class="hidden text-xs mt-2"></p>
            </div>
        </div>

        <!-- Failure / Refund Banner -->
        <div id="failureOrRefundBanner" class="{{ in_array($order->status, ['FAILED', 'REFUNDED', 'EXPIRED']) ? '' : 'hidden' }} p-5 rounded-2xl bg-rose-500/10 border border-rose-500/25 text-sm text-rose-300 space-y-2">
            <div class="font-heading font-semibold text-base text-rose-200">Swap Execution Notice</div>
            <p id="failureReasonText">{{ $order->failure_reason ?: 'This swap order did not complete.' }}</p>
            <div id="refundDetailsText" class="text-xs text-rose-200 tabular-nums">
                @if($order->refunded_amount)
                    Refunded Amount: {{ rtrim(rtrim((string) $order->refunded_amount, '0'), '.') }} {{ $order->sourceAsset->symbol }}
                @endif
            </div>
        </div>

        <!-- Execution Lifecycle Steps -->
        <div class="bg-surface border border-line rounded-2xl p-6 ">
            <h3 class="text-base font-heading font-semibold text-ink mb-4">Execution Lifecycle</h3>
            <div id="executionStepsContainer" class="space-y-3">
                @foreach($order->steps as $step)
                <div class="flex items-center justify-between p-3.5 rounded-lg bg-surface-2 border border-line"
                    data-step-number="{{ $step->step_number }}">
                    <div class="flex items-center gap-3">
                        <span class="step-badge w-7 h-7 rounded-md flex items-center justify-center text-xs font-heading font-semibold
                            {{ $step->status === 'COMPLETED' ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/35' : ($step->status === 'IN_PROGRESS' ? 'bg-amber-500/15 text-amber-300 border border-amber-500/35' : ($step->status === 'FAILED' ? 'bg-rose-500/15 text-rose-300 border border-rose-500/35' : 'bg-field text-ink-3 border border-line-2')) }}">
                            {{ $step->step_number }}
                        </span>
                        <div>
                            <div class="text-sm font-heading font-medium text-ink step-label">{{ $step->label }}</div>
                            <div class="text-xs text-ink-3 step-status-text">{{ $step->status }}</div>
                        </div>
                    </div>
                    <div class="step-tx-link text-xs">
                        @if($step->tx_hash && $step->explorer_url)
                            <a href="{{ $step->explorer_url }}" target="_blank" rel="noopener noreferrer" class="text-ink hover:underline font-mono">
                                View Tx &nearr;
                            </a>
                        @elseif($step->tx_hash)
                            <span class="font-mono text-ink-3">{{ \Illuminate\Support\Str::limit($step->tx_hash, 16) }}</span>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</main>
@endsection
