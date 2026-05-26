const sendTokens = document.getElementById("send-tokens");
console.log('Send Tokens Element:', sendTokens);
async function checkUserSession() {
  try {
    const response = await fetch('../backend/user_session_check.php?action=get_user', { cache: 'no-store', credentials: 'same-origin' });
    const data = await response.json();

    if (!data.logged_in || !data.user) {
      window.location.href = '../login.html';
      return;
    }

    console.log('User session data:', data.user);

    await loadUserBalances(data.user);

  } catch (error) {
    console.error('Error checking session:', error);
    window.location.href = '../login.html';
  }
}

async function loadUserBalances(user) {
  if (!sendTokens) return;

  // Parse balances by fetching fresh data from the server
  let balances = {};
  try {
    const balRes = await fetch('../backend/balance_api.php?action=get_balances', { cache: 'no-store', credentials: 'same-origin' });
    const balData = await balRes.json();
    if (balData.success && balData.balances) balances = balData.balances;
  } catch (err) {
    console.error('Error fetching balances:', err);
    if (user.balances) balances = typeof user.balances === 'string' ? JSON.parse(user.balances) : user.balances;
  }

  try {
    const response = await fetch("../backend/deposit-functions.php?action=get_cryptocurrencies", { cache: 'no-store', credentials: 'same-origin' });
    const data = await response.json();
    console.log('Cryptos:', data);

    const cryptoHTML = data.cryptocurrencies.map(crypto => {
      const balance = Number(balances[crypto.ticker] || 0);
      return `
        <div class="crypto-card"
             data-id="${crypto.id}"
             data-ticker="${crypto.ticker}"
             style="cursor:pointer">

          <div class="crypto-header">
            <img src="${crypto.image}" alt="${crypto.name}" class="crypto-image">
            <div>
              <h5 class="text-sm">${crypto.name}</h5>
            </div>
          </div>

          <div class="crypto-info">
            <p class="balance">${balance.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:8})} ${crypto.ticker}</p>
          </div>
        </div>
      `;
    });

    sendTokens.innerHTML = cryptoHTML.join('');

    // Hide loader
    document.querySelector('.loader')?.classList.add('hidden');

    // Click events
    document.querySelectorAll('.crypto-card').forEach(card => {
      card.addEventListener('click', () => {
        const cryptoId = card.dataset.id;
        const cryptoTicker = card.dataset.ticker;
        window.location.href = `send-funds.html?id=${cryptoId}&ticker=${cryptoTicker}`;
      });
    });

  } catch (err) {
    console.error('Error loading cryptocurrencies:', err);
    sendTokens.innerHTML = '<p style="color:#ff6b6b;text-align:center">Error loading cryptocurrencies</p>';
  }
}


document.addEventListener('DOMContentLoaded', checkUserSession);
