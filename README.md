<p align="center">
  <img src="public/assets/images/logo.png" width="200" alt="ZihuBridge Logo">
</p>

<p align="center">
  Non-custodial cross-chain swap terminal and universal multi-hop routing engine
</p>

# ZihuBridge

ZihuBridge is a non-custodial cross-chain swap platform built with Laravel 12, Vite, and Tailwind CSS. It connects blockchains such as Ethereum, Base, Arbitrum, Solana, NEAR, Stellar, and XRP Ledger through a dynamic provider catalog, real-time quote engine, cryptographic address & trustline validation, and a universal multi-hop fallback routing architecture.

---

## Key Features

- **Non-Custodial Cross-Chain Swaps**: Funds flow through provider-generated deposit intents and user-signed destination transactions—never through platform-controlled intermediate hot wallets.
- **Primary Execution Provider (NEAR Intents)**: Live catalog sync, quote generation, deposit intent locking, and status tracking via the NEAR Intents 1Click API (`https://1click.chaindefuser.com`).
- **Universal Multi-Hop Fallback Routing**: Automatically routes unlisted or unrouted destination tokens (e.g., `Base USDC -> Stellar XLM -> Stellar TKG`) via admin-configured intermediate assets and chain-specific local execution adapters.
- **Cryptographic Address & Trustline Validation**:
  - Network-specific address format validation across EVM, Solana, NEAR, XRPL, Stellar, and other supported families.
  - Stellar StrKey Base32 + CRC16-XModem checksum verification (`ChainAddressValidator`).
  - Live Stellar Horizon account activation and issued-asset trustline verification (`StellarSdexAdapter` & `POST /api/v1/addresses/validate`).
- **Admin Operations Console (`/admin`)**:
  - Passwordless email OTP authentication with role-based governance (`AdminAuthController`).
  - Dynamic Platform Fee Schedule (configured in percentage `%`, stored in BPS) with immutable audit trail (`AdminFeeController`).
  - Blockchain & Token Registry management (`AdminBlockchainController`, `AdminTokenController`).
  - Universal Fallback Routing Manager (`AdminRoutingController`).
  - Cross-Chain Swap Ledger, Revenue Accounting & CSV Export, and Token Listing Pipeline.

---

## Routing & Execution Architecture

ZihuBridge evaluates swap routes in strict priority order (`QuoteService`):

1. **Priority 1 — Direct Provider Route**: Requests a direct quote from NEAR Intents. If the provider returns an executable quote, it is used directly. (If the provider reports a missing destination trustline, fallback is halted and the user is notified immediately.)
2. **Priority 2 — Destination Blockchain Multi-Hop Fallback** (`MultiHopRoutingService`):
   - Discovers enabled `FallbackRoute` configurations for the destination blockchain.
   - Quotes Leg 1 (Origin Asset -> Intermediate Asset on destination chain) through the configured first-leg provider.
   - Quotes Leg 2 (Intermediate Asset -> Target Token) through the registered `LocalChainExecutionAdapterInterface` adapter:
     - `stellar_sdex` (`StellarSdexAdapter`)
     - `xrpl_dex` (`XrplDexAdapter`)
     - `evm_dex_router` (`EvmDexRouterAdapter`)
     - `solana_jupiter` (`SolanaJupiterAdapter`)
     - `near_ref_finance` (`NearRefFinanceAdapter`)
3. **Priority 3 — No Valid Route**: Returns a clear unsupported-route response rather than fabricating quotes.

---

## Tech Stack

- **Backend**: PHP 8.2+, Laravel 12, MySQL / SQLite
- **Frontend**: Vite 7, Tailwind CSS 4, Vanilla ES Modules (`resources/js/app.js`)
- **Blockchain SDKs**: `soneso/stellar-php-sdk`, `hardcastle/xrpl_php`
- **Testing**: PHPUnit 11 (`php artisan test`)

---

## API Endpoints (`/api/v1`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/networks` | List enabled blockchains sorted alphabetically with active token counts |
| `GET` | `/api/v1/assets` | List active tokens (filterable by `network` slug and `search`) |
| `POST` | `/api/v1/addresses/validate` | Validate wallet address format, Stellar CRC16 checksum, and destination trustline |
| `POST` | `/api/v1/quotes` | Request a live direct or multi-hop cross-chain swap quote |
| `GET` | `/api/v1/swaps` | Query swap history by wallet address or swap UUIDs |
| `POST` | `/api/v1/swaps` | Lock a quote and create a non-custodial swap order |
| `GET` | `/api/v1/swaps/{uuid}` | Retrieve live swap status, execution steps, and deposit/payout details |
| `POST` | `/api/v1/swaps/{uuid}/deposit-tx` | Attach user-submitted deposit transaction hash |

---

## Database Structure

Active migrations in `database/migrations/`:

- `0001_01_01_000000_create_users_table.php` (`users`, `password_reset_tokens`, `sessions`)
- `0001_01_01_000001_create_cache_table.php` (`cache`, `cache_locks`)
- `0001_01_01_000002_create_jobs_table.php` (`jobs`, `job_batches`, `failed_jobs`)
- `2026_11_03_000001_create_cross_chain_swap_tables.php` (`swap_providers`, `blockchain_networks`, `crypto_assets`, `provider_supported_assets`, `swap_quotes`, `swap_orders`, `swap_execution_steps`, `swap_status_histories`)
- `2026_11_04_000001_create_admin_and_governance_tables.php` (`admin_users`, `admin_otp_codes`, `platform_fee_configurations`, `platform_revenue_records`, `token_listing_requests`, `advertising_campaigns`, `admin_audit_logs`)
- `2026_11_04_000002_create_fallback_routing_tables.php` (`fallback_routes` and multi-hop columns on `swap_quotes` / `swap_orders`)

Seeders in `database/seeders/`:

- `DatabaseSeeder.php` (runs `AdminSeeder` and `FallbackRouteSeeder`)
- `AdminSeeder.php` (initial Super Admin & default `PlatformFeeConfiguration`)
- `FallbackRouteSeeder.php` (default Stellar SDEX fallback route)

---

## Local Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan swap:sync-catalog
npm install
npm run build
```

Run the test suite:

```bash
php artisan test
```

---

## Deployment Notes

- On shared hosting where `public_html` is the project root, ensure `public_html/build` points to `public/build` so Vite's manifest and compiled assets stay aligned:
  ```bash
  rm -rf build && ln -s public/build build
  php artisan optimize:clear
  ```
- Sync provider catalogs on demand or via scheduler:
  ```bash
  php artisan swap:sync-catalog
  ```

---

## Links

- **Website**: https://zihubridge.com
- **X (Twitter)**: https://x.com/ZihuBridge
