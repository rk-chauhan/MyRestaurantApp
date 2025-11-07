console.log("✅ app.js loaded successfully");

// Use global `user` from menu.html/admin.html
const API_BASE = '../api';
let items = [];
let cart = {};

function fmt(v){ return Number(v).toFixed(2); }

async function loadItems(){
  const res = await fetch(`${API_BASE}/items.php`);
  const data = await res.json();
  items = data.items;
  renderItems();
}

function renderItems() {
  const container = document.getElementById('menu') || document.getElementById('items');
  container.innerHTML = '';

  items.forEach(item => {
    const card = document.createElement('div');
    card.className = 'item-card';
    card.style.opacity = item.in_stock ? '1' : '0.5';
    card.style.pointerEvents = item.in_stock ? 'auto' : 'none';

    card.innerHTML = `
      <h3>${escapeHtml(item.name)}</h3>
      <p>Price: ₹ ${fmt(item.price)}</p>
      <p>Available: ${item.quantity}</p>
      <label>
        Quantity: <input type="number" id="qty-${item.id}" value="1" min="1" max="${item.quantity}" style="width:60px;">
      </label>
      <button ${!item.in_stock ? 'disabled' : ''}>Add to Cart</button>
    `;

    if (item.in_stock) {
      const qtyInput = card.querySelector(`#qty-${item.id}`);
      const addBtn = card.querySelector('button');
      addBtn.addEventListener('click', () => {
        const qty = parseInt(qtyInput.value, 10);
        if (isNaN(qty) || qty <= 0) return alert('Enter a valid quantity.');
        if (qty > item.quantity) return alert('Cannot order more than available stock.');
        addToCart(item.id, qty);
      });
    }

    container.appendChild(card);
  });

  renderCart();
}

function renderCart(){
  const container = document.getElementById('cart');
  container.innerHTML = '';
  const keys = Object.keys(cart);
  if(keys.length === 0){ container.textContent = 'Cart is empty'; return; }
  let total = 0;
  keys.forEach(id => {
    const it = items.find(i => i.id == id);
    const qty = cart[id];
    const row = document.createElement('div'); 
    row.className = 'cart-row';
    row.innerHTML = `<div>${escapeHtml(it.name)} x ${qty}</div><div>₹ ${fmt(it.price * qty)}</div>`;
    container.appendChild(row);
    total += it.price * qty;
  });
  const totalRow = document.createElement('div'); 
  totalRow.className='cart-row';
  totalRow.innerHTML = `<strong>Total</strong><strong>₹ ${fmt(total)}</strong>`;
  container.appendChild(totalRow);
}

function addToCart(itemId, qty) {
  const it = items.find(i => i.id == itemId);
  if (!it || !it.in_stock) return alert('Item not available');

  const existing = cart[itemId] || 0;
  if (existing + qty > it.quantity) return alert('Exceeds available stock');

  cart[itemId] = existing + qty;
  it.quantity -= qty;
  if (it.quantity <= 0) it.in_stock = false;

  renderItems();
}

async function placeOrder(){
  const keys = Object.keys(cart);
  if(keys.length === 0) return alert('Cart empty');

  const payload = { items: keys.map(k=>({ item_id: parseInt(k,10), qty: cart[k] })) };
  const btn = document.getElementById('placeOrderBtn'); btn.disabled = true;

  try {
    const res = await fetch(`${API_BASE}/orders.php`, {
      method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload)
    });
    const data = await res.json();
    if(data.error) showMessage('Error: ' + data.error);
    else {
      showMessage('Order placed! ID: ' + data.order_id + ' | Total ₹ ' + data.total);
      cart = {};
      await loadItems();
    }
  } catch(err) { showMessage('Network error'); }
  btn.disabled = false;
}

function showMessage(msg){ document.getElementById('message').textContent = msg; }
function escapeHtml(s){ return String(s).replace(/[&<>"]/g, c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;' }[c])); }

document.getElementById('placeOrderBtn').addEventListener('click', placeOrder);
window.addEventListener('load', loadItems);
