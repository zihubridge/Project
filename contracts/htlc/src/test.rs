#![cfg(test)]

use super::*;
use soroban_sdk::{
    symbol_short,
    testutils::{Address as _, Ledger as _},
    token::{StellarAssetClient, TokenClient},
    Address, Bytes, BytesN, Env,
};

// ---------------------------------------------------------------------------
// Mock DEX router
// ---------------------------------------------------------------------------
//
// Receives `token_in` (already transferred in by the HTLC), pays out
// `amount_in * num / den` of `token_out` from its own reserve, and returns the
// amount paid. It deliberately does NOT enforce `min_out`, so the HTLC's own
// slippage guard is what gets exercised.

#[contract]
pub struct MockRouter;

#[contractimpl]
impl MockRouter {
    pub fn init(env: Env, num: i128, den: i128) {
        env.storage().instance().set(&symbol_short!("num"), &num);
        env.storage().instance().set(&symbol_short!("den"), &den);
    }

    pub fn swap(
        env: Env,
        token_in: Address,
        token_out: Address,
        amount_in: i128,
        min_out: i128,
        to: Address,
    ) -> i128 {
        let num: i128 = env.storage().instance().get(&symbol_short!("num")).unwrap();
        let den: i128 = env.storage().instance().get(&symbol_short!("den")).unwrap();
        let out = amount_in.checked_mul(num).unwrap().checked_div(den).unwrap();

        let router = env.current_contract_address();
        TokenClient::new(&env, &token_out).transfer(&router, &to, &out);

        let _ = (token_in, min_out); // ignored by the mock on purpose
        out
    }
}

// ---------------------------------------------------------------------------
// Fixture
// ---------------------------------------------------------------------------

const START_TIME: u64 = 1_000;
const MIN_DEPOSIT: i128 = 100;

struct Fixture<'a> {
    env: Env,
    client: HtlcContractClient<'a>,
    admin: Address,
    bridge: Address,
    user: Address,
    token: TokenClient<'a>,
    token_addr: Address,
    xlm: TokenClient<'a>,
    xlm_addr: Address,
    router_id: Address,
}

fn setup_with_rate(num: i128, den: i128) -> Fixture<'static> {
    let env = Env::default();
    env.mock_all_auths();
    env.ledger().with_mut(|l| l.timestamp = START_TIME);

    let admin = Address::generate(&env);
    let bridge = Address::generate(&env);
    let user = Address::generate(&env);

    // Deposited token.
    let token_issuer = Address::generate(&env);
    let token_sac = env.register_stellar_asset_contract_v2(token_issuer);
    let token_addr = token_sac.address();
    let token = TokenClient::new(&env, &token_addr);
    StellarAssetClient::new(&env, &token_addr).mint(&user, &10_000);

    // XLM (native SAC stand-in).
    let xlm_issuer = Address::generate(&env);
    let xlm_sac = env.register_stellar_asset_contract_v2(xlm_issuer);
    let xlm_addr = xlm_sac.address();
    let xlm = TokenClient::new(&env, &xlm_addr);
    let xlm_admin = StellarAssetClient::new(&env, &xlm_addr);

    // Router + reserve.
    let router_id = env.register(MockRouter, ());
    MockRouterClient::new(&env, &router_id).init(&num, &den);
    xlm_admin.mint(&router_id, &1_000_000);

    // HTLC.
    let contract_id = env.register(HtlcContract, ());
    let client = HtlcContractClient::new(&env, &contract_id);
    client.initialize(&admin, &bridge, &router_id, &xlm_addr, &MIN_DEPOSIT);

    Fixture {
        env,
        client,
        admin,
        bridge,
        user,
        token,
        token_addr,
        xlm,
        xlm_addr,
        router_id,
    }
}

fn setup() -> Fixture<'static> {
    setup_with_rate(1, 1) // 1:1 swap rate
}

fn hash(env: &Env, secret: &Bytes) -> BytesN<32> {
    env.crypto().sha256(secret).into()
}

fn secret_bytes(env: &Env, tag: u8) -> Bytes {
    Bytes::from_array(env, &[tag; 32])
}

// A default deposit of 1_000 tokens with a 1:1 min-out of 900.
fn do_deposit(f: &Fixture, secret_tag: u8) -> (u64, Bytes) {
    let secret = secret_bytes(&f.env, secret_tag);
    let hl = hash(&f.env, &secret);
    let id = f.client.deposit(&f.user, &f.token_addr, &1_000, &hl, &900);
    (id, secret)
}

fn advance_past_timeout(f: &Fixture) {
    f.env
        .ledger()
        .with_mut(|l| l.timestamp = START_TIME + TIMEOUT_SECONDS);
}

// ---------------------------------------------------------------------------
// initialize
// ---------------------------------------------------------------------------

#[test]
fn test_initialize_sets_config() {
    let f = setup();
    let cfg = f.client.get_config();
    assert_eq!(cfg.admin, f.admin);
    assert_eq!(cfg.bridge, f.bridge);
    assert_eq!(cfg.router, f.router_id);
    assert_eq!(cfg.xlm_token, f.xlm_addr);
    assert_eq!(cfg.min_deposit, MIN_DEPOSIT);
    assert_eq!(f.client.swap_count(), 0);
}

#[test]
fn test_initialize_twice_fails() {
    let f = setup();
    let res = f
        .client
        .try_initialize(&f.admin, &f.bridge, &f.router_id, &f.xlm_addr, &MIN_DEPOSIT);
    assert_eq!(res, Err(Ok(Error::AlreadyInitialized)));
}

#[test]
fn test_initialize_zero_min_deposit_fails() {
    let env = Env::default();
    env.mock_all_auths();
    let admin = Address::generate(&env);
    let bridge = Address::generate(&env);
    let router = Address::generate(&env);
    let xlm = Address::generate(&env);
    let contract_id = env.register(HtlcContract, ());
    let client = HtlcContractClient::new(&env, &contract_id);
    let res = client.try_initialize(&admin, &bridge, &router, &xlm, &0);
    assert_eq!(res, Err(Ok(Error::InvalidAmount)));
}

#[test]
fn test_uninitialized_deposit_fails() {
    let env = Env::default();
    env.mock_all_auths();
    let user = Address::generate(&env);
    let token = Address::generate(&env);
    let contract_id = env.register(HtlcContract, ());
    let client = HtlcContractClient::new(&env, &contract_id);
    let hl = hash(&env, &secret_bytes(&env, 7));
    let res = client.try_deposit(&user, &token, &1_000, &hl, &900);
    assert_eq!(res, Err(Ok(Error::NotInitialized)));
}

// ---------------------------------------------------------------------------
// deposit
// ---------------------------------------------------------------------------

#[test]
fn test_deposit_locks_funds() {
    let f = setup();
    let user_before = f.token.balance(&f.user);
    let (id, _) = do_deposit(&f, 1);

    let swap = f.client.get_swap(&id);
    assert_eq!(swap.status, Status::Locked);
    assert_eq!(swap.amount, 1_000);
    assert_eq!(swap.user, f.user);
    assert_eq!(swap.token, f.token_addr);
    assert_eq!(swap.timeout, START_TIME + TIMEOUT_SECONDS);
    assert_eq!(swap.xlm_out, 0);

    // Funds moved from user into the contract.
    assert_eq!(f.token.balance(&f.user), user_before - 1_000);
    assert_eq!(f.token.balance(&f.client.address), 1_000);
    assert_eq!(f.client.swap_count(), 1);
}

#[test]
fn test_deposit_returns_incrementing_ids() {
    let f = setup();
    let (id0, _) = do_deposit(&f, 1);
    let (id1, _) = do_deposit(&f, 2);
    let (id2, _) = do_deposit(&f, 3);
    assert_eq!(id0, 0);
    assert_eq!(id1, 1);
    assert_eq!(id2, 2);
    assert_eq!(f.client.swap_count(), 3);
}

#[test]
fn test_deposit_below_minimum_rejected() {
    let f = setup();
    let hl = hash(&f.env, &secret_bytes(&f.env, 1));
    let res = f.client.try_deposit(&f.user, &f.token_addr, &99, &hl, &900);
    assert_eq!(res, Err(Ok(Error::BelowMinimum)));
}

#[test]
fn test_deposit_at_minimum_accepted() {
    let f = setup();
    let hl = hash(&f.env, &secret_bytes(&f.env, 1));
    let id = f.client.deposit(&f.user, &f.token_addr, &MIN_DEPOSIT, &hl, &1);
    assert_eq!(f.client.get_swap(&id).amount, MIN_DEPOSIT);
}

#[test]
fn test_deposit_zero_amount_rejected() {
    let f = setup();
    let hl = hash(&f.env, &secret_bytes(&f.env, 1));
    let res = f.client.try_deposit(&f.user, &f.token_addr, &0, &hl, &900);
    assert_eq!(res, Err(Ok(Error::InvalidAmount)));
}

#[test]
fn test_deposit_negative_amount_rejected() {
    let f = setup();
    let hl = hash(&f.env, &secret_bytes(&f.env, 1));
    let res = f.client.try_deposit(&f.user, &f.token_addr, &-5, &hl, &900);
    assert_eq!(res, Err(Ok(Error::InvalidAmount)));
}

#[test]
fn test_deposit_zero_min_out_rejected() {
    let f = setup();
    let hl = hash(&f.env, &secret_bytes(&f.env, 1));
    let res = f.client.try_deposit(&f.user, &f.token_addr, &1_000, &hl, &0);
    assert_eq!(res, Err(Ok(Error::InvalidMinOut)));
}

// ---------------------------------------------------------------------------
// happy path
// ---------------------------------------------------------------------------

#[test]
fn test_happy_path_deposit_swap_reveal_release() {
    let f = setup();
    let bridge_xlm_before = f.xlm.balance(&f.bridge);

    let (id, secret) = do_deposit(&f, 42);
    assert_eq!(f.client.get_swap(&id).status, Status::Locked);

    f.client.execute_swap(&id);
    let swapped = f.client.get_swap(&id);
    assert_eq!(swapped.status, Status::Swapped);
    assert_eq!(swapped.xlm_out, 1_000); // 1:1 rate

    f.client.reveal_secret(&id, &secret);
    let released = f.client.get_swap(&id);
    assert_eq!(released.status, Status::Released);

    // Bridge received exactly the swapped XLM.
    assert_eq!(f.xlm.balance(&f.bridge), bridge_xlm_before + 1_000);
    // Contract holds nothing afterwards.
    assert_eq!(f.xlm.balance(&f.client.address), 0);
    assert_eq!(f.token.balance(&f.client.address), 0);
}

// ---------------------------------------------------------------------------
// execute_swap
// ---------------------------------------------------------------------------

#[test]
fn test_execute_swap_moves_token_and_sets_xlm_out() {
    let f = setup_with_rate(3, 2); // 1.5x
    let (id, _) = do_deposit(&f, 5);
    f.client.execute_swap(&id);

    let swap = f.client.get_swap(&id);
    assert_eq!(swap.status, Status::Swapped);
    assert_eq!(swap.xlm_out, 1_500);
    // Contract now holds XLM, no more of the input token.
    assert_eq!(f.token.balance(&f.client.address), 0);
    assert_eq!(f.xlm.balance(&f.client.address), 1_500);
}

#[test]
fn test_execute_swap_enforces_min_out() {
    // 1:2 rate => 1_000 in yields 500 out, below the 900 floor.
    let f = setup_with_rate(1, 2);
    let (id, _) = do_deposit(&f, 5);
    let res = f.client.try_execute_swap(&id);
    assert_eq!(res, Err(Ok(Error::SlippageExceeded)));
    // State untouched.
    assert_eq!(f.client.get_swap(&id).status, Status::Locked);
}

#[test]
fn test_execute_swap_unauthorized_rejected() {
    let f = setup();
    let (id, _) = do_deposit(&f, 5);
    // Drop all mocked auths: the bridge no longer authorizes.
    f.env.mock_auths(&[]);
    let res = f.client.try_execute_swap(&id);
    assert!(res.is_err());
    // Restore auths and confirm state was never advanced.
    f.env.mock_all_auths();
    assert_eq!(f.client.get_swap(&id).status, Status::Locked);
}

#[test]
fn test_execute_swap_unknown_id_rejected() {
    let f = setup();
    let res = f.client.try_execute_swap(&999);
    assert_eq!(res, Err(Ok(Error::SwapNotFound)));
}

#[test]
fn test_execute_swap_twice_rejected() {
    let f = setup();
    let (id, _) = do_deposit(&f, 5);
    f.client.execute_swap(&id);
    let res = f.client.try_execute_swap(&id);
    assert_eq!(res, Err(Ok(Error::InvalidState)));
}

#[test]
fn test_execute_swap_after_timeout_rejected() {
    let f = setup();
    let (id, _) = do_deposit(&f, 5);
    advance_past_timeout(&f);
    let res = f.client.try_execute_swap(&id);
    assert_eq!(res, Err(Ok(Error::Expired)));
    assert_eq!(f.client.get_swap(&id).status, Status::Locked);
}

// ---------------------------------------------------------------------------
// reveal_secret
// ---------------------------------------------------------------------------

#[test]
fn test_reveal_releases_exact_amount_to_bridge() {
    let f = setup_with_rate(2, 1); // 2x
    let bridge_before = f.xlm.balance(&f.bridge);
    let (id, secret) = do_deposit(&f, 9);
    f.client.execute_swap(&id);
    let out = f.client.get_swap(&id).xlm_out;
    assert_eq!(out, 2_000);
    f.client.reveal_secret(&id, &secret);
    assert_eq!(f.xlm.balance(&f.bridge), bridge_before + 2_000);
}

#[test]
fn test_reveal_wrong_secret_rejected() {
    let f = setup();
    let (id, _correct) = do_deposit(&f, 10);
    f.client.execute_swap(&id);
    let wrong = secret_bytes(&f.env, 99);
    let res = f.client.try_reveal_secret(&id, &wrong);
    assert_eq!(res, Err(Ok(Error::InvalidSecret)));
    assert_eq!(f.client.get_swap(&id).status, Status::Swapped);
}

#[test]
fn test_reveal_unauthorized_rejected() {
    let f = setup();
    let (id, secret) = do_deposit(&f, 11);
    f.client.execute_swap(&id);
    f.env.mock_auths(&[]);
    let res = f.client.try_reveal_secret(&id, &secret);
    assert!(res.is_err());
    f.env.mock_all_auths();
    assert_eq!(f.client.get_swap(&id).status, Status::Swapped);
}

#[test]
fn test_reveal_before_swap_rejected() {
    let f = setup();
    let (id, secret) = do_deposit(&f, 12);
    // Still Locked — cannot reveal before execute_swap.
    let res = f.client.try_reveal_secret(&id, &secret);
    assert_eq!(res, Err(Ok(Error::InvalidState)));
}

#[test]
fn test_reveal_twice_rejected_double_claim() {
    let f = setup();
    let (id, secret) = do_deposit(&f, 13);
    f.client.execute_swap(&id);
    f.client.reveal_secret(&id, &secret);
    // Second reveal must fail — no double claim.
    let res = f.client.try_reveal_secret(&id, &secret);
    assert_eq!(res, Err(Ok(Error::InvalidState)));
}

#[test]
fn test_secret_bound_to_its_own_swap() {
    let f = setup();
    // Two swaps with distinct secrets.
    let (id_a, secret_a) = do_deposit(&f, 21);
    let (id_b, _secret_b) = do_deposit(&f, 22);
    f.client.execute_swap(&id_b);
    // Secret A does not unlock swap B.
    let res = f.client.try_reveal_secret(&id_b, &secret_a);
    assert_eq!(res, Err(Ok(Error::InvalidSecret)));
    // But it does unlock swap A once swapped.
    f.client.execute_swap(&id_a);
    f.client.reveal_secret(&id_a, &secret_a);
    assert_eq!(f.client.get_swap(&id_a).status, Status::Released);
}

// ---------------------------------------------------------------------------
// claim_refund
// ---------------------------------------------------------------------------

#[test]
fn test_refund_after_timeout_returns_token() {
    let f = setup();
    let user_before = f.token.balance(&f.user);
    let (id, _) = do_deposit(&f, 30);
    assert_eq!(f.token.balance(&f.user), user_before - 1_000);

    advance_past_timeout(&f);
    f.client.claim_refund(&id);

    let swap = f.client.get_swap(&id);
    assert_eq!(swap.status, Status::Refunded);
    // Original token fully returned.
    assert_eq!(f.token.balance(&f.user), user_before);
    assert_eq!(f.token.balance(&f.client.address), 0);
}

#[test]
fn test_refund_before_timeout_rejected() {
    let f = setup();
    let (id, _) = do_deposit(&f, 31);
    let res = f.client.try_claim_refund(&id);
    assert_eq!(res, Err(Ok(Error::NotYetExpired)));
    assert_eq!(f.client.get_swap(&id).status, Status::Locked);
}

#[test]
fn test_refund_is_permissionless() {
    let f = setup();
    let user_before = f.token.balance(&f.user);
    let (id, _) = do_deposit(&f, 32);
    advance_past_timeout(&f);

    // No auth mocked at all: claim_refund still succeeds and cannot be blocked.
    f.env.mock_auths(&[]);
    f.client.claim_refund(&id);

    assert_eq!(f.client.get_swap(&id).status, Status::Refunded);
    assert_eq!(f.token.balance(&f.user), user_before);
}

#[test]
fn test_double_refund_prevented() {
    let f = setup();
    let (id, _) = do_deposit(&f, 33);
    advance_past_timeout(&f);
    f.client.claim_refund(&id);
    // Second refund must fail.
    let res = f.client.try_claim_refund(&id);
    assert_eq!(res, Err(Ok(Error::InvalidState)));
}

#[test]
fn test_refund_after_release_rejected() {
    let f = setup();
    let (id, secret) = do_deposit(&f, 34);
    f.client.execute_swap(&id);
    f.client.reveal_secret(&id, &secret);
    advance_past_timeout(&f);
    // Already Released — refund must fail.
    let res = f.client.try_claim_refund(&id);
    assert_eq!(res, Err(Ok(Error::InvalidState)));
}

#[test]
fn test_refund_of_swapped_returns_xlm_to_user() {
    let f = setup(); // 1:1
    let user_xlm_before = f.xlm.balance(&f.user);
    let (id, _) = do_deposit(&f, 35);
    f.client.execute_swap(&id);
    assert_eq!(f.client.get_swap(&id).status, Status::Swapped);

    advance_past_timeout(&f);
    f.client.claim_refund(&id);

    let swap = f.client.get_swap(&id);
    assert_eq!(swap.status, Status::Refunded);
    // TOKEN already swapped, so the XLM proceeds go back to the user.
    assert_eq!(f.xlm.balance(&f.user), user_xlm_before + 1_000);
    assert_eq!(f.xlm.balance(&f.client.address), 0);
}

#[test]
fn test_reveal_after_refund_rejected_mutual_exclusion() {
    let f = setup();
    let (id, secret) = do_deposit(&f, 36);
    f.client.execute_swap(&id);
    advance_past_timeout(&f);
    f.client.claim_refund(&id); // refund wins the race
    let res = f.client.try_reveal_secret(&id, &secret);
    assert_eq!(res, Err(Ok(Error::InvalidState)));
}

#[test]
fn test_refund_unknown_id_rejected() {
    let f = setup();
    let res = f.client.try_claim_refund(&123);
    assert_eq!(res, Err(Ok(Error::SwapNotFound)));
}

// ---------------------------------------------------------------------------
// misc / views / admin
// ---------------------------------------------------------------------------

#[test]
fn test_multiple_swaps_independent() {
    let f = setup();
    let (id_a, secret_a) = do_deposit(&f, 40);
    let (id_b, _secret_b) = do_deposit(&f, 41);

    // Complete A.
    f.client.execute_swap(&id_a);
    f.client.reveal_secret(&id_a, &secret_a);
    assert_eq!(f.client.get_swap(&id_a).status, Status::Released);

    // B untouched, then refunded independently.
    assert_eq!(f.client.get_swap(&id_b).status, Status::Locked);
    advance_past_timeout(&f);
    f.client.claim_refund(&id_b);
    assert_eq!(f.client.get_swap(&id_b).status, Status::Refunded);
}

#[test]
fn test_get_swap_unknown_id_rejected() {
    let f = setup();
    let res = f.client.try_get_swap(&555);
    assert_eq!(res, Err(Ok(Error::SwapNotFound)));
}

#[test]
fn test_set_bridge_rotates_authorized_address() {
    let f = setup();
    let new_bridge = Address::generate(&f.env);
    f.client.set_bridge(&new_bridge);
    assert_eq!(f.client.get_config().bridge, new_bridge);

    // The new bridge can now drive a swap end-to-end.
    let (id, secret) = do_deposit(&f, 50);
    f.client.execute_swap(&id);
    let before = f.xlm.balance(&new_bridge);
    f.client.reveal_secret(&id, &secret);
    assert_eq!(f.xlm.balance(&new_bridge), before + 1_000);
}

#[test]
fn test_large_amount_overflow_safe() {
    // A very large (but in-range) deposit works; timeout math stays overflow-safe.
    let f = setup();
    let big: i128 = 1_000_000_000_000_000; // 1e15
    StellarAssetClient::new(&f.env, &f.token_addr).mint(&f.user, &big);
    let hl = hash(&f.env, &secret_bytes(&f.env, 60));
    let id = f.client.deposit(&f.user, &f.token_addr, &big, &hl, &1);
    assert_eq!(f.client.get_swap(&id).amount, big);
    assert_eq!(f.client.get_swap(&id).timeout, START_TIME + TIMEOUT_SECONDS);
}
