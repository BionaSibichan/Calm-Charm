const body = document.body;
const toSignupLink = document.getElementById('toSignup');
const toLoginLink = document.getElementById('toLogin');

toSignupLink.addEventListener('click', (e) => {
  e.preventDefault();
  body.classList.add('active');
});

toLoginLink.addEventListener('click', (e) => {
  e.preventDefault();
  body.classList.remove('active');
});

