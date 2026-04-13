// ==================== NAVBAR TOGGLE ====================
const bar = document.getElementById("bar");
const close = document.getElementById("close");
const nav = document.getElementById("navbar");

if (bar) {
    bar.addEventListener("click", () => {
        nav.classList.add("active");
    });
}

if (close) {
    close.addEventListener("click", () => {
        nav.classList.remove("active");
    });
}

// ==================== CART SETUP ====================
let cart = JSON.parse(localStorage.getItem("cart")) || [];

// ==================== ADD TO CART ====================
const addCartButtons = document.querySelectorAll(".add-cart");

addCartButtons.forEach((btn) => {
    btn.addEventListener("click", () => {
        const product = btn.closest(".pro");

        const name = product.querySelector("h5").innerText;
        const price = product.querySelector("h4").innerText;
        const image = product.querySelector("img").src;

        const existing = cart.find((item) => item.name === name);

        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                name,
                price,
                image,
                quantity: 1
            });
        }

        localStorage.setItem("cart", JSON.stringify(cart));
        refreshCart(); // ✅ FIXED
        alert("Added to cart!");
    });
});

// ==================== BUY NOW ====================
const buyNowButtons = document.querySelectorAll(".buy-now");

buyNowButtons.forEach((btn) => {
    btn.addEventListener("click", () => {
        const product = btn.closest(".pro");
        if (!product) return;

        const name = product.querySelector("h5").innerText;
        const price = product.querySelector("h4").innerText;
        const image = product.querySelector("img").src;

        cart = [{ name, price, image, quantity: 1 }];
        localStorage.setItem("cart", JSON.stringify(cart));
        window.location.href = "cart.php?checkout=1";
    });
});

// ==================== UPDATE CART PAGE ====================
const cartItemsContainer = document.getElementById("cart-items");

function renderCartItems() {
    if (!cartItemsContainer) return;
    cartItemsContainer.innerHTML = "";

    if (cart.length === 0) {
        cartItemsContainer.innerHTML = `
            <tr>
                <td colspan="6" style="text-align:center; padding: 20px; color: #444;">Your cart is empty.</td>
            </tr>
        `;
        return;
    }

    cart.forEach((item, index) => {
        const row = `
            <tr>
                <td><i class="far fa-times-circle delete" data-index="${index}"></i></td>
                <td><img src="${item.image}" alt="${item.name}"></td>
                <td>${item.name}</td>
                <td>${item.price}</td>
                <td><input type="number" class="qty" data-index="${index}" value="${item.quantity}" min="1"></td>
                <td class="total">${calculateTotal(item.price, item.quantity)}</td>
            </tr>
        `;
        cartItemsContainer.innerHTML += row;
    });
}

// ==================== CALCULATE TOTAL ====================
function calculateTotal(price, quantity) {
    const numPrice = parseFloat(price.replace(/[^0-9.-]+/g, ""));
    return "Ksh " + (numPrice * quantity);
}

// ==================== CART COUNT ====================
const cartCount = document.getElementById("cart-count");

function updateCartCount() {
    let totalQty = cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
    if (cartCount) cartCount.innerText = totalQty;
}

// ==================== SUBTOTAL ====================
const subtotalSpan = document.getElementById("subtotal");
const payNowButton = document.getElementById("pay-now");

function updateSubtotal() {
    const subtotal = cart.reduce((sum, item) => {
        const priceNum = parseFloat(item.price.replace(/[^0-9.-]+/g, ""));
        return sum + priceNum * item.quantity;
    }, 0);

    if (subtotalSpan) subtotalSpan.innerText = subtotal;
}

// ==================== REFRESH CART ====================
function refreshCart() {
    if (typeof renderCartItems === 'function') {
        renderCartItems();
    }
    updateCartCount();
    updateSubtotal();
}

// Run on page load
refreshCart();
openMpesaOnCheckout();

// ==================== QUANTITY CHANGE ====================
document.addEventListener("input", (e) => {
    if (e.target.classList.contains("qty")) {
        const index = e.target.dataset.index;
        let value = parseInt(e.target.value);

        if (isNaN(value) || value < 1) {
            value = 1;
            e.target.value = value;
        }

        cart[index].quantity = value;
        localStorage.setItem("cart", JSON.stringify(cart));

        const rowTotal = e.target.closest("tr").querySelector(".total");
        rowTotal.innerText = calculateTotal(cart[index].price, value);

        refreshCart(); // ✅ FIXED
    }
});

// ==================== MPESA STK POPUP ====================
const mpesaModal = document.getElementById("mpesa-modal");
const mpesaClose = document.getElementById("mpesa-close");
const mpesaPhoneInput = document.getElementById("mpesa-phone");
const mpesaPinInput = document.getElementById("mpesa-pin");
const mpesaActionButton = document.getElementById("mpesa-action");
const mpesaCancelButton = document.getElementById("mpesa-cancel");
const mpesaConfirmText = document.getElementById("mpesa-confirm-text");
const mpesaCompanyNumber = document.getElementById("mpesa-company-number");
const mpesaMessage = document.getElementById("mpesa-message");
const mpesaForm = document.getElementById("mpesa-form");
const mpesaCartInput = document.getElementById("mpesa-cart");
const mpesaTotalHidden = document.getElementById("mpesa-total-hidden");
const mpesaSummaryHidden = document.getElementById("mpesa-summary-hidden");
const mpesaCompanyName = "STACIA COMPANY";
const mpesaTargetNumber = "0115072559";
let mpesaStep = 1;

function getCartTotal() {
    return cart.reduce((sum, item) => {
        const priceNum = parseFloat(item.price.replace(/[^0-9.-]+/g, ""));
        return sum + priceNum * item.quantity;
    }, 0);
}

function formatCurrency(amount) {
    return "Ksh " + amount.toFixed(2);
}

function resetMpesaModal() {
    mpesaStep = 1;
    if (mpesaModal) mpesaModal.classList.add("active");
    if (mpesaMessage) mpesaMessage.innerText = "";
    if (mpesaPhoneInput) {
        mpesaPhoneInput.value = "";
        mpesaPhoneInput.style.display = "block";
    }
    if (mpesaPinInput) {
        mpesaPinInput.value = "";
        mpesaPinInput.style.display = "none";
    }
    if (mpesaActionButton) mpesaActionButton.innerText = "Continue";
    if (mpesaConfirmText) mpesaConfirmText.innerText = "Enter your Safaricom phone number to begin payment.";
    if (mpesaCompanyNumber) mpesaCompanyNumber.innerText = mpesaTargetNumber;
}

function openMpesaModal() {
    if (mpesaModal) {
        const total = getCartTotal();
        resetMpesaModal();
        if (mpesaConfirmText) {
            mpesaConfirmText.innerText = `Enter your Safaricom phone number to pay ${formatCurrency(total)} to ${mpesaCompanyName}.`;
        }
    }
}

function closeMpesaModal() {
    if (mpesaModal) {
        mpesaModal.classList.remove("active");
    }
}

function openMpesaOnCheckout() {
    const params = new URLSearchParams(window.location.search);
    if (params.get("checkout") === "1") {
        openMpesaModal();
    }
}

if (mpesaClose) {
    mpesaClose.addEventListener("click", closeMpesaModal);
}

if (mpesaCancelButton) {
    mpesaCancelButton.addEventListener("click", closeMpesaModal);
}

window.addEventListener("click", (e) => {
    if (e.target === mpesaModal) {
        closeMpesaModal();
    }
});

if (mpesaActionButton) {
    mpesaActionButton.addEventListener("click", () => {
        const total = getCartTotal();
        const phone = mpesaPhoneInput.value.trim();
        const cleaned = phone.replace(/[^0-9+]/g, "");
        const validPhone = /^0\d{9}$/.test(cleaned) || /^\+254\d{9}$/.test(cleaned);

        if (mpesaStep === 1) {
            if (!validPhone) {
                mpesaMessage.innerText = "Enter a valid Safaricom phone number like 07XXXXXXXX or +2547XXXXXXXX.";
                mpesaMessage.style.color = "#c0392b";
                return;
            }

            mpesaStep = 2;
            if (mpesaConfirmText) {
                mpesaConfirmText.innerText = `Are you sure you want to pay ${formatCurrency(total)} to ${mpesaCompanyName}?`;
            }
            if (mpesaPinInput) {
                mpesaPinInput.style.display = "block";
                mpesaPinInput.focus();
            }
            mpesaActionButton.innerText = "Pay Now";
            mpesaMessage.innerText = "Enter your M-Pesa PIN to confirm payment.";
            mpesaMessage.style.color = "#1a3f85";
            return;
        }

        if (mpesaStep === 2) {
            const pin = mpesaPinInput.value.trim();
            if (!/^[0-9]{4,6}$/.test(pin)) {
                mpesaMessage.innerText = "Enter your M-Pesa PIN (4 to 6 digits).";
                mpesaMessage.style.color = "#c0392b";
                return;
            }

            const summaryText = cart.map((item) => {
                const qty = item.quantity || 1;
                return qty + 'x ' + item.name + ' (' + item.price + ')';
            }).join(', ');

            if (mpesaCartInput) mpesaCartInput.value = JSON.stringify(cart);
            if (mpesaTotalHidden) mpesaTotalHidden.value = total;
            if (mpesaSummaryHidden) mpesaSummaryHidden.value = summaryText;

            if (!mpesaForm) {
                mpesaMessage.innerText = "Payment form error. Please refresh the page.";
                mpesaMessage.style.color = "#c0392b";
                return;
            }

            const formData = new FormData(mpesaForm);
            formData.set('phone', cleaned);
            formData.set('pin', pin);
            formData.set('cart', JSON.stringify(cart));
            formData.set('summary', summaryText);
            formData.set('total', total.toString());

            mpesaMessage.style.color = "#1a3f85";
            mpesaMessage.innerText = `Processing payment of ${formatCurrency(total)} to ${mpesaCompanyName}...`;

            fetch('cart.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    mpesaMessage.innerText = data.message;
                    mpesaMessage.style.color = '#1867c0';
                    if (mpesaActionButton) mpesaActionButton.style.display = 'none';
                    if (mpesaPhoneInput) mpesaPhoneInput.style.display = 'none';
                    if (mpesaPinInput) mpesaPinInput.style.display = 'none';
                    if (mpesaConfirmText) mpesaConfirmText.innerText = 'Payment completed successfully.';
                    cart = [];
                    localStorage.setItem('cart', JSON.stringify(cart));
                    refreshCart();
                } else {
                    mpesaMessage.innerText = data.message;
                    mpesaMessage.style.color = '#c0392b';
                }
            })
            .catch(() => {
                mpesaMessage.innerText = 'Unable to complete payment. Please try again.';
                mpesaMessage.style.color = '#c0392b';
            });
        }
    });
}

// ==================== DELETE ITEM ====================
document.addEventListener("click", (e) => {
    if (e.target.classList.contains("delete")) {
        const index = e.target.dataset.index;
        cart.splice(index, 1);
        localStorage.setItem("cart", JSON.stringify(cart));

        refreshCart();
    }
});


