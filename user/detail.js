document.addEventListener('DOMContentLoaded',  checkUserSession);
// Get crypto ID and ticker from URL parameters
const urlParams = new URLSearchParams(window.location.search);
const cryptoId = urlParams.get('id');
const cryptoTicker = urlParams.get('ticker');
let balance = 0;

// Function to get fresh user balance from server
async function getFreshUserBalance() {
  try {
    const res = await fetch('balance_api.php?action=get_balance&ticker=' + encodeURIComponent(cryptoTicker), { cache: 'no-store' });
    const data = await res.json();
    if (data.success) return Number(data.balance || 0);
  } catch (error) {
    console.error('Error fetching fresh balance:', error);
  }
  return 0;
}

const detailContent = document.getElementById('detail-content');

// Map cryptocurrency tickers to TradingView symbols
const tradingViewSymbols = {
  'BTC': 'BINANCE:BTCUSDT',
  'ETH': 'BINANCE:ETHUSDT',
  'LTC': 'BINANCE:LTCUSDT',
  'BNB': 'BINANCE:BNBUSDT',
  'TRX': 'BINANCE:TRXUSDT',
  'USDT': 'BINANCE:BUSDUSDT',
  'XLM': 'BINANCE:XLMUSDT',
  'SOL': 'BINANCE:SOLUSDT',
  'XRP': 'BINANCE:XRPUSDT',
  'DOGE': 'BINANCE:DOGEUSDT',
  'ADA': 'BINANCE:ADAUSDT',
  'LINK': 'BINANCE:LINKUSDT',
  'SHIB': 'BINANCE:SHIBUSD',
  'DOT': 'BINANCE:DOTUSDT',
  'AVAX': 'BINANCE:AVAXUSDT',
  'LUNC': 'BINANCE:LUNCUSDT',
  'USDT.ERC20': 'BINANCE:ETHUSDT',
  'USDT.BEP20': 'BINANCE:BNBUSDT'
};

// Fetch local data + CoinLore + Fresh user balance
Promise.all([
  fetch('deposit-functions.php?action=get_cryptocurrencies', { cache: "no-store" }).then(res => res.json()),
  fetch('https://api.coinlore.net/api/tickers/').then(res => res.json()),
  getFreshUserBalance()
])
.then(([localCryptos, coinLoreData, freshBalance]) => {
  // Update balance with fresh server value
  balance = freshBalance;
  // Create a lookup map from CoinLore by symbol
  const priceMap = {};
  coinLoreData.data.forEach(coin => {
    priceMap[coin.symbol] = {
      priceUSD: Number(coin.price_usd),
      changePercent: Number(coin.percent_change_24h),
      marketCap: Number(coin.market_cap_usd),
      total_Supply: Number(coin.tsupply)
    };
  });

  // Find the cryptocurrency by ID from local JSON
  const crypto = localCryptos.cryptocurrencies.find(c => c.ticker == cryptoTicker || c.id == cryptoId);

  if (!crypto) {
    detailContent.innerHTML = '<div class="error">Cryptocurrency not found. Please go back and try again.</div>';
    return;
  }

  // Merge live price data from CoinLore if available.
  // If CoinLore doesn't have the coin, default all live values to 0.
  const liveData = priceMap[crypto.ticker] ? priceMap[crypto.ticker] : { priceUSD: 0, changePercent: 0, marketCap: 0, total_Supply: 0 };
  // Prefer CoinLore values when present; otherwise default to 0
  crypto.priceUSD = liveData.priceUSD ?? 0;
  crypto.changePercent = liveData.changePercent ?? 0;
  crypto.marketCap = liveData.marketCap ?? 0;
  crypto.total_Supply = liveData.total_Supply ?? 0;

  // Display detailed information
  const detailHTML = `
    <div class="detail-header">
      <img src="${crypto.image}" alt="${crypto.name}" class="detail-image">
      <div class="detail-title">
        <h1>${crypto.name}</h1>
        <p class="ticker">${crypto.ticker}</p>
      </div>
    </div>

    <div class="detail-info">
    <div class="info-item">
      <div class="info-label">Your Balance</div>
      <div class="info-value">${balance.toFixed(4)}</div>
    </div>

    <div class="info-item">
      <div class="info-label">Balance Value</div>
      <div class="info-value">$${(balance * crypto.priceUSD).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</div>
    </div>

  <div class="info-item"> 
  <div class="info-label">Total Supply</div>
  <div class="info-value">
    ${Number(crypto.total_Supply).toLocaleString()} ${crypto.ticker}
  </div>
</div>

<div class="info-item">
  <div class="info-label">Market Cap</div>
  <div class="info-value">
    $${Number(crypto.marketCap).toLocaleString(undefined, { maximumFractionDigits: 2 })}
  </div>
</div>

      <div class="info-item">
        <div class="info-label">Price (USD)</div>
        <div class="info-value">$${Number(crypto.priceUSD) ? Number(crypto.priceUSD.toFixed(2)).toLocaleString() : 0}</div>
      </div>

      <div class="info-item">
        <div class="info-label">24h Change</div>
        <div class="info-value ${crypto.changePercent ? crypto.changePercent >= 0 ? 'change-positive' : 'change-negative' : '0'}">
          ${crypto.changePercent >= 0 ? '+' : ''}${crypto.changePercent ? crypto.changePercent.toFixed(2) : 0}%
        </div>
      </div>

    </div>

    <div class="chart-container">
      <h3>Price Chart</h3>
      <div id="tradingview-chart"></div>
    </div>

    <div style="background-color: #222; padding: 15px; border-radius: 5px;">
      <h3 style="margin-bottom: 10px;">About ${crypto.name}</h3>
      <p style="color: #666; line-height: 1.6;">
        ${crypto.name} (${crypto.ticker}) is a cryptocurrency. 
        Current price: <strong>$${Number(crypto.priceUSD.toFixed(2)).toLocaleString()}</strong>
        <br><br>
        Price change in the last 24 hours: <strong>${crypto.changePercent >= 0 ? '+' : ''}${crypto.changePercent.toFixed(2)}%</strong>
      </p>
    </div>
  `;

  detailContent.innerHTML = detailHTML;

  // Load TradingView chart after DOM is updated
  loadTradingViewChart(crypto.ticker);

})
.catch(error => {
  console.error('Error loading cryptocurrency details:', error);
  detailContent.innerHTML = '<div class="error">Error loading cryptocurrency details. Please try again.</div>';
});


// Function to load TradingView chart
function loadTradingViewChart(ticker) {
  const symbol = tradingViewSymbols[ticker] || `BINANCE:${ticker}USDT`;
  
  new TradingView.widget(
    {
    
      "symbol": symbol,
      "interval": "D",
      "timezone": "Etc/UTC",
      "theme": "dark",
      "style": "1",
      "locale": "en",
      "toolbar_bg": "#222222",
      "enable_publishing": false,
      "allow_symbol_change": false,
      "container_id": "tradingview-chart",
      "height": "500px"
    }
  );
}

async function checkUserSession() {
  try {
    const response = await fetch('session_check.php?action=get_user', { cache: 'no-store', credentials: 'same-origin' });
    const data = await response.json();

    if (!data.logged_in || !data.user) {
      window.location.href = '../login.html';
      return;
    }

    balance = data.user.balances ? (typeof data.user.balances === 'string' ? JSON.parse(data.user.balances) : data.user.balances)[cryptoTicker] || 0 : 0;

  } catch (error) {
    console.error('Error checking session:', error);
    window.location.href = '../login.html';
  }
}
