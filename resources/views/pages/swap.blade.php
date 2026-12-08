@extends('layout.master')

@section('content')
<main class="min-h-screen text-ink antialiased">

    <!-- =======================================================================
         HERO & SWAP EXECUTION TERMINAL SECTION
         Asymmetrical editorial composition: high-readability narrative + precision terminal
         ======================================================================= -->
    <section class="border-b border-line pt-12 pb-16 sm:pt-20 sm:pb-24 lg:pt-24 lg:pb-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-14 items-start">

                <!-- Left Column: Editorial Value Proposition & Specifications -->
                <div class="lg:col-span-5 flex flex-col justify-between">
                    
                    <div>
                        <!-- Calm Editorial Status Line -->
                        <div class="inline-flex items-center gap-2 text-xs text-ink-2 pb-3 border-b border-line mb-6 sm:mb-8">
                            <span class="font-medium text-ink">NEAR Intents solver network</span>
                            <span class="text-ink-4">/</span>
                            <span>Non-custodial routing</span>
                        </div>

                        <!-- Main Headline: Expressive, Editorial, Deliberate Font Weight -->
                        <h1 class="text-[40px] sm:text-[56px] lg:text-[64px] font-semibold text-ink leading-[1.02] tracking-[-0.045em]">
                            Cross-chain liquidity,
                            <span class="block text-gradient-brand pb-1">directly settled</span>
                        </h1>

                        <!-- Readable Narrative Body Text -->
                        <p class="text-base sm:text-lg text-ink-2 leading-relaxed mt-6 max-w-lg font-normal">
                            ZihuBridge coordinates non-custodial swaps across independent blockchains. Competitive intent solvers fulfill orders directly to your wallet with guaranteed minimum output and automated origin-chain refunds.
                        </p>

                        <!-- Primary Direct Action -->
                        <div class="flex flex-wrap items-center gap-4 mt-8">
                            <a href="#swapTerminalApp"
                                class="inline-flex items-center gap-2 px-6 py-3 btn-primary text-sm font-semibold cursor-pointer">
                                <span>Open Swap Terminal</span>
                                <ion-icon name="arrow-down-outline" class="text-xs"></ion-icon>
                            </a>
                            <a href="{{ route('swap.history') }}"
                                class="inline-flex items-center gap-1.5 text-sm font-medium text-ink hover:underline underline-offset-4 cursor-pointer">
                                <span>Swap Explorer &amp; History &rarr;</span>
                            </a>
                        </div>
                    </div>

                    <!-- Editorial Specifications Ledger (Unboxed Typographic Rhythm) -->
                    <div class="mt-12 pt-8 border-t border-line grid grid-cols-2 sm:grid-cols-3 gap-y-6 gap-x-8">
                        <div>
                            <div class="text-xs text-ink-4 font-normal">Execution Model</div>
                            <div class="text-sm font-medium text-ink mt-1">Intent Solvers (RFQ)</div>
                        </div>
                        <div>
                            <div class="text-xs text-ink-4 font-normal">Custody Risk</div>
                            <div class="text-sm font-medium text-ink mt-1">0% (Self-Custody)</div>
                        </div>
                        <div>
                            <div class="text-xs text-ink-4 font-normal">Slippage Guarantee</div>
                            <div class="text-sm font-medium text-ink mt-1">Locked Floor (<code class="text-xs font-mono">min_out</code>)</div>
                        </div>
                        <div>
                            <div class="text-xs text-ink-4 font-normal">Live Catalog</div>
                            <div class="text-sm font-medium text-ink mt-1"><span id="statActiveNetworks">--</span> Chains · <span id="statActiveAssets">--</span> Assets</div>
                        </div>
                        <div>
                            <div class="text-xs text-ink-4 font-normal">Platform Fee</div>
                            <div class="text-sm font-medium text-ink mt-1">1.0% Planned</div>
                        </div>
                        <div>
                            <div class="text-xs text-ink-4 font-normal">Refund Policy</div>
                            <div class="text-sm font-medium text-ink mt-1">Origin-Chain Automatic</div>
                        </div>
                    </div>

                    <!-- Minimal Clean Order UUID Lookup -->
                    <div class="mt-8 pt-6 border-t border-line">
                        <form id="quickTrackSwapForm" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            <label for="quickTrackSwapInput" class="text-xs text-ink-2 whitespace-nowrap">
                                Track an active order:
                            </label>
                            <div class="flex-1 flex gap-2">
                                <input id="quickTrackSwapInput" type="text"
                                    placeholder="Paste 36-char order UUID..."
                                    class="flex-1 bg-transparent border-b border-line-3 focus:border-brand py-1.5 px-1 text-xs sm:text-sm font-mono placeholder:font-sans text-ink placeholder-ink-5 focus:outline-none transition" />
                                <button type="submit"
                                    class="px-3 py-1.5 text-xs font-medium text-ink hover:bg-brand hover:text-white hover:border-brand rounded-full border border-line-3 transition cursor-pointer">
                                    Lookup &rarr;
                                </button>
                            </div>
                        </form>
                    </div>

                </div>

                <!-- Right Column: Focused, Dark Financial Swap Terminal -->
                <div class="lg:col-span-7">
                    <div id="swapTerminalApp" class="bg-surface text-ink border border-line rounded-2xl p-6 sm:p-8 shadow-2xl relative">

                        <!-- Terminal Title & Tactical Slippage Switch -->
                        <div class="flex flex-wrap items-center justify-between gap-4 pb-5 mb-5 border-b border-line">
                            <div>
                                <div>
                                    <h2 class="text-xl font-semibold tracking-tight text-ink font-heading">Swap</h2>
                                </div>
                                <p class="text-xs text-ink-4 mt-0.5 font-normal">NEAR Intents solver routing with locked minimum output floor</p>
                            </div>

                            <!-- Slippage Segmented Control -->
                            <div class="flex items-center gap-0.5 bg-well border border-line rounded-full p-1 text-xs">
                                <span class="text-ink-4 pl-2.5 pr-1 text-xs font-medium">Slippage</span>
                                <button type="button" data-slippage-bps="50"
                                    class="slippage-btn px-3 py-1 rounded-full text-ink-3 hover:text-ink transition text-xs font-medium tabular-nums cursor-pointer">0.5%</button>
                                <button type="button" data-slippage-bps="100"
                                    class="slippage-btn px-3 py-1 rounded-full bg-ink text-canvas font-semibold text-xs tabular-nums cursor-pointer">1.0%</button>
                                <button type="button" data-slippage-bps="200"
                                    class="slippage-btn px-3 py-1 rounded-full text-ink-3 hover:text-ink transition text-xs font-medium tabular-nums cursor-pointer">2.0%</button>
                            </div>
                        </div>

                        <!-- Source Asset Input Block -->
                        <div class="bg-well border border-transparent hover:border-line-2 transition rounded-2xl p-4 sm:p-5 space-y-3">
                            <div class="flex items-center justify-between text-xs text-ink-4">
                                <span class="font-medium text-ink-2">You Pay</span>
                                <span id="sourceAssetPriceLabel" class="tabular-nums text-xs text-ink-4"></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                                <div class="sm:col-span-6 flex flex-col gap-2">
                                    <label for="sourceNetworkSelect" class="sr-only">Source Network</label>
                                    <select id="sourceNetworkSelect"
                                        class="w-full bg-field border border-line-2 rounded-lg px-3 py-2 text-xs text-ink-1 focus:outline-none focus:border-brand font-medium">
                                        <option value="">Loading networks...</option>
                                    </select>
                                    <label for="sourceAssetSelect" class="sr-only">Source Asset</label>
                                    <select id="sourceAssetSelect"
                                        class="w-full bg-field border border-line-2 rounded-lg px-3 py-2.5 text-sm font-semibold text-ink focus:outline-none focus:border-brand">
                                        <option value="">Select token...</option>
                                    </select>
                                </div>

                                <div class="sm:col-span-6 text-right">
                                    <label for="swapAmountInput" class="sr-only">Input Amount</label>
                                    <input id="swapAmountInput" type="text" inputmode="decimal" value="1"
                                        placeholder="0.00"
                                        class="w-full bg-transparent text-right text-2xl sm:text-3xl tabular-nums text-ink placeholder-ink-5 focus:outline-none" />
                                    <div id="amountInUsdEstimate" class="text-right text-xs tabular-nums text-ink-4 mt-1"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Minimal Route Flip Action -->
                        <div class="flex justify-center -my-3 relative z-10">
                            <button id="flipSwapDirectionBtn" type="button" aria-label="Reverse swap direction"
                                class="w-8 h-8 rounded-full bg-field hover:bg-field-hover border border-line-2 text-ink-2 hover:text-ink flex items-center justify-center text-sm shadow-md transition cursor-pointer">
                                <ion-icon name="swap-vertical-outline"></ion-icon>
                            </button>
                        </div>

                        <!-- Destination Asset Input Block -->
                        <div class="bg-well border border-transparent hover:border-line-2 transition rounded-2xl p-4 sm:p-5 space-y-3">
                            <div class="flex items-center justify-between text-xs text-ink-4">
                                <span class="font-medium text-ink-2">You Receive (Estimated)</span>
                                <span id="destAssetPriceLabel" class="tabular-nums text-xs text-ink-4"></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                                <div class="sm:col-span-6 flex flex-col gap-2">
                                    <label for="destNetworkSelect" class="sr-only">Destination Network</label>
                                    <select id="destNetworkSelect"
                                        class="w-full bg-field border border-line-2 rounded-lg px-3 py-2 text-xs text-ink-1 focus:outline-none focus:border-brand font-medium">
                                        <option value="">Loading networks...</option>
                                    </select>
                                    <label for="destAssetSelect" class="sr-only">Destination Asset</label>
                                    <select id="destAssetSelect"
                                        class="w-full bg-field border border-line-2 rounded-lg px-3 py-2.5 text-sm font-semibold text-ink focus:outline-none focus:border-brand">
                                        <option value="">Select token...</option>
                                    </select>
                                </div>

                                <div class="sm:col-span-6 text-right">
                                    <label for="estimatedOutputInput" class="sr-only">Estimated Output Amount</label>
                                    <input id="estimatedOutputInput" type="text" readonly placeholder="0.00"
                                        class="w-full bg-transparent text-right text-2xl sm:text-3xl tabular-nums text-emerald-400 placeholder-ink-5 focus:outline-none" />
                                    <div id="amountOutUsdEstimate" class="text-right text-xs tabular-nums text-ink-4 mt-1"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Address Specifications (Integrated cleanly without box-nesting) -->
                        <div class="mt-5 pt-5 border-t border-line space-y-4 text-xs">
                            <!-- Destination Address -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="recipientAddressInput" class="text-ink-2 font-medium">
                                        Destination Recipient (<span id="recipientNetworkLabel" class="text-ink tabular-nums">Destination Chain</span>)
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <span id="recipientValidationBadge" class="tabular-nums text-xs"></span>
                                        <button type="button" data-copy-target="#recipientAddressInput"
                                            class="text-ink hover:text-ink-1 transition text-[11px] tabular-nums inline-flex items-center gap-1 cursor-pointer"
                                            title="Copy Destination Recipient Address">
                                            <ion-icon name="copy-outline" class="text-ink text-xs"></ion-icon>
                                            <span class="text-ink">Copy</span>
                                        </button>
                                    </div>
                                </div>
                                <input id="recipientAddressInput" type="text"
                                    placeholder="Enter destination wallet address"
                                    class="w-full bg-well border border-line rounded-lg px-3 py-2.5 text-xs sm:text-sm text-ink font-mono placeholder:font-sans placeholder-ink-5 focus:outline-none focus:border-brand selection:bg-brand selection:text-white" />
                            </div>

                            <!-- Optional Memo / Destination Tag -->
                            <div id="recipientMemoContainer" class="hidden">
                                <label for="recipientMemoInput" class="block text-ink-2 font-medium mb-1.5">
                                    Destination Memo / Tag (Mandatory for exchange deposits)
                                </label>
                                <input id="recipientMemoInput" type="text"
                                    placeholder="Required memo or numeric tag"
                                    class="w-full bg-well border border-line rounded-lg px-3 py-2 text-xs text-ink font-mono placeholder:font-sans placeholder-ink-5 focus:outline-none focus:border-brand selection:bg-brand selection:text-white" />
                            </div>

                            <!-- Origin Refund Address -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="refundAddressInput" class="text-ink-2 font-medium">
                                        Origin Refund Address (<span id="refundNetworkLabel" class="text-ink tabular-nums">Source Chain</span>)
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <button type="button" id="useConnectedWalletForRefundBtn"
                                            class="hidden text-ink-2 hover:text-ink underline cursor-pointer tabular-nums">
                                            Use Connected Wallet
                                        </button>
                                        <button type="button" data-copy-target="#refundAddressInput"
                                            class="text-ink hover:text-ink-1 transition text-[11px] tabular-nums inline-flex items-center gap-1 cursor-pointer"
                                            title="Copy Origin Refund Address">
                                            <ion-icon name="copy-outline" class="text-ink text-xs"></ion-icon>
                                            <span class="text-ink">Copy</span>
                                        </button>
                                    </div>
                                </div>
                                <input id="refundAddressInput" type="text"
                                    placeholder="Source address for automatic refund protection"
                                    class="w-full bg-well border border-line rounded-lg px-3 py-2.5 text-xs sm:text-sm text-ink font-mono placeholder:font-sans placeholder-ink-5 focus:outline-none focus:border-brand selection:bg-brand selection:text-white" />
                                <p id="refundValidationMessage" class="text-[11px] text-ink-4 mt-1 tabular-nums">
                                    Origin refund target if solver order exceeds slippage or expiration window.
                                </p>
                            </div>
                        </div>

                        <!-- Live Quote Line-Item Breakdown (Financial Receipt Style) -->
                        <div id="quoteDetailsCard" class="hidden mt-5 p-4 rounded-2xl bg-well border border-line text-xs space-y-2.5 tabular-nums">
                            <div class="flex items-center justify-between text-ink-5">
                                <span>Execution Provider</span>
                                <span id="quoteProviderBadge" class="text-ink font-medium"></span>
                            </div>
                            <div class="flex items-center justify-between text-ink-5">
                                <span>Exchange Rate</span>
                                <span id="quoteRateText" class="text-ink"></span>
                            </div>
                            <div class="flex items-center justify-between text-ink-5">
                                <span>Guaranteed Output Floor</span>
                                <span id="quoteMinOutText" class="text-emerald-400 font-medium"></span>
                            </div>
                            <div class="flex items-center justify-between text-ink-5">
                                <span>Platform Fee (Planned)</span>
                                <span id="quoteFeeText" class="text-ink"></span>
                            </div>
                            <div class="flex items-center justify-between text-ink-5">
                                <span>Estimated Settlement Time</span>
                                <span id="quoteEtaText" class="text-ink"></span>
                            </div>
                        </div>

                        <!-- Error Banner Alert -->
                        <div id="swapErrorBanner" class="hidden mt-4 p-3 rounded-lg bg-rose-950/80 border border-rose-800 text-xs text-rose-200 tabular-nums"></div>

                        <!-- Action Execution Buttons -->
                        <div class="mt-6 flex flex-col sm:flex-row gap-3">
                            <button id="refreshQuoteBtn" type="button"
                                class="sm:w-1/3 py-4 px-4 rounded-full bg-field hover:bg-field-hover text-sm font-semibold text-ink-1 transition border border-line-2 cursor-pointer">
                                Update Quote
                            </button>
                            <button id="initiateSwapBtn" type="button" disabled
                                class="sm:w-2/3 py-4 px-6 btn-primary disabled:opacity-40 disabled:cursor-not-allowed text-sm sm:text-base font-semibold text-white transition cursor-pointer">
                                Review &amp; Initiate Swap
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- =======================================================================
         SETTLEMENT COVERAGE & EXECUTION OVERVIEW
         Compact overview with representative network strip & expandable directory
         ======================================================================= -->
    <section id="networks" class="py-12 sm:py-16 border-b border-line">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Top Narrative & Provider Summary -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <div class="lg:col-span-7">
                    <span class="text-xs font-heading font-medium tracking-wide text-ink-3">01 / Settlement Coverage</span>
                    <h2 class="text-3xl sm:text-[40px] leading-tight font-semibold text-ink font-heading mt-1.5 tracking-tight">
                        Multi-Chain Coverage &amp; Provider Routing
                    </h2>
                    <p class="text-sm sm:text-base text-ink-2 mt-3 leading-relaxed font-normal">
                        ZihuBridge routes cross-chain swaps through <strong>NEAR Intents</strong> as its initial execution provider. Network coverage and asset pairs are loaded dynamically from live provider catalogs. Available routes and execution liquidity depend on market maker participation at the time of order placement.
                    </p>
                </div>

                <div class="lg:col-span-5 flex flex-col justify-between pt-1">
                    <div class="p-4 rounded-2xl bg-surface-2 border border-line text-xs text-ink-2 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-ink-4">Execution Provider</span>
                            <span class="font-medium text-ink">NEAR Intents</span>
                        </div>
                        <div class="flex items-center justify-between border-t border-line pt-2">
                            <span class="text-ink-4">Catalog Coverage</span>
                            <span class="font-medium text-ink">
                                <span id="coverageNetworksCount">--</span> Chains &bull; <span id="coverageAssetsCount">--</span> Indexed Assets
                            </span>
                        </div>
                        <div class="flex items-center justify-between border-t border-line pt-2">
                            <span class="text-ink-4">Liquidity Model</span>
                            <span class="text-ink-2">Dynamic solver routing (subject to quotes)</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Representative Networks Horizontal Strip -->
            <div class="mt-8 pt-6 border-t border-line">
                <div class="flex items-center justify-between mb-3 text-xs text-ink-4">
                    <span>Representative Networks</span>
                    <span class="hidden sm:inline">Select any network to set in terminal</span>
                </div>
                
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                    <button type="button" data-network-slug="ethereum" class="representative-net-btn p-3 rounded-lg bg-surface-2 hover:bg-field border border-line text-left transition cursor-pointer group">
                        <div class="font-medium text-xs sm:text-sm text-ink group-hover:text-ink">Ethereum</div>
                        <div class="text-[11px] text-ink-3 mt-0.5">EVM · Layer 1</div>
                    </button>
                    <button type="button" data-network-slug="arbitrum" class="representative-net-btn p-3 rounded-lg bg-surface-2 hover:bg-field border border-line text-left transition cursor-pointer group">
                        <div class="font-medium text-xs sm:text-sm text-ink group-hover:text-ink">Arbitrum</div>
                        <div class="text-[11px] text-ink-3 mt-0.5">EVM · Rollup</div>
                    </button>
                    <button type="button" data-network-slug="base" class="representative-net-btn p-3 rounded-lg bg-surface-2 hover:bg-field border border-line text-left transition cursor-pointer group">
                        <div class="font-medium text-xs sm:text-sm text-ink group-hover:text-ink">Base</div>
                        <div class="text-[11px] text-ink-3 mt-0.5">EVM · OP Stack</div>
                    </button>
                    <button type="button" data-network-slug="solana" class="representative-net-btn p-3 rounded-lg bg-surface-2 hover:bg-field border border-line text-left transition cursor-pointer group">
                        <div class="font-medium text-xs sm:text-sm text-ink group-hover:text-ink">Solana</div>
                        <div class="text-[11px] text-ink-3 mt-0.5">SVM · Non-EVM</div>
                    </button>
                    <button type="button" data-network-slug="stellar" class="representative-net-btn p-3 rounded-lg bg-surface-2 hover:bg-field border border-line text-left transition cursor-pointer group">
                        <div class="font-medium text-xs sm:text-sm text-ink group-hover:text-ink">Stellar</div>
                        <div class="text-[11px] text-ink-3 mt-0.5">Stellar Core</div>
                    </button>
                    <button type="button" data-network-slug="near" class="representative-net-btn p-3 rounded-lg bg-surface-2 hover:bg-field border border-line text-left transition cursor-pointer group">
                        <div class="font-medium text-xs sm:text-sm text-ink group-hover:text-ink">NEAR</div>
                        <div class="text-[11px] text-ink-3 mt-0.5">Settlement Hub</div>
                    </button>
                </div>
            </div>

            <!-- Action & Expandable Full Directory Toggle -->
            <div class="mt-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <button id="toggleNetworkDirectoryBtn" type="button"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full text-xs sm:text-sm font-medium text-ink bg-field hover:bg-brand hover:text-white hover:border-brand transition cursor-pointer border border-line-2">
                    <span id="toggleNetworkDirectoryText">Explore Full Network Directory</span>
                    <ion-icon name="chevron-down-outline" id="networkDirectoryChevron" class="text-xs transition-transform duration-200"></ion-icon>
                </button>
                <p class="text-xs text-ink-4">
                    Route availability is resolved dynamically via solver liquidity. Not all pairs are guaranteed active liquidity.
                </p>
            </div>

            <!-- Expandable Full Network Directory Panel (Uses Dynamic Provider Data) -->
            <div id="fullNetworkDirectoryPanel" class="hidden mt-8 pt-8 border-t border-line">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-base font-medium text-ink">Complete Supported Network Directory</h3>
                        <p class="text-xs text-ink-2 mt-0.5">Live catalog loaded dynamically from the NEAR Intents solver provider.</p>
                    </div>
                    <span class="text-xs font-sans text-ink-3">Select any network to set in terminal</span>
                </div>
                
                <div id="dynamicNetworksGrid">
                    <!-- Populated dynamically via JS from /api/v1/networks -->
                    <div class="py-6 text-center text-xs text-ink-4">
                        Loading active network directory from execution provider...
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- =======================================================================
         TOKEN DISCOVERY & CURATED ASSET DIRECTORY
         Spacious, authentic asset index + project listing application prospectus
         ======================================================================= -->
    <section id="token-discovery" class="py-16 sm:py-24 border-b border-line bg-surface-2">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10 pb-6 border-b border-line">
                <div class="max-w-2xl">
                    <span class="text-xs font-heading font-medium tracking-wide text-ink-3">02 / Platform Registry</span>
                    <h2 class="text-3xl sm:text-[40px] leading-tight font-semibold text-ink font-heading mt-2 tracking-tight">
                        Curated Asset Directory
                    </h2>
                    <p class="text-sm sm:text-base text-ink-2 mt-2 font-normal leading-relaxed">
                        Verified assets indexed across live solver pools. Directory registration confirms smart contract provenance and chain compatibility; live swaps depend on active market maker quotes.
                    </p>
                </div>

                <div class="text-xs text-ink-3 max-w-xs">
                    Listing in the directory does not imply universal swap availability without active market maker liquidity.
                </div>
            </div>

            <!-- Spacious Asset Directory List (Replaces cramped table) -->
            <div id="tokenDiscoveryTableBody" class="border-t border-line">
                <!-- Static Initial High-Readability Rows (Enhanced via JS dynamically) -->
                <div class="py-5 px-3 sm:px-4 border-b border-line flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-surface-2/50 transition group">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full bg-field border border-line-2 flex items-center justify-center font-semibold text-sm text-ink">
                            ETH
                        </div>
                        <div>
                            <div class="text-base font-semibold text-ink group-hover:text-ink">
                                Ethereum
                                <span class="text-xs tabular-nums font-normal text-ink-3 ml-1.5">ETH</span>
                            </div>
                            <div class="text-xs text-ink-2 mt-0.5">Ethereum (EVM) · Native Asset</div>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center justify-between md:justify-end gap-6 text-sm">
                        <div class="text-left md:text-right">
                            <div class="text-xs text-ink-4">Reference Price</div>
                            <div class="tabular-nums text-sm font-medium text-ink">Market Oracle Rate</div>
                        </div>

                        <div class="text-left md:text-right">
                            <div class="text-xs text-ink-4">Route Availability</div>
                            <div class="inline-flex items-center text-xs text-emerald-300 font-medium">
                                Active Solver Route
                            </div>
                        </div>

                        <a href="#swapTerminalApp" class="px-4 py-2 text-xs font-medium text-ink bg-field hover:bg-brand hover:text-white hover:border-brand rounded-full border border-line-2 transition cursor-pointer">
                            Select in Swap &rarr;
                        </a>
                    </div>
                </div>

                <div class="py-5 px-3 sm:px-4 border-b border-line flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-surface-2/50 transition group">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full bg-field border border-line-2 flex items-center justify-center font-semibold text-sm text-ink">
                            USDC
                        </div>
                        <div>
                            <div class="text-base font-semibold text-ink group-hover:text-ink">
                                USD Coin
                                <span class="text-xs tabular-nums font-normal text-ink-3 ml-1.5">USDC</span>
                            </div>
                            <div class="text-xs text-ink-2 mt-0.5">Arbitrum, Base, Ethereum, Solana · Stablecoin</div>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center justify-between md:justify-end gap-6 text-sm">
                        <div class="text-left md:text-right">
                            <div class="text-xs text-ink-4">Reference Price</div>
                            <div class="tabular-nums text-sm font-medium text-ink">$1.0000</div>
                        </div>

                        <div class="text-left md:text-right">
                            <div class="text-xs text-ink-4">Route Availability</div>
                            <div class="inline-flex items-center text-xs text-emerald-300 font-medium">
                                Active Solver Route
                            </div>
                        </div>

                        <a href="#swapTerminalApp" class="px-4 py-2 text-xs font-medium text-ink bg-field hover:bg-brand hover:text-white hover:border-brand rounded-full border border-line-2 transition cursor-pointer">
                            Select in Swap &rarr;
                        </a>
                    </div>
                </div>

                <div class="py-5 px-3 sm:px-4 border-b border-line flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-surface-2/50 transition group">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full bg-field border border-line-2 flex items-center justify-center font-semibold text-sm text-ink">
                            SOL
                        </div>
                        <div>
                            <div class="text-base font-semibold text-ink group-hover:text-ink">
                                Solana
                                <span class="text-xs tabular-nums font-normal text-ink-3 ml-1.5">SOL</span>
                            </div>
                            <div class="text-xs text-ink-2 mt-0.5">Solana (SVM) · Native Asset</div>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center justify-between md:justify-end gap-6 text-sm">
                        <div class="text-left md:text-right">
                            <div class="text-xs text-ink-4">Reference Price</div>
                            <div class="tabular-nums text-sm font-medium text-ink">Market Oracle Rate</div>
                        </div>

                        <div class="text-left md:text-right">
                            <div class="text-xs text-ink-4">Route Availability</div>
                            <div class="inline-flex items-center text-xs text-emerald-300 font-medium">
                                Active Solver Route
                            </div>
                        </div>

                        <a href="#swapTerminalApp" class="px-4 py-2 text-xs font-medium text-ink bg-field hover:bg-brand hover:text-white hover:border-brand rounded-full border border-line-2 transition cursor-pointer">
                            Select in Swap &rarr;
                        </a>
                    </div>
                </div>

                <div class="py-5 px-3 sm:px-4 border-b border-line flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-surface-2/50 transition group">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full bg-field border border-line-2 flex items-center justify-center font-semibold text-sm text-ink">
                            NEAR
                        </div>
                        <div>
                            <div class="text-base font-semibold text-ink group-hover:text-ink">
                                NEAR Protocol
                                <span class="text-xs tabular-nums font-normal text-ink-3 ml-1.5">WNEAR / NEAR</span>
                            </div>
                            <div class="text-xs text-ink-2 mt-0.5">NEAR Sharded PoS · Native Settlement Asset</div>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center justify-between md:justify-end gap-6 text-sm">
                        <div class="text-left md:text-right">
                            <div class="text-xs text-ink-4">Reference Price</div>
                            <div class="tabular-nums text-sm font-medium text-ink">Market Oracle Rate</div>
                        </div>

                        <div class="text-left md:text-right">
                            <div class="text-xs text-ink-4">Route Availability</div>
                            <div class="inline-flex items-center text-xs text-emerald-300 font-medium">
                                Active Solver Route
                            </div>
                        </div>

                        <a href="#swapTerminalApp" class="px-4 py-2 text-xs font-medium text-ink bg-field hover:bg-brand hover:text-white hover:border-brand rounded-full border border-line-2 transition cursor-pointer">
                            Select in Swap &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <!-- Project Listing Application Prospectus (Editorial Feature Block) -->
            <div class="mt-14 pt-10 border-t border-line grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-5">
                    <span class="text-xs font-heading font-medium tracking-wide text-ink-3">Token Issuers &amp; Protocols</span>
                    <h3 class="text-xl font-normal text-ink font-heading mt-1">Listing on ZihuBridge</h3>
                    <p class="text-sm text-ink-2 mt-3 leading-relaxed">
                        We are opening applications for token teams seeking verified cross-chain visibility. Projects gain multi-chain exposure without the smart contract risk of locked bridge pools.
                    </p>
                    <div class="mt-6">
                        <a href="{{ route('contact') }}"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-brand text-white text-xs sm:text-sm font-medium hover:bg-brand-hover transition cursor-pointer">
                            <span>Submit Token for Listing</span>
                            <ion-icon name="arrow-forward-outline" class="text-xs"></ion-icon>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-6 text-xs text-ink-2">
                    <div>
                        <div class="font-medium text-ink text-sm mb-1.5">01 / Provenance</div>
                        <p class="leading-relaxed">Verification of smart contract source code, deployment provenance, and underlying chain compatibility.</p>
                    </div>
                    <div>
                        <div class="font-medium text-ink text-sm mb-1.5">02 / Oracle Feeds</div>
                        <p class="leading-relaxed">Integration with reference price feeds to ensure reliable USD conversion metrics in the directory.</p>
                    </div>
                    <div>
                        <div class="font-medium text-ink text-sm mb-1.5">03 / Solver Routing</div>
                        <p class="leading-relaxed">Coordination with independent market makers on NEAR Intents to establish active quote liquidity.</p>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- =======================================================================
         TRUST, SETTLEMENT ARCHITECTURE & TRANSPARENCY
         Editorial treatise explaining non-custodial mechanics (No repeated cards)
         ======================================================================= -->
    <section class="py-16 sm:py-24 border-b border-line">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-start">
                
                <!-- Left Title Column -->
                <div class="lg:col-span-5">
                    <span class="text-xs font-heading font-medium tracking-wide text-ink-3">03 / Architecture &amp; Custody</span>
                    <h2 class="text-3xl sm:text-[40px] leading-tight font-semibold text-ink font-heading mt-2 tracking-tight">
                        How ZihuBridge Eliminates Bridge Custody Risk
                    </h2>
                    <p class="text-sm sm:text-base text-ink-2 mt-4 leading-relaxed font-normal">
                        Traditional cross-chain bridges pool hundreds of millions into monolithic smart contracts—creating vulnerable honeypots. ZihuBridge discards locked bridge contracts in favor of competitive intent solvers.
                    </p>

                    <div class="mt-8 p-5 rounded-2xl bg-surface-2 border border-line text-xs text-ink-2 space-y-2">
                        <div class="font-medium text-ink text-sm">Transparent Economic Terms:</div>
                        <p class="leading-relaxed">
                            Planned 1.0% protocol platform fee on completed swaps. Network gas fees are native to respective blockchains. Swaps are fulfilled by independent market makers in the NEAR Intents network.
                        </p>
                    </div>
                </div>

                <!-- Right Narrative Column (Unboxed, Line-Divided Tenets) -->
                <div class="lg:col-span-7 space-y-8">
                    
                    <div class="pb-8 border-b border-line">
                        <div class="text-xs font-heading font-medium tracking-wide text-ink-3 mb-1">01 / Non-Custodial Model</div>
                        <h3 class="text-lg font-medium text-ink font-heading">Zero Custody Risk</h3>
                        <p class="text-sm text-ink-2 mt-2 leading-relaxed">
                            ZihuBridge never controls your private keys, maintains omnibus custodian wallets, or holds speculative reserves. Funds transfer from your own wallet directly to a deterministic, single-use intent deposit address.
                        </p>
                    </div>

                    <div class="pb-8 border-b border-line">
                        <div class="text-xs font-heading font-medium tracking-wide text-ink-3 mb-1">02 / Execution Layer</div>
                        <h3 class="text-lg font-medium text-ink font-heading">NEAR Intents Solver Network</h3>
                        <p class="text-sm text-ink-2 mt-2 leading-relaxed">
                            When you request a quote, independent market makers compete off-chain to deliver the best exchange rate. Solvers take on the cross-chain transit risk and deliver native assets directly into your recipient wallet.
                        </p>
                    </div>

                    <div class="pb-8 border-b border-line">
                        <div class="text-xs font-heading font-medium tracking-wide text-ink-3 mb-1">03 / Slippage Enforcement</div>
                        <h3 class="text-lg font-medium text-ink font-heading">Guaranteed Minimum Output Floor</h3>
                        <p class="text-sm text-ink-2 mt-2 leading-relaxed">
                            Every quote locks in a mathematical minimum output threshold (<code class="font-mono text-xs text-ink">min_amount_out</code>). If market conditions deteriorate during execution, solvers are cryptographically barred from finalizing below your signed threshold.
                        </p>
                    </div>

                    <div>
                        <div class="text-xs font-heading font-medium tracking-wide text-ink-3 mb-1">04 / Failed Order Protection</div>
                        <h3 class="text-lg font-medium text-ink font-heading">Automated Origin-Chain Refunds</h3>
                        <p class="text-sm text-ink-2 mt-2 leading-relaxed">
                            If a solver fails to settle within the designated quote window, the protocol returns your original deposit directly back to your designated source-chain refund address. Your assets are never trapped in an unresponsive bridge.
                        </p>
                    </div>

                </div>

            </div>

        </div>
    </section>

</main>
@endsection
