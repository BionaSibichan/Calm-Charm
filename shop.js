// Global variables
let cartSelection = [];
let cart = [];
let products = []; // This will be loaded from database or localStorage
let currentStock = {};
let stockLoaded = false;
let quantityUpdateTimeouts = {};

// Helper functions
function showLoadingState(element, show = true) {
  if (!element) return;
  
  if (show) {
    element.style.opacity = '0.6';
    element.style.pointerEvents = 'none';
    
    if (!element.querySelector('.loading-spinner')) {
      const spinner = document.createElement('div');
      spinner.className = 'loading-spinner';
      spinner.style.cssText = `
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 20px;
        height: 20px;
        border: 2px solid #f3f3f3;
        border-top: 2px solid #3498db;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        z-index: 1000;
      `;
      element.style.position = 'relative';
      element.appendChild(spinner);
      
      // Add CSS animation
      if (!document.querySelector('#spinner-style')) {
        const style = document.createElement('style');
        style.id = 'spinner-style';
        style.textContent = `
          @keyframes spin {
            0% { transform: translate(-50%, -50%) rotate(0deg); }
            100% { transform: translate(-50%, -50%) rotate(360deg); }
          }
        `;
        document.head.appendChild(style);
      }
    }
  } else {
    element.style.opacity = '1';
    element.style.pointerEvents = 'auto';
    const spinner = element.querySelector('.loading-spinner');
    if (spinner) {
      spinner.remove();
    }
  }
}

function showUserMessage(message, type = 'info') {
  const messageDiv = document.createElement('div');
  messageDiv.style.cssText = `
    position: fixed;
    top: 20px;
    right: 20px;
    background: ${type === 'error' ? '#e74c3c' : type === 'success' ? '#27ae60' : '#3498db'};
    color: white;
    padding: 12px 20px;
    border-radius: 8px;
    font-weight: bold;
    z-index: 10000;
    max-width: 300px;
    word-wrap: break-word;
  `;
  messageDiv.textContent = message;
  
  document.body.appendChild(messageDiv);
  
  setTimeout(() => {
    messageDiv.style.opacity = '0';
    messageDiv.style.transition = 'opacity 0.3s';
    setTimeout(() => {
      if (messageDiv.parentNode) {
        messageDiv.parentNode.removeChild(messageDiv);
      }
    }, 300);
  }, 3000);
}

function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

// Product loading functions - Database integration
async function loadProductsFromDatabase() {
    try {
        console.log('Loading products from database...');
        
        const response = await fetch('save_product.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ action: 'get_all' })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        
        if (result.success && result.products && result.products.length > 0) {
            // Transform database products to match shop format
            const transformedProducts = result.products.map(product => ({
                id: product.id,
                brand: product.brand || 'Unknown',
                name: product.name || 'Unnamed Product',
                about: product.about || 'No description available',
                size: product.size || 'N/A',
                price: product.price || 0,
                oldPrice: product.oldPrice || product.price || 0,
                discount: product.discount || '0%',
                img: product.img || 'https://via.placeholder.com/150x150/f3f4f6/9ca3af?text=No+Image',
                reviews: product.reviews || [{ user: "Customer", text: "Great product!" }],
                rating: product.rating || 4.0,
                reviewCount: product.reviewCount || 0,
                delivery: product.delivery || "2-4 days",
                returnPolicy: product.returnPolicy || "7 days easy return",
                payment: product.payment || "UPI, Card, COD",
                skinType: Array.isArray(product.skinType) ? product.skinType : ["All"],
                bestseller: Boolean(product.bestseller),
                stock: product.stock || 0
            }));
            
            // Replace existing products with database products
            products.length = 0;
            products.push(...transformedProducts);
            
            console.log('Successfully loaded', products.length, 'products from database');
            return true;
        } else {
            console.log('No products found in database, checking localStorage...');
            return loadProductsFromLocalStorage();
        }
        
    } catch (error) {
        console.error('Error loading products from database:', error);
        console.log('Falling back to localStorage...');
        return loadProductsFromLocalStorage();
    }
}

// Fallback function to load from localStorage
function loadProductsFromLocalStorage() {
    const adminProducts = localStorage.getItem('adminProducts');
    if (adminProducts) {
        try {
            const loadedProducts = JSON.parse(adminProducts);
            console.log('Loading admin products from localStorage:', loadedProducts.length);
            
            // Transform admin products to match shop format
            const transformedProducts = loadedProducts.map(product => ({
                id: product.id,
                brand: product.brand || 'Unknown',
                name: product.name || 'Unnamed Product',
                about: product.about || 'No description available',
                size: product.size || 'N/A',
                price: product.price || 0,
                oldPrice: product.oldPrice || product.price || 0,
                discount: product.discount || '0%',
                img: product.img || 'https://via.placeholder.com/150x150/f3f4f6/9ca3af?text=No+Image',
                reviews: product.reviews || [{ user: "Customer", text: "Great product!" }],
                rating: product.rating || 4.0,
                reviewCount: product.reviewCount || 0,
                delivery: product.delivery || "2-4 days",
                returnPolicy: product.returnPolicy || "7 days easy return",
                payment: product.payment || "UPI, Card, COD",
                skinType: Array.isArray(product.skinType) ? product.skinType : ["All"],
                bestseller: Boolean(product.bestseller),
                stock: product.stock || 0
            }));
            
            // Replace existing products with localStorage products
            products.length = 0;
            products.push(...transformedProducts);
            
            console.log('Successfully loaded', products.length, 'products from localStorage');
            return true;
        } catch (error) {
            console.error('Error parsing localStorage products:', error);
            return false;
        }
    }
    return false;
}

// Utility functions
function cleanupOldUserData() {
  const currentUser = getCurrentUserEmail();
  const keysToCheck = ['cart_', 'cartQuantities_', 'currentOrder_'];
  
  Object.keys(localStorage).forEach(key => {
    keysToCheck.forEach(prefix => {
      if (key.startsWith(prefix) && key !== `${prefix}${currentUser}`) {
        try {
          const data = localStorage.getItem(key);
          if (data) {
            const parsed = JSON.parse(data);
            if (parsed.timestamp) {
              const dataAge = Date.now() - new Date(parsed.timestamp).getTime();
              const sevenDays = 7 * 24 * 60 * 60 * 1000;
              if (dataAge > sevenDays) {
                localStorage.removeItem(key);
                console.log(`Cleaned up old data: ${key}`);
              }
            }
          }
        } catch (e) {
          localStorage.removeItem(key);
        }
      }
    });
  });
}

function getCheckedValues(name) {
  return Array.from(document.querySelectorAll(`input[name="${name}"]:checked`)).map(cb => cb.value);
}

function getRadioValue(name) {
  const radio = document.querySelector(`input[name="${name}"]:checked`);
  return radio ? radio.value : null;
}

// User management functions
function getCurrentUserEmail() {
  let email = null;
  
  // Check URL parameter first (most recent)
  const urlParams = new URLSearchParams(window.location.search);
  email = urlParams.get('email');
  
  // Check localStorage
  if (!email) {
    email = localStorage.getItem('currentUser') || localStorage.getItem('currentUserEmail');
  }
  
  // Check sessionStorage  
  if (!email) {
    email = sessionStorage.getItem('currentUserEmail') || sessionStorage.getItem('currentUser');
  }
  
  const finalEmail = email || 'guest';
  console.log('getCurrentUserEmail() returning:', finalEmail);
  return finalEmail;
}

function getCartKey() {
  const email = getCurrentUserEmail();
  return `cart_${email}`;
}

function getCartQuantitiesKey() {
  const email = getCurrentUserEmail();
  return `cartQuantities_${email}`;
}

function saveCart() {
  const cartKey = getCartKey();
  const cartData = {
    items: cart,
    timestamp: new Date().toISOString()
  };
  localStorage.setItem(cartKey, JSON.stringify(cartData));
  console.log(`Cart saved for user: ${getCurrentUserEmail()}`);
}

// Stock management functions with database integration
async function loadStockInformation() {
  try {
    showLoadingState(document.getElementById('productsGrid'));
    
    const response = await fetch('update_stock.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        action: 'get_all_stock'
      })
    });
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    
    const result = await response.json();
    
    if (result.success && result.products) {
      currentStock = {};
      result.products.forEach(product => {
        currentStock[product.prod_id] = product.stock_qty;
      });
      
      stockLoaded = true;
      console.log('Stock information loaded:', currentStock);
      updateOutOfStockDisplay();
      return true;
    } else {
      throw new Error(result.error || 'Failed to load stock information');
    }
  } catch (error) {
    console.error('Error loading stock information:', error);
    showUserMessage('Failed to load current stock information. Some features may not work correctly.', 'error');
    stockLoaded = false;
    return false;
  } finally {
    showLoadingState(document.getElementById('productsGrid'), false);
  }
}

function isProductInStock(productId, requestedQty = 1) {
  if (!stockLoaded) {
    console.warn('Stock information not yet loaded');
    return true;
  }
  
  const availableStock = currentStock[productId] || 0;
  return availableStock >= requestedQty;
}

function updateOutOfStockDisplay() {
  if (!stockLoaded) return;
  
  const productCards = document.querySelectorAll('.product-card');
  
  productCards.forEach(card => {
    const addToCartBtn = card.querySelector('button[onclick^="addToCart"]');
    if (!addToCartBtn) return;
    
    const match = addToCartBtn.getAttribute('onclick').match(/addToCart\((\d+)\)/);
    if (!match) return;
    
    const productId = parseInt(match[1]);
    const availableStock = currentStock[productId] || 0;
    
    // Remove existing overlays
    const existingOverlay = card.querySelector('.out-of-stock-overlay');
    const existingWarning = card.querySelector('.low-stock-warning');
    if (existingOverlay) existingOverlay.remove();
    if (existingWarning) existingWarning.remove();
    
    if (availableStock <= 0) {
      addToCartBtn.textContent = 'Out of Stock';
      addToCartBtn.style.backgroundColor = '#ccc';
      addToCartBtn.style.cursor = 'not-allowed';
      addToCartBtn.disabled = true;
      addToCartBtn.onclick = null;
      
      const overlay = document.createElement('div');
      overlay.className = 'out-of-stock-overlay';
      overlay.style.cssText = `
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: #e74c3c;
        font-size: 1.1em;
        border-radius: 8px;
        z-index: 10;
      `;
      overlay.textContent = 'OUT OF STOCK';
      
      card.style.position = 'relative';
      card.appendChild(overlay);
    } else if (availableStock <= 5) {
      addToCartBtn.disabled = false;
      addToCartBtn.style.backgroundColor = '';
      addToCartBtn.style.cursor = 'pointer';
      addToCartBtn.textContent = 'Add to Cart';
      
      const warning = document.createElement('div');
      warning.className = 'low-stock-warning';
      warning.style.cssText = `
        background: #f39c12;
        color: white;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.8em;
        font-weight: bold;
        text-align: center;
        margin-top: 4px;
      `;
      warning.textContent = `Only ${availableStock} left!`;
      card.appendChild(warning);
    } else {
      addToCartBtn.disabled = false;
      addToCartBtn.style.backgroundColor = '';
      addToCartBtn.style.cursor = 'pointer';
      addToCartBtn.textContent = 'Add to Cart';
    }
  });
}

async function updateStockAfterOrder(orderItems) {
  try {
    showLoadingState(document.body, true);
    
    const formattedItems = orderItems.map(item => ({
      id: item.id || item.prod_id,
      prod_id: item.id || item.prod_id,
      quantity: item.quantity || item.qty,
      qty: item.quantity || item.qty,
      name: item.name,
      price: item.price
    }));
    
    console.log('Updating stock for items:', formattedItems);
    
    const response = await fetch('update_stock.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        action: 'update_stock',
        orderItems: formattedItems
      })
    });
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    
    const result = await response.json();
    
    if (result.success) {
      console.log('Stock updated successfully:', result.updated_items);
      
      if (result.updated_items) {
        result.updated_items.forEach(item => {
          currentStock[item.prod_id] = item.new_stock;
        });
      }
      
      updateOutOfStockDisplay();
      return { success: true, updatedItems: result.updated_items };
    } else {
      throw new Error(result.error || 'Failed to update stock');
    }
  } catch (error) {
    console.error('Error updating stock:', error);
    return { success: false, error: error.message };
  } finally {
    showLoadingState(document.body, false);
  }
}

async function verifyStockBeforePayment() {
  try {
    const currentUser = getCurrentUserEmail();
    const orderKey = `currentOrder_${currentUser}`;
    const orderData = JSON.parse(localStorage.getItem(orderKey) || '{}');
    
    if (!orderData.cartItems || orderData.cartItems.length === 0) {
      throw new Error('No items to verify');
    }
    
    const items = orderData.cartItems.map(item => ({
      id: item.id,
      prod_id: item.id,
      quantity: item.quantity,
      qty: item.quantity
    }));
    
    const response = await fetch('update_stock.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        action: 'check_stock',
        items: items
      })
    });
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    
    const result = await response.json();
    
    if (result.success) {
      const unavailableItems = result.stock_status.filter(item => !item.available);
      
      if (unavailableItems.length > 0) {
        const itemNames = unavailableItems.map(item => {
          const product = orderData.cartItems.find(p => p.id === item.prod_id);
          return `${product ? product.name : 'Product ' + item.prod_id}: Requested ${item.requested_qty}, Available ${item.current_stock}`;
        });
        
        return {
          success: false,
          error: 'Some items are no longer available:\n' + itemNames.join('\n')
        };
      }
      
      return { success: true };
    } else {
      throw new Error(result.error || 'Failed to verify stock');
    }
    
  } catch (error) {
    console.error('Error verifying stock:', error);
    return { success: false, error: error.message };
  }
}

// Cart functions
async function loadCartFromDatabase() {
  const userEmail = getCurrentUserEmail();
  
  if (userEmail === 'guest') {
    return true;
  }
  
  try {
    showLoadingState(document.querySelector('.cart-icon'));
    
    const response = await fetch('get_cart.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        email: userEmail
      })
    });
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    
    const result = await response.json();
    
    if (result.success && result.cartItems) {
      cart = result.cartItems.map(item => item.prod_id);
      cartSelection = [...cart];
      
      const cartQuantitiesKey = getCartQuantitiesKey();
      let cartQuantities = {};
      result.cartItems.forEach(item => {
        cartQuantities[item.prod_id] = item.qty;
      });
      localStorage.setItem(cartQuantitiesKey, JSON.stringify(cartQuantities));
      
      saveCart();
      
      const cartCountElement = document.getElementById('cartCount');
      if (cartCountElement) {
        cartCountElement.textContent = cart.length;
      }
      
      console.log(`Cart loaded from database for ${userEmail}: ${cart.length} items`);
      return true;
    } else if (result.success && !result.cartItems) {
      cart = [];
      cartSelection = [];
      return true;
    } else {
      throw new Error(result.message || 'Failed to load cart');
    }
  } catch (error) {
    console.error('Error loading cart from database:', error);
    showUserMessage('Failed to load cart from server, using local data.', 'error');
    
    // Fall back to local storage
    const cartKey = getCartKey();
    const cartData = localStorage.getItem(cartKey);
    if (cartData) {
      try {
        const parsed = JSON.parse(cartData);
        cart = parsed.items || parsed || [];
        cartSelection = [...cart];
      } catch (e) {
        cart = [];
        cartSelection = [];
      }
    }
    return false;
  } finally {
    showLoadingState(document.querySelector('.cart-icon'), false);
  }
}

async function initializeCart() {
  const userEmail = getCurrentUserEmail();
  
  try {
    if (userEmail !== 'guest') {
      await loadCartFromDatabase();
    } else {
      const cartKey = getCartKey();
      const cartData = localStorage.getItem(cartKey);
      if (cartData) {
        try {
          const parsed = JSON.parse(cartData);
          cart = parsed.items || parsed || [];
          cartSelection = [...cart];
        } catch (e) {
          cart = [];
          cartSelection = [];
        }
      }
      
      console.log(`Cart initialized for guest: ${cart.length} items`);
    }
    
    const cartCountElement = document.getElementById('cartCount');
    if (cartCountElement) {
      cartCountElement.textContent = cart.length;
    }
    
    return true;
  } catch (error) {
    console.error('Error initializing cart:', error);
    cart = [];
    cartSelection = [];
    return false;
  }
}

async function addToCart(productId) {
  const userEmail = getCurrentUserEmail();
  
  if (userEmail === 'guest') {
    showUserMessage('Please login to add items to cart', 'error');
    return;
  }
  
  if (!stockLoaded) {
    await loadStockInformation();
  }
  
  if (!isProductInStock(productId, 1)) {
    showCartPopup("Sorry, this product is out of stock");
    return;
  }
  
  await initializeCart();
  
  if (!cart.includes(productId)) {
    try {
      showLoadingState(document.querySelector(`button[onclick="addToCart(${productId})"]`));
      
      cart.push(productId);
      cartSelection = [...cart];
      
      saveCart();
      
      const response = await fetch('save_cart.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          email: userEmail,
          prod_id: productId,
          qty: 1,
          action: 'add'
        })
      });
      
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      
      const result = await response.json();
      
      if (result.success) {
        console.log('Item added to database cart');
        
        const cartCountElement = document.getElementById('cartCount');
        if (cartCountElement) {
          cartCountElement.textContent = cart.length;
        }
        showCartPopup("Item is added to cart");
      } else {
        throw new Error(result.message || 'Failed to add item to cart');
      }
    } catch (error) {
      console.error('Error saving to database:', error);
      showUserMessage('Failed to save to server, but item added locally.', 'error');
      
      const cartCountElement = document.getElementById('cartCount');
      if (cartCountElement) {
        cartCountElement.textContent = cart.length;
      }
      showCartPopup("Item is added to cart");
    } finally {
      showLoadingState(document.querySelector(`button[onclick="addToCart(${productId})"]`), false);
    }
  } else {
    showCartPopup("Item already in cart");
  }
}

async function removeFromCart(productId) {
  const userEmail = getCurrentUserEmail();
  
  try {
    cart = cart.filter(id => id !== productId);
    cartSelection = cartSelection.filter(id => id !== productId);
    
    saveCart();
    
    const cartQuantitiesKey = getCartQuantitiesKey();
    let cartQuantities = JSON.parse(localStorage.getItem(cartQuantitiesKey)) || {};
    delete cartQuantities[productId];
    localStorage.setItem(cartQuantitiesKey, JSON.stringify(cartQuantities));
    
    if (userEmail !== 'guest') {
      const response = await fetch('save_cart.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          email: userEmail,
          prod_id: productId,
          action: 'remove'
        })
      });
      
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      
      const result = await response.json();
      
      if (result.success) {
        console.log('Item removed from database cart');
      } else {
        throw new Error(result.message || 'Failed to remove item from cart');
      }
    }
    
    const cartCountElement = document.getElementById('cartCount');
    if (cartCountElement) {
      cartCountElement.textContent = cart.length;
    }
  } catch (error) {
    console.error('Error removing from database:', error);
    showUserMessage('Failed to update server, but item removed locally.', 'error');
  }
}

const debouncedUpdateCartQuantity = debounce(async function(productId, quantity) {
  const userEmail = getCurrentUserEmail();
  
  try {
    if (!isProductInStock(productId, quantity)) {
      const availableStock = currentStock[productId] || 0;
      showUserMessage(`Sorry, only ${availableStock} units available for this product`, 'error');
      
      const input = document.querySelector(`input.cart-qty[data-id="${productId}"]`);
      if (input) {
        const cartQuantitiesKey = getCartQuantitiesKey();
        const cartQuantities = JSON.parse(localStorage.getItem(cartQuantitiesKey)) || {};
        const currentQty = cartQuantities[productId] || 1;
        input.value = Math.min(currentQty, availableStock);
      }
      return;
    }
    
    const cartQuantitiesKey = getCartQuantitiesKey();
    let cartQuantities = JSON.parse(localStorage.getItem(cartQuantitiesKey)) || {};
    cartQuantities[productId] = quantity;
    localStorage.setItem(cartQuantitiesKey, JSON.stringify(cartQuantities));
    
    if (userEmail !== 'guest') {
      const response = await fetch('save_cart.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          email: userEmail,
          prod_id: productId,
          qty: quantity,
          action: 'update_qty'
        })
      });
      
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      
      const result = await response.json();
      
      if (result.success) {
        console.log('Quantity updated in database');
      } else {
        throw new Error(result.message || 'Failed to update quantity');
      }
    }
  } catch (error) {
    console.error('Error updating quantity in database:', error);
    showUserMessage('Failed to update server, but quantity changed locally.', 'error');
  }
}, 500);

async function updateCartQuantity(productId, quantity) {
  return debouncedUpdateCartQuantity(productId, quantity);
}

async function clearCart() {
  const userEmail = getCurrentUserEmail();
  const cartKey = getCartKey();
  const cartQuantitiesKey = getCartQuantitiesKey();
  const orderKey = `currentOrder_${userEmail}`;
  
  try {
    if (userEmail !== 'guest') {
      const response = await fetch('save_cart.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          email: userEmail,
          action: 'clear'
        })
      });
      
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      
      const result = await response.json();
      
      if (result.success) {
        console.log('Cart cleared from database');
      } else {
        throw new Error(result.message || 'Failed to clear cart from database');
      }
    }
    
    localStorage.removeItem(cartKey);
    localStorage.removeItem(cartQuantitiesKey);
    localStorage.removeItem(orderKey);
    localStorage.removeItem('cartGrandTotal');
    localStorage.removeItem('selectedAddress');
    localStorage.removeItem('addressData');
    
    cart = [];
    cartSelection = [];
    
    const cartCountElement = document.getElementById('cartCount');
    if (cartCountElement) {
      cartCountElement.textContent = '0';
    }
    
    updateCartPrice();
    console.log(`Cart cleared for user: ${userEmail}`);
    showUserMessage('Cart cleared successfully', 'success');
  } catch (error) {
    console.error('Error clearing cart from database:', error);
    showUserMessage('Failed to clear cart on server, but cleared locally.', 'error');
    
    localStorage.removeItem(cartKey);
    localStorage.removeItem(cartQuantitiesKey);
    cart = [];
    cartSelection = [];
    
    const cartCountElement = document.getElementById('cartCount');
    if (cartCountElement) {
      cartCountElement.textContent = '0';
    }
    updateCartPrice();
  }
}

// Display functions
function renderProducts(list) {
  const grid = document.getElementById('productsGrid');
  if (!grid) return;
  
  grid.innerHTML = '';
  list.forEach(p => {
    const availableStock = currentStock[p.id] || 0;
    const isOutOfStock = availableStock <= 0;
    const isLowStock = availableStock > 0 && availableStock <= 5;
    
    let stockIndicator = '';
    if (isOutOfStock) {
      stockIndicator = '<div style="color: #e74c3c; font-weight: bold; font-size: 0.9em;">Out of Stock</div>';
    } else if (isLowStock) {
      stockIndicator = `<div style="color: #f39c12; font-weight: bold; font-size: 0.8em;">Only ${availableStock} left!</div>`;
    }
    
    const buttonHtml = isOutOfStock 
      ? '<button disabled style="background: #ccc; cursor: not-allowed;">Out of Stock</button>'
      : `<button onclick="addToCart(${p.id})">Add to Cart</button>`;
    
    grid.innerHTML += `
      <div class="product-card" style="position: relative;">
        <img src="${p.img}" alt="${p.name}" onerror="this.src='https://via.placeholder.com/80x80?text=No+Image'">
        <div class="brand">${p.brand}</div>
        <div class="name" onclick="showProductDetail(${p.id})">${p.name}</div>
        <div class="price">₹${p.price}
          <span class="old-price">₹${p.oldPrice}</span>
          <span class="discount">${p.discount}</span>
        </div>
        ${stockIndicator}
        ${buttonHtml}
        ${isOutOfStock ? '<div class="out-of-stock-overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255, 255, 255, 0.8); display: flex; align-items: center; justify-content: center; font-weight: bold; color: #e74c3c; font-size: 1.1em; border-radius: 8px; z-index: 10;">OUT OF STOCK</div>' : ''}
      </div>
    `;
  });
}

function renderCart() {
  const cartItemsDiv = document.getElementById('cartItems');
  if (!cartItemsDiv) return;
  
  if (cart.length === 0) {
    cartItemsDiv.innerHTML = "<div style='color:#888; text-align: center; padding: 40px;'>Your cart is empty.</div>";
    const cartPriceDiv = document.getElementById('cartPrice');
    if (cartPriceDiv) {
      cartPriceDiv.innerHTML = "";
    }
    return;
  }
  
  let html = "";
  const cartQuantitiesKey = getCartQuantitiesKey();
  let cartQuantities = JSON.parse(localStorage.getItem(cartQuantitiesKey)) || {};
  
  cart.forEach(id => {
    const p = products.find(x => x.id === id);
    if (!p) return;
    
    const qty = cartQuantities[id] || 1;
    const availableStock = currentStock[id] || 0;
    const maxQty = Math.max(1, availableStock);
    const isOutOfStock = availableStock <= 0;
    
    let stockWarning = '';
    if (isOutOfStock) {
      stockWarning = '<div style="color: #e74c3c; font-weight: bold; font-size: 0.9em; margin-bottom: 4px;">⚠️ Out of Stock</div>';
    } else if (qty > availableStock) {
      stockWarning = `<div style="color: #f39c12; font-weight: bold; font-size: 0.9em; margin-bottom: 4px;">⚠️ Only ${availableStock} available</div>`;
    }
    
    html += `
      <div style="display:flex;gap:18px;align-items:flex-start;background:#fff;border-radius:12px;box-shadow:0 2px 8px rgba(163,191,250,0.07);padding:18px 12px;margin-bottom:18px;${isOutOfStock ? 'opacity:0.6;' : ''}">
        <img src="${p.img}" alt="${p.name}" style="width:90px;height:90px;object-fit:cover;border-radius:10px;background:#f3f3f3;">
        <div style="flex:1;">
          <div style="font-size:1.1em;font-weight:bold;color:#222;margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:260px;">${p.name}</div>
          <div style="margin-bottom:4px;">
            <span style="color:#388e3c;font-size:1.2em;vertical-align:middle;">
              ${'★'.repeat(Math.floor(p.rating))}
              ${p.rating % 1 >= 0.5 ? '<span style="font-size:1.1em;">&#189;</span>' : ''}
            </span>
            <span style="color:#388e3c;font-weight:bold;margin-left:4px;">${p.rating}</span>
            <span style="color:#888;font-weight:normal;margin-left:4px;">(${p.reviewCount})</span>
          </div>
          ${stockWarning}
          <div style="margin-bottom:4px;">
            <span style="color:#388e3c;font-weight:bold;">&#8595;${p.discount}</span>
            <span style="color:#888;text-decoration:line-through;font-size:1em;margin-left:6px;">₹${p.oldPrice}</span>
            <span style="color:#222;font-weight:bold;font-size:1.1em;margin-left:6px;">₹${p.price}</span>
          </div>
          <div style="color:#888;font-size:0.98em;margin-bottom:8px;">
            Or Pay <b>₹${Math.round(p.price*0.95)}</b> + 39
          </div>
          <div style="margin-bottom:8px;">
            <label style="font-size:1em;">Qty:
              <input type="number" class="cart-qty" data-id="${id}" min="1" max="${maxQty}" value="${Math.min(qty, maxQty)}" style="width:48px;margin-left:4px;" ${isOutOfStock ? 'disabled' : ''}>
            </label>
            ${!isOutOfStock ? `<span style="color:#888;font-size:0.8em;margin-left:8px;">(Max: ${availableStock})</span>` : ''}
          </div>
          <div style="display:flex;gap:0;">
            <button class="cart-remove-btn" data-id="${id}" style="flex:1;background:none;border:none;color:#222;font-weight:500;cursor:pointer;font-size:1em;padding:12px 0;display:flex;align-items:center;justify-content:center;gap:6px;">
              <span style="font-size:1.2em;">🗑</span> Remove
            </button>
            <button class="save-btn" style="flex:1;background:none;border:none;color:#222;font-weight:500;cursor:pointer;font-size:1em;padding:12px 0;display:flex;align-items:center;justify-content:center;gap:6px;">
              <span style="font-size:1.2em;">📄</span> Save for later
            </button>
            <button class="buy-btn" style="flex:1;background:none;border:none;color:${isOutOfStock ? '#ccc' : '#222'};font-weight:500;cursor:${isOutOfStock ? 'not-allowed' : 'pointer'};font-size:1em;padding:12px 0;display:flex;align-items:center;justify-content:center;gap:6px;" ${isOutOfStock ? 'disabled' : ''}>
              <span style="font-size:1.2em;">⚡</span> Buy this now
            </button>
          </div>
        </div>
      </div>
    `;
  });
  
  cartItemsDiv.innerHTML = html;

  // Attach event listeners
  document.querySelectorAll('.cart-qty').forEach(input => {
    input.addEventListener('input', async function() {
      let id = Number(this.getAttribute('data-id'));
      let val = Math.max(1, parseInt(this.value) || 1);
      let maxVal = parseInt(this.getAttribute('max')) || 999;
      
      if (val > maxVal) {
        val = maxVal;
        this.value = val;
        showUserMessage(`Only ${maxVal} units available for this product`, 'error');
      }
      
      await updateCartQuantity(id, val);
      updateCartPrice();
    });
  });

  document.querySelectorAll('.cart-remove-btn').forEach(btn => {
    btn.addEventListener('click', async function(e) {
      e.preventDefault();
      const id = Number(this.getAttribute('data-id'));
      await removeFromCart(id);
      renderCart();
    });
  });

  document.querySelectorAll('.buy-btn:not([disabled])').forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      window.location.href = "address.html";
    });
  });

  updateCartPrice();
}

function updateCartPrice() {       
  let total = 0, discount = 0;       
  const cartQuantitiesKey = getCartQuantitiesKey();
  let cartQuantities = JSON.parse(localStorage.getItem(cartQuantitiesKey)) || {};       
  
  cartSelection.forEach(id => {         
    const p = products.find(x => x.id === id);         
    if (!p) return;         
    const qty = cartQuantities[id] || 1;         
    total += p.price * qty;         
    discount += (p.oldPrice - p.price) * qty;       
  });       
  
  let shipping = total > 0 ? 49 : 0;       
  let grand = total - discount + shipping;       
  
  const cartPriceDiv = document.getElementById('cartPrice');
  if (cartPriceDiv) {
    cartPriceDiv.innerHTML = cartSelection.length === 0 ? "" : `   
      <div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px;">     
        <div style="font-size:1.5em;font-weight:bold;">₹${grand.toLocaleString()}</div>     
        <button id="proceedBtn" onclick="proceedToAddress()" style="background:#ffc107;color:#222;padding:16px 48px;border:none;border-radius:8px;font-weight:bold;font-size:1.2em;cursor:pointer;">Place Order</button>   
      </div> 
    `;   
  }                                                                                                                                                          
}

// Filter and search functions
function filterProducts() {
  let filtered = [...products];

  const priceVal = getRadioValue('price');
  filtered = filtered.filter(p => {
    if (priceVal === "below500") return p.price < 500;
    if (priceVal === "500to1000") return p.price >= 500 && p.price <= 1000;
    if (priceVal === "above1000") return p.price > 1000;
    return true;
  });

  const brands = getCheckedValues('brand');
  if (brands.length > 0) {
    filtered = filtered.filter(p => brands.includes(p.brand));
  }

  const skins = getCheckedValues('skin');
  if (skins.length > 0) {
    filtered = filtered.filter(p => p.skinType.some(type => skins.includes(type)));
  }

  const ratingVal = getRadioValue('rating');
  if (ratingVal === "4") filtered = filtered.filter(p => p.rating >= 4);
  if (ratingVal === "3") filtered = filtered.filter(p => p.rating >= 3);

  const bestseller = document.querySelector('input[name="bestseller"]');
  if (bestseller && bestseller.checked) {
    filtered = filtered.filter(p => p.bestseller);
  }

  const searchInput = document.getElementById('searchInput');
  if (searchInput) {
    const searchVal = searchInput.value.toLowerCase();
    if (searchVal) {
      filtered = filtered.filter(p =>
        p.name.toLowerCase().includes(searchVal) ||
        p.brand.toLowerCase().includes(searchVal)
      );
    }
  }

  renderProducts(filtered);
}

// UI interaction functions
function showCartPopup(msg = "Item is added to cart") {
  const popup = document.getElementById('cartPopup');
  if (!popup) return;
  
  popup.textContent = msg;
  popup.style.display = 'block';
  popup.style.opacity = '1';
  setTimeout(() => {
    popup.style.opacity = '0';
    setTimeout(() => { popup.style.display = 'none'; }, 300);
  }, 1500);
}

async function showCart() {
  await initializeCart();
  const modal = document.getElementById('cartModal');
  if (modal) {
    modal.style.display = 'flex';
    renderCart();
  }
}

function closeCart() {
  const modal = document.getElementById('cartModal');
  if (modal) {
    modal.style.display = 'none';
  }
}

function showProductDetail(id) {
  const p = products.find(x => x.id === id);
  if (!p) return;
  
  const detailBody = document.getElementById('productDetailBody');
  if (!detailBody) return;
  
  detailBody.innerHTML = `
    <div style="text-align:center;">
      <img src="${p.img}" alt="${p.name}" style="width:120px;height:120px;object-fit:cover;border-radius:10px;margin-bottom:12px;">
      <div style="font-size:1.3em;font-weight:bold;color:#222;margin-bottom:4px;">${p.name}</div>
      <div style="color:#a278b5;font-weight:600;margin-bottom:8px;">Brand: ${p.brand}</div>
      <div style="margin-bottom:8px;">${p.about}</div>
      <div style="font-size:1.1em;color:#222;margin-bottom:8px;">
        <b>Price:</b> ₹${p.price}
        <span style="color:#888;text-decoration:line-through;margin-left:6px;">₹${p.oldPrice}</span>
        <span style="color:#e5006d;font-weight:bold;margin-left:8px;">${p.discount} OFF</span>
      </div>
      <div style="margin-bottom:8px;"><b>Size:</b> ${p.size}</div>
      <div style="margin-bottom:8px;"><b>Rating:</b> ${p.rating} ★ (${p.reviewCount} reviews)</div>
      <div style="margin-bottom:8px;"><b>Delivery:</b> ${p.delivery}</div>
      <div style="margin-bottom:8px;"><b>Return Policy:</b> ${p.returnPolicy}</div>
      <div style="margin-bottom:8px;"><b>Payment:</b> ${p.payment}</div>
      <div style="margin-bottom:8px;"><b>Skin Type:</b> ${Array.isArray(p.skinType) ? p.skinType.join(', ') : p.skinType}</div>
      <div style="margin-bottom:8px;"><b>Bestseller:</b> ${p.bestseller ? "Yes" : "No"}</div>
      <button onclick="addToCart(${p.id})" style="background:#e5006d;color:#fff;padding:10px 20px;border:none;border-radius:8px;font-weight:bold;cursor:pointer;margin-top:10px;">Add to Cart</button>
    </div>
    <div style="margin-top:18px;">
      <b>Reviews:</b>
      <ul style="padding-left:18px;">
        ${p.reviews.map(r => `<li><b>${r.user}:</b> ${r.text}</li>`).join('')}
      </ul>
    </div>
  `;
  
  const modal = document.getElementById('productDetailModal');
  if (modal) {
    modal.style.display = 'flex';
  }
}

function closeProductDetail() {
  const modal = document.getElementById('productDetailModal');
  if (modal) {
    modal.style.display = 'none';
  }
}

// Order processing functions
async function proceedToAddress() {
  console.log('Proceeding to address page...');
  
  await initializeCart();
  
  if (cartSelection.length === 0) {
    alert('Your cart is empty!');
    return;
  }
  
  await loadStockInformation();
  
  const cartQuantitiesKey = getCartQuantitiesKey();
  let cartQuantities = JSON.parse(localStorage.getItem(cartQuantitiesKey)) || {};
  
  let stockIssues = [];
  
  for (let id of cartSelection) {
    const requestedQty = cartQuantities[id] || 1;
    const availableStock = currentStock[id] || 0;
    
    if (availableStock < requestedQty) {
      const product = products.find(p => p.id === id);
      const productName = product ? product.name : `Product ID ${id}`;
      stockIssues.push(`${productName}: Requested ${requestedQty}, Available ${availableStock}`);
    }
  }
  
  if (stockIssues.length > 0) {
    alert('Stock issues found:\n\n' + stockIssues.join('\n') + '\n\nPlease update your cart quantities.');
    return;
  }
  
  let total = 0, discount = 0;
  
  cartSelection.forEach(id => {
    const p = products.find(x => x.id === id);
    if (!p) return;
    const qty = cartQuantities[id] || 1;
    total += p.price * qty;
    discount += (p.oldPrice - p.price) * qty;
  });
  
  let shipping = total > 0 ? 49 : 0;
  let grand = total - discount + shipping;
  
  const currentUser = getCurrentUserEmail();
  
  const orderData = {
    subtotal: total,
    discount: discount,
    shipping: shipping,
    grandTotal: grand,
    items: cartSelection.length,
    timestamp: new Date().toISOString(),
    userEmail: currentUser,
    cartItems: cartSelection.map(id => {
      const p = products.find(x => x.id === id);
      const qty = cartQuantities[id] || 1;
      return {
        id: id,
        name: p ? (p.name || p.prod_name) : 'Unknown Product',
        brand: p ? p.brand : 'Unknown Brand',
        image: p ? p.img : '',
        price: p ? p.price : 0,
        oldPrice: p ? p.oldPrice : 0,
        discount: p ? p.discount : '0%',
        quantity: qty,
        total: p ? (p.price * qty) : 0
      };
    })
  };
  
  Object.keys(localStorage).forEach(key => {
    if (key.startsWith('currentOrder_') && key !== `currentOrder_${currentUser}`) {
      localStorage.removeItem(key);
    }
  });
  
  const orderKey = `currentOrder_${currentUser}`;
  localStorage.setItem(orderKey, JSON.stringify(orderData));
  localStorage.setItem('cartGrandTotal', grand.toString());
  localStorage.setItem('currentOrderData', JSON.stringify(orderData));
  localStorage.setItem('currentUserForOrder', currentUser);
  
  if (!localStorage.getItem('products')) {
    localStorage.setItem('products', JSON.stringify(products));
  }
  
  console.log(`Order data stored for user: ${currentUser}`);
  window.location.href = 'address.html';
}

// Order completion functions
async function saveCompletedOrder(orderData, paymentInfo) {
  try {
    console.log('Saving completed order to database...', orderData);
    
    const orderName = orderData.cartItems.map(item => `${item.name} (${item.quantity})`).join(', ');
    const truncatedOrderName = orderName.length > 255 ? orderName.substring(0, 252) + '...' : orderName;
    
    const orderPayload = {
      email: orderData.userEmail,
      order_name: truncatedOrderName,
      totalamt: orderData.grandTotal,
      order_status: 'confirmed',
      payment_method: paymentInfo ? paymentInfo.method : 'cod',
      payment_status: paymentInfo ? paymentInfo.status : 'pending',
      order_date: new Date().toISOString(),
      items_count: orderData.items,
      shipping_amount: orderData.shipping,
      discount_amount: orderData.discount,
      subtotal_amount: orderData.subtotal
    };
    
    console.log('Sending order payload:', orderPayload);
    
    const response = await fetch('save_order.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(orderPayload)
    });
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    
    const result = await response.json();
    
    if (result.success) {
      console.log('Order saved successfully with ID:', result.order_id);
      showUserMessage(`Order placed successfully! Order ID: #${result.order_id}`, 'success');
      return {
        success: true,
        orderId: result.order_id,
        orderData: result.data
      };
    } else {
      throw new Error(result.error || 'Failed to save order');
    }
    
  } catch (error) {
    console.error('Error saving order to database:', error);
    showUserMessage('Order processed but failed to save to database. Please contact support.', 'error');
    return {
      success: false,
      error: error.message
    };
  }
}

async function completeOrderAfterPayment(paymentInfo = null) {
  try {
    console.log('Completing order after successful payment...');
    
    const currentUser = getCurrentUserEmail();
    const orderKey = `currentOrder_${currentUser}`;
    const orderData = JSON.parse(localStorage.getItem(orderKey) || '{}');
    
    if (!orderData.cartItems || orderData.cartItems.length === 0) {
      throw new Error('No order data found');
    }
    
    const orderSaveResult = await saveCompletedOrder(orderData, paymentInfo);
    
    if (!orderSaveResult.success) {
      console.error('Failed to save order to database, but continuing with stock update');
    }
    
    const stockResult = await updateStockAfterOrder(orderData.cartItems);
    
    if (stockResult.success) {
      await clearCart();
      
      localStorage.removeItem(orderKey);
      localStorage.removeItem('cartGrandTotal');
      localStorage.removeItem('selectedAddress');
      localStorage.removeItem('addressData');
      localStorage.removeItem('currentOrderData');
      
      if (orderSaveResult.success) {
        showUserMessage(`Order completed successfully! Order ID: #${orderSaveResult.orderId}`, 'success');
        return { 
          success: true, 
          orderId: orderSaveResult.orderId,
          message: 'Order saved and stock updated successfully'
        };
      } else {
        showUserMessage('Order processed and stock updated, but database save failed.', 'error');
        return { 
          success: true, 
          warning: 'Database save failed',
          message: 'Stock updated but order not saved to database'
        };
      }
    } else {
      throw new Error(stockResult.error || 'Failed to update stock');
    }
    
  } catch (error) {
    console.error('Error completing order:', error);
    showUserMessage('Order processing error: ' + error.message, 'error');
    return { success: false, error: error.message };
  }
}

async function onPaymentSuccess(paymentData) {
  console.log('Payment successful, completing order...', paymentData);
  
  try {
    showLoadingState(document.body, true);
    
    const result = await completeOrderAfterPayment({
      method: paymentData.method || 'unknown',
      status: 'paid',
      transactionId: paymentData.transactionId || null,
      timestamp: new Date().toISOString()
    });
    
    if (result.success) {
      console.log('Order completion successful:', result);
      
      setTimeout(() => {
        if (result.orderId) {
          window.location.href = `order_success.html?order_id=${result.orderId}`;
        } else {
          window.location.href = 'home.html';
        }
      }, 2000);
      
      return result;
    } else {
      throw new Error(result.error || 'Order completion failed');
    }
    
  } catch (error) {
    console.error('Error in payment success handler:', error);
    showUserMessage('Payment successful but order processing failed. Please contact support.', 'error');
    
    setTimeout(() => {
      window.location.href = 'home.html?error=order_processing_failed';
    }, 3000);
    
    return { success: false, error: error.message };
  } finally {
    showLoadingState(document.body, false);
  }
}

// Utility functions for testing
async function refreshProductsFromDatabase() {
    const success = await loadProductsFromDatabase();
    if (success) {
        renderProducts(products);
        updateOutOfStockDisplay();
        showUserMessage('Products refreshed from database!', 'success');
        console.log('Products refreshed from database, total:', products.length);
    } else {
        showUserMessage('Failed to refresh products from database', 'error');
    }
    return success;
}

function logout() {
  localStorage.removeItem('currentUser');
  sessionStorage.removeItem('currentUserEmail');
  
  cart = [];
  cartSelection = [];
  
  window.location.href = "ex.html";
}

// Main initialization
document.addEventListener('DOMContentLoaded', async function() {
    console.log('Initializing shop...');
    
    // Load products from database first, then fallback to localStorage/hardcoded
    const databaseProductsLoaded = await loadProductsFromDatabase();
    
    if (databaseProductsLoaded) {
        console.log('Using database/localStorage products');
    } else {
        console.log('Using hardcoded products - no admin products found');
    }
    
    // Initialize stock and cart after products are loaded
    await loadStockInformation();
    await initializeCart();
    
    const currentUser = getCurrentUserEmail();
    console.log(`Current user: ${currentUser}`);
    
    const userDisplayElement = document.getElementById('currentUserDisplay');
    if (userDisplayElement && currentUser !== 'guest') {
        userDisplayElement.textContent = `Welcome, ${currentUser}`;
    }
    
    // Render products
    renderProducts(products);
    
    // Setup event listeners
    document.querySelectorAll('.sidebar input').forEach(input => {
        input.addEventListener('change', filterProducts);
    });

    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', filterProducts);
    }

    const cartIcon = document.querySelector('.cart-icon');
    if (cartIcon) {
        cartIcon.onclick = showCart;
    }

    const loginBtn = document.getElementById('loginBtn');
    if (loginBtn) {
        loginBtn.onclick = function(e) {
            e.preventDefault();
            const emailInput = document.querySelector('input[name="email"]');
            if (emailInput) {
                const email = emailInput.value;
                localStorage.setItem('currentUser', email);
                window.location.href = "home.html?email=" + encodeURIComponent(email);
            }
        };
    }

    const productsGrid = document.getElementById('productsGrid');
    if (productsGrid) {
        productsGrid.addEventListener('click', function(e) {
            if (e.target.classList.contains('name')) {
                const card = e.target.closest('.product-card');
                if (!card) return;
                const btn = card.querySelector('button[onclick^="addToCart"]');
                if (!btn) return;
                const match = btn.getAttribute('onclick').match(/addToCart\((\d+)\)/);
                if (match) {
                    const id = parseInt(match[1]);
                    showProductDetail(id);
                }
            }
        });
    }
});