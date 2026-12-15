/**
 * ZihuBridge Non-Custodial Cross-Chain Swap Frontend Application
 */

const STORAGE_KEYS = {
    WALLET: 'zihubridge_connected_wallet_v2',
    RECENT_SWAPS: 'zihubridge_recent_swaps_v2',
};

const appState = {
    networks: [],
    sourceAssets: [],
    destAssets: [],
    selectedSourceAsset: null,
    selectedDestAsset: null,
    slippageBps: 100,
    currentQuote: null,
    quoteDebounceTimer: null,
    wallet: loadSavedWallet(),
};

document.addEventListener('DOMContentLoaded', () => {
    initLayoutAndWalletModal();
    initQuickTrackForm();
    initCopyButtons();
    initExpandableNetworkDirectory();
    initRepresentativeNetworkButtons();

    if (document.getElementById('swapTerminalApp')) {
        initSwapTerminal();
    }

    if (document.getElementById('swapStatusPage')) {
        initSwapStatusTracker();
    }

    if (document.getElementById('swapHistoryPage')) {
        initSwapHistoryPage();
    }
});

/* ==========================================================================
   1. Non-Custodial Wallet Connection Manager
   ========================================================================== */

function loadSavedWallet() {
    try {
        const raw = localStorage.getItem(STORAGE_KEYS.WALLET);
        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
}

function saveWallet(walletData) {
    appState.wallet = walletData;
    try {
        if (walletData) {
            localStorage.setItem(STORAGE_KEYS.WALLET, JSON.stringify(walletData));
        } else {
            localStorage.removeItem(STORAGE_KEYS.WALLET);
        }
    } catch {
        // Ignore storage errors
    }
    renderWalletBadge();
}

function shortenAddress(addr) {
    if (!addr || addr.length < 12) return addr || '';
    return `${addr.slice(0, 6)}...${addr.slice(-4)}`;
}

function renderWalletBadge() {
    const badgeText = document.getElementById('connectedWalletBadgeText');
    const connectedCard = document.getElementById('walletConnectedCard');
    const providerNameEl = document.getElementById('walletConnectedProviderName');
    const addrDisplayEl = document.getElementById('walletConnectedAddressDisplay');
    const useConnectedRefundBtn = document.getElementById('useConnectedWalletForRefundBtn');
    const shortEl = document.querySelector('[data-wallet-short]');
    if (shortEl) {
        const a = appState.wallet?.address || '';
        shortEl.textContent = a ? `${a.slice(0, 4)}…${a.slice(-3)}` : 'Connect';
    }

    if (appState.wallet && appState.wallet.address) {
        if (badgeText) {
            badgeText.textContent = `${appState.wallet.providerLabel}: ${shortenAddress(appState.wallet.address)}`;
        }
        if (connectedCard) connectedCard.classList.remove('hidden');
        if (providerNameEl) providerNameEl.textContent = appState.wallet.providerLabel;
        if (addrDisplayEl) addrDisplayEl.textContent = appState.wallet.address;
        if (useConnectedRefundBtn) useConnectedRefundBtn.classList.remove('hidden');
    } else {
        if (badgeText) badgeText.textContent = 'Connect wallet';
        if (connectedCard) connectedCard.classList.add('hidden');
        if (useConnectedRefundBtn) useConnectedRefundBtn.classList.add('hidden');
    }
}

function initLayoutAndWalletModal() {
    renderWalletBadge();

    const mobileBtn = document.getElementById('mobileMenuBtn');
    const mobileDrawer = document.getElementById('mobileMenuDrawer');
    if (mobileBtn && mobileDrawer) {
        mobileBtn.addEventListener('click', () => {
            mobileDrawer.classList.toggle('hidden');
        });
    }

    const modal = document.getElementById('walletConnectModal');
    const openBtn = document.getElementById('openWalletModalBtn');
    const closeBtn = document.getElementById('closeWalletModalBtn');
    const disconnectBtn = document.getElementById('disconnectWalletBtn');
    const errorEl = document.getElementById('walletModalError');

    const closeModal = () => {
        if (!modal || modal.classList.contains('hidden')) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        if (openBtn) openBtn.focus();
    };

    if (openBtn && modal) {
        openBtn.addEventListener('click', () => {
            if (errorEl) errorEl.classList.add('hidden');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            if (closeBtn) closeBtn.focus();
        });
    }

    if (closeBtn && modal) {
        closeBtn.addEventListener('click', closeModal);
    }

    if (modal) {
        // Click on the dark backdrop (outside the dialog card) closes it.
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModal();
        });
    }

    if (disconnectBtn) {
        disconnectBtn.addEventListener('click', () => {
            saveWallet(null);
        });
    }

    document.querySelectorAll('[data-wallet-connect]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const type = btn.getAttribute('data-wallet-connect');
            if (errorEl) errorEl.classList.add('hidden');

            try {
                if (type === 'evm') {
                    await connectEvmWallet();
                } else if (type === 'solana') {
                    await connectSolanaWallet();
                } else if (type === 'stellar') {
                    await connectStellarWallet();
                }

                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }

                autoPopulateWalletAddresses();
            } catch (err) {
                if (errorEl) {
                    errorEl.textContent = err.message || 'Failed to connect wallet.';
                    errorEl.classList.remove('hidden');
                }
            }
        });
    });
}

async function connectEvmWallet() {
    if (!window.ethereum) {
        throw new Error('No EVM wallet extension detected (install MetaMask, Rabby, or Coinbase Wallet).');
    }
    const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
    if (!accounts || !accounts.length) {
        throw new Error('No account returned by EVM wallet.');
    }
    saveWallet({
        family: 'evm',
        providerLabel: 'EVM Wallet',
        address: accounts[0],
    });
}

async function connectSolanaWallet() {
    const provider = window.solana || (window.phantom && window.phantom.solana);
    if (!provider) {
        throw new Error('No Solana wallet detected (install Phantom or Solflare).');
    }
    const resp = await provider.connect();
    const pubKey = resp?.publicKey?.toString() || provider.publicKey?.toString();
    if (!pubKey) {
        throw new Error('Could not read Solana public key.');
    }
    saveWallet({
        family: 'solana',
        providerLabel: 'Solana',
        address: pubKey,
    });
}

async function connectStellarWallet() {
    if (!window.freighterApi) {
        throw new Error('Freighter wallet extension not detected.');
    }
    const allowed = await window.freighterApi.setAllowed();
    if (!allowed) {
        throw new Error('Freighter access was declined.');
    }
    const pubKeyResp = await window.freighterApi.getPublicKey();
    const address = typeof pubKeyResp === 'string' ? pubKeyResp : pubKeyResp?.publicKey;
    if (!address) {
        throw new Error('Unable to retrieve Stellar address from Freighter.');
    }
    saveWallet({
        family: 'stellar',
        providerLabel: 'Freighter',
        address,
    });
}

function autoPopulateWalletAddresses() {
    if (!appState.wallet) return;

    const refundInput = document.getElementById('refundAddressInput');
    const recipientInput = document.getElementById('recipientAddressInput');
    const walletAddr = (appState.wallet.address || '').trim();

    if (refundInput && appState.selectedSourceAsset) {
        const currentVal = refundInput.value.trim();
        const matchesFamily = appState.selectedSourceAsset.chain_family === appState.wallet.family;
        if (!currentVal && matchesFamily) {
            refundInput.value = walletAddr;
        } else if (currentVal === walletAddr && !matchesFamily) {
            refundInput.value = '';
        }
    }

    if (recipientInput && appState.selectedDestAsset) {
        const currentVal = recipientInput.value.trim();
        const matchesFamily = appState.selectedDestAsset.chain_family === appState.wallet.family;
        if (!currentVal && matchesFamily) {
            recipientInput.value = walletAddr;
        } else if (currentVal === walletAddr && !matchesFamily) {
            recipientInput.value = '';
        }
    }
}

/* ==========================================================================
   2. Cross-Chain Swap Terminal (/ and /swap)
   ========================================================================== */

async function initSwapTerminal() {
    const sourceNetSelect = document.getElementById('sourceNetworkSelect');
    const destNetSelect = document.getElementById('destNetworkSelect');
    const sourceAssetSelect = document.getElementById('sourceAssetSelect');
    const destAssetSelect = document.getElementById('destAssetSelect');
    const amountInput = document.getElementById('swapAmountInput');
    const flipBtn = document.getElementById('flipSwapDirectionBtn');
    const refreshQuoteBtn = document.getElementById('refreshQuoteBtn');
    const initiateSwapBtn = document.getElementById('initiateSwapBtn');
    const recipientInput = document.getElementById('recipientAddressInput');
    const refundInput = document.getElementById('refundAddressInput');
    const useConnectedRefundBtn = document.getElementById('useConnectedWalletForRefundBtn');

    document.querySelectorAll('.slippage-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            appState.slippageBps = parseInt(btn.getAttribute('data-slippage-bps') || '100', 10);
            document.querySelectorAll('.slippage-btn').forEach((b) => {
                b.className = 'slippage-btn px-3 py-1 rounded-full text-ink-3 hover:text-ink transition text-xs font-medium tabular-nums cursor-pointer';
            });
            btn.className = 'slippage-btn px-3 py-1 rounded-full bg-ink text-canvas font-semibold text-xs tabular-nums cursor-pointer';
            scheduleQuoteRefresh();
        });
    });

    if (useConnectedRefundBtn && refundInput) {
        useConnectedRefundBtn.addEventListener('click', () => {
            if (appState.wallet?.address) {
                refundInput.value = appState.wallet.address;
                validateAddressField('refund');
            }
        });
    }

    try {
        const netRes = await fetchJson('/api/v1/networks');
        appState.networks = (netRes.data || []).sort(
            (a, b) => (a.display_name || '').localeCompare(b.display_name || '', undefined, { sensitivity: 'base' })
        );

        const totalNetworksEl = document.getElementById('statActiveNetworks');
        const totalAssetsEl = document.getElementById('statActiveAssets');
        const coverageNetworksEl = document.getElementById('coverageNetworksCount');
        const coverageAssetsEl = document.getElementById('coverageAssetsCount');
        const sumAssets = appState.networks.reduce((acc, n) => acc + (n.active_assets_count || 0), 0);

        if (totalNetworksEl) totalNetworksEl.textContent = String(appState.networks.length);
        if (totalAssetsEl) totalAssetsEl.textContent = String(sumAssets);
        if (coverageNetworksEl) coverageNetworksEl.textContent = String(appState.networks.length);
        if (coverageAssetsEl) coverageAssetsEl.textContent = String(sumAssets);

        if (!appState.networks.length) {
            showSwapError('No supported networks are currently available in the catalog.');
            return;
        }

        // Pair landing pages (/swap/btc-to-usdt) preselect their pair via data-* on #swapTerminalApp.
        const pairPreset = document.getElementById('swapTerminalApp')?.dataset || {};
        const presetIndex = (slug) => (slug ? appState.networks.findIndex((n) => n.slug === slug) : -1);
        const presetSourceIndex = presetIndex(pairPreset.sourceNetwork);
        const presetDestIndex = presetIndex(pairPreset.destNetwork);

        // Homepage default: ETH (Ethereum) -> BTC (Bitcoin), a pair that is always routable.
        // Falls back to the first network that has quotable coins.
        const firstAvailable = (exclude = -1) => {
            const i = appState.networks.findIndex((n, idx) => idx !== exclude && n.available !== false);
            return i === -1 ? 0 : i;
        };
        const pickDefault = (slug, exclude = -1) => {
            const i = appState.networks.findIndex((n) => n.slug === slug && n.available !== false);
            return i !== -1 ? i : firstAvailable(exclude);
        };
        const defaultSourceIndex = presetSourceIndex !== -1 ? presetSourceIndex : pickDefault('eth');
        const defaultDestIndex = presetDestIndex !== -1 ? presetDestIndex : pickDefault('btc', defaultSourceIndex);
        const noPreset = presetSourceIndex === -1 && presetDestIndex === -1;

        populateNetworkSelect(sourceNetSelect, appState.networks, defaultSourceIndex !== -1 ? defaultSourceIndex : 0);
        populateNetworkSelect(
            destNetSelect,
            appState.networks,
            defaultDestIndex !== -1 && defaultDestIndex !== defaultSourceIndex ? defaultDestIndex : (appState.networks.length > 1 ? 1 : 0)
        );

        renderDynamicNetworksGrid(appState.networks);
        renderDynamicTokenDiscoveryTable();

        await loadAssetsForSide('source', sourceNetSelect.value, null, presetSourceIndex !== -1 ? pairPreset.sourceSymbol : (noPreset ? 'ETH' : null));
        await loadAssetsForSide('dest', destNetSelect.value, null, presetDestIndex !== -1 ? pairPreset.destSymbol : (noPreset ? 'BTC' : null));

        await requestLiveQuote();
    } catch (err) {
        showSwapError(err.message || 'Failed to load supported networks and assets.');
    }

    sourceNetSelect.addEventListener('change', async () => {
        setNetworkSelectLogo('sourceNetworkLogo', 'sourceNetworkSelect');
        await loadAssetsForSide('source', sourceNetSelect.value);
        scheduleQuoteRefresh();
    });

    destNetSelect.addEventListener('change', async () => {
        setNetworkSelectLogo('destNetworkLogo', 'destNetworkSelect');
        await loadAssetsForSide('dest', destNetSelect.value);
        scheduleQuoteRefresh();
    });

    sourceAssetSelect.addEventListener('change', () => {
        const id = parseInt(sourceAssetSelect.value, 10);
        appState.selectedSourceAsset = appState.sourceAssets.find((a) => a.id === id) || null;
        updateSelectedAssetLabels();
        scheduleQuoteRefresh();
    });

    destAssetSelect.addEventListener('change', () => {
        const id = parseInt(destAssetSelect.value, 10);
        appState.selectedDestAsset = appState.destAssets.find((a) => a.id === id) || null;
        updateSelectedAssetLabels();
        if (recipientInput && recipientInput.value.trim()) {
            validateAddressField('recipient');
        }
        scheduleQuoteRefresh();
    });

    amountInput.addEventListener('input', () => {
        scheduleQuoteRefresh();
    });

    if (flipBtn) {
        flipBtn.addEventListener('click', async () => {
            const prevSourceNet = sourceNetSelect.value;
            const prevDestNet = destNetSelect.value;
            const prevSourceAssetId = sourceAssetSelect.value;
            const prevDestAssetId = destAssetSelect.value;

            sourceNetSelect.value = prevDestNet;
            destNetSelect.value = prevSourceNet;

            await loadAssetsForSide('source', sourceNetSelect.value, parseInt(prevDestAssetId, 10));
            await loadAssetsForSide('dest', destNetSelect.value, parseInt(prevSourceAssetId, 10));
            await requestLiveQuote();
        });
    }

    if (recipientInput) {
        recipientInput.addEventListener('blur', async () => {
            const ok = await validateAddressField('recipient');
            if (ok && recipientInput.value.trim()) {
                scheduleQuoteRefresh();
            }
        });
        recipientInput.addEventListener('input', () => {
            clearTimeout(window._recipTimer);
            window._recipTimer = setTimeout(async () => {
                const ok = await validateAddressField('recipient');
                if (ok && recipientInput.value.trim()) {
                    scheduleQuoteRefresh();
                }
            }, 300);
        });
    }

    if (refundInput) {
        refundInput.addEventListener('blur', async () => {
            const ok = await validateAddressField('refund');
            if (ok && refundInput.value.trim()) {
                scheduleQuoteRefresh();
            }
        });
        refundInput.addEventListener('input', () => {
            clearTimeout(window._refTimer);
            window._refTimer = setTimeout(() => validateAddressField('refund'), 250);
        });
    }

    if (refreshQuoteBtn) {
        refreshQuoteBtn.addEventListener('click', () => requestLiveQuote());
    }

    if (initiateSwapBtn) {
        initiateSwapBtn.addEventListener('click', () => handleInitiateSwap());
    }
}

const isNarrowScreen = () => !!(window.matchMedia && window.matchMedia('(max-width: 640px)').matches);

function populateNetworkSelect(selectEl, networks, defaultIndex = 0) {
    selectEl.innerHTML = '';
    const narrow = isNarrowScreen();
    networks.forEach((net, idx) => {
        const opt = document.createElement('option');
        opt.value = net.slug;
        const count = net.available_assets_count ?? net.active_assets_count ?? 0;
        // Coin count only on wider screens; on phones it cut the network name ("Base (22").
        opt.textContent = net.available === false
            ? `${net.display_name} (unavailable)`
            : (narrow ? net.display_name : `${net.display_name} (${count})`);
        opt.title = `${net.display_name}: ${count} coin${count === 1 ? '' : 's'}`;
        if (idx === defaultIndex) opt.selected = true;
        selectEl.appendChild(opt);
    });
}

function assetIsAvailable(asset) {
    return !!asset && asset.available !== false;
}

function unavailableMessage(asset) {
    return `${asset.symbol} on ${asset.network_name || asset.network_slug} is temporarily unavailable (a liquidity provider is down). Please pick another coin or try again later.`;
}

async function loadAssetsForSide(side, networkSlug, preferredAssetId = null, preferredSymbol = null) {
    const selectEl = document.getElementById(side === 'source' ? 'sourceAssetSelect' : 'destAssetSelect');
    if (!selectEl || !networkSlug) return;

    selectEl.innerHTML = '<option value="">Loading tokens...</option>';
    const res = await fetchJson(`/api/v1/assets?network=${encodeURIComponent(networkSlug)}`);
    const assets = (res.data || []).sort((a, b) => {
        const symA = (a.symbol || '').toUpperCase();
        const symB = (b.symbol || '').toUpperCase();
        if (symA !== symB) {
            return symA.localeCompare(symB);
        }
        return (a.display_name || '').localeCompare(b.display_name || '');
    });

    if (side === 'source') {
        appState.sourceAssets = assets;
    } else {
        appState.destAssets = assets;
    }

    let defaultAssetId = preferredAssetId;
    if (!defaultAssetId && preferredSymbol) {
        const wanted = String(preferredSymbol).toUpperCase();
        const matches = assets.filter((a) => (a.symbol || '').toUpperCase() === wanted);
        const pick = matches.find((a) => assetIsAvailable(a) && !/deprecated/i.test(a.display_name || ''))
            || matches.find((a) => !/deprecated/i.test(a.display_name || ''))
            || matches[0];
        if (pick) defaultAssetId = pick.id;
    }
    if (!defaultAssetId && assets.length) {
        const usable = assets.filter(assetIsAvailable);
        const pool = usable.length ? usable : assets;
        const preferred =
            pool.find((a) => a.is_native) ||
            pool.find((a) => ['USDC', 'USDT', 'WNEAR', 'ETH', 'SOL', 'BTC'].includes((a.symbol || '').toUpperCase())) ||
            pool[0];
        defaultAssetId = preferred.id;
    }

    selectEl.innerHTML = '';
    const narrow = isNarrowScreen();
    assets.forEach((asset) => {
        const opt = document.createElement('option');
        opt.value = String(asset.id);
        const label = narrow ? asset.symbol : `${asset.symbol} — ${asset.display_name}`;
        // Unavailable coins stay visible (they come back when the provider is up) but cannot be picked.
        opt.textContent = assetIsAvailable(asset) ? label : `${asset.symbol} (unavailable)`;
        opt.title = `${asset.symbol} — ${asset.display_name}`;
        if (!assetIsAvailable(asset) && asset.id !== defaultAssetId) opt.disabled = true;
        if (defaultAssetId && asset.id === defaultAssetId) {
            opt.selected = true;
        }
        selectEl.appendChild(opt);
    });

    const selectedId = parseInt(selectEl.value, 10);
    if (side === 'source') {
        appState.selectedSourceAsset = assets.find((a) => a.id === selectedId) || null;
    } else {
        appState.selectedDestAsset = assets.find((a) => a.id === selectedId) || null;
    }

    updateSelectedAssetLabels();
    autoPopulateWalletAddresses();

    if (side === 'dest') {
        const recipInput = document.getElementById('recipientAddressInput');
        if (recipInput && recipInput.value.trim()) {
            validateAddressField('recipient');
        }
    }
}

function updateSelectedAssetLabels() {
    const srcPriceEl = document.getElementById('sourceAssetPriceLabel');
    const dstPriceEl = document.getElementById('destAssetPriceLabel');
    const recNetLabel = document.getElementById('recipientNetworkLabel');
    const refNetLabel = document.getElementById('refundNetworkLabel');
    const memoContainer = document.getElementById('recipientMemoContainer');

    if (srcPriceEl) {
        srcPriceEl.textContent = appState.selectedSourceAsset?.current_price_usd
            ? `1 ${appState.selectedSourceAsset.symbol} ≈ $${parseFloat(appState.selectedSourceAsset.current_price_usd).toFixed(4)}`
            : '';
    }

    if (dstPriceEl) {
        dstPriceEl.textContent = appState.selectedDestAsset?.current_price_usd
            ? `1 ${appState.selectedDestAsset.symbol} ≈ $${parseFloat(appState.selectedDestAsset.current_price_usd).toFixed(4)}`
            : '';
    }

    if (recNetLabel && appState.selectedDestAsset) {
        recNetLabel.textContent = appState.selectedDestAsset.network_name;
    }

    if (refNetLabel && appState.selectedSourceAsset) {
        refNetLabel.textContent = appState.selectedSourceAsset.network_name;
    }

    setSelectLogo('sourceAssetLogo', 'sourceAssetSelect', appState.selectedSourceAsset);
    setSelectLogo('destAssetLogo', 'destAssetSelect', appState.selectedDestAsset);
    setNetworkSelectLogo('sourceNetworkLogo', 'sourceNetworkSelect');
    setNetworkSelectLogo('destNetworkLogo', 'destNetworkSelect');

    if (memoContainer) {
        if (appState.selectedDestAsset?.requires_memo_or_tag) {
            memoContainer.classList.remove('hidden');
        } else {
            memoContainer.classList.add('hidden');
        }
    }
}

function scheduleQuoteRefresh() {
    if (appState.quoteDebounceTimer) {
        clearTimeout(appState.quoteDebounceTimer);
    }
    appState.quoteDebounceTimer = setTimeout(() => {
        requestLiveQuote();
    }, 450);
}

async function requestLiveQuote() {
    const amountInput = document.getElementById('swapAmountInput');
    const outputInput = document.getElementById('estimatedOutputInput');
    const quoteCard = document.getElementById('quoteDetailsCard');
    const initiateBtn = document.getElementById('initiateSwapBtn');

    hideSwapError();

    if (!appState.selectedSourceAsset || !appState.selectedDestAsset) {
        return;
    }

    if (appState.selectedSourceAsset.id === appState.selectedDestAsset.id) {
        showSwapError('Please select two different assets to swap.');
        if (initiateBtn) initiateBtn.disabled = true;
        return;
    }

    const blocked = [appState.selectedSourceAsset, appState.selectedDestAsset].find((a) => !assetIsAvailable(a));
    if (blocked) {
        appState.currentQuote = null;
        if (outputInput) outputInput.value = '';
        if (quoteCard) quoteCard.classList.add('hidden');
        if (initiateBtn) initiateBtn.disabled = true;
        showSwapError(unavailableMessage(blocked));
        return;
    }

    const amount = (amountInput?.value || '').trim();
    if (!amount || isNaN(Number(amount)) || Number(amount) <= 0) {
        if (outputInput) outputInput.value = '';
        if (quoteCard) quoteCard.classList.add('hidden');
        if (initiateBtn) initiateBtn.disabled = true;
        return;
    }

    if (outputInput) outputInput.value = '...';
    if (initiateBtn) initiateBtn.disabled = true;
    const requestId = (appState.quoteRequestId = (appState.quoteRequestId || 0) + 1);

    try {
        const recipientAddr = document.getElementById('recipientAddressInput')?.value.trim() || null;
        const refundAddr = document.getElementById('refundAddressInput')?.value.trim() || null;

        const res = await fetchJson('/api/v1/quotes', {
            method: 'POST',
            body: JSON.stringify({
                source_asset_id: appState.selectedSourceAsset.id,
                destination_asset_id: appState.selectedDestAsset.id,
                amount,
                slippage_bps: appState.slippageBps,
                recipient_address: recipientAddr,
                refund_address: refundAddr,
            }),
        });

        // A newer request (user kept typing) wins; ignore stale answers.
        if (requestId !== appState.quoteRequestId) return;

        const quote = res.data;
        appState.currentQuote = quote;

        if (outputInput) {
            outputInput.value = formatAmount(quote.expected_amount_out);
            outputInput.title = quote.expected_amount_out;
        }

        const inUsdEl = document.getElementById('amountInUsdEstimate');
        const outUsdEl = document.getElementById('amountOutUsdEstimate');
        if (inUsdEl) inUsdEl.textContent = quote.amount_in_usd ? `≈ $${quote.amount_in_usd}` : '';
        if (outUsdEl) outUsdEl.textContent = quote.amount_out_usd ? `≈ $${quote.amount_out_usd}` : '';

        if (quoteCard) {
            quoteCard.classList.remove('hidden');
            document.getElementById('quoteProviderBadge').textContent = quote.provider.display_name;
            document.getElementById('quoteRateText').textContent =
                `1 ${quote.source_asset.symbol} = ${formatAmount(quote.exchange_rate)} ${quote.destination_asset.symbol}`;
            const minEl = document.getElementById('quoteMinOutText');
            minEl.textContent = `${formatAmount(quote.min_amount_out)} ${quote.destination_asset.symbol}`;
            minEl.title = `${quote.min_amount_out} ${quote.destination_asset.symbol}`;
            document.getElementById('quoteFeeText').textContent =
                `${Number((quote.platform_fee_bps / 100).toFixed(2))}%`;
            document.getElementById('quoteEtaText').textContent =
                formatEta(quote.estimated_duration_seconds || 30);
        }

        if (initiateBtn) initiateBtn.disabled = false;
    } catch (err) {
        if (requestId !== appState.quoteRequestId) return;
        appState.currentQuote = null;
        if (outputInput) outputInput.value = '';
        if (quoteCard) quoteCard.classList.add('hidden');

        const msg = err.message || 'Unable to fetch quote for this pair.';
        const recipientAddr = document.getElementById('recipientAddressInput')?.value.trim() || '';
        const refundAddr = document.getElementById('refundAddressInput')?.value.trim() || '';

        if (
            (!refundAddr && /refundTo|refund address/i.test(msg)) ||
            (!recipientAddr && /recipient|destination address|trustline/i.test(msg))
        ) {
            return;
        }

        showSwapError(msg);
    }
}

// Same address + network is validated once; parallel callers (blur + click) share one request.
const addressCheckCache = new Map();

function checkAddress(payload) {
    const key = `${payload.network_slug}|${payload.asset_id || ''}|${payload.address}`;
    const cached = addressCheckCache.get(key);
    // Re-check after 30s (e.g. user added a Stellar trustline meanwhile).
    if (cached && Date.now() - cached.at > 30000) addressCheckCache.delete(key);
    if (!addressCheckCache.has(key)) {
        const p = fetchJson('/api/v1/addresses/validate', {
            method: 'POST',
            body: JSON.stringify(payload),
        }).catch((err) => {
            addressCheckCache.delete(key); // network errors can be retried
            throw err;
        });
        addressCheckCache.set(key, { p, at: Date.now() });
    }
    return addressCheckCache.get(key).p;
}

async function validateAddressField(type) {
    const isRecipient = type === 'recipient';
    const asset = isRecipient ? appState.selectedDestAsset : appState.selectedSourceAsset;
    const inputEl = document.getElementById(isRecipient ? 'recipientAddressInput' : 'refundAddressInput');
    const badgeEl = document.getElementById(isRecipient ? 'recipientValidationBadge' : 'refundValidationMessage');

    if (!asset || !inputEl || !inputEl.value.trim()) {
        if (inputEl) inputEl.classList.remove('border-rose-500', 'border-emerald-500');
        if (badgeEl && isRecipient) badgeEl.textContent = '';
        return true;
    }

    try {
        const payload = {
            network_slug: asset.network_slug,
            address: inputEl.value.trim(),
        };
        if (isRecipient && asset.id) {
            payload.asset_id = asset.id;
        }

        const res = await checkAddress(payload);

        if (badgeEl) {
            const cleanMsg = res.message ? res.message.replace(/^[✗✕✖xX✓✔]\s*/, '').trim() : '';
            badgeEl.textContent = res.valid ? 'Valid address' : (cleanMsg || 'Invalid address');
            badgeEl.className = res.valid ? 'text-xs text-emerald-400 tabular-nums' : 'text-xs text-rose-400 tabular-nums';
        }

        if (res.valid) {
            inputEl.classList.remove('border-rose-500');
            inputEl.classList.add('border-line');
        } else {
            inputEl.classList.add('border-rose-500');
            inputEl.classList.remove('border-line');
        }

        return Boolean(res.valid);
    } catch (err) {
        if (badgeEl) {
            const raw = err.message || 'Invalid address';
            badgeEl.textContent = raw.replace(/^[✗✕✖xX✓✔]\s*/, '').trim();
            badgeEl.className = 'text-xs text-rose-400 tabular-nums';
        }
        inputEl.classList.add('border-rose-500');
        inputEl.classList.remove('border-line');
        return false;
    }
}

async function handleInitiateSwap() {
    hideSwapError();

    if (!appState.currentQuote) {
        showSwapError('Please request a live quote first.');
        return;
    }

    const recipientAddress = document.getElementById('recipientAddressInput')?.value.trim() || '';
    const recipientMemo = document.getElementById('recipientMemoInput')?.value.trim() || '';
    const refundAddress = document.getElementById('refundAddressInput')?.value.trim() || '';

    // Check fields top to bottom: recipient first, then refund.
    if (!recipientAddress) {
        showSwapError('Please enter the address where you want to receive your coins.');
        document.getElementById('recipientAddressInput')?.focus();
        return;
    }

    const recipientOk = await validateAddressField('recipient');
    if (!recipientOk) {
        const badge = document.getElementById('recipientValidationBadge');
        const net = appState.selectedDestAsset?.network_name || 'destination';
        showSwapError(badge?.textContent ? `Recipient address: ${badge.textContent.trim()}` : `Recipient address is not a valid ${net} address.`);
        document.getElementById('recipientAddressInput')?.focus();
        return;
    }

    if (!refundAddress) {
        showSwapError('Please enter your refund address on the source chain (used only if the swap cannot be completed).');
        document.getElementById('refundAddressInput')?.focus();
        return;
    }

    const refundOk = await validateAddressField('refund');
    if (!refundOk) {
        showSwapError('Origin refund wallet address is invalid. Please check the address format and checksum.');
        return;
    }

    const initiateBtn = document.getElementById('initiateSwapBtn');
    const originalLabel = initiateBtn.textContent;
    initiateBtn.disabled = true;
    initiateBtn.textContent = 'Locking Intent & Generating Deposit Address...';

    try {
        const res = await fetchJson('/api/v1/swaps', {
            method: 'POST',
            body: JSON.stringify({
                quote_uuid: appState.currentQuote.quote_uuid,
                recipient_address: recipientAddress,
                recipient_memo: recipientMemo || null,
                refund_address: refundAddress,
                connected_wallet_address: appState.wallet?.address || null,
            }),
        });

        const order = res.data;
        saveSwapUuidToLocalHistory(order.swap_uuid);
        window.location.href = order.tracking_url || `/swap/${order.swap_uuid}`;
    } catch (err) {
        showSwapError(err.message || 'Failed to initiate swap.');
        initiateBtn.disabled = false;
        initiateBtn.textContent = originalLabel;
    }
}

function showSwapError(message) {
    const el = document.getElementById('swapErrorBanner');
    if (el) {
        el.textContent = message;
        el.classList.remove('hidden');
    }
}

function hideSwapError() {
    const el = document.getElementById('swapErrorBanner');
    if (el) {
        el.textContent = '';
        el.classList.add('hidden');
    }
}

function initExpandableNetworkDirectory() {
    const toggleBtn = document.getElementById('toggleNetworkDirectoryBtn');
    const panel = document.getElementById('fullNetworkDirectoryPanel');
    const chevron = document.getElementById('networkDirectoryChevron');
    const toggleText = document.getElementById('toggleNetworkDirectoryText');

    if (toggleBtn && panel) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = panel.classList.contains('hidden');
            if (isHidden) {
                panel.classList.remove('hidden');
                if (chevron) chevron.style.transform = 'rotate(180deg)';
                if (toggleText) toggleText.textContent = 'Hide Full Network Directory';
            } else {
                panel.classList.add('hidden');
                if (chevron) chevron.style.transform = 'rotate(0deg)';
                if (toggleText) toggleText.textContent = 'Explore Full Network Directory';
            }
        });
    }
}

function initRepresentativeNetworkButtons() {
    document.querySelectorAll('.representative-net-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const slug = btn.getAttribute('data-network-slug');
            const sourceNetSelect = document.getElementById('sourceNetworkSelect');
            if (sourceNetSelect && slug) {
                sourceNetSelect.value = slug;
                await loadAssetsForSide('source', slug);
                scheduleQuoteRefresh();
                const terminal = document.getElementById('swapTerminalApp');
                if (terminal) {
                    terminal.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        });
    });
}

function renderDynamicNetworksGrid(networks) {
    const container = document.getElementById('dynamicNetworksGrid');
    if (!container || !networks || !networks.length) return;

    container.innerHTML = `
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            ${networks.map((net) => {
                const family = (net.chain_family || 'EVM').toUpperCase();
                const activeCount = net.active_assets_count || 0;
                return `
                    <button type="button" class="network-ledger-row card p-4 flex items-center gap-3 text-left hover:border-brand transition cursor-pointer" data-network-slug="${net.slug}">
                        ${networkImgHtml(net, 'coin-lg')}
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-sm text-ink truncate">${net.display_name}</span>
                            <span class="block text-xs text-ink-4">${family} · ${activeCount} coin${activeCount === 1 ? '' : 's'}</span>
                        </span>
                        <span class="text-xs font-semibold text-brand">Use</span>
                    </button>
                `;
            }).join('')}
        </div>
    `;
    initCoinFallbacks(container);

    container.querySelectorAll('.network-ledger-row').forEach((row) => {
        row.addEventListener('click', async () => {
            const slug = row.getAttribute('data-network-slug');
            const sourceNetSelect = document.getElementById('sourceNetworkSelect');
            if (sourceNetSelect && slug) {
                sourceNetSelect.value = slug;
                await loadAssetsForSide('source', slug);
                scheduleQuoteRefresh();
                const terminal = document.getElementById('swapTerminalApp');
                if (terminal) {
                    terminal.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        });
    });
}

async function renderDynamicTokenDiscoveryTable() {
    const tbody = document.getElementById('tokenDiscoveryTableBody');
    if (!tbody) return;

    try {
        const res = await fetchJson('/api/v1/assets');
        const assets = res.data || [];
        if (!assets.length) return;

        const displayAssets = assets.slice(0, 8);

        tbody.innerHTML = displayAssets.map((asset) => {
            const price = asset.current_price_usd
                ? `$${parseFloat(asset.current_price_usd).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 4 })}`
                : 'Live quote';
            const network = asset.network_name || asset.network_slug || 'Multi-Chain';
            const family = (asset.chain_family || 'EVM').toUpperCase();

            return `
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 px-4 sm:px-5 py-4">
                    <div class="flex items-center gap-4 flex-1 min-w-0">
                        ${coinImgHtml(asset, 'coin-lg')}
                        <div class="min-w-0">
                            <div class="font-semibold text-ink">${asset.display_name || asset.symbol} <span class="ml-1 text-xs font-medium text-ink-4">${asset.symbol}</span></div>
                            <div class="text-xs text-ink-4 truncate">${network} · ${asset.is_native ? 'Native' : 'Token'} · ${family}</div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between sm:justify-end gap-6">
                        <div class="sm:text-right">
                            <div class="text-xs text-ink-4">Price</div>
                            <div class="tabular-nums text-sm font-semibold text-ink">${price}</div>
                        </div>
                        <button type="button" class="select-token-for-swap-btn btn btn-soft h-9 px-4 text-xs"
                            data-asset-id="${asset.id}" data-network-slug="${asset.network_slug}">
                            Swap
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        initCoinFallbacks(tbody);
        tbody.querySelectorAll('.select-token-for-swap-btn').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const networkSlug = btn.getAttribute('data-network-slug');
                const assetId = parseInt(btn.getAttribute('data-asset-id'), 10);
                const sourceNetSelect = document.getElementById('sourceNetworkSelect');
                if (sourceNetSelect && networkSlug) {
                    sourceNetSelect.value = networkSlug;
                    await loadAssetsForSide('source', networkSlug, assetId);
                    scheduleQuoteRefresh();
                    const terminal = document.getElementById('swapTerminalApp');
                    if (terminal) {
                        terminal.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            });
        });
    } catch {
        // Fallback static entries remain if API query fails
    }
}

/* ==========================================================================
   3. Live Swap Status Tracker & Wallet Deposit Execution (/swap/{uuid})
   ========================================================================== */

function initSwapStatusTracker() {
    const container = document.getElementById('swapStatusPage');
    const swapUuid = container?.getAttribute('data-swap-uuid');
    if (!swapUuid) return;

    saveSwapUuidToLocalHistory(swapUuid);

    let currentOrder = null;
    let countdownInterval = null;

    const submitTxForm = document.getElementById('submitDepositTxForm');
    if (submitTxForm) {
        submitTxForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('manualTxHashInput');
            const feedback = document.getElementById('submitTxFeedback');
            const txHash = input?.value.trim() || '';
            if (!txHash) return;

            try {
                const res = await fetchJson(`/api/v1/swaps/${encodeURIComponent(swapUuid)}/deposit-tx`, {
                    method: 'POST',
                    body: JSON.stringify({ tx_hash: txHash }),
                });
                currentOrder = res.data;
                renderOrderStatus(currentOrder);
                if (feedback) {
                    feedback.textContent = 'Transaction hash submitted! Verifying on-chain confirmation...';
                    feedback.className = 'text-xs mt-2 text-emerald-400';
                    feedback.classList.remove('hidden');
                }
            } catch (err) {
                if (feedback) {
                    feedback.textContent = err.message || 'Failed to submit transaction hash.';
                    feedback.className = 'text-xs mt-2 text-rose-400';
                    feedback.classList.remove('hidden');
                }
            }
        });
    }

    const payBtn = document.getElementById('payWithConnectedWalletBtn');
    if (payBtn) {
        payBtn.addEventListener('click', async () => {
            if (!currentOrder) return;
            await executeWalletDeposit(currentOrder, swapUuid);
        });
    }

    async function pollStatus() {
        try {
            const res = await fetchJson(`/api/v1/swaps/${encodeURIComponent(swapUuid)}`);
            currentOrder = res.data;
            renderOrderStatus(currentOrder);

            if (!countdownInterval && currentOrder.deposit_instructions?.expires_timestamp_ms) {
                startExpiryCountdown(currentOrder.deposit_instructions.expires_timestamp_ms);
            }

            if (!currentOrder.is_terminal) {
                setTimeout(pollStatus, 7000);
            }
        } catch {
            setTimeout(pollStatus, 10000);
        }
    }

    function startExpiryCountdown(expiresMs) {
        const timerEl = document.getElementById('depositCountdownTimer');
        if (!timerEl) return;

        countdownInterval = setInterval(() => {
            const diffSec = Math.max(0, Math.floor((expiresMs - Date.now()) / 1000));
            const mins = String(Math.floor(diffSec / 60)).padStart(2, '0');
            const secs = String(diffSec % 60).padStart(2, '0');
            timerEl.textContent = `${mins}:${secs}`;
            if (diffSec <= 0) {
                clearInterval(countdownInterval);
            }
        }, 1000);
    }

    pollStatus();
}

async function executeWalletDeposit(order, swapUuid) {
    const feedback = document.getElementById('walletPaymentFeedback');
    const showFeedback = (msg, isError = false) => {
        if (!feedback) return;
        feedback.textContent = msg;
        feedback.className = isError
            ? 'text-xs rounded-lg p-2.5 bg-rose-950/60 border border-rose-500/40 text-rose-300'
            : 'text-xs rounded-lg p-2.5 bg-emerald-950/60 border border-emerald-500/40 text-emerald-300';
        feedback.classList.remove('hidden');
    };

    if (order.source.chain_family === 'evm') {
        if (!window.ethereum) {
            showFeedback('No EVM browser wallet found. Please connect MetaMask/Rabby or send manually using the QR/address above.', true);
            return;
        }

        try {
            const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
            const from = accounts[0];

            if (order.source.evm_chain_id) {
                const hexChainId = '0x' + parseInt(order.source.evm_chain_id, 10).toString(16);
                await window.ethereum.request({
                    method: 'wallet_switchEthereumChain',
                    params: [{ chainId: hexChainId }],
                });
            }

            let txHash;
            if (order.source.is_native || !order.source.contract_or_issuer) {
                const valueHex = '0x' + BigInt(order.source.amount_in_base_units).toString(16);
                txHash = await window.ethereum.request({
                    method: 'eth_sendTransaction',
                    params: [{
                        from,
                        to: order.deposit_instructions.deposit_address,
                        value: valueHex,
                    }],
                });
            } else {
                // ERC-20 transfer(address,uint256) selector: 0xa9059cbb
                const cleanRecipient = order.deposit_instructions.deposit_address.replace(/^0x/, '').padStart(64, '0');
                const amountHex = BigInt(order.source.amount_in_base_units).toString(16).padStart(64, '0');
                const data = '0xa9059cbb' + cleanRecipient + amountHex;

                txHash = await window.ethereum.request({
                    method: 'eth_sendTransaction',
                    params: [{
                        from,
                        to: order.source.contract_or_issuer,
                        value: '0x0',
                        data,
                    }],
                });
            }

            showFeedback(`Broadcasted transaction ${txHash}. Submitting to execution provider...`);
            await fetchJson(`/api/v1/swaps/${encodeURIComponent(swapUuid)}/deposit-tx`, {
                method: 'POST',
                body: JSON.stringify({ tx_hash: txHash }),
            });
        } catch (err) {
            showFeedback(err.message || 'Wallet transaction was rejected or failed.', true);
        }
        return;
    }

    showFeedback(
        `For ${order.source.network_name}, copy the deposit address${order.deposit_instructions.memo_required ? ' and mandatory Memo/Tag' : ''} above to send from your wallet, then paste your transaction hash below.`,
        false
    );
}

function renderOrderStatus(order) {
    const headingEl = document.getElementById('swapStatusHeading');
    const pillEl = document.getElementById('swapStatusPill');
    const depositCard = document.getElementById('depositInstructionsCard');
    const failureBanner = document.getElementById('failureOrRefundBanner');
    const failureReasonEl = document.getElementById('failureReasonText');
    const outAmountEl = document.getElementById('orderAmountOut');

    if (headingEl) headingEl.textContent = order.status_label;
    if (pillEl) pillEl.textContent = order.status;
    if (outAmountEl && order.destination?.actual_amount_out) {
        outAmountEl.textContent = order.destination.actual_amount_out;
    }

    if (depositCard) {
        if (order.status === 'DEPOSIT_PENDING') {
            depositCard.classList.remove('hidden');
        } else {
            depositCard.classList.add('hidden');
        }
    }

    if (failureBanner) {
        if (['FAILED', 'REFUNDED', 'EXPIRED'].includes(order.status)) {
            failureBanner.classList.remove('hidden');
            if (failureReasonEl && order.failure_reason) {
                failureReasonEl.textContent = order.failure_reason;
            }
        } else {
            failureBanner.classList.add('hidden');
        }
    }

    if (Array.isArray(order.steps)) {
        order.steps.forEach((step) => {
            const row = document.querySelector(`[data-step-number="${step.step_number}"]`);
            if (!row) return;
            const statusText = row.querySelector('.step-status-text');
            const labelEl = row.querySelector('.step-label');
            const txLinkEl = row.querySelector('.step-tx-link');

            if (statusText) statusText.textContent = step.status;
            if (labelEl) labelEl.textContent = step.label;
            if (txLinkEl && step.tx_hash) {
                txLinkEl.innerHTML = step.explorer_url
                    ? `<a href="${step.explorer_url}" target="_blank" rel="noopener noreferrer" class="text-brand hover:underline tabular-nums">View Tx &nearr;</a>`
                    : `<span class="font-mono text-ink-3">${step.tx_hash.slice(0, 14)}...</span>`;
            }
        });
    }
}

/* ==========================================================================
   4. Swap History & Explorer (/history)
   ========================================================================== */

function saveSwapUuidToLocalHistory(uuid) {
    if (!uuid) return;
    try {
        const list = getSavedSwapUuids();
        if (!list.includes(uuid)) {
            list.unshift(uuid);
            localStorage.setItem(STORAGE_KEYS.RECENT_SWAPS, JSON.stringify(list.slice(0, 30)));
        }
    } catch {
        // Ignore storage errors
    }
}

function getSavedSwapUuids() {
    try {
        const raw = localStorage.getItem(STORAGE_KEYS.RECENT_SWAPS);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

async function initSwapHistoryPage() {
    const tbody = document.getElementById('swapHistoryTableBody');
    const searchForm = document.getElementById('walletHistorySearchForm');
    const searchInput = document.getElementById('walletHistorySearchInput');

    if (appState.wallet?.address && searchInput && !searchInput.value) {
        searchInput.value = appState.wallet.address;
    }

    async function loadHistory(walletFilter = '') {
        if (!tbody) return;
        const savedUuids = getSavedSwapUuids();
        const params = new URLSearchParams();

        if (walletFilter) {
            params.set('wallet_address', walletFilter);
        } else {
            savedUuids.forEach((id) => params.append('uuids[]', id));
        }

        try {
            const res = await fetchJson(`/api/v1/swaps?${params.toString()}`);
            const rows = res.data || [];

            if (!rows.length) {
                tbody.innerHTML = `<tr><td colspan="6" class="py-12 text-center text-ink-4 font-sans">No swap records found for this query.</td></tr>`;
                return;
            }

            tbody.innerHTML = rows.map((item) => `
                <tr class="hover:bg-surface-2 transition">
                    <td class="py-3.5 px-4 font-mono text-xs font-medium text-ink">${item.swap_uuid.slice(0, 12)}...</td>
                    <td class="py-3.5 px-4">
                        <span class="font-semibold text-ink font-sans">${item.source.amount_in} ${item.source.symbol}</span>
                        <span class="block text-xs text-ink-3 font-sans">${item.source.network_name}</span>
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="font-semibold text-ok font-sans">${item.destination.actual_amount_out || item.destination.expected_amount_out} ${item.destination.symbol}</span>
                        <span class="block text-xs text-ink-3 font-sans">${item.destination.network_name}</span>
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="inline-block px-2.5 py-0.5 rounded text-[11px] font-heading font-medium bg-field text-ink-1 border border-line-2">${item.status_label}</span>
                    </td>
                    <td class="py-3.5 px-4 text-xs text-ink-3 tabular-nums">${item.created_at ? new Date(item.created_at).toLocaleString() : '-'}</td>
                    <td class="py-3.5 px-4 text-right">
                        <a href="/swap/${encodeURIComponent(item.swap_uuid)}" class="inline-flex items-center text-xs px-3 py-1.5 rounded-full bg-brand text-white hover:bg-brand-hover font-heading font-medium transition">
                            View
                        </a>
                    </td>
                </tr>
            `).join('');
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="6" class="py-12 text-center text-rose-400 font-sans">${err.message || 'Failed to load swap history.'}</td></tr>`;
        }
    }

    const msgEl = document.getElementById('historySearchMessage');
    const setMsg = (text) => {
        if (!msgEl) return;
        msgEl.textContent = text || '';
        msgEl.classList.toggle('hidden', !text);
    };

    if (searchForm) {
        searchInput?.addEventListener('input', () => setMsg(''));
        searchForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const q = (searchInput?.value || '').trim();
            setMsg('');

            if (!q) {
                loadHistory('');
                return;
            }

            // Exchange ID -> open its status page (or say it was not found).
            if (UUID_RE.test(q.replace(/^.*\/swap\//, ''))) {
                const error = await trackExchangeId(q);
                if (error) setMsg(error);
                return;
            }

            // Anything else must look like a wallet address.
            if (!/^[A-Za-z0-9:._-]{20,128}$/.test(q)) {
                setMsg('That is not a valid exchange ID or wallet address. Paste the full exchange ID from your order page, or a full wallet address.');
                return;
            }

            loadHistory(q);
        });
    }

    loadHistory(searchInput?.value.trim() || '');
}

/* ==========================================================================
   5. Shared Helpers
   ========================================================================== */

const UUID_RE = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

/** Looks up an exchange ID. Returns null if found (and navigates), or an error message. */
async function trackExchangeId(rawId) {
    const id = String(rawId || '').trim().replace(/^.*\/swap\//, '').replace(/[?#].*$/, '');
    if (!id) return 'Please enter your exchange ID.';
    if (!UUID_RE.test(id)) return 'Exchange not found. An exchange ID looks like 1b4e28ba-2fa1-11d2-883f-0016d3cca427.';
    try {
        await fetchJson(`/api/v1/swaps/${encodeURIComponent(id)}?refresh=0`);
    } catch (err) {
        return /not found|404/i.test(err.message || '') ? 'Exchange not found. Check the ID and try again.' : (err.message || 'Could not look up this exchange.');
    }
    window.location.href = `/swap/${encodeURIComponent(id)}`;
    return null;
}

function showFieldMessage(form, text) {
    let el = form.querySelector('[data-form-message]');
    if (!el) {
        // Positioned under the form so the input keeps its width when an error shows.
        form.classList.add('relative');
        el = document.createElement('p');
        el.setAttribute('data-form-message', '');
        el.setAttribute('role', 'alert');
        el.className = 'absolute left-0 right-0 top-full mt-1 text-xs text-rose-400 leading-snug';
        form.appendChild(el);
    }
    el.textContent = text || '';
    el.classList.toggle('hidden', !text);
}

function initQuickTrackForm() {
    const form = document.getElementById('quickTrackSwapForm');
    const input = document.getElementById('quickTrackSwapInput');
    if (form && input) {
        input.addEventListener('input', () => showFieldMessage(form, ''));
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
            const error = await trackExchangeId(input.value);
            if (btn) btn.disabled = false;
            showFieldMessage(form, error);
            if (error) input.focus();
        });
    }
}

// Address fields: "Paste" while the field is empty, "Copy" once it has a value.
function initPasteCopyButtons() {
    const pasteIcon = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5.5" y="5" width="13" height="15.5" rx="3" fill="currentColor" fill-opacity=".14"/><path d="M9 5V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V5M9 12h6M9 15.5h4"/></svg>';
    const copyIcon = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8.5" y="8.5" width="11" height="11" rx="3" fill="currentColor" fill-opacity=".14"/><path d="M15.5 8.5V7a2.5 2.5 0 0 0-2.5-2.5H7A2.5 2.5 0 0 0 4.5 7v6A2.5 2.5 0 0 0 7 15.5h1.5"/></svg>';
    const canRead = !!(navigator.clipboard && navigator.clipboard.readText);

    document.querySelectorAll('[data-paste-copy-target]').forEach((btn) => {
        const input = document.querySelector(btn.getAttribute('data-paste-copy-target'));
        if (!input) return;

        const render = () => {
            const empty = !input.value.trim();
            if (empty && !canRead) {
                btn.classList.add('hidden');
                return;
            }
            btn.classList.remove('hidden');
            btn.dataset.mode = empty ? 'paste' : 'copy';
            btn.title = empty ? 'Paste address' : 'Copy address';
            btn.innerHTML = `${empty ? pasteIcon : copyIcon}<span>${empty ? 'Paste' : 'Copy'}</span>`;
        };

        btn.addEventListener('click', async () => {
            try {
                if (btn.dataset.mode === 'paste') {
                    const text = (await navigator.clipboard.readText()).trim();
                    if (!text) return;
                    input.value = text;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('blur'));
                    render();
                    return;
                }
                await navigator.clipboard.writeText(input.value.trim());
                btn.innerHTML = '<span class="text-emerald-400 font-medium inline-flex items-center gap-1"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg><span>Copied</span></span>';
                setTimeout(render, 1500);
            } catch {
                // Clipboard permission denied: user can still type or long-press paste.
            }
        });

        input.addEventListener('input', render);
        input.addEventListener('change', render);
        render();
        // Wallet auto-fill sets .value without events.
        setInterval(() => {
            if ((btn.dataset.mode === 'paste') === !!input.value.trim()) render();
        }, 1000);
    });
}

function initCopyButtons() {
    initPasteCopyButtons();
    document.querySelectorAll('[data-copy-target]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const selector = btn.getAttribute('data-copy-target');
            const target = selector ? document.querySelector(selector) : null;
            let text = '';
            if (target) {
                if (target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement) {
                    text = target.value.trim();
                } else {
                    text = target.textContent?.trim() || '';
                }
            }
            if (!text) return;

            try {
                await navigator.clipboard.writeText(text);
                const prev = btn.innerHTML;
                btn.innerHTML = '<span class="text-emerald-400 font-medium inline-flex items-center gap-1"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg><span>Copied</span></span>';
                setTimeout(() => {
                    btn.innerHTML = prev;
                }, 1500);
            } catch {
                // Ignore clipboard errors
            }
        });
    });
}

/**
 * Short display amount: up to 8 significant digits, max 8 decimals, no trailing zeros.
 * 0.499879342930883602 -> 0.49987934, 1234.56789123 -> 1234.5679. Full value stays in the API/title.
 */
function formatAmount(value, sig = 8) {
    const str = String(value ?? '').trim();
    const n = Number(str);
    if (!str || !Number.isFinite(n)) return str;
    if (n === 0) return '0';
    const abs = Math.abs(n);
    const intDigits = abs >= 1 ? Math.floor(Math.log10(abs)) + 1 : 0;
    let decimals = abs >= 1 ? Math.max(0, sig - intDigits) : sig - 1 - Math.floor(Math.log10(abs));
    decimals = Math.min(decimals, abs >= 1 ? 8 : 12);
    const fixed = n.toFixed(decimals);
    return fixed.includes('.') ? fixed.replace(/\.?0+$/, '') : fixed;
}

/** 45 -> "~45s", 487 -> "~8 min", 5400 -> "~1.5 h" */
function formatEta(seconds) {
    const s = Math.max(1, Math.round(Number(seconds) || 0));
    if (s < 60) return `~${s}s`;
    if (s < 3600) return `~${Math.round(s / 60)} min`;
    return `~${Number((s / 3600).toFixed(1))} h`;
}

async function fetchJson(url, options = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const headers = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        ...(options.headers || {}),
    };

    const response = await fetch(url, { cache: options.cache || 'no-cache', ...options, headers });
    const data = await response.json().catch(() => ({}));

    if (!response.ok || data.status === 0) {
        const firstValidationError = data.errors
            ? Object.values(data.errors).flat()[0]
            : null;
        throw new Error(firstValidationError || data.message || `Request failed (${response.status})`);
    }

    return data;
}


// ---------------------------------------------------------------------------
// Light / dark theme toggle (initial theme is set inline in layout/master)
// ---------------------------------------------------------------------------
(function initThemeToggle() {
    const root = document.documentElement;
    const media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: light)') : null;
    const apply = (theme) => {
        root.setAttribute('data-theme', theme);
        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', theme === 'light' ? '#F5F6FA' : '#07080E');
    };
    const bind = () => {
        const btn = document.getElementById('themeToggleBtn');
        if (!btn) return;
        btn.addEventListener('click', () => {
            const next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            apply(next);
            try { localStorage.setItem('zb-theme', next); } catch (e) {}
        });
    };
    if (media && media.addEventListener) {
        media.addEventListener('change', (e) => {
            let saved = null;
            try { saved = localStorage.getItem('zb-theme'); } catch (err) {}
            if (!saved) apply(e.matches ? 'light' : 'dark');
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bind);
    else bind();
})();

// ---------------------------------------------------------------------------
// Coin logos (static symbol icons). Falls back to a letter badge.
// ---------------------------------------------------------------------------
const COIN_LOGO_BASE = '/assets/coins/'; // self-hosted icons (web3icons MIT + cryptocurrency-icons CC0)
const NET_LOGO_BASE = '/assets/networks/';
const NET_LOGO_SLUGS = new Set(['abs','aptos','arb','aurora','avax','base','bera','berachain','blast','bsc','btc','cardano','eth','gnosis','hood','hypercore','linea','ltc','mantle','monad','movement','near','op','plasma','pol','scroll','sol','sonic','starknet','stellar','sui','ton','tron','xlayer','xrp','zksync']);
function networkLogoUrl(net) {
    if (!net) return '';
    if (net.logo_url) return net.logo_url;
    const slug = String(net.slug || '').toLowerCase();
    return NET_LOGO_SLUGS.has(slug) ? `${NET_LOGO_BASE}${slug}.svg` : localCoinUrl(net.native_symbol);
}
function coinSymbolKey(symbol) {
    return String(symbol || '').trim().replace(/\s*\(.*\)\s*$/, '').replace(/_+$/, '').replace(/^\$/, '').replace(/\.e$/i, '').replace(/^W(?=NEAR$)/i, '').toLowerCase().replace(/[^a-z0-9_-]/g, '');
}
function localCoinUrl(symbol) {
    const k = coinSymbolKey(symbol);
    return k ? `${COIN_LOGO_BASE}${k}.svg` : '';
}
function coinLogoUrl(asset) {
    if (!asset) return '';
    const direct = asset.logo_url || asset.icon_url || asset.logo || '';
    // Old catalog rows point at a third-party PNG set that misses most coins; prefer our own icons.
    if (direct && !/cryptocurrency-icons|jsdelivr/i.test(direct)) return direct;
    return localCoinUrl(asset.symbol);
}
function coinBadgeHtml(symbol, size = 'coin-lg') {
    const s = String(symbol || '?').replace(/^\$/, '').slice(0, 4).replace(/[<>&"]/g, '');
    return `<span class="coin ${size} coin-fallback">${s}</span>`;
}
function coinImgHtml(asset, size = 'coin-lg') {
    const url = coinLogoUrl(asset);
    const s = String(asset?.symbol || '?').replace(/[<>&"]/g, '');
    if (!url) return coinBadgeHtml(s, size);
    const next = asset?.next_url && asset.next_url !== url ? ` data-coin-next="${asset.next_url}"` : '';
    const local = localCoinUrl(s);
    const alt = !next && local && local !== url ? ` data-coin-next="${local}"` : '';
    return `<img src="${url}" alt="" class="coin ${size}" loading="lazy" data-coin-fallback="${s}"${next}${alt}>`;
}
function networkImgHtml(net, size = 'coin-lg') {
    return coinImgHtml({ symbol: net.native_symbol || net.display_name, logo_url: networkLogoUrl(net), next_url: localCoinUrl(net.native_symbol) }, size);
}
function swapBrokenCoinImg(img) {
    const next = img.getAttribute('data-coin-next');
    if (next) {
        img.removeAttribute('data-coin-next');
        img.src = next;
        return;
    }
    const span = document.createElement('span');
    span.className = (img.className || 'coin') + ' coin-fallback';
    span.textContent = String(img.getAttribute('data-coin-fallback') || '?').replace(/^\$/, '').slice(0, 4);
    img.replaceWith(span);
}
function initCoinFallbacks(root = document) {
    root.querySelectorAll('img[data-coin-fallback]').forEach((img) => {
        if (img.dataset.coinBound) return;
        img.dataset.coinBound = '1';
        img.addEventListener('error', () => swapBrokenCoinImg(img));
        if (img.complete && img.naturalWidth === 0 && img.src) swapBrokenCoinImg(img);
    });
}
function setNetworkSelectLogo(imgId, selectId) {
    const sel = document.getElementById(selectId);
    if (!sel) return;
    const net = (appState.networks || []).find((n) => n.slug === sel.value);
    if (!net) { setSelectLogo(imgId, selectId, null); return; }
    setSelectLogo(imgId, selectId, {
        symbol: net.native_symbol,
        logo_url: networkLogoUrl(net),
    });
}
function setSelectLogo(imgId, selectId, asset) {
    const img = document.getElementById(imgId);
    const sel = document.getElementById(selectId);
    if (!img || !sel) return;
    const url = coinLogoUrl(asset);
    const local = asset ? localCoinUrl(asset.symbol) : '';
    if (!url) { img.classList.add('hidden'); sel.style.paddingLeft = ''; return; }
    let triedLocal = url === local;
    img.onerror = () => {
        if (!triedLocal && local) { triedLocal = true; img.src = local; return; }
        img.classList.add('hidden'); sel.style.paddingLeft = '';
    };
    img.onload = () => { img.classList.remove('hidden'); sel.style.paddingLeft = '2.4rem'; };
    img.src = url;
}
document.addEventListener('DOMContentLoaded', () => initCoinFallbacks());
if (document.readyState !== 'loading') initCoinFallbacks();
