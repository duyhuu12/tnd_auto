// ========== Car Detail Page JavaScript ==========

document.addEventListener('DOMContentLoaded', function() {
  initImageGallery();
  initScrollAnimations();
  initBreadcrumb();
  initButtons();
  initStickyActions();
  initRelatedCarsNavigation();
  initPriceFormatting();
});

// ========== Image Gallery ==========
function initImageGallery() {
  const mainImage = document.getElementById('mainCarImage');
  const thumbs = document.querySelectorAll('.car-gallery-thumb');

  if (!mainImage || thumbs.length === 0) {
    return;
  }

  thumbs.forEach((thumb) => {
    thumb.addEventListener('click', () => {
      const nextImage = thumb.dataset.image;
      const nextAlt = thumb.dataset.alt || mainImage.alt;

      if (!nextImage) {
        return;
      }

      mainImage.src = nextImage;
      mainImage.alt = nextAlt;

      thumbs.forEach((item) => item.classList.remove('is-active'));
      thumb.classList.add('is-active');
    });
  });
}

// ========== Scroll Animations ==========
function initScrollAnimations() {
  const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -100px 0px'
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('animate-in');
        observer.unobserve(entry.target);
      }
    });
  }, observerOptions);

  // Observe spec items
  const specItems = document.querySelectorAll('.spec-item');
  specItems.forEach((item, index) => {
    item.style.setProperty('--delay', `${index * 0.1}s`);
    observer.observe(item);
  });

  // Observe related cars
  const cards = document.querySelectorAll('.related-cars .card');
  cards.forEach((card, index) => {
    card.style.setProperty('--delay', `${index * 0.1}s`);
    observer.observe(card);
  });
}

// Add CSS for animations
function addAnimationStyles() {
  const style = document.createElement('style');
  style.textContent = `
    .spec-item, .related-cars .card {
      opacity: 0;
      transform: translateY(20px);
      transition: opacity 0.6s ease, transform 0.6s ease;
      transition-delay: var(--delay, 0s);
    }
    
    .spec-item.animate-in, .related-cars .card.animate-in {
      opacity: 1;
      transform: translateY(0);
    }
  `;
  document.head.appendChild(style);
}
addAnimationStyles();

// ========== Breadcrumb Navigation ==========
function initBreadcrumb() {
  const breadcrumbLinks = document.querySelectorAll('.breadcrumb a');
  breadcrumbLinks.forEach(link => {
    link.addEventListener('click', (e) => {
      const url = link.href;
      window.location.href = url;
    });
  });
}

// ========== Button Actions ==========
function initButtons() {
  const buyBtn = document.querySelector('.car-detail-actions .btn-primary');
  const quoteBtn = document.querySelector('.car-detail-actions .btn-outline:first-of-type');
  const compareBtn = document.querySelector('.car-detail-actions .btn-outline:last-of-type');

  // Buy button
  if (buyBtn) {
    buyBtn.addEventListener('mouseenter', function() {
      this.style.transform = 'translateY(-4px)';
    });
    buyBtn.addEventListener('mouseleave', function() {
      this.style.transform = 'translateY(0)';
    });
    buyBtn.addEventListener('click', function(e) {
      addButtonFeedback(this);
    });
  }

  // Quote button
  if (quoteBtn) {
    quoteBtn.addEventListener('click', function(e) {
      const carId = getCarIdFromUrl();
      if (carId) {
        window.location.href = `quote-request.php?car_id=${carId}`;
      }
    });
  }

  // Compare button
  if (compareBtn) {
    compareBtn.addEventListener('click', function(e) {
      showNotification('Chức năng so sánh sẽ sớm có!');
    });
  }
}

// Add button feedback
function addButtonFeedback(button) {
  const originalText = button.textContent;
  button.textContent = '✓ Đang xử lý...';
  button.disabled = true;

  setTimeout(() => {
    button.textContent = originalText;
    button.disabled = false;
  }, 2000);
}

// ========== Sticky Action Buttons ==========
function initStickyActions() {
  const actionButtons = document.querySelector('.car-detail-actions');
  let lastScrollY = 0;

  window.addEventListener('scroll', () => {
    lastScrollY = window.scrollY;
    
    if (lastScrollY > 400) {
      actionButtons?.classList.add('sticky-active');
    } else {
      actionButtons?.classList.remove('sticky-active');
    }
  });
}

// Add sticky styles
function addStickyStyles() {
  const style = document.createElement('style');
  style.textContent = `
    @media (max-width: 1024px) {
      .car-detail-actions {
        position: fixed;
        bottom: -100px;
        left: 0;
        right: 0;
        background: #fff;
        padding: 16px 20px;
        box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.1);
        z-index: 100;
        display: flex;
        gap: 12px;
        transition: bottom 0.3s ease;
        border-top: 1px solid #e3e6ee;
      }
      
      .car-detail-actions.sticky-active {
        bottom: 0;
      }
      
      main.container {
        padding-bottom: 100px;
      }
    }
  `;
  document.head.appendChild(style);
}
addStickyStyles();

// ========== Related Cars Navigation ==========
function initRelatedCarsNavigation() {
  const relatedSection = document.querySelector('.related-cars');
  if (!relatedSection) return;

  const cardsContainer = relatedSection.querySelector('.cards');
  if (!cardsContainer) return;

  // Add scroll arrows
  const leftArrow = document.createElement('button');
  leftArrow.className = 'carousel-arrow carousel-arrow-left';
  leftArrow.innerHTML = '‹';
  leftArrow.setAttribute('aria-label', 'Xe trước');

  const rightArrow = document.createElement('button');
  rightArrow.className = 'carousel-arrow carousel-arrow-right';
  rightArrow.innerHTML = '›';
  rightArrow.setAttribute('aria-label', 'Xe tiếp theo');

  relatedSection.appendChild(leftArrow);
  relatedSection.appendChild(rightArrow);

  // Scroll functionality
  const scrollAmount = 300;

  leftArrow.addEventListener('click', () => {
    cardsContainer.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
  });

  rightArrow.addEventListener('click', () => {
    cardsContainer.scrollBy({ left: scrollAmount, behavior: 'smooth' });
  });

  // Show/hide arrows based on scroll position
  function updateArrows() {
    const isAtStart = cardsContainer.scrollLeft === 0;
    const isAtEnd = cardsContainer.scrollLeft + cardsContainer.clientWidth >= cardsContainer.scrollWidth - 10;

    leftArrow.style.opacity = isAtStart ? '0.3' : '1';
    leftArrow.disabled = isAtStart;
    rightArrow.style.opacity = isAtEnd ? '0.3' : '1';
    rightArrow.disabled = isAtEnd;
  }

  cardsContainer.addEventListener('scroll', updateArrows);
  window.addEventListener('resize', updateArrows);
  updateArrows();
}

// Add carousel styles
function addCarouselStyles() {
  const style = document.createElement('style');
  style.textContent = `
    .related-cars {
      position: relative;
    }
    
    .related-cars .cards {
      display: flex;
      gap: 24px;
      overflow-x: auto;
      scroll-behavior: smooth;
      padding: 20px 0;
      -webkit-overflow-scrolling: touch;
      scrollbar-width: thin;
    }
    
    .carousel-arrow {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: linear-gradient(135deg, rgba(0, 102, 255, 0.9), rgba(0, 82, 204, 0.9));
      color: white;
      border: none;
      width: 48px;
      height: 48px;
      border-radius: 50%;
      font-size: 24px;
      cursor: pointer;
      z-index: 10;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.3s ease;
      box-shadow: 0 4px 12px rgba(0, 102, 255, 0.3);
    }
    
    .carousel-arrow:hover:not(:disabled) {
      background: linear-gradient(135deg, rgba(0, 102, 255, 1), rgba(0, 82, 204, 1));
      transform: translateY(-50%) scale(1.1);
      box-shadow: 0 6px 20px rgba(0, 102, 255, 0.4);
    }
    
    .carousel-arrow:disabled {
      cursor: not-allowed;
    }
    
    .carousel-arrow-left {
      left: 20px;
    }
    
    .carousel-arrow-right {
      right: 20px;
    }
    
    @media (max-width: 768px) {
      .carousel-arrow {
        width: 40px;
        height: 40px;
        font-size: 20px;
      }
      
      .carousel-arrow-left {
        left: 10px;
      }
      
      .carousel-arrow-right {
        right: 10px;
      }
    }
  `;
  document.head.appendChild(style);
}
addCarouselStyles();

// ========== Price Formatting ==========
function initPriceFormatting() {
  const priceElement = document.querySelector('.price-value');
  if (priceElement && !priceElement.classList.contains('formatted')) {
    const priceText = priceElement.textContent;
    // Already formatted from PHP, add animation
    priceElement.classList.add('formatted');
    priceElement.style.animation = 'slideInPrice 0.6s ease-out';
  }
}

// Add price animation
function addPriceStyles() {
  const style = document.createElement('style');
  style.textContent = `
    @keyframes slideInPrice {
      from {
        opacity: 0;
        transform: translateY(10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
  `;
  document.head.appendChild(style);
}
addPriceStyles();

// ========== Utility Functions ==========

// Get car ID from URL
function getCarIdFromUrl() {
  const params = new URLSearchParams(window.location.search);
  return params.get('id');
}

// Show notification
function showNotification(message, duration = 3000) {
  const notification = document.createElement('div');
  notification.className = 'notification';
  notification.textContent = message;
  notification.style.cssText = `
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: linear-gradient(135deg, #0066ff, #0052cc);
    color: white;
    padding: 16px 24px;
    border-radius: 10px;
    box-shadow: 0 8px 24px rgba(0, 102, 255, 0.3);
    z-index: 1000;
    animation: slideInRight 0.3s ease-out;
    font-weight: 500;
    max-width: 300px;
  `;

  document.body.appendChild(notification);

  setTimeout(() => {
    notification.style.animation = 'slideOutRight 0.3s ease-out';
    setTimeout(() => notification.remove(), 300);
  }, duration);
}

// Add notification animations
function addNotificationStyles() {
  const style = document.createElement('style');
  style.textContent = `
    @keyframes slideInRight {
      from {
        opacity: 0;
        transform: translateX(100px);
      }
      to {
        opacity: 1;
        transform: translateX(0);
      }
    }
    
    @keyframes slideOutRight {
      from {
        opacity: 1;
        transform: translateX(0);
      }
      to {
        opacity: 0;
        transform: translateX(100px);
      }
    }
  `;
  document.head.appendChild(style);
}
addNotificationStyles();

// Smooth scroll polyfill for older browsers
if (!Element.prototype.scrollBy) {
  Element.prototype.scrollBy = function(options) {
    if (options.left !== undefined) {
      this.scrollLeft += options.left;
    }
    if (options.top !== undefined) {
      this.scrollTop += options.top;
    }
  };
}

console.log('Car Detail JS loaded successfully');


