document.addEventListener('DOMContentLoaded', () => {
  const links = document.querySelectorAll('.nav a');
  links.forEach(a => a.addEventListener('click', () => {
    links.forEach(x => x.classList.remove('active'));
    a.classList.add('active');
  }));
});
