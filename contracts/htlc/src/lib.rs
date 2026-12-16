#![no_std]
//! # ZihuBridge HTLC — Hash Time-Locked Contract
//!
//! On-chain settlement primitive for ZihuBridge cross-chain atomic swaps between
//! Stellar and XRPL. The Laravel backend (the authorized `bridge` address) drives
//! the lifecycle; the contract enforces the atomicity guarantees so neither the
//! user nor the bridge can cheat.
//!
//! ## Lifecycle
//! ```text
//!   deposit()        user locks TOKEN under a hashlock + 2h timeout   -> Locked
//!   execute_swap()   bridge swaps TOKEN -> XLM on the DEX (min-out)    -> Swapped
//!   reveal_secret()  bridge reveals preimage, XLM released to bridge   -> Released
//!   claim_refund()   after 2h with no reveal, anyone refunds the user  -> Refunded
//! ```
//!
//! ## Atomicity / safety model
//! * Mutual exclusion is enforced by the per-swap `Status`. Whichever of
//!   `reveal_secret` / `claim_refund` runs first flips the terminal state; the
//!   other then fails. This prevents both double-claim and double-refund.
//! * `execute_swap` is only valid *before* the timeout, so the refund guarantee
//!   after timeout can never race an in-flight DEX swap.
//! * `claim_refund` is permissionless and cannot be blocked by the bridge — after
//!   the timeout anyone may return the funds to the user.
//! * Stellar's classic order-book DEX is not callable from Soroban, so
//!   `execute_swap` routes through a configurable AMM router contract (e.g.
//!   Soroswap) and enforces a minimum output on-chain.

use soroban_sdk::{
    contract, contractclient, contracterror, contractevent, contractimpl, contracttype,
    token::TokenClient, Address, Bytes, BytesN, Env,
};

/// 2-hour hash-time-lock, in seconds.
const TIMEOUT_SECONDS: u64 = 2 * 60 * 60; // 7200

// TTL management (~5s ledgers).
const DAY_IN_LEDGERS: u32 = 17_280;
const INSTANCE_BUMP: u32 = 30 * DAY_IN_LEDGERS;
const INSTANCE_THRESHOLD: u32 = 25 * DAY_IN_LEDGERS;
const SWAP_BUMP: u32 = 30 * DAY_IN_LEDGERS;
const SWAP_THRESHOLD: u32 = 25 * DAY_IN_LEDGERS;

// ---------------------------------------------------------------------------
// Errors
// ---------------------------------------------------------------------------

#[contracterror]
#[derive(Copy, Clone, Debug, Eq, PartialEq, PartialOrd, Ord)]
#[repr(u32)]
pub enum Error {
    /// initialize() called more than once.
    AlreadyInitialized = 1,
    /// A lifecycle call arrived before initialize().
    NotInitialized = 2,
    /// Amount is zero or negative.
    InvalidAmount = 3,
    /// Deposit is below the configured minimum.
    BelowMinimum = 4,
    /// No swap exists for the given id.
    SwapNotFound = 5,
    /// Swap is not in the state this call requires.
    InvalidState = 6,
    /// Refund attempted before the timeout elapsed.
    NotYetExpired = 7,
    /// execute_swap attempted at/after the timeout.
    Expired = 8,
    /// Revealed preimage does not hash to the stored hashlock.
    InvalidSecret = 9,
    /// DEX returned less than the enforced minimum output.
    SlippageExceeded = 10,
    /// Checked arithmetic overflowed.
    Overflow = 11,
    /// min_xlm_out was zero or negative.
    InvalidMinOut = 12,
}

// ---------------------------------------------------------------------------
// State
// ---------------------------------------------------------------------------

/// Lifecycle state of a single swap. Also the mutual-exclusion guard that makes
/// claim/refund atomic.
#[contracttype]
#[derive(Copy, Clone, Debug, Eq, PartialEq)]
pub enum Status {
    /// Funds locked; awaiting the DEX swap.
    Locked = 0,
    /// TOKEN swapped to XLM; awaiting secret reveal (or refund).
    Swapped = 1,
    /// Secret revealed; XLM released to the bridge. Terminal.
    Released = 2,
    /// Timed out; funds returned to the user. Terminal.
    Refunded = 3,
}

/// Immutable-once-set configuration, held in instance storage.
#[contracttype]
#[derive(Clone, Debug, PartialEq)]
pub struct Config {
    /// May reconfigure the bridge/router; the operational owner.
    pub admin: Address,
    /// The ZihuBridge backend — the only address allowed to run
    /// `execute_swap` and `reveal_secret`.
    pub bridge: Address,
    /// AMM router contract used to swap TOKEN -> XLM.
    pub router: Address,
    /// The Stellar Asset Contract address representing native XLM.
    pub xlm_token: Address,
    /// Minimum accepted deposit amount (in the deposited token's smallest unit).
    pub min_deposit: i128,
}

/// Per-swap record, held in persistent storage keyed by id.
#[contracttype]
#[derive(Clone, Debug, PartialEq)]
pub struct SwapData {
    /// Original depositor; the sole beneficiary of a refund.
    pub user: Address,
    /// The deposited SEP-41 token.
    pub token: Address,
    /// Locked token amount.
    pub amount: i128,
    /// sha256(secret) set at deposit time.
    pub hashlock: BytesN<32>,
    /// Ledger timestamp at/after which the refund path opens.
    pub timeout: u64,
    /// Minimum XLM the DEX swap must yield.
    pub min_xlm_out: i128,
    /// Actual XLM received from the DEX (0 until Swapped).
    pub xlm_out: i128,
    /// Lifecycle state.
    pub status: Status,
}

#[contracttype]
enum DataKey {
    Config,
    Counter,
    Swap(u64),
}

// ---------------------------------------------------------------------------
// Events
// ---------------------------------------------------------------------------

/// Emitted when a user locks funds. Topics: ("deposit", id).
#[contractevent(topics = ["deposit"])]
#[derive(Clone)]
pub struct DepositEvent {
    #[topic]
    pub id: u64,
    pub user: Address,
    pub token: Address,
    pub amount: i128,
    pub timeout: u64,
}

/// Emitted when the locked token is swapped to XLM. Topics: ("swapped", id).
#[contractevent(topics = ["swapped"])]
#[derive(Clone)]
pub struct SwappedEvent {
    #[topic]
    pub id: u64,
    pub amount_in: i128,
    pub amount_out: i128,
}

/// Emitted when the secret is revealed and XLM is released. Topics: ("released", id).
#[contractevent(topics = ["released"])]
#[derive(Clone)]
pub struct ReleasedEvent {
    #[topic]
    pub id: u64,
    pub bridge: Address,
    pub amount: i128,
}

/// Emitted on a permissionless refund. Topics: ("refunded", id).
#[contractevent(topics = ["refunded"])]
#[derive(Clone)]
pub struct RefundedEvent {
    #[topic]
    pub id: u64,
    pub user: Address,
    pub token: Address,
    pub amount: i128,
}

// ---------------------------------------------------------------------------
// DEX router interface
// ---------------------------------------------------------------------------

/// Minimal AMM router interface. The HTLC transfers `amount_in` of `token_in`
/// to the router, then calls `swap`, which delivers the output of `token_out`
/// to `to` and returns the amount delivered. A real deployment points this at a
/// Soroswap-style router; tests use a mock.
#[contractclient(name = "DexRouterClient")]
pub trait DexRouter {
    fn swap(
        env: Env,
        token_in: Address,
        token_out: Address,
        amount_in: i128,
        min_out: i128,
        to: Address,
    ) -> i128;
}

// ---------------------------------------------------------------------------
// Contract
// ---------------------------------------------------------------------------

#[contract]
pub struct HtlcContract;

#[contractimpl]
impl HtlcContract {
    /// One-time setup. `admin` owns configuration; `bridge` is the authorized
    /// backend; `router` + `xlm_token` wire up the DEX leg; `min_deposit` gates
    /// deposits.
    pub fn initialize(
        env: Env,
        admin: Address,
        bridge: Address,
        router: Address,
        xlm_token: Address,
        min_deposit: i128,
    ) -> Result<(), Error> {
        if env.storage().instance().has(&DataKey::Config) {
            return Err(Error::AlreadyInitialized);
        }
        if min_deposit <= 0 {
            return Err(Error::InvalidAmount);
        }
        admin.require_auth();

        let config = Config {
            admin,
            bridge,
            router,
            xlm_token,
            min_deposit,
        };
        env.storage().instance().set(&DataKey::Config, &config);
        env.storage().instance().set(&DataKey::Counter, &0u64);
        Self::bump_instance(&env);
        Ok(())
    }

    /// Lock a user's token deposit under `hashlock` with a 2-hour timer.
    /// Does **not** swap — just custodies the funds. Returns the new swap id.
    ///
    /// * `amount` must be positive and >= `min_deposit`.
    /// * `min_xlm_out` is the slippage floor enforced later in `execute_swap`.
    pub fn deposit(
        env: Env,
        user: Address,
        token: Address,
        amount: i128,
        hashlock: BytesN<32>,
        min_xlm_out: i128,
    ) -> Result<u64, Error> {
        let config = Self::load_config(&env)?;
        user.require_auth();

        if amount <= 0 {
            return Err(Error::InvalidAmount);
        }
        if amount < config.min_deposit {
            return Err(Error::BelowMinimum);
        }
        if min_xlm_out <= 0 {
            return Err(Error::InvalidMinOut);
        }

        // Timer: now + 2h, overflow-checked.
        let now = env.ledger().timestamp();
        let timeout = now.checked_add(TIMEOUT_SECONDS).ok_or(Error::Overflow)?;

        // Pull the tokens into custody. Requires the user to have authorized the
        // transfer (covered by user.require_auth() above at the tx level).
        let contract = env.current_contract_address();
        TokenClient::new(&env, &token).transfer(&user, &contract, &amount);

        // Allocate an id, overflow-checked.
        let id: u64 = env.storage().instance().get(&DataKey::Counter).unwrap_or(0);
        let next = id.checked_add(1).ok_or(Error::Overflow)?;
        env.storage().instance().set(&DataKey::Counter, &next);

        let swap = SwapData {
            user: user.clone(),
            token: token.clone(),
            amount,
            hashlock,
            timeout,
            min_xlm_out,
            xlm_out: 0,
            status: Status::Locked,
        };
        Self::save_swap(&env, id, &swap);
        Self::bump_instance(&env);

        DepositEvent {
            id,
            user,
            token,
            amount,
            timeout,
        }
        .publish(&env);
        Ok(id)
    }

    /// Swap the locked TOKEN to XLM on the DEX, enforcing `min_xlm_out`.
    /// Only the bridge may call, only while `Locked`, and only before timeout.
    pub fn execute_swap(env: Env, id: u64) -> Result<(), Error> {
        let config = Self::load_config(&env)?;
        config.bridge.require_auth();

        let mut swap = Self::load_swap(&env, id)?;
        if swap.status != Status::Locked {
            return Err(Error::InvalidState);
        }
        // Refuse once the refund window has opened, so a swap can never race a
        // refund.
        if env.ledger().timestamp() >= swap.timeout {
            return Err(Error::Expired);
        }

        let contract = env.current_contract_address();

        // Hand the input to the router, then swap. Both live in one transaction,
        // so a slippage revert unwinds the transfer too (atomic).
        TokenClient::new(&env, &swap.token).transfer(&contract, &config.router, &swap.amount);

        let amount_out = DexRouterClient::new(&env, &config.router).swap(
            &swap.token,
            &config.xlm_token,
            &swap.amount,
            &swap.min_xlm_out,
            &contract,
        );

        // Defense in depth: enforce the floor at the contract level regardless of
        // what the router claims to guarantee.
        if amount_out < swap.min_xlm_out {
            return Err(Error::SlippageExceeded);
        }

        swap.xlm_out = amount_out;
        swap.status = Status::Swapped;
        Self::save_swap(&env, id, &swap);

        SwappedEvent {
            id,
            amount_in: swap.amount,
            amount_out,
        }
        .publish(&env);
        Ok(())
    }

    /// Reveal the preimage of the hashlock and release the swapped XLM to the
    /// bridge. Only the bridge may call; only while `Swapped`; the preimage must
    /// hash to the stored hashlock.
    pub fn reveal_secret(env: Env, id: u64, preimage: Bytes) -> Result<(), Error> {
        let config = Self::load_config(&env)?;
        config.bridge.require_auth();

        let mut swap = Self::load_swap(&env, id)?;
        if swap.status != Status::Swapped {
            return Err(Error::InvalidState);
        }

        let computed: BytesN<32> = env.crypto().sha256(&preimage).into();
        if computed != swap.hashlock {
            return Err(Error::InvalidSecret);
        }

        // Terminal transition first — reentrancy/double-claim safe.
        swap.status = Status::Released;
        Self::save_swap(&env, id, &swap);

        let contract = env.current_contract_address();
        TokenClient::new(&env, &config.xlm_token).transfer(&contract, &config.bridge, &swap.xlm_out);

        ReleasedEvent {
            id,
            bridge: config.bridge,
            amount: swap.xlm_out,
        }
        .publish(&env);
        Ok(())
    }

    /// Permissionless refund after the timeout. Anyone may call — no bridge
    /// signature required and the bridge cannot block it. Returns the original
    /// TOKEN if the swap never executed, otherwise the swapped XLM.
    pub fn claim_refund(env: Env, id: u64) -> Result<(), Error> {
        let config = Self::load_config(&env)?;
        let mut swap = Self::load_swap(&env, id)?;

        // Only refundable from a non-terminal state (blocks double refund and
        // refund-after-release).
        if swap.status != Status::Locked && swap.status != Status::Swapped {
            return Err(Error::InvalidState);
        }
        if env.ledger().timestamp() < swap.timeout {
            return Err(Error::NotYetExpired);
        }

        let contract = env.current_contract_address();
        let (refund_token, refund_amount) = match swap.status {
            Status::Locked => (swap.token.clone(), swap.amount),
            // TOKEN was already converted; return the XLM proceeds instead.
            _ => (config.xlm_token.clone(), swap.xlm_out),
        };

        // Terminal transition before the external call.
        swap.status = Status::Refunded;
        Self::save_swap(&env, id, &swap);

        TokenClient::new(&env, &refund_token).transfer(&contract, &swap.user, &refund_amount);

        RefundedEvent {
            id,
            user: swap.user,
            token: refund_token,
            amount: refund_amount,
        }
        .publish(&env);
        Ok(())
    }

    // ---- read-only views ------------------------------------------------

    pub fn get_swap(env: Env, id: u64) -> Result<SwapData, Error> {
        Self::load_swap(&env, id)
    }

    pub fn get_config(env: Env) -> Result<Config, Error> {
        Self::load_config(&env)
    }

    /// Total number of swaps ever created.
    pub fn swap_count(env: Env) -> u64 {
        env.storage().instance().get(&DataKey::Counter).unwrap_or(0)
    }

    /// Admin-only: rotate the authorized bridge address.
    pub fn set_bridge(env: Env, new_bridge: Address) -> Result<(), Error> {
        let mut config = Self::load_config(&env)?;
        config.admin.require_auth();
        config.bridge = new_bridge;
        env.storage().instance().set(&DataKey::Config, &config);
        Self::bump_instance(&env);
        Ok(())
    }

    // ---- internals ------------------------------------------------------

    fn load_config(env: &Env) -> Result<Config, Error> {
        env.storage()
            .instance()
            .get(&DataKey::Config)
            .ok_or(Error::NotInitialized)
    }

    fn load_swap(env: &Env, id: u64) -> Result<SwapData, Error> {
        env.storage()
            .persistent()
            .get(&DataKey::Swap(id))
            .ok_or(Error::SwapNotFound)
    }

    fn save_swap(env: &Env, id: u64, swap: &SwapData) {
        let key = DataKey::Swap(id);
        env.storage().persistent().set(&key, swap);
        env.storage()
            .persistent()
            .extend_ttl(&key, SWAP_THRESHOLD, SWAP_BUMP);
    }

    fn bump_instance(env: &Env) {
        env.storage()
            .instance()
            .extend_ttl(INSTANCE_THRESHOLD, INSTANCE_BUMP);
    }
}

mod test;
