document.addEventListener('DOMContentLoaded', initWalletPage);

const MARKET_SYMBOLS = ['BTC', 'ETH', 'XRP', 'XLM', 'DOGE'];

const FALLBACK_MARKET = {
  BTC: { name: 'Bitcoin', image: '../images/btc.png', priceUSD: 0, changePercent: 0 },
  ETH: { name: 'Ethereum', image: '../images/eth.png', priceUSD: 0, changePercent: 0 },
  XRP: { name: 'XRP', image: '../images/xrp.png', priceUSD: 0, changePercent: 0 },
  XLM: { name: 'Stellar', image: '../images/stellar.png', priceUSD: 0, changePercent: 0 },
  DOGE: { name: 'Dogecoin', image: '../images/doge.png', priceUSD: 0, changePercent: 0 }
};

async function initWalletPage() {
  try {
    const session = await fetchJSON('../backend/user_session_check.php?action=get_user');

    if (!session.logged_in || !session.user) {
      window.location.href = 'login.html';
      return;
    }

    renderUser(session.user);

    const walletData = await loadWalletData(session.user);
    renderPortfolioTotals(walletData.totalValue);

    if (document.body.dataset.page === 'assets') {
      renderAssetsPage(walletData.cryptoList, walletData.totalValue);
      return;
    }

    if (document.body.dataset.page === 'swap') {
      if (typeof initSwapPage === 'function') {
        initSwapPage(walletData.cryptoList, session.user);
      }
      return;
    }

    renderAssetsPreview(walletData.assets);
    renderLoginInfo(session.user);
    // Market Overview is now handled by TradingView widget directly in HTML
  } catch (error) {
    console.error('Error initializing wallet page:', error);
    renderPageError();
  }
}

async function fetchJSON(url) {
  const response = await fetch(url, { cache: 'no-store', credentials: 'same-origin' });
  const text = await response.text();
  let data;

  try {
    data = text ? JSON.parse(text) : null;
  } catch (error) {
    console.error(`Non-JSON response from ${url}`, {
      status: response.status,
      body: text
    });
    throw error;
  }

  if (!response.ok) {
    console.error(`Request failed: ${url}`, {
      status: response.status,
      data
    });
    throw new Error(data?.message || `Request failed: ${url}`);
  }

  return data;
}

function renderUser(user) {
  const displayName = user.full_name || user.username || 'User';
  setText('username', displayName);
  setText('walletId', user.wallet_id || 'Unavailable');
}

async function loadWalletData(user) {
  const [balances, cryptoRes, coinLoreRes] = await Promise.all([
    fetchBalances(user),
    fetchJSON('../backend/deposit-functions.php?action=get_cryptocurrencies'),
    fetchCoinLorePrices()
  ]);

  if (!cryptoRes.success || !Array.isArray(cryptoRes.cryptocurrencies)) {
    throw new Error('Failed to load cryptocurrencies');
  }

  const priceMap = buildPriceMap(coinLoreRes);
  let totalValue = 0;

  const cryptoList = cryptoRes.cryptocurrencies.map((crypto) => {
    const ticker = String(crypto.ticker || '').toUpperCase();
    const balance = Number(balances[ticker] || 0);
    const livePrice = priceMap[ticker] || {};
    const priceUSD = Number(livePrice.priceUSD ?? crypto.priceUSD ?? 0);
    const changePercent = Number(livePrice.changePercent ?? crypto.changePercent ?? 0);
    const valueUSD = balance * priceUSD;

    totalValue += valueUSD;

    return {
      ...crypto,
      ticker,
      balance,
      priceUSD,
      changePercent,
      valueUSD,
      image: normalizeImagePath(crypto.image)
    };
  });

  return {
    cryptoList,
    priceMap,
    totalValue,
    assets: cryptoList.filter((crypto) => crypto.balance > 0 && crypto.valueUSD > 0.000001)
  };
}

async function fetchBalances(user) {
  try {
    const data = await fetchJSON('../backend/balance_api.php?action=get_balances');
    return data.success && data.balances ? normalizeBalanceKeys(data.balances) : {};
  } catch (error) {
    console.error('Error fetching fresh balances:', error);
    if (!user) return {};
    const fallback = typeof user.balances === 'string' ? JSON.parse(user.balances || '{}') : (user.balances || {});
    return normalizeBalanceKeys(fallback);
  }
}

function normalizeBalanceKeys(balances) {
  return Object.entries(balances || {}).reduce((acc, [ticker, balance]) => {
    acc[String(ticker).toUpperCase()] = Number(balance || 0);
    return acc;
  }, {});
}

async function fetchCoinLorePrices() {
  try {
    return await fetchJSON('https://api.coinlore.net/api/tickers/');
  } catch (error) {
    console.error('Error fetching market prices:', error);
    return { data: [] };
  }
}

function buildPriceMap(coinLoreRes) {
  const priceMap = {};
  (coinLoreRes.data || []).forEach((coin) => {
    priceMap[coin.symbol] = {
      name: coin.name,
      priceUSD: Number(coin.price_usd),
      changePercent: Number(coin.percent_change_24h)
    };
  });
  return priceMap;
}

function renderPortfolioTotals(totalValue) {
  const formatted = formatCurrency(totalValue);
  setText('portfolio-title', formatted);
  setText('marketTotal', formatted);
  setText('assetsTotal', formatted);
}

function renderAssetsPreview(assets) {
  const container = document.getElementById('assetsPreview');
  if (!container) return;

  if (!assets.length) {
    container.innerHTML = emptyAssetsHTML();
    return;
  }

  container.innerHTML = assets.slice(0, 3).map(renderAssetRow).join('');
}

function renderAssetsPage(cryptocurrencies, totalValue) {
  setText('assetsTotal', formatCurrency(totalValue));

  const container = document.getElementById('assetsList');
  if (!container) return;

  if (!cryptocurrencies.length) {
    container.innerHTML = `
      <div class="empty-state">
        <h3>No crypto available</h3>
        <p>Available platform coins will appear here.</p>
      </div>
    `;
    return;
  }

  container.innerHTML = cryptocurrencies.map(renderPlatformAssetRow).join('');
}

function renderAssetRow(asset) {
  const changeClass = asset.changePercent >= 0 ? 'positive' : 'negative';
  const changePrefix = asset.changePercent >= 0 ? '+' : '';

  return `
    <a class="asset-row" href="details.html?id=${encodeURIComponent(asset.id)}&ticker=${encodeURIComponent(asset.ticker)}">
      <span class="asset-main">
        ${renderCoinImage(asset)}
        <span>
          <span class="coin-title">${escapeHTML(asset.name || asset.ticker)}</span>
          <span class="coin-subtitle">${escapeHTML(asset.ticker)}/USDT</span>
        </span>
      </span>
      <span class="asset-number">
        <strong>${formatCrypto(asset.balance)} ${escapeHTML(asset.ticker)}</strong>
        <span>${formatCurrency(asset.valueUSD)}</span>
      </span>
      <span class="change-value ${changeClass}">${changePrefix}${asset.changePercent.toFixed(2)}%</span>
    </a>
  `;
}

function renderPlatformAssetRow(asset) {
  const changeClass = asset.changePercent >= 0 ? 'positive' : 'negative';
  const changePrefix = asset.changePercent >= 0 ? '+' : '';

  return `
    <div class="asset-row platform-asset-row">
      <a class="asset-main" href="details.html?id=${encodeURIComponent(asset.id)}&ticker=${encodeURIComponent(asset.ticker)}">
        ${renderCoinImage(asset)}
        <span>
          <span class="coin-title">${escapeHTML(asset.name || asset.ticker)}</span>
          <span class="coin-subtitle">${escapeHTML(asset.ticker)}/USDT • ${formatCurrency(asset.priceUSD)} • <span class="${changeClass}">${changePrefix}${asset.changePercent.toFixed(2)}%</span></span>
        </span>
      </a>
      <span class="asset-number">
        <strong>${formatCrypto(asset.balance)} ${escapeHTML(asset.ticker)}</strong>
        <span>${formatCurrency(asset.valueUSD)}</span>
      </span>
      <span class="asset-actions">
        <a class="asset-action" href="send-funds.html?id=${encodeURIComponent(asset.id)}&ticker=${encodeURIComponent(asset.ticker)}">Send</a>
        <a class="asset-action primary" href="receive-detail.html?id=${encodeURIComponent(asset.id)}&ticker=${encodeURIComponent(asset.ticker)}">Receive</a>
      </span>
    </div>
  `;
}

function attachAssetLinks(container) {
  container.querySelectorAll('.asset-row').forEach((row) => {
    row.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.currentTarget.click();
      }
    });
  });
}

function emptyAssetsHTML() {
  return `
    <div class="empty-state">
      <h3>No assets yet</h3>
      <p>Approved deposits will appear here as market-valued holdings.</p>
    </div>
  `;
}

function renderLoginInfo(user) {
  setText('lastIp', user.last_ip || 'Unavailable');
  setText('currentTime', formatNow());
  setText('joinedDate', formatJoinedDate(user.created_at));
}

// Market chart functions have been removed as TradingView widget is now used in dashboard.html

function renderCoinImage(coin) {
  const name = escapeHTML(coin.name || coin.ticker || 'Coin');
  const ticker = escapeHTML(coin.ticker || '?');

  if (!coin.image) {
    return `<span class="coin-avatar coin-fallback" aria-hidden="true">${ticker.slice(0, 1)}</span>`;
  }

  return `<img class="coin-avatar" src="${escapeHTML(coin.image)}" alt="${name} logo" width="40" height="40">`;
}

function normalizeImagePath(path) {
  if (!path) return '';
  if (/^(https?:)?\/\//.test(path) || path.startsWith('../') || path.startsWith('/')) return path;
  return `../${path.replace(/^\.?\//, '')}`;
}

function formatCurrency(value) {
  return Number(value || 0).toLocaleString('en-US', {
    style: 'currency',
    currency: 'USD',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
}

function formatMarketPrice(value) {
  const amount = Number(value || 0);
  const maximumFractionDigits = amount >= 100 ? 2 : amount >= 1 ? 4 : 6;
  return amount.toLocaleString('en-US', {
    minimumFractionDigits: amount >= 1 ? 2 : 4,
    maximumFractionDigits
  });
}

function formatCrypto(value) {
  const amount = Number(value || 0);
  if (amount === 0) return '0.00';
  if (Math.abs(amount) < 1) return amount.toFixed(8).replace(/0+$/, '').replace(/\.$/, '');
  return amount.toLocaleString('en-US', { maximumFractionDigits: 8 });
}

function formatNow() {
  return new Date().toLocaleString('en-US', {
    hour: 'numeric',
    minute: '2-digit',
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  });
}

function formatJoinedDate(value) {
  if (!value) return 'Unavailable';
  const date = new Date(String(value).replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) return value;
  return date.toLocaleDateString('en-US', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  });
}

function setText(id, value) {
  const element = document.getElementById(id);
  if (element) element.textContent = value;
}

function escapeHTML(value) {
  return String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[char]));
}

function renderPageError() {
  const containers = ['assetsPreview', 'assetsList', 'marketList'];
  containers.forEach((id) => {
    const element = document.getElementById(id);
    if (element) {
      element.innerHTML = `
        <div class="empty-state">
          <h3>Could not load wallet data</h3>
          <p>Refresh the page or sign in again.</p>
        </div>
      `;
    }
  });
}
