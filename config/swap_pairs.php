<?php

/*
|--------------------------------------------------------------------------
| SEO swap pair landing pages  (/swap/{from}-to-{to})
|--------------------------------------------------------------------------
| 'coins'  : one entry per coin + network. 'symbol' and 'network' must match
|            crypto_assets.symbol and blockchain_networks.slug in the catalog.
| 'pairs'  : [fromKey, toKey]. URL = /swap/{fromKey}-to-{toKey}.
| A pair whose two assets are not live in the catalog is left out of the
| sitemap and served with noindex, so no dead page gets indexed.
*/

return [

    'coins' => [
        // key        symbol in catalog, ticker shown, coin name, network slug, network name, block time, short about
        'btc'  => ['symbol' => 'BTC',  'ticker' => 'BTC',  'name' => 'Bitcoin',      'network' => 'btc',      'network_name' => 'Bitcoin',      'speed' => 'about 10 minutes per block',
            'about' => 'Bitcoin is the first and largest cryptocurrency. People hold it as long-term savings and move it between wallets and exchanges every day.'],
        'eth'  => ['symbol' => 'ETH',  'ticker' => 'ETH',  'name' => 'Ethereum',     'network' => 'eth',      'network_name' => 'Ethereum',     'speed' => 'about 12 seconds per block',
            'about' => 'Ether is the native coin of Ethereum, the main smart contract network. You need ETH to pay gas for DeFi, NFTs and most tokens.'],
        'sol'  => ['symbol' => 'SOL',  'ticker' => 'SOL',  'name' => 'Solana',       'network' => 'sol',      'network_name' => 'Solana',       'speed' => 'under a second per slot',
            'about' => 'SOL is the native coin of Solana, a fast and low-fee network popular for trading, memecoins and payments.'],
        'usdt' => ['symbol' => 'USDT', 'ticker' => 'USDT', 'name' => 'Tether',       'network' => 'eth',      'network_name' => 'Ethereum (ERC20)', 'speed' => 'about 12 seconds per block',
            'about' => 'USDT (Tether) is the most used dollar stablecoin. One USDT aims to stay worth one US dollar.'],
        'usdc' => ['symbol' => 'USDC', 'ticker' => 'USDC', 'name' => 'USD Coin',     'network' => 'eth',      'network_name' => 'Ethereum (ERC20)', 'speed' => 'about 12 seconds per block',
            'about' => 'USDC is a regulated dollar stablecoin issued by Circle, backed by cash and short-term US treasuries.'],
        'bnb'  => ['symbol' => 'BNB',  'ticker' => 'BNB',  'name' => 'BNB',          'network' => 'bsc',      'network_name' => 'BNB Chain',    'speed' => 'a few seconds per block',
            'about' => 'BNB is the native coin of BNB Chain. It pays gas on BNB Chain and is widely held by Binance users.'],
        'xrp'  => ['symbol' => 'XRP',  'ticker' => 'XRP',  'name' => 'XRP',          'network' => 'xrp',      'network_name' => 'XRP Ledger',   'speed' => '3 to 5 seconds per ledger',
            'about' => 'XRP is the native coin of the XRP Ledger, built for fast and cheap cross-border payments.'],
        'doge' => ['symbol' => 'DOGE', 'ticker' => 'DOGE', 'name' => 'Dogecoin',     'network' => 'doge',     'network_name' => 'Dogecoin',     'speed' => 'about 1 minute per block',
            'about' => 'Dogecoin is the original memecoin, now used for tips and payments thanks to its low fees.'],
        'trx'  => ['symbol' => 'TRX',  'ticker' => 'TRX',  'name' => 'TRON',         'network' => 'tron',     'network_name' => 'Tron',         'speed' => 'about 3 seconds per block',
            'about' => 'TRX is the native coin of Tron, the network that carries most USDT transfers worldwide.'],
        'ltc'  => ['symbol' => 'LTC',  'ticker' => 'LTC',  'name' => 'Litecoin',     'network' => 'ltc',      'network_name' => 'Litecoin',     'speed' => 'about 2.5 minutes per block',
            'about' => 'Litecoin is one of the oldest cryptocurrencies, a lighter and faster version of Bitcoin for payments.'],
        'xlm'  => ['symbol' => 'XLM',  'ticker' => 'XLM',  'name' => 'Stellar',      'network' => 'stellar',  'network_name' => 'Stellar',      'speed' => 'about 5 seconds per ledger',
            'about' => 'XLM (Lumens) is the native coin of Stellar, a payments network used for remittances and tokenized dollars.'],
        'near' => ['symbol' => 'WNEAR','ticker' => 'NEAR', 'name' => 'NEAR Protocol','network' => 'near',     'network_name' => 'NEAR',         'speed' => 'about 1 second per block',
            'about' => 'NEAR is the coin of NEAR Protocol, the network behind NEAR Intents, which powers many ZihuBridge swaps.'],
        'ada'  => ['symbol' => 'ADA',  'ticker' => 'ADA',  'name' => 'Cardano',      'network' => 'cardano',  'network_name' => 'Cardano',      'speed' => 'about 20 seconds per block',
            'about' => 'ADA is the native coin of Cardano, a proof-of-stake network known for research-driven development and staking.'],
        'zec'  => ['symbol' => 'ZEC',  'ticker' => 'ZEC',  'name' => 'Zcash',        'network' => 'zec',      'network_name' => 'Zcash',        'speed' => 'about 75 seconds per block',
            'about' => 'Zcash is a privacy-focused cryptocurrency that supports shielded transactions.'],
        'avax' => ['symbol' => 'AVAX', 'ticker' => 'AVAX', 'name' => 'Avalanche',    'network' => 'avax',     'network_name' => 'Avalanche C-Chain', 'speed' => 'about 2 seconds to finality',
            'about' => 'AVAX is the native coin of Avalanche, a fast smart contract network compatible with Ethereum tools.'],
        'sui'  => ['symbol' => 'SUI',  'ticker' => 'SUI',  'name' => 'Sui',          'network' => 'sui',      'network_name' => 'Sui',          'speed' => 'under a second to finality',
            'about' => 'SUI is the native coin of Sui, a high-speed layer 1 network built with the Move language.'],

        // Same coin on a specific network (bridge pages)
        'usdt-trc20'    => ['symbol' => 'USDT', 'ticker' => 'USDT', 'name' => 'Tether',   'network' => 'tron',  'network_name' => 'Tron (TRC20)',     'speed' => 'about 3 seconds per block',
            'about' => 'USDT on Tron (TRC20) is the most popular way to send dollars because transfers are fast and fees are low.'],
        'usdt-erc20'    => ['symbol' => 'USDT', 'ticker' => 'USDT', 'name' => 'Tether',   'network' => 'eth',   'network_name' => 'Ethereum (ERC20)', 'speed' => 'about 12 seconds per block',
            'about' => 'USDT on Ethereum (ERC20) is the version most DeFi apps and exchanges accept, but gas fees are higher.'],
        'usdt-bep20'    => ['symbol' => 'USDT', 'ticker' => 'USDT', 'name' => 'Tether',   'network' => 'bsc',   'network_name' => 'BNB Chain (BEP20)', 'speed' => 'a few seconds per block',
            'about' => 'USDT on BNB Chain (BEP20) is cheap to move and widely used on Binance and BNB Chain apps.'],
        'usdt-solana'   => ['symbol' => 'USDT', 'ticker' => 'USDT', 'name' => 'Tether',   'network' => 'sol',   'network_name' => 'Solana (SPL)',     'speed' => 'under a second per slot',
            'about' => 'USDT on Solana is an SPL token with near-instant transfers and very small fees.'],
        'usdc-erc20'    => ['symbol' => 'USDC', 'ticker' => 'USDC', 'name' => 'USD Coin', 'network' => 'eth',   'network_name' => 'Ethereum (ERC20)', 'speed' => 'about 12 seconds per block',
            'about' => 'USDC on Ethereum is the deepest USDC market and the default for DeFi, but gas costs more than on other chains.'],
        'usdc-solana'   => ['symbol' => 'USDC', 'ticker' => 'USDC', 'name' => 'USD Coin', 'network' => 'sol',   'network_name' => 'Solana (SPL)',     'speed' => 'under a second per slot',
            'about' => 'USDC on Solana is native Circle USDC with fast, low-cost transfers, used across Solana DEXs and payments.'],
        'usdc-arbitrum' => ['symbol' => 'USDC', 'ticker' => 'USDC', 'name' => 'USD Coin', 'network' => 'arb',   'network_name' => 'Arbitrum',         'speed' => 'a few seconds per block',
            'about' => 'USDC on Arbitrum is native Circle USDC on a popular Ethereum layer 2 with low fees.'],
        'usdc-base'     => ['symbol' => 'USDC', 'ticker' => 'USDC', 'name' => 'USD Coin', 'network' => 'base',  'network_name' => 'Base',             'speed' => 'about 2 seconds per block',
            'about' => 'USDC on Base is native Circle USDC on the Coinbase-built layer 2, cheap to send and widely supported.'],
        'usdc-stellar'  => ['symbol' => 'USDC', 'ticker' => 'USDC', 'name' => 'USD Coin', 'network' => 'stellar', 'network_name' => 'Stellar',        'speed' => 'about 5 seconds per ledger',
            'about' => 'USDC on Stellar is native Circle USDC used for remittances and cash-out services around the world.'],
        'eth-base'      => ['symbol' => 'ETH',  'ticker' => 'ETH',  'name' => 'Ethereum', 'network' => 'base',  'network_name' => 'Base',             'speed' => 'about 2 seconds per block',
            'about' => 'ETH on Base is the gas coin of Base, the layer 2 built by Coinbase. Fees are a small part of Ethereum mainnet fees.'],
        'eth-arbitrum'  => ['symbol' => 'ETH',  'ticker' => 'ETH',  'name' => 'Ethereum', 'network' => 'arb',   'network_name' => 'Arbitrum',         'speed' => 'a few seconds per block',
            'about' => 'ETH on Arbitrum is the gas coin of Arbitrum One, the largest Ethereum layer 2 by DeFi activity.'],
    ],

    // Shown as "Top pairs" on the homepage.
    'featured' => [
        'btc-to-eth', 'eth-to-sol', 'sol-to-eth', 'usdc-arbitrum-to-usdc-solana', 'eth-to-btc', 'usdt-trc20-to-usdt-erc20',
        'eth-to-xlm', 'usdc-erc20-to-usdc-stellar', 'btc-to-xrp', 'sol-to-near', 'eth-to-doge', 'bnb-to-eth',
    ],

    'pairs' => [
        // Majors
        ['btc', 'eth'], ['eth', 'btc'], ['btc', 'sol'], ['sol', 'btc'], ['eth', 'sol'], ['sol', 'eth'],
        ['btc', 'usdt'], ['usdt', 'btc'], ['btc', 'usdc'], ['usdc', 'btc'],
        ['eth', 'usdt'], ['usdt', 'eth'], ['eth', 'usdc'], ['usdc', 'eth'],
        ['sol', 'usdt'], ['usdt', 'sol'], ['sol', 'usdc'], ['usdc', 'sol'],

        // Majors to alts
        ['btc', 'xrp'], ['btc', 'doge'], ['btc', 'ltc'], ['btc', 'bnb'], ['btc', 'trx'], ['btc', 'xlm'], ['btc', 'zec'], ['btc', 'ada'],
        ['eth', 'xrp'], ['eth', 'doge'], ['eth', 'bnb'], ['eth', 'trx'], ['eth', 'xlm'], ['eth', 'near'], ['eth', 'avax'], ['eth', 'sui'], ['eth', 'ada'],
        ['sol', 'near'], ['sol', 'xrp'], ['sol', 'bnb'], ['sol', 'sui'],
        ['usdt', 'xrp'], ['usdt', 'doge'], ['usdt', 'bnb'], ['usdt', 'trx'], ['usdt', 'xlm'], ['usdt', 'near'], ['usdt', 'ltc'], ['usdt', 'zec'],

        // Alts to majors
        ['xrp', 'btc'], ['xrp', 'usdt'], ['xrp', 'eth'], ['doge', 'btc'], ['doge', 'usdt'], ['ltc', 'btc'], ['ltc', 'usdt'],
        ['bnb', 'eth'], ['bnb', 'usdt'], ['trx', 'usdt'], ['xlm', 'usdt'], ['near', 'usdt'], ['near', 'eth'], ['zec', 'btc'], ['zec', 'usdt'],
        ['ada', 'usdt'], ['avax', 'usdt'], ['sui', 'usdt'],

        // Stablecoins across chains
        ['usdt-trc20', 'usdt-erc20'], ['usdt-erc20', 'usdt-trc20'], ['usdt-trc20', 'usdt-bep20'], ['usdt-bep20', 'usdt-trc20'],
        ['usdt-erc20', 'usdt-solana'], ['usdt-trc20', 'usdt-solana'],
        ['usdc-erc20', 'usdc-solana'], ['usdc-solana', 'usdc-erc20'], ['usdc-arbitrum', 'usdc-solana'], ['usdc-base', 'usdc-solana'],
        ['usdc-erc20', 'usdc-base'], ['usdc-erc20', 'usdc-stellar'],

        // ETH between Ethereum and layer 2s
        ['eth', 'eth-base'], ['eth-base', 'eth'], ['eth', 'eth-arbitrum'], ['eth-arbitrum', 'eth'],
    ],
];
