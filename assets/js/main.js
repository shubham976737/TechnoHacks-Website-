/**
 * TechnoHacks Solutions Pvt. Ltd. — Public Website JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
  // Navbar scroll shadow
  const navbar = document.querySelector('.th-navbar');
  if (navbar) {
    const onScroll = () => navbar.classList.toggle('scrolled', window.scrollY > 18);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // Reveal on scroll
  const fadeEls = document.querySelectorAll('.th-fade-up');
  if (fadeEls.length && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    fadeEls.forEach((el) => io.observe(el));
  } else {
    fadeEls.forEach((el) => el.classList.add('visible'));
  }

  // Live avatar preview for file inputs
  document.querySelectorAll('[data-avatar-preview]').forEach((input) => {
    input.addEventListener('change', function () {
      const target = document.querySelector(this.getAttribute('data-avatar-preview'));
      if (target && this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => { target.src = e.target.result; };
        reader.readAsDataURL(this.files[0]);
      }
    });
  });

  // Password confirmation matching hint
  document.querySelectorAll('form[data-check-password]').forEach((form) => {
    form.addEventListener('submit', function (e) {
      const p1 = form.querySelector('input[name="password"]');
      const p2 = form.querySelector('input[name="confirm_password"]');
      if (p1 && p2 && p1.value !== p2.value) {
        e.preventDefault();
        p2.setCustomValidity('Passwords do not match.');
        p2.reportValidity();
      } else if (p2) {
        p2.setCustomValidity('');
      }
    });
  });
});
