console.log("✅ app.js loaded successfully");

// API base
const API_BASE = '../api';
let items = [];
let cart = []; // array of { key, item_id, sub_item_id, name, price, qty, variant }

function fmt(v){ return Number(v).toFixed(2); }

function saveCartToStorage(){
  try{ localStorage.setItem('cart', JSON.stringify(cart)); } catch(e){}
}
function loadCartFromStorage(){
  try{
    const raw = localStorage.getItem('cart');
    if (!raw) return;
    const parsed = JSON.parse(raw);
    if (Array.isArray(parsed)) cart = parsed;
  }catch(e){}
}

function findItem(parentId){
  return items.find(i=>i.id == parentId);
}
function findSubItem(parent, subId){
  if (!parent || !parent.sub_items) return null;
  return parent.sub_items.find(s=>s.id == subId);
}

function reconcileCartWithItems(){
  // Ensure cart quantities do not exceed available stock; adjust item quantities for UX display
  // First reset items stock by reloading from server; this function should be called after loadItems sets items
  // Subtract cart quantities from displayed stock
  for (const c of cart){
    const parent = findItem(c.item_id);
    if (!parent) continue;
    if (c.sub_item_id){
      const sub = findSubItem(parent, c.sub_item_id);
      if (!sub) continue;
      if (c.qty > sub.quantity){
        c.qty = Math.max(1, sub.quantity); // clamp
      }
      sub.quantity = Math.max(0, sub.quantity - c.qty);
    } else {
      if (c.qty > parent.quantity){
        c.qty = Math.max(1, parent.quantity);
      }
      parent.quantity = Math.max(0, parent.quantity - c.qty);
    }
  }
  saveCartToStorage();
}

async function loadItems(){
  const res = await fetch(`${API_BASE}/items.php`);
  const data = await res.json();
  if (data.success && Array.isArray(data.data)) items = data.data;
  else if (data.items) items = data.items; // fallback for older API
  else items = [];
  // Ensure sub_items arrays exist
  items.forEach(i=>{ if(!Array.isArray(i.sub_items)) i.sub_items = []; });
  // reconcile cart with newly loaded items
  reconcileCartWithItems();
  renderItems();
}

function renderItems() {
  const container = document.getElementById('menu') || document.getElementById('items');
  container.innerHTML = '';

  items.forEach(item => {
    const card = document.createElement('div');
    card.className = 'item-card';

    // If parent with sub_items, show variants
    if (item.is_parent && item.sub_items && item.sub_items.length) {
      card.innerHTML = `
        <h3>${escapeHtml(item.name)}</h3>
        <p style="color:#666;">${item.sub_items.length} options available</p>
      `;

      item.sub_items.forEach(sub => {
        const subRow = document.createElement('div');
        subRow.style.display = 'flex';
        subRow.style.justifyContent = 'space-between';
        subRow.style.alignItems = 'center';
        subRow.style.padding = '6px 0';
        subRow.innerHTML = `
          <div>
            <strong>${escapeHtml(sub.name)}</strong><br>
            <small style="color:#777">Stock: ${sub.quantity}</small>
          </div>
          <div style="text-align:right">
            <div>₹ ${fmt(sub.price)}</div>
            <div style="margin-top:6px">
              <input type="number" id="sq-${sub.id}" value="1" min="1" max="${sub.quantity}" style="width:60px;"> 
              <button ${sub.quantity<=0? 'disabled' : ''}>Add</button>
            </div>
          </div>
        `;
        const btn = subRow.querySelector('button');
        btn.addEventListener('click', ()=>{ 
          const qtyInput = subRow.querySelector(`#sq-${sub.id}`);
          let qty = parseInt(qtyInput.value,10);
          if (isNaN(qty) || qty<=0) return alert('Enter a valid quantity');
          if (qty > sub.quantity) return alert('Exceeds available stock');
          addSubToCart(item.id, sub, qty);
        });
        card.appendChild(subRow);
      });

    } else {
      // Regular item
      card.innerHTML = `
        <h3>${escapeHtml(item.name)}</h3>
        <p>Price: ₹ ${fmt(item.price)}</p>
        <p style="color:#777">Available: ${item.quantity}</p>
        <div>
          <input type="number" id="q-${item.id}" value="1" min="1" max="${item.quantity}" style="width:60px;"> 
          <button ${item.quantity<=0? 'disabled' : ''}>Add to Cart</button>
        </div>
      `;
      const btn = card.querySelector('button');
      btn.addEventListener('click', ()=>{ 
        const qty = parseInt(card.querySelector(`#q-${item.id}`).value,10);
        if (isNaN(qty) || qty<=0) return alert('Enter a valid quantity');
        if (qty > item.quantity) return alert('Exceeds available stock');
        addToCart(item, qty);
      });
    }

    container.appendChild(card);
  });

  renderCart();
}

function renderCart(){
  const container = document.getElementById('cart');
  const controls = document.getElementById('cart-controls');
  container.innerHTML = '';
  
  if (!cart.length){ 
    container.textContent = 'Cart is empty'; 
    // Disable buttons when cart is empty
    if (controls) {
      const placeBtn = controls.querySelector('#placeOrderBtn');
      const clearBtn = controls.querySelector('#clearCartBtn');
      if (placeBtn) placeBtn.disabled = true;
      if (clearBtn) clearBtn.disabled = true;
    }
    return; 
  }
  
  // Enable buttons when cart has items
  if (controls) {
    const placeBtn = controls.querySelector('#placeOrderBtn');
    const clearBtn = controls.querySelector('#clearCartBtn');
    if (placeBtn) placeBtn.disabled = false;
    if (clearBtn) clearBtn.disabled = false;
  }
  let total = 0;
  cart.forEach((c, idx) => {
    const row = document.createElement('div');
    row.className = 'cart-row';
    row.style.display = 'flex';
    row.style.justifyContent = 'space-between';
    row.style.alignItems = 'center';
    row.style.padding = '6px 0';

    const left = document.createElement('div');
    left.innerHTML = `${escapeHtml(c.name)} ${c.variant? '<br><small style="color:#777">'+escapeHtml(c.variant)+'</small>':''}`;

    const right = document.createElement('div');
    right.style.textAlign = 'right';
    right.innerHTML = `₹ ${fmt(c.price * c.qty)} <br> 
      <input type="number" min="1" id="cart-q-${idx}" value="${c.qty}" style="width:60px; margin-top:6px;">
      <button data-idx="${idx}" style="margin-left:8px">Remove</button>
    `;

    row.appendChild(left);
    row.appendChild(right);

    container.appendChild(row);

    // qty change handler
    const qtyInput = right.querySelector(`#cart-q-${idx}`);
    qtyInput.addEventListener('change', (e)=>{
      let newQty = parseInt(e.target.value,10);
      if (isNaN(newQty) || newQty<=0){ e.target.value = c.qty; return alert('Enter valid quantity'); }
      updateCartQty(idx, newQty);
    });

    // remove handler
    row.querySelector('button').addEventListener('click', ()=>{ removeFromCart(idx); });

    total += c.price * c.qty;
  });
  const totalRow = document.createElement('div');
  totalRow.className = 'cart-row';
  totalRow.style.paddingTop = '8px';
  totalRow.innerHTML = `<strong>Total</strong><strong>₹ ${fmt(total)}</strong>`;
  container.appendChild(totalRow);
}

function addToCart(item, qty){
  const key = 'i'+item.id;
  const existing = cart.find(c=>c.key===key);
  if (existing){
    const canAdd = Math.max(0, item.quantity);
    if (qty > canAdd) return alert('Exceeds available stock');
    existing.qty += qty;
  } else {
    cart.push({ key, item_id: item.id, sub_item_id: null, name: item.name, variant: null, price: parseFloat(item.price), qty: qty });
  }
  // decrement local stock for UX
  item.quantity -= qty; if (item.quantity<=0) item.in_stock=false;
  saveCartToStorage();
  renderItems();
}

function addSubToCart(parentId, sub, qty){
  const key = 's'+sub.id;
  const existing = cart.find(c=>c.key===key);
  if (existing){
    const canAdd = Math.max(0, sub.quantity);
    if (qty > canAdd) return alert('Exceeds available stock');
    existing.qty += qty;
  } else {
    const parentName = items.find(i=>i.id==parentId)?.name || 'Item';
    cart.push({ key, item_id: parentId, sub_item_id: sub.id, name: parentName, variant: sub.name, price: parseFloat(sub.price), qty: qty });
  }
  // decrement local stock for UX
  sub.quantity -= qty;
  saveCartToStorage();
  renderItems();
}

function updateCartQty(idx, newQty){
  const c = cart[idx];
  if (!c) return;
  // find related item/sub
  const parent = findItem(c.item_id);
  if (!parent) return;
  if (c.sub_item_id){
    const sub = findSubItem(parent, c.sub_item_id);
    if (!sub) return;
    // current displayed stock does not include c.qty (we already removed c.qty from sub.quantity when reconciling)
    const availableForIncrease = sub.quantity; // extra available
    if (newQty - c.qty > availableForIncrease) return alert('Exceeds available stock');
    // adjust sub.quantity to reflect change
    sub.quantity -= (newQty - c.qty);
  } else {
    const availableForIncrease = parent.quantity;
    if (newQty - c.qty > availableForIncrease) return alert('Exceeds available stock');
    parent.quantity -= (newQty - c.qty);
  }
  c.qty = newQty;
  saveCartToStorage();
  renderCart();
  renderItems();
}

function removeFromCart(idx){
  const c = cart[idx];
  if (!c) return;
  // restore local stock for UX
  const parent = findItem(c.item_id);
  if (parent){
    if (c.sub_item_id){
      const sub = findSubItem(parent, c.sub_item_id);
      if (sub) sub.quantity += c.qty;
    } else {
      parent.quantity += c.qty;
    }
  }
  cart.splice(idx,1);
  saveCartToStorage();
  renderItems();
}

function clearCart(){
  // restore stock by reloading items from server (safer), then clear cart
  cart = [];
  saveCartToStorage();
  loadItems();
}

async function placeOrder(){
  console.log('🛒 placeOrder() called');
  console.log('📦 Cart items:', cart);
  
  if (!cart.length) {
    alert('Cart is empty!');
    return;
  }
  
  const total = cart.reduce((s, c) => s + (c.price * c.qty), 0);
  console.log('💰 Total:', total);
  
  const payload = {
    items: cart.map(c => ({
      item_id: c.item_id,
      sub_item_id: c.sub_item_id,
      qty: c.qty
    })),
    total: total
  };
  
  console.log('📤 Payload:', payload);
  
  const btn = document.getElementById('placeOrderBtn');
  if (btn) btn.disabled = true;
  
  try {
    console.log('🌐 Fetching orders.php...');
    const res = await fetch(`${API_BASE}/orders.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    
    console.log('📨 Response status:', res.status);
    const data = await res.json();
    console.log('📥 Response data:', data);
    
    if (data.error) {
      console.error('❌ Server error:', data.error);
      alert('Order Error: ' + data.error);
      if (btn) btn.disabled = false;
      return;
    }
    
    if (!data.order_id) {
      console.error('❌ No order_id in response');
      alert('Order Error: No order ID returned');
      if (btn) btn.disabled = false;
      return;
    }
    
  console.log('✅ Order placed! ID:', data.order_id);
    
  // Show thank you message with net payable amount
  // data.total is returned by the API (number)
  showThankYouMessage(data.total);
    
    // Clear the cart
    cart = [];
    saveCartToStorage();
    console.log('🗑️ Cart cleared');
    
    // Reload items after delay
    setTimeout(() => {
      console.log('⏳ Loading items after 2 seconds...');
      loadItems();
      // Re-enable button after items loaded
      setTimeout(() => {
        if (btn) btn.disabled = false;
        console.log('🔘 Button re-enabled');
      }, 500);
    }, 2000);
    
  } catch(err) {
    console.error('🔴 Error:', err);
    alert('Network Error: ' + err.message);
    if (btn) btn.disabled = false;
  }
}

function showThankYouMessage(total) {
  console.log('🎉 showThankYouMessage() called with total:', total);
  const msgDiv = document.getElementById('orderConfirmation');
  console.log('🔍 Found orderConfirmation div:', !!msgDiv);
  if (!msgDiv) {
    console.error('❌ orderConfirmation div not found!');
    return;
  }

  const totalFormatted = (typeof total !== 'undefined' && total !== null) ? fmt(total) : null;
  console.log('🔢 totalFormatted value:', totalFormatted);

  msgDiv.innerHTML = `
    <div style="background:#e8f5e9; border:2px solid #4caf50; border-radius:8px; padding:20px; text-align:center; margin-top: 20px;">
      <h2 style="color:#4caf50; margin:0 0 10px 0;">✅ Thank You!</h2>
      <p style="color:#333; font-size:16px; margin:10px 0;">Thank you for shopping with us...!!</p>
      <p style="color:#666; font-size:14px; margin:6px 0;">Your order has been placed successfully.</p>
      ${totalFormatted ? `<p id="netPayableText" style="color:#111; font-size:18px; font-weight:bold; margin:10px 0;">Net Payable: ₹ ${escapeHtml(totalFormatted)}</p>` : ''}
      <button id="continueShoppingBtn" style="padding:10px 20px; background:#4caf50; color:white; border:none; border-radius:4px; cursor:pointer; font-size:14px; font-weight:bold; margin-top:10px;">Continue Shopping</button>
    </div>
  `;

  msgDiv.style.display = 'block';
  msgDiv.style.visibility = 'visible';
  console.log('✅ Message div set to display:block');

  // Add click handler to continue button
  const continueBtn = document.getElementById('continueShoppingBtn');
  if (continueBtn) {
    continueBtn.addEventListener('click', function() {
      console.log('🔄 Continue Shopping clicked');
      msgDiv.innerHTML = '';
      msgDiv.style.display = 'none';
    });
    console.log('✅ Continue button click handler attached');
  }

  // Scroll into view
  try {
    msgDiv.scrollIntoView({ behavior: 'smooth' });
    console.log('✅ Scrolled into view');
    // Log whether net payable element exists in DOM
    const netEl = document.getElementById('netPayableText');
    console.log('💬 netPayableText element present:', !!netEl, netEl ? netEl.textContent : null);
  } catch(e) {
    console.log('⚠️ Scroll error:', e.message);
  }
}



function escapeHtml(s){ return String(s).replace(/[&<>\"]/g, c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;' }[c])); }

// initialize
function initUI() {
  console.log('🚀 Initializing UI...');
  const placeBtn = document.getElementById('placeOrderBtn');
  const clearBtn = document.getElementById('clearCartBtn');
  const logoutBtn = document.getElementById('logoutBtn');
  const confirmDiv = document.getElementById('orderConfirmation');
  console.log('✅ Elements found:', { 
    placeBtn: !!placeBtn, 
    clearBtn: !!clearBtn, 
    confirmDiv: !!confirmDiv 
  });
  
  if (placeBtn) {
    placeBtn.addEventListener('click', function(e) {
      console.log('🔘 Place Order button CLICKED');
      placeOrder();
    });
    console.log('✅ Place Order click listener added');
  }
  if (clearBtn) {
    clearBtn.addEventListener('click', ()=>{ if (confirm('Clear cart?')) clearCart(); });
    console.log('✅ Clear Cart click listener added');
  }
  if (logoutBtn) {
    logoutBtn.addEventListener('click', async () => {
      try {
        await fetch(`${API_BASE}/logout.php`, { method: 'POST' });
      } catch (e) {
        console.warn('Logout fetch failed, will still clear local state', e);
      }
      localStorage.removeItem('user');
      window.location.href = 'index.html';
    });
    console.log('✅ Logout click listener added');
  }
  
  loadCartFromStorage();
  console.log('Cart loaded from storage. Items in cart:', cart.length);
  
  renderCart(); // render persisted cart if exists
  loadItems();
}

// wait for DOM to be fully ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initUI);
} else {
  initUI();
}
