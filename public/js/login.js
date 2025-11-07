const loginBtn = document.getElementById('loginBtn');
const registerBtn = document.getElementById('registerBtn');
const toggleForm = document.getElementById('toggleForm');
const loginMsg = document.getElementById('loginMsg');
const loginForm = document.getElementById('loginForm');
const registerForm = document.getElementById('registerForm');
const formTitle = document.getElementById('formTitle');

const API_BASE = '../api';

// 🔁 Toggle login/register
toggleForm.addEventListener('click', () => {
  const isLoginVisible = loginForm.style.display !== 'none';
  loginForm.style.display = isLoginVisible ? 'none' : 'block';
  registerForm.style.display = isLoginVisible ? 'block' : 'none';
  formTitle.textContent = isLoginVisible ? 'Register' : 'Login';
  toggleForm.textContent = isLoginVisible
    ? 'Already have an account? Login'
    : 'Don’t have an account? Register';
  loginMsg.textContent = '';
});

// 🔑 Login
loginBtn.addEventListener('click', async () => {
  const username = document.getElementById('username').value.trim();
  const password = document.getElementById('password').value.trim();
  if (!username || !password) return alert('Enter username and password');

  try {
    const res = await fetch(`${API_BASE}/login.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ username, password }),
    });
    const data = await res.json();

    if (data.error) loginMsg.textContent = '❌ ' + data.error;
    else {
      localStorage.setItem('user', JSON.stringify(data.user));
      if (data.user.role === 'admin') window.location.href = 'admin.html';
      else window.location.href = 'menu.html';
    }
  } catch (err) {
    loginMsg.textContent = 'Network error';
    console.error(err);
  }
});

// 📝 Register
registerBtn.addEventListener('click', async () => {
  const username = document.getElementById('regUsername').value.trim();
  const password = document.getElementById('regPassword').value.trim();
  if (!username || !password) return alert('Enter username and password');

  try {
    const res = await fetch(`${API_BASE}/register.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ username, password }),
    });
    const data = await res.json();

    if (data.success) {
      alert('✅ Registration successful! Please login.');
      toggleForm.click();
    } else loginMsg.textContent = '❌ ' + data.error;
  } catch (err) {
    loginMsg.textContent = 'Network error';
    console.error(err);
  }
});
