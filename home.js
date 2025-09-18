const bgImages = [
  'lfoundation.jpg',
  'loreal.jpg',
  'lserum.jpg'
];
let idx = 0;
const hero = document.querySelector('.hero');
hero.style.backgroundImage = `url('${bgImages[0]}')`;
setInterval(() => {
  idx = (idx + 1) % bgImages.length;
  hero.style.backgroundImage = `url('${bgImages[idx]}')`;
}, 3000); // Change every 3 seconds

// Get email from URL and store in localStorage
const params = new URLSearchParams(window.location.search);
const email = params.get('email');
if (email) {
  localStorage.setItem('currentUser', email);
}
