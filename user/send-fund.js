document.addEventListener('DOMContentLoaded', checkUserSession);

let balance = 0;

// Get ticker from URL
const params = new URLSearchParams(window.location.search);
const ticker = params.get("ticker") || "BTC";

console.log("Sending funds for ticker:", ticker);

// Set title
document.getElementById("sendTitle").textContent = `Send ${ticker}`;

// Elements
const amountInput = document.getElementById("amount");
const clearBtn = document.querySelector(".clear-btn");
// Percentage quick buttons (25%, 50%, 100%)
const percentButtons = document.querySelectorAll('.percent-btn');

function setAmountForPercent(pct){
  const value = (Number(balance) || 0) * (pct / 100);
  // show up to 8 decimals for crypto amounts
  amountInput.value = Number.isFinite(value) ? value.toFixed(8).replace(/\.0+$/, '') : '';
}

// Wire up percent buttons if present
if (percentButtons && percentButtons.length) {
  percentButtons.forEach(btn => {
    btn.addEventListener('click', function(){
      percentButtons.forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      const pct = parseFloat(this.dataset.percent) || 0;
      setAmountForPercent(pct);
    });
  });
}



// Clear amount
clearBtn.addEventListener("click", () => {
  amountInput.value = "";
});

// Confirm send
document.querySelector(".confirm-btn").addEventListener("click", async () => {
  const address = document.getElementById("address").value.trim();
  const amount = parseFloat(amountInput.value);

  // Validate inputs
  if (address.length < 20 || isNaN(amount) || amount <= 0) {
    showAlert({
      title: "Error!",
      message: "Input a valid address and amount.",
      type: "error"
    });
    return;
  }

  // Check if user has enough balance
  if (amount > balance) {
    showAlert({
      title: "Error!",
      message: "Sorry, your crypto wallet balance is insufficient for this request.",
      type: "error"
    });
    return;
  }

  // Simulate sending crypto and update balance
  try {
    // In real app, here you would call a backend PHP endpoint to process transaction
    const response = await fetch("../backend/send_funds.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ ticker, address, amount }),
      cache: "no-store",
      credentials: "same-origin"
    });

    const result = await response.json();

    if (result.success) {
      // Fetch fresh balance from server instead of calculating locally
      const sessionResponse = await fetch('../backend/user_session_check.php?action=get_user', { cache: "no-store", credentials: "same-origin" });
      const sessionData = await sessionResponse.json();
      
      if (sessionData.logged_in && sessionData.user) {
        window.user = sessionData.user;
        await loadUserBalance(sessionData.user);
      }

      showAlert({
        title: "Success!",
        message: `Successfully sent ${amount} ${ticker} to ${address.slice(0, 6)}...${address.slice(-4)}.`,
        type: "success"
      });

      // Reset input and quick buttons
      amountInput.value = "";
      if (percentButtons && percentButtons.length) percentButtons.forEach(b => b.classList.remove('active'));
    } else {
      showAlert({
        title: "Error!",
        message: result.message || "Transaction failed.",
        type: "error"
      });
    }

  } catch (err) {
    console.error("Error sending funds:", err);
    showAlert({
      title: "Error!",
      message: "An unexpected error occurred.",
      type: "error"
    });
  }
});

// Fetch user session and balance
async function checkUserSession() {
  try {
    const response = await fetch('../backend/user_session_check.php?action=get_user', { cache: "no-store", credentials: "same-origin" });
    const data = await response.json();

    if (!data.logged_in || !data.user) {
      window.location.href = '../login.html';
      return;
    }

    console.log('User session data:', data.user);
    window.user = data.user; // store globally for easy access
    await loadUserBalance(data.user);

  } catch (error) {
    console.error('Error checking session:', error);
    window.location.href = '../login.html';
  }
}

// Load balance for the current ticker
async function loadUserBalance(user) {
  // Prefer fetching fresh balances from the server
  let balances = {};
  try {
    const balRes = await fetch('../backend/balance_api.php?action=get_balances', { cache: 'no-store', credentials: 'same-origin' });
    const balData = await balRes.json();
    if (balData.success && balData.balances) balances = balData.balances;
  } catch (err) {
    console.error('Error fetching balances:', err);
    if (user.balances) balances = typeof user.balances === 'string' ? JSON.parse(user.balances) : user.balances;
  }

  balance = Number(balances[ticker] || 0);
  console.log(`Balance for ${ticker}:`, balance);

  document.getElementById("balance").textContent =
    `${balance.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:8})} ${ticker}`;

  // Initialize percent buttons once balance is loaded
  if (percentButtons && percentButtons.length) {
    const active = document.querySelector('.percent-btn.active') || percentButtons[0];
    if (active) {
      percentButtons.forEach(b => b.classList.remove('active'));
      active.classList.add('active');
      const pct = parseFloat(active.dataset.percent) || 0;
      setAmountForPercent(pct);
    }
  }
}
