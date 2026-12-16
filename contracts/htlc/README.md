# ZihuBridge HTLC — Soroban Hash Time-Locked Contract

On-chain settlement primitive for **ZihuBridge** cross-chain atomic swaps between
**Stellar** and **XRPL**. The Laravel backend (the authorized `bridge` address)
drives the lifecycle; the contract enforces the atomicity so neither the user nor
the bridge can cheat.

This is the on-chain counterpart to the existing off-chain orchestrator
(`app/Services/Stellar/StellarSwapService.php`, `app/Jobs/ExecuteSwapJob.php`).
Where the PHP flow does deposit-scan → internal swap → payout off-chain, this
contract makes the *Stellar leg* trustless and refundable on-chain.

---

## Lifecycle

```
 deposit()        user locks TOKEN under a hashlock + 2h timeout      -> Locked
 execute_swap()   bridge swaps TOKEN -> XLM on the DEX (min-out)       -> Swapped
 reveal_secret()  bridge reveals the preimage, XLM released to bridge  -> Released
 claim_refund()   after 2h with no reveal, anyone refunds the user     -> Refunded
```

| Function | Caller | Precondition | Effect |
|---|---|---|---|
| `initialize` | admin (once) | not initialized | sets admin/bridge/router/xlm_token/min_deposit |
| `deposit` | user | `amount >= min_deposit`, `min_xlm_out > 0` | pulls TOKEN into custody, starts 2h timer, returns swap `id` |
| `execute_swap` | **bridge only** | `Locked` **and** before timeout | swaps TOKEN→XLM via router, enforces `min_xlm_out` |
| `reveal_secret` | **bridge only** | `Swapped`, `sha256(preimage) == hashlock` | releases XLM to bridge |
| `claim_refund` | **anyone** | timeout elapsed, not terminal | returns TOKEN (or swapped XLM) to user |
| `set_bridge` | admin | initialized | rotates the authorized bridge |
| `get_swap` / `get_config` / `swap_count` | anyone | — | read-only views |

## Security model

- **Authorization** — `execute_swap` and `reveal_secret` require
  `bridge.require_auth()`. Only the ZihuBridge backend key can call them.
- **Permissionless refund** — `claim_refund` has *no* `require_auth`. After the
  2-hour timeout anyone can trigger the user's refund; the bridge cannot block it.
- **No double claim / no double refund** — the per-swap `Status` is flipped to a
  terminal state (`Released` / `Refunded`) *before* any token transfer. A second
  call sees the terminal state and fails with `InvalidState`.
- **Swap vs. refund never race** — `execute_swap` is rejected at/after the
  timeout (`Expired`), so an in-flight DEX swap can never collide with the refund
  window.
- **Integer overflow protection** — release profile sets `overflow-checks = true`;
  timeout and id arithmetic use explicit `checked_add` → `Error::Overflow`.
- **Minimum deposit** — `deposit` rejects `amount < min_deposit` (`BelowMinimum`)
  and non-positive amounts (`InvalidAmount`).
- **Slippage floor** — `execute_swap` enforces `amount_out >= min_xlm_out`
  (`SlippageExceeded`) at the contract level, independent of the router.

### A note on the DEX leg

Stellar's classic order-book DEX / path payments are **not callable from a Soroban
contract**. So `execute_swap` routes through a configurable AMM **router contract**
(the `router` address, e.g. a Soroswap-style router) and enforces the minimum
output on-chain. The contract transfers the input to the router and calls its
`swap(token_in, token_out, amount_in, min_out, to) -> i128`.

If a swap is executed but the secret is never revealed, `claim_refund` returns the
**swapped XLM** to the user (the original token no longer exists); before any swap,
it returns the **original token**.

## Errors

| Code | Name | Meaning |
|---|---|---|
| 1 | `AlreadyInitialized` | `initialize` called twice |
| 2 | `NotInitialized` | lifecycle call before `initialize` |
| 3 | `InvalidAmount` | amount ≤ 0 |
| 4 | `BelowMinimum` | amount < `min_deposit` |
| 5 | `SwapNotFound` | unknown swap id |
| 6 | `InvalidState` | wrong lifecycle state (also blocks double claim/refund) |
| 7 | `NotYetExpired` | refund before timeout |
| 8 | `Expired` | `execute_swap` at/after timeout |
| 9 | `InvalidSecret` | preimage does not match hashlock |
| 10 | `SlippageExceeded` | DEX output below `min_xlm_out` |
| 11 | `Overflow` | checked arithmetic overflow |
| 12 | `InvalidMinOut` | `min_xlm_out` ≤ 0 |

---

## Build & test

```bash
cd contracts/htlc
cargo test              # 36 unit tests
stellar contract build  # -> target/wasm32v1-none/release/zihu_bridge_htlc.wasm
```

> **Dependency pin:** `soroban-env-host` declares an unbounded `>=2.0.0` on
> `ed25519-dalek`, so cargo otherwise pulls the incompatible 3.0.0. The
> `[dev-dependencies]` pins in `Cargo.toml` (and `Cargo.lock`) hold the test graph
> on the 2.x line. Keep `Cargo.lock` committed.

### Test coverage (36 tests)

Includes every required scenario: full happy path (deposit → swap → reveal →
release), timeout refund, unauthorized `execute_swap`/`reveal_secret`, double
refund prevented, deposit below minimum, wrong secret, plus edge cases:
zero/negative amounts, zero `min_xlm_out`, slippage floor, `execute_swap` after
timeout, execute/reveal in the wrong state, refund-before-timeout, refund of an
already-swapped position, reveal-after-refund mutual exclusion, secret bound to
its own swap, independent concurrent swaps, permissionless refund with no auth,
admin bridge rotation, large-amount overflow safety, and unknown-id handling.

## Testnet deployment

| | |
|---|---|
| **Contract ID** | `CCDPW5KIRBXYLM5WKND5M6FCEN3LARRQOH3YVK45DVVCLBA4BBK2ZHLI` |
| **WASM hash** | `223df36408d1754e436cd96fd310ab0b674bff194352df8c39791495934eb191` |
| **Network** | Stellar testnet |
| **Explorer** | https://stellar.expert/explorer/testnet/contract/CCDPW5KIRBXYLM5WKND5M6FCEN3LARRQOH3YVK45DVVCLBA4BBK2ZHLI |

Initialized with: `admin` = `zain` deploy key, `bridge` =
`GDBY24O7XLV5HN56D4O24F6G6RHXL7EVJVEQFPYYEW4RA5RBPXYOBKA4` (ZihuBridge testnet
backend), `xlm_token` = native XLM SAC
`CDLZFC3SYJYDZT7K67VZ75HPJVIEUVNIXF47ZG2FB2RMQQVU2HHGCYSC`, `min_deposit` =
`1000000` (0.1 XLM).

> The `router` is currently set to the native SAC as a **placeholder** so the
> deposit/reveal/refund paths are live. Point it at a real Soroswap-style testnet
> router before exercising `execute_swap` on-chain.

### Deploy commands

```bash
# 1. Upload + instantiate
stellar contract deploy \
  --wasm target/wasm32v1-none/release/zihu_bridge_htlc.wasm \
  --source zain --network testnet

# 2. Initialize (admin auth)
stellar contract invoke --id <CONTRACT_ID> --source zain --network testnet -- \
  initialize \
  --admin  <ADMIN_G...> \
  --bridge <BRIDGE_G...> \
  --router <ROUTER_C...> \
  --xlm_token $(stellar contract id asset --asset native --network testnet) \
  --min_deposit 1000000

# 3. Read live state
stellar contract invoke --id <CONTRACT_ID> --source zain --network testnet --send=no -- get_config
```

## Backend integration (Laravel)

Mirror the existing `ExecuteSwapJob` state machine onto these calls:

1. On Stellar-side deposit intent, have the user call `deposit(...)`; store the
   returned `id` on the `Swap` row (alongside `swap_deposits`).
2. Once the XRPL escrow is confirmed (`XrplDepositScanner`), the backend key calls
   `execute_swap(id)` — the analogue of `StellarSwapService::xlmTokenToXlm`, but
   trustless and refundable.
3. When the XRPL preimage is known, call `reveal_secret(id, preimage)` to release
   XLM to the bridge wallet.
4. `RefundExpiredSwapJob` becomes a safety net only: if anything stalls, anyone
   (including the user) can call `claim_refund(id)` after 2 hours.
