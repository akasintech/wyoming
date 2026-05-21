// Admin Dashboard JavaScript

// Store current edit ID
let currentEditCryptoId = null;
let currentEditUserId = null;
let currentEditCryptoName = null;

// Initialize admin dashboard
document.addEventListener("DOMContentLoaded", () => {
  checkAdminSession();
  setupEventListeners();
  loadCryptocurrencies();
  loadUsers();
  loadPendingDeposits();
});

// Check if user is logged in as admin
function checkAdminSession() {
  fetch("admin-functions.php?action=check_session", {
    method: "GET",
    credentials: "include",
  })
    .then((response) => response.json())
    .then((data) => {
      if (!data.isAdmin) {
        alert("Access denied. Admin credentials required.");
        window.location.href = "../user/login";
      } else {
        document.getElementById("adminName").textContent =
          data.fullName || "Admin";
        document.getElementById("sidebarEmail").textContent =
          data.email || "admin@web3guardedbackup.com";
      }
    })
    .catch((error) => {
      console.error("Session check error:", error);
      window.location.href = "../user/login";
    });
}

// Setup event listeners
function setupEventListeners() {
  // Navigation
  document.querySelectorAll(".admin-nav-link").forEach((link) => {
    link.addEventListener("click", function (e) {
      const section = this.dataset.section;
      if (
        section === "dashboard" ||
        section === "manage-cryptos" ||
        section === "manage-users" ||
        section === "manage-deposits"
      ) {
        e.preventDefault();
        switchSection(section);
      }
    });
  });

  // Dashboard cards navigation
  document.querySelectorAll(".dash-card").forEach((card) => {
    card.addEventListener("click", function () {
      const section = this.dataset.section;
      switchSection(section);
    });
  });

  // Logout
  document.getElementById("logoutBtn").addEventListener("click", logout);

  // Sidebar toggle (mobile)
  const sidebarToggle = document.getElementById("sidebarToggle");
  if (sidebarToggle) {
    sidebarToggle.addEventListener("click", function () {
      const container = document.querySelector(".admin-sidebar");
      const isOpen = container.classList.toggle("active");

      // Manage overlay for closing when clicking outside
      let overlay = document.getElementById("sidebarOverlay");
      if (isOpen) {
        overlay.style.display = "block";
        // clicking overlay closes sidebar
        overlay.addEventListener("click", function onOverlayClick() {
          container.classList.remove("active");
          overlay.style.display = "none";
        });
      } else {
        overlay.style.display = "none";
      }
    });
  }

  // Modal close buttons
  document.querySelectorAll(".close-modal").forEach((btn) => {
    btn.addEventListener("click", function () {
      this.closest(".modal").classList.remove("active");
    });
  });

  // Close modal on outside click
  document.querySelectorAll(".modal").forEach((modal) => {
    modal.addEventListener("click", function (e) {
      if (e.target === this) {
        this.classList.remove("active");
      }
    });
  });
}

// Switch between sections
function switchSection(sectionId) {
  // Hide all sections
  document.querySelectorAll(".admin-section").forEach((section) => {
    section.classList.remove("active");
  });

  // Remove active from nav links
  document.querySelectorAll(".admin-nav-link").forEach((link) => {
    link.classList.remove("active");
  });

  // Show selected section
  const section = document.getElementById(sectionId);
  if (section) {
    section.classList.add("active");
  }

  // Update title
  let title = "Dashboard";
  if (sectionId === "manage-cryptos") title = "Manage Cryptos";
  if (sectionId === "manage-users") title = "Manage Users";
  if (sectionId === "manage-deposits") title = "Manage Deposits";
  document.querySelector(".admin-header h1").textContent = title;

  // Mark nav link as active
  document
    .querySelector(`[data-section="${sectionId}"]`)
    .classList.add("active");

  // Refresh data when switching sections
  if (sectionId === "manage-cryptos") {
    loadCryptocurrencies();
  } else if (sectionId === "manage-users") {
    loadUsers();
  } else if (sectionId === "manage-deposits") {
    loadPendingDeposits();
  }
}

function ellipsifyAddress(address, start = 6, end = 4) {
  if (!address) return "";
  return `${address.slice(0, start)}...${address.slice(-end)}`;
}

// Load cryptocurrencies with live prices from CoinLore
function loadCryptocurrencies() {
  Promise.all([
    fetch("admin-functions.php?action=get_cryptocurrencies", {
      method: "GET",
      credentials: "include",
    }).then((r) => r.json()),
    fetch("https://api.coinlore.net/api/tickers/").then((r) => r.json()),
  ])
    .then(([data, coinLoreData]) => {
      const tbody = document.getElementById("cryptoTableBody");
      tbody.innerHTML = "";

      if (!data.success) {
        tbody.innerHTML =
          '<tr><td colspan="7" class="text-center">Error loading cryptocurrencies</td></tr>';
        return;
      }

      if (data.cryptocurrencies.length === 0) {
        tbody.innerHTML =
          '<tr><td colspan="7" class="text-center">No cryptocurrencies found</td></tr>';
        return;
      }

      // Build price map from CoinLore
      const priceMap = {};
      if (coinLoreData.data) {
        coinLoreData.data.forEach((coin) => {
          priceMap[coin.symbol] = {
            priceUSD: Number(coin.price_usd),
            changePercent: Number(coin.percent_change_24h),
          };
        });
      }

      data.cryptocurrencies.forEach((crypto, index) => {
        const row = document.createElement("tr");

        // Get live prices or fallback to DB values
        const liveData = priceMap[crypto.ticker] || {};
        const priceUSD = liveData.priceUSD ?? crypto.priceUSD ?? 0;
        const changePercent =
          liveData.changePercent ?? crypto.changePercent ?? 0;

        // Index
        const tdIndex = document.createElement("td");
        tdIndex.textContent = index + 1;
        row.appendChild(tdIndex);

        // Name
        const tdName = document.createElement("td");
        tdName.textContent = crypto.name;
        row.appendChild(tdName);

        // Ticker
        const tdTicker = document.createElement("td");
        tdTicker.textContent = crypto.ticker;
        row.appendChild(tdTicker);

        // Address with ellipsis and copy button
        const tdAddress = document.createElement("td");
        const wrapper = document.createElement("div");
        wrapper.className = "address-wrapper";

        const span = document.createElement("span");
        span.className = "address-ellipsis";
        span.title = crypto.address;
        span.textContent = ellipsifyAddress(crypto.address);

        const copyBtn = document.createElement("span");
        copyBtn.className = "copy-btn";
        copyBtn.setAttribute("aria-label", "Copy address");
        copyBtn.title = "Copy address";
        copyBtn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-files-icon lucide-files"><path d="M15 2h-4a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V8"/><path d="M16.706 2.706A2.4 2.4 0 0 0 15 2v5a1 1 0 0 0 1 1h5a2.4 2.4 0 0 0-.706-1.706z"/><path d="M5 7a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h8a2 2 0 0 0 1.732-1"/></svg> `;
        copyBtn.addEventListener("click", function () {
          copyToClipboard(crypto.address);
        });

        wrapper.appendChild(span);
        wrapper.appendChild(copyBtn);
        tdAddress.appendChild(wrapper);
        row.appendChild(tdAddress);

        // Price (live from CoinLore)
        const tdPrice = document.createElement("td");
        tdPrice.textContent = `$${parseFloat(priceUSD).toFixed(2)}`;
        row.appendChild(tdPrice);

        // Change percent (live from CoinLore)
        const tdChange = document.createElement("td");
        const changeSpan = document.createElement("span");
        changeSpan.style.color = changePercent >= 0 ? "#10b981" : "#ef4444";
        changeSpan.textContent = `${changePercent >= 0 ? "+" : ""}${parseFloat(changePercent).toFixed(2)}%`;
        tdChange.appendChild(changeSpan);
        row.appendChild(tdChange);

        // Actions
        const tdActions = document.createElement("td");
        tdActions.className = "action-buttons";
        const editBtn = document.createElement("button");
        editBtn.className = "btn btn-edit";
        editBtn.textContent = "Edit";
        editBtn.addEventListener("click", function () {
          editCryptocurrency(crypto.id, crypto.name);
        });

        const delBtn = document.createElement("button");
        delBtn.className = "btn btn-danger";
        delBtn.textContent = "Delete";
        delBtn.addEventListener("click", function () {
          deleteCryptocurrency(crypto.id);
        });

        tdActions.appendChild(editBtn);
        tdActions.appendChild(delBtn);
        row.appendChild(tdActions);

        tbody.appendChild(row);
      });
    })
    .catch((error) => {
      console.error("Error loading cryptocurrencies:", error);
      document.getElementById("cryptoTableBody").innerHTML =
        '<tr><td colspan="7" class="text-center">Error loading data</td></tr>';
    });
}

// Add cryptocurrency
function addCryptocurrency() {
  const name = document.getElementById("cryptoName").value.trim();
  const ticker = document.getElementById("cryptoTicker").value.trim();
  const address = document.getElementById("cryptoAddress").value.trim();
  const imageFile = document.getElementById("cryptoImageFile").files[0];
  const addCryptoBtn = document.getElementById("addCryptoBtn");
  const uploadProgress = document.getElementById("uploadProgress");

  if (!name || !ticker || !address) {
    showAlert("Please fill in all required fields", "error");
    return;
  }

  // Function to add crypto with image path
  function addCryptoWithImage(imagePath = "") {
    fetch("admin-functions.php?action=add_cryptocurrency", {
      method: "POST",
      credentials: "include",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        name,
        ticker,
        address,
        image: imagePath,
      }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          showAlert("Cryptocurrency added successfully", "success");
          document.getElementById("cryptoName").value = "";
          document.getElementById("cryptoTicker").value = "";
          document.getElementById("cryptoAddress").value = "";
          document.getElementById("cryptoImageFile").value = "";
          uploadProgress.style.display = "none";
          addCryptoBtn.disabled = false;
          addCryptoBtn.textContent = "Add Wallet";
          loadCryptocurrencies();
        } else {
          showAlert(data.message || "Error adding cryptocurrency", "error");
          uploadProgress.style.display = "none";
          addCryptoBtn.disabled = false;
          addCryptoBtn.textContent = "Add Wallet";
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        showAlert("Error adding cryptocurrency", "error");
        uploadProgress.style.display = "none";
        addCryptoBtn.disabled = false;
        addCryptoBtn.textContent = "Add Wallet";
      });
  }

  // If no image file selected, add crypto without image
  if (!imageFile) {
    addCryptoWithImage("");
    return;
  }

  // Upload image file
  addCryptoBtn.disabled = true;
  addCryptoBtn.textContent = "Uploading...";
  uploadProgress.style.display = "block";
  document.getElementById("uploadStatus").textContent = "Uploading image...";

  const formData = new FormData();
  formData.append("image", imageFile);
  formData.append("ticker", ticker);

  fetch("upload-coin-image.php", {
    method: "POST",
    credentials: "include",
    body: formData,
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        document.getElementById("uploadStatus").textContent =
          "Image uploaded! Adding cryptocurrency...";
        addCryptoWithImage(data.path);
      } else {
        showAlert("Image upload failed: " + data.message, "error");
        uploadProgress.style.display = "none";
        addCryptoBtn.disabled = false;
        addCryptoBtn.textContent = "Add Wallet";
      }
    })
    .catch((error) => {
      console.error("Upload error:", error);
      showAlert("Image upload error", "error");
      uploadProgress.style.display = "none";
      addCryptoBtn.disabled = false;
      addCryptoBtn.textContent = "Add Wallet";
    });
}

// Edit cryptocurrency
function editCryptocurrency(cryptoId, cryptoName) {
  currentEditCryptoId = cryptoId;
  currentEditCryptoName = cryptoName;

  fetch(`admin-functions.php?action=get_cryptocurrency&id=${cryptoId}`, {
    method: "GET",
    credentials: "include",
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        const crypto = data.cryptocurrency;
        document.getElementById("editCryptoName").value = crypto.name;
        document.getElementById("editCryptoTicker").value = crypto.ticker;
        document.getElementById("editCryptoAddress").value = crypto.address;
        document.getElementById("editCryptoImage").value = crypto.image;
        document.getElementById("editCryptoPrice").value =
          crypto.priceUSD || "";
        document.getElementById("editCryptoChange").value =
          crypto.changePercent || "";
        document.getElementById("editCryptoModal").classList.add("active");
      }
    })
    .catch((error) => console.error("Error:", error));
}

// Update cryptocurrency
function updateCryptocurrency() {
  const name = document.getElementById("editCryptoName").value.trim();
  const ticker = document.getElementById("editCryptoTicker").value.trim();
  const address = document.getElementById("editCryptoAddress").value.trim();
  const image = document.getElementById("editCryptoImage").value.trim();
  const imageFile = document.getElementById("editCryptoImageFile").files[0];
  const priceUSD =
    parseFloat(document.getElementById("editCryptoPrice").value) || 0;
  const changePercent =
    parseFloat(document.getElementById("editCryptoChange").value) || 0;

  if (!name || !ticker || !address) {
    showAlert("Please fill in all required fields", "error");
    return;
  }

  // Function to update crypto with image path
  function updateCryptoWithImage(imagePath = "") {
    fetch("admin-functions.php?action=update_cryptocurrency", {
      method: "POST",
      credentials: "include",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        id: currentEditCryptoId,
        name,
        ticker,
        address,
        image: imagePath || image,
        priceUSD,
        changePercent,
      }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          showAlert("Cryptocurrency updated successfully", "success");
          closeModal("editCryptoModal");
          document.getElementById("editCryptoImageFile").value = "";
          loadCryptocurrencies();
        } else {
          showAlert(data.message || "Error updating cryptocurrency", "error");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        showAlert("Error updating cryptocurrency", "error");
      });
  }

  // If no new image file selected, update crypto with existing image
  if (!imageFile) {
    updateCryptoWithImage();
    return;
  }

  // Upload new image file
  const formData = new FormData();
  formData.append("image", imageFile);
  formData.append("ticker", ticker);

  fetch("upload-coin-image.php", {
    method: "POST",
    credentials: "include",
    body: formData,
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        updateCryptoWithImage(data.path);
      } else {
        showAlert("Image upload failed: " + data.message, "error");
      }
    })
    .catch((error) => {
      console.error("Upload error:", error);
      showAlert("Image upload error", "error");
    });
}

// Delete cryptocurrency
function deleteCryptocurrency(cryptoId) {
  if (!confirm("Are you sure you want to delete this cryptocurrency?")) {
    return;
  }

  fetch("admin-functions.php?action=delete_cryptocurrency", {
    method: "POST",
    credentials: "include",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({ id: cryptoId }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        showAlert("Cryptocurrency deleted successfully", "success");
        loadCryptocurrencies();
      } else {
        showAlert(data.message || "Error deleting cryptocurrency", "error");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("Error deleting cryptocurrency", "error");
    });
}

// Load users and their balances
function loadUsers() {
  fetch("admin-functions.php?action=get_users", {
    method: "GET",
    credentials: "include",
  })
    .then((response) => response.json())
    .then((data) => {
      const tbody = document.getElementById("usersTableBody");
      tbody.innerHTML = "";

      if (!data.success) {
        tbody.innerHTML =
          '<tr><td colspan="6" class="text-center">Error loading users</td></tr>';
        return;
      }

      if (data.users.length === 0) {
        tbody.innerHTML =
          '<tr><td colspan="6" class="text-center">No users found</td></tr>';
        return;
      }

      data.users.forEach((user, index) => {
        const balances = JSON.parse(user.balances || "{}");
        const balanceEntries = Object.entries(balances); // Show all cryptos

        if (balanceEntries.length === 0) {
          // Show a row with an Add Balance button so admin can add/edit balances even when user has none
          const row = document.createElement("tr");
          row.innerHTML = `
                    <td>${user.id}</td>
                    <td>${user.full_name}</td>
                    <td>${user.email}</td>
                    <td>-</td>
                    <td>-</td>
                    <td class="action-buttons">
                        <button class="btn btn-edit" onclick="editUserBalance(${user.id}, '${user.full_name}', '', 0)">Add Balance</button>
                    </td>
                `;
          tbody.appendChild(row);
        } else {
          balanceEntries.forEach(([cryptoName, balance], idx) => {
            const tr = document.createElement("tr");
            tr.innerHTML = `
                        <td>${idx === 0 ? user.id : ""}</td>
                        <td>${idx === 0 ? user.full_name : ""}</td>
                        <td>${idx === 0 ? user.email : ""}</td>
                        <td>${cryptoName}</td>
                        <td>${parseFloat(balance).toFixed(8)}</td>
                        <td class="action-buttons">
                            <button class="btn btn-edit" onclick="editUserBalance(${user.id}, '${user.full_name}', '${cryptoName}', ${balance})">Edit</button>
                            <button class="btn btn-danger" onclick="deleteUserBalance(${user.id}, '${cryptoName}')">Delete</button>
                            ${idx === 0 ? `<button class="btn btn-secondary" onclick="editUserBalance(${user.id}, '${user.full_name}', '', 0)">Add Balance</button>` : ""}
                        </td>
                    `;
            tbody.appendChild(tr);
          });
        }
      });
    })
    .catch((error) => {
      console.error("Error loading users:", error);
      document.getElementById("usersTableBody").innerHTML =
        '<tr><td colspan="6" class="text-center">Error loading data</td></tr>';
    });
}

// Edit user balance
function editUserBalance(userId, userName, cryptoName, balance) {
  currentEditUserId = userId;
  document.getElementById("editUserName").value = userName;
  document.getElementById("editUserCrypto").value = cryptoName;
  document.getElementById("editUserNewBalance").value = balance;
  document.getElementById("editUserBalanceModal").classList.add("active");
}

// Copy to clipboard helper
function copyToClipboard(text) {
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard
      .writeText(text)
      .then(() => {
        showAlert("Address copied to clipboard", "success");
      })
      .catch(() => {
        showAlert("Failed to copy address", "error");
      });
  } else {
    // Fallback
    const ta = document.createElement("textarea");
    ta.value = text;
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand("copy");
      showAlert("Address copied to clipboard", "success");
    } catch (e) {
      showAlert("Failed to copy address", "error");
    }
    document.body.removeChild(ta);
  }
}

// Update user balance
function updateUserBalance() {
  const newBalance = parseFloat(
    document.getElementById("editUserNewBalance").value,
  );
  const cryptoName = document.getElementById("editUserCrypto").value;

  if (isNaN(newBalance)) {
    showAlert("Please enter a valid balance", "error");
    return;
  }

  fetch("admin-functions.php?action=update_user_balance", {
    method: "POST",
    credentials: "include",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      userId: currentEditUserId,
      cryptoName: cryptoName,
      balance: newBalance,
    }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        showAlert("User balance updated successfully", "success");
        closeModal("editUserBalanceModal");
        loadUsers();
      } else {
        showAlert(data.message || "Error updating balance", "error");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("Error updating balance", "error");
    });
}

// Delete user balance
function deleteUserBalance(userId, cryptoName) {
  if (!confirm("Are you sure you want to delete this balance?")) {
    return;
  }

  fetch("admin-functions.php?action=delete_user_balance", {
    method: "POST",
    credentials: "include",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      userId: userId,
      cryptoName: cryptoName,
    }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        showAlert("Balance deleted successfully", "success");
        loadUsers();
      } else {
        showAlert(data.message || "Error deleting balance", "error");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("Error deleting balance", "error");
    });
}

// Delete a pending deposit (admin)
function deletePendingDeposit(depositId) {
  if (
    !confirm(
      "Are you sure you want to delete this pending deposit? This action cannot be undone.",
    )
  )
    return;

  fetch("../user/deposit-functions.php?action=delete_pending_deposit", {
    method: "POST",
    credentials: "include",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({ deposit_id: depositId }),
  })
    .then((res) => {
      if (res.status === 404 || res.status === 401 || res.status === 403) {
        window.location.href = "../user/login";
        return null;
      }
      return res.json();
    })
    .then((data) => {
      if (!data) return;
      if (data.success) {
        showAlert(data.message || "Pending deposit deleted", "success");
        loadPendingDeposits();
      } else {
        showAlert(data.message || "Error deleting pending deposit", "error");
      }
    })
    .catch((err) => {
      console.error("Error deleting pending deposit:", err);
      showAlert("Error deleting pending deposit", "error");
    });
}

// Close modal
function closeModal(modalId) {
  document.getElementById(modalId).classList.remove("active");
}

// Show alert message
function showAlert(message, type) {
  const alert = document.getElementById("alertMessage");
  alert.textContent = message;
  alert.className = `alert alert-${type} show`;

  setTimeout(() => {
    alert.classList.remove("show");
  }, 5000);
}

// Load pending deposits
function loadPendingDeposits() {
  fetch("../user/deposit-functions.php?action=get_pending_deposits", {
    method: "GET",
    credentials: "include",
  })
    .then((response) => {
      if (
        response.status === 404 ||
        response.status === 401 ||
        response.status === 403
      ) {
        window.location.href = "../user/login";
        return null;
      }
      return response.json();
    })
    .then((data) => {
      if (!data) return;
      const tbody = document.getElementById("depositsTableBody");
      tbody.innerHTML = "";

      if (!data.success || !data.deposits || data.deposits.length === 0) {
        tbody.innerHTML =
          '<tr><td colspan="8" class="text-center">No pending deposits</td></tr>';
        return;
      }

      data.deposits.forEach((deposit) => {
        const date = new Date(deposit.created_at).toLocaleDateString();
        const statusBadge = `<span style="padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: 600; background: #fbbf24; color: #000;">${deposit.status.toUpperCase()}</span>`;

        // Show Approve/Reject for pending; show Delete for processed (approved/rejected)
        let actionButtons = "";
        if (deposit.status === "pending") {
          actionButtons = `
                    <button class="btn btn-primary" onclick="openApproveModal(${deposit.id}, '${deposit.user_email}', ${deposit.amount}, '${deposit.ticker}', '${deposit.transaction_id}')" style="margin-right: 5px; font-size: 0.85em;">Approve</button>
                    <button class="btn btn-danger" onclick="openRejectModal(${deposit.id}, '${deposit.user_email}', ${deposit.amount})" style="font-size: 0.85em;">Reject</button>
                `;
        } else {
          actionButtons = `
                    <button class="btn btn-danger" onclick="deletePendingDeposit(${deposit.id})" style="font-size: 0.85em;">Delete</button>
                `;
        }

        const row = `
                <tr>
                    <td>${deposit.id}</td>
                    <td>${deposit.user_email}</td>
                    <td>${parseFloat(deposit.amount).toFixed(8)}</td>
                    <td>${deposit.ticker}</td>
                    <td style="font-size: 0.85em; word-break: break-all;">${deposit.transaction_id.substring(0, 20)}...</td>
                    <td>${date}</td>
                    <td>${statusBadge}</td>
                    <td style="display: flex; gap: 5px; align-items: center; justify-content: center;">
                        ${actionButtons}
                    </td>
                </tr>
            `;
        tbody.innerHTML += row;
      });
    })
    .catch((error) => {
      console.error("Error loading deposits:", error);
      showAlert("Error loading deposits", "error");
    });
}

// Open approve modal
function openApproveModal(depositId, userEmail, amount, ticker, txId) {
  document.getElementById("approveDepositId").value = depositId;
  document.getElementById("approveUserEmail").value = userEmail;
  document.getElementById("approveAmount").value = `${amount} ${ticker}`;
  document.getElementById("approveCrypto").value = ticker;
  document.getElementById("approveTxId").value = txId;
  document.getElementById("approveNotes").value = "";

  document.getElementById("approveDepositModal").classList.add("active");
}

// Open reject modal
function openRejectModal(depositId, userEmail, amount) {
  document.getElementById("rejectDepositId").value = depositId;
  document.getElementById("rejectUserEmail").value = userEmail;
  document.getElementById("rejectAmount").value = amount;
  document.getElementById("rejectReason").value = "";

  document.getElementById("rejectDepositModal").classList.add("active");
}

// Submit approve deposit
function submitApproveDeposit() {
  const depositId = document.getElementById("approveDepositId").value;
  const notes = document.getElementById("approveNotes").value.trim();

  if (!depositId) {
    showAlert("Error: Deposit ID not found", "error");
    return;
  }

  const btn = event.target;
  btn.disabled = true;
  btn.textContent = "Processing...";

  fetch("../user/deposit-functions.php?action=approve_deposit", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    credentials: "include",
    body: JSON.stringify({
      deposit_id: parseInt(depositId),
      admin_notes: notes,
    }),
  })
    .then((response) => {
      if (
        response.status === 404 ||
        response.status === 401 ||
        response.status === 403
      ) {
        window.location.href = "../user/login";
        return null;
      }
      return response.json();
    })
    .then((data) => {
      if (!data) return;
      if (data.success) {
        showAlert(data.message, "success");
        closeModal("approveDepositModal");
        loadPendingDeposits();
      } else {
        showAlert(data.message || "Error approving deposit", "error");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("Error approving deposit", "error");
    })
    .finally(() => {
      btn.disabled = false;
      btn.textContent = "Approve Deposit";
    });
}

// Submit reject deposit
function submitRejectDeposit() {
  const depositId = document.getElementById("rejectDepositId").value;
  const reason = document.getElementById("rejectReason").value.trim();

  if (!depositId || !reason) {
    showAlert("Please enter a reason for rejection", "error");
    return;
  }

  const btn = event.target;
  btn.disabled = true;
  btn.textContent = "Processing...";

  fetch("../user/deposit-functions.php?action=reject_deposit", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    credentials: "include",
    body: JSON.stringify({
      deposit_id: parseInt(depositId),
      admin_notes: reason,
    }),
  })
    .then((response) => {
      if (
        response.status === 404 ||
        response.status === 401 ||
        response.status === 403
      ) {
        window.location.href = "../user/login";
        return null;
      }
      return response.json();
    })
    .then((data) => {
      if (!data) return;
      if (data.success) {
        showAlert(data.message, "success");
        closeModal("rejectDepositModal");
        loadPendingDeposits();
      } else {
        showAlert(data.message || "Error rejecting deposit", "error");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("Error rejecting deposit", "error");
    })
    .finally(() => {
      btn.disabled = false;
      btn.textContent = "Reject Deposit";
    });
}

// Logout
function logout() {
  if (confirm("Are you sure you want to logout?")) {
    fetch("admin-functions.php?action=logout", {
      method: "POST",
      credentials: "include",
    }).then(() => {
      window.location.href = "../user/login";
    });
  }
}
