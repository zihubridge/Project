<p align="center">
  <img src="public/assets/images/logo.png" width="200" alt="ZihuBridge Logo">
</p>

<p align="center">
  Non-custodial cross-chain swaps. No sign-up, no account, no wallet connection.
</p>

# ZihuBridge

ZihuBridge is a non-custodial cross-chain swap service. A user picks the coin to send and the coin to receive, enters a destination address and a refund address, gets a quote, and sends funds to a one-time deposit address. Solvers deliver the output on the destination chain. If a fill fails, the funds go back to the refund address.

- **Non-custodial**: ZihuBridge never holds user funds. Deposits go to addresses issued by the execution protocol (NEAR Intents or Relay), not to a ZihuBridge wallet.
- **No sign-up**: there are no user accounts. Swap history is kept in the browser and can be looked up by address or swap ID.
- **No wallet connection**: the user only sends a normal transfer to the deposit address.

ZihuBridge is a product by [CoreHives](https://corehives.com).

- Website: https://zihubridge.com
- X: https://x.com/ZihuBridge

---

## Architecture

ZihuBridge is a Laravel application that sits in front of two cross-chain execution protocols. It does not run its own bridge contracts or liquidity on mainnet.

```
User ──> ZihuBridge (quote, address checks, order tracking)
              │
              ├── NEAR Intents 1Click API  (https://1click.chaindefuser.com)
              └── Relay deposit-address API (https://api.relay.link)
                         │
                         └── solvers deliver on the destination chain,
                             or refund to the user's refund address
```

### Execution providers

| Provider | Code | What it does |
| :--- | :--- | :--- |
| **NEAR Intents (1Click API)** | `app/Services/Providers/NearIntents/` | Token catalog sync, quotes, one-time deposit addresses, status tracking. Default provider. |
| **Relay** | `app/Services/Providers/Relay/` | Quotes via `POST /price`, deposit addresses via `POST /quote/v2` with `useDepositAddress`, status via `GET /intents/status/v3`. Turned on only when a Relay API key is configured. |

Both providers implement the same `SwapExecutionProviderInterface`, and network slugs are shared, so the same coin (for example USDC on Base) can be quoted by both.

### How a quote is chosen (`app/Services/Swap/QuoteService.php`)

1. **Direct route**: every enabled provider is asked for a quote, and the one with the highest expected output is used.
2. **Multi-hop fallback** (`MultiHopRoutingService`): if no direct route exists, an admin-configured fallback route can quote leg 1 through a provider into an intermediate asset, then leg 2 on the destination chain through a local adapter. The Stellar SDEX adapter (`StellarSdexAdapter`) uses live Horizon `strict-send` path finding, checks the recipient account and trustline, and builds a path payment the user signs. The XRPL, EVM, Solana and NEAR adapters currently return price-based estimates only.
3. **No route**: the API returns a clear "unsupported route" response. Quotes are never made up.

### Safety checks before a swap

- Address format checks per chain family (EVM, Solana, NEAR, XRPL, Stellar, Tron, UTXO and others) in `ChainAddressValidator`.
- Stellar StrKey checksum (CRC16-XModem) validation.
- Live Stellar account activation and trustline check through Horizon.
- Memo / destination tag handling for chains that need it.
- Slippage limits (0.01% to 50%) and provider minimum amounts.

---

## Supported chains and coins

The catalog is not hard-coded. `php artisan swap:sync-catalog` pulls the token lists from NEAR Intents and Relay and stores them in `blockchain_networks` and `crypto_assets`. The live list is always available from the public API:

- Networks: https://zihubridge.com/api/v1/networks
- Assets: https://zihubridge.com/api/v1/assets

At the time of writing (16 December 2026) the live catalog has **49 networks** and **283 tokens**:

Abstract, ADI Chain, Aleo, Aptos, Arbitrum, Avalanche, Base, Berachain, Bitcoin, Bitcoin Cash, BNB Chain, Cardano, Celo, Cronos, Dash, Dogecoin, Ethereum, Fogo, Gnosis, Hood, HyperCore, Ink, Linea, Litecoin, Mantle, MIDEN, Monad, Movement, NEAR Protocol, Optimism, Parallel, Plasma, Polygon, QTC, Ronin, Scroll, Solana, Sonic, Starknet, Stellar, Sui, TON, Tron, Unichain, World Chain, X Layer, XRP Ledger, Zcash, zkSync Era.

Of the 283 tokens, 197 are routed by NEAR Intents only, 50 by Relay only, and 36 by both. Relay covers 26 of the networks above (EVM chains, Bitcoin, Solana and Tron, see `RelayProvider::CHAIN_MAP`).

Main coins include BTC, ETH, SOL, USDT, USDC, BNB, XRP, XLM, NEAR, DOGE, TRX, LTC, ZEC, ADA, AVAX, SUI, TON and APT, plus stablecoins on several chains (for example USDT on Ethereum, Tron, BNB Chain and Solana, and USDC on Ethereum, Solana, Arbitrum, Base and Stellar).

---

## Soroban HTLC contract (Stellar)

Alongside the provider-based flow, ZihuBridge has a Soroban hash time-locked contract (HTLC) for trustless swaps on the Stellar leg.

- **Source**: [`contracts/htlc`](contracts/htlc) (Rust, `soroban-sdk` 23.0.0), with its own [README](contracts/htlc/README.md).
- **Functions**: `initialize`, `deposit`, `execute_swap`, `reveal_secret`, `claim_refund`, `set_bridge`, plus read-only `get_swap`, `get_config`, `swap_count`.
- **Security model**: only the bridge key can call `execute_swap` and `reveal_secret`; after a 2-hour timeout anyone can call `claim_refund` for the user; status is set to a final state before any transfer, which blocks double claims and double refunds; `execute_swap` enforces a minimum output.
- **Tests**: 36 unit tests (`cargo test` in `contracts/htlc`).

### Current status: Stellar testnet

| | |
| :--- | :--- |
| Contract ID | `CCDPW5KIRBXYLM5WKND5M6FCEN3LARRQOH3YVK45DVVCLBA4BBK2ZHLI` |
| WASM hash | `223df36408d1754e436cd96fd310ab0b674bff194352df8c39791495934eb191` |
| Explorer | https://stellar.expert/explorer/testnet/contract/CCDPW5KIRBXYLM5WKND5M6FCEN3LARRQOH3YVK45DVVCLBA4BBK2ZHLI |
| Source | [`contracts/htlc`](https://github.com/zihubridge/Project/tree/revamp/contracts/htlc) on the `revamp` branch |

What is not done yet, stated plainly:

- The contract's `router` is set to a placeholder, so `execute_swap` has not been run on-chain. Deposit, reveal and refund paths are live on testnet.
- The contract is not yet wired into the current Laravel swap flow, and it is not on mainnet.

### Path to mainnet

1. Point `router` at a real Soroswap-style AMM router on testnet and run the full deposit → swap → reveal / refund cycle on-chain.
2. Connect the contract to the Laravel backend as an execution path for Stellar swaps, next to NEAR Intents and Relay.
3. External security review of the contract.
4. Deploy and initialize on Stellar mainnet, then enable it for Stellar routes in the app.

---

## Roadmap

**Done**
- Live non-custodial swap app at zihubridge.com, no sign-up and no wallet connection.
- NEAR Intents 1Click integration with automatic catalog sync.
- Relay integration as a second provider, with best-quote selection across both.
- Address, memo and Stellar trustline validation.
- Swap status pages and history lookup by address or swap ID.
- SEO pair pages (`/swap/{from}-to-{to}`) and sitemap.
- Admin console: email OTP login, fee schedule with audit log, chain and token registry, fallback routing, swap ledger, revenue export, token listing requests.
- ChangeNOW removed from the codebase.
- Soroban HTLC contract written, tested (36 tests) and deployed to Stellar testnet.

**Next**
- Finish the Soroban HTLC path to mainnet (see above).
- Replace the price-based estimates in the XRPL, EVM, Solana and NEAR second-leg adapters with live DEX quotes and execution.
- Public ZihuBridge API for partners.

---

## Tech stack

- **Backend**: PHP 8.2+, Laravel 12, MySQL
- **Frontend**: Blade, Vite 7, Tailwind CSS 4, vanilla JavaScript (`resources/js/app.js`)
- **Cross-chain execution**: NEAR Intents 1Click API, Relay API
- **Stellar / XRPL**: `soneso/stellar-php-sdk`, Stellar Horizon API, `hardcastle/xrpl_php`
- **Smart contract**: Rust, Soroban (`soroban-sdk` 23.0.0)
- **Tests**: PHPUnit (`php artisan test`), Rust unit tests (`cargo test`)

---

## Public API (`/api/v1`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/networks` | Enabled networks with token counts |
| `GET` | `/api/v1/assets` | Active tokens (filter by `network` and `search`) |
| `POST` | `/api/v1/addresses/validate` | Address format, Stellar checksum and trustline check |
| `POST` | `/api/v1/quotes` | Live direct or multi-hop quote |
| `GET` | `/api/v1/swaps` | Swap history by wallet address or swap IDs |
| `POST` | `/api/v1/swaps` | Lock a quote and create a swap order |
| `GET` | `/api/v1/swaps/{uuid}` | Swap status, steps and deposit / payout details |
| `POST` | `/api/v1/swaps/{uuid}/deposit-tx` | Attach the user's deposit transaction hash |

---

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan swap:sync-catalog
npm install
npm run build
php artisan test
```

API keys (NEAR Intents, Relay, mail) go in `.env`, which is never committed.

---

## Links

- Website: https://zihubridge.com
- X: https://x.com/ZihuBridge
- GitHub: https://github.com/zihubridge
- CoreHives: https://corehives.com
