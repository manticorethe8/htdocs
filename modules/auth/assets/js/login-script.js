document.addEventListener('DOMContentLoaded', function () {

  const form = document.getElementById('loginForm');
  const emailField = document.getElementById('loginEmail');
  const passwordField = document.getElementById('loginPassword');
  const togglePassword = document.getElementById('togglePassword');
  const loginBtn = document.getElementById('loginBtn');
  const loginAlert = document.getElementById('loginAlert');
  const loginSuccess = document.getElementById('loginSuccess');

  togglePassword.addEventListener('click', function () {
    const isPassword = passwordField.type === 'password';
    passwordField.type = isPassword ? 'text' : 'password';
    togglePassword.innerHTML = isPassword
      ? '<i class="bi bi-eye-slash"></i>'
      : '<i class="bi bi-eye"></i>';
    togglePassword.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
  });

  
  
});
