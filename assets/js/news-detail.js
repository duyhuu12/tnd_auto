// ========== News Detail Page JavaScript ==========

document.addEventListener('DOMContentLoaded', function() {
  initScrollAnimations();
  initShareButton();
  initTags();
  initRelatedArticlesNavigation();
  initReadingTime();
});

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

  // Observe related article cards
  const cards = document.querySelectorAll('.article-card');
  cards.forEach((card, index) => {
    card.style.setProperty('--delay', `${index * 0.1}s`);
    observer.observe(card);
  });
}

// Add animation styles
function addAnimationStyles() {
  const style = document.createElement('style');
  style.textContent = `
    .article-card {
      opacity: 0;
      transform: translateY(20px);
      transition: opacity 0.6s ease, transform 0.6s ease;
      transition-delay: var(--delay, 0s);
    }
    
    .article-card.animate-in {
      opacity: 1;
      transform: translateY(0);
    }
  `;
  document.head.appendChild(style);
}
addAnimationStyles();

// ========== Share Button ==========
function initShareButton() {
  const shareBtn = document.querySelector('.share-btn');
  if (!shareBtn) return;

  shareBtn.addEventListener('click', function() {
    const title = document.querySelector('.article-header h1').textContent;
    const url = window.location.href;
    const text = `${title} - TND Auto`;

    // Try native share API (mobile)
    if (navigator.share) {
      navigator.share({
        title: title,
        url: url
      }).catch(err => console.log('Share cancelled'));
    } else {
      // Fallback: copy link and show notification
      copyToClipboard(url);
      showNotification('Đã sao chép liên kết bài viết!');
    }
  });
}

// Copy to clipboard
function copyToClipboard(text) {
  if (navigator.clipboard) {
    navigator.clipboard.writeText(text);
  } else {
    // Fallback for older browsers
    const textArea = document.createElement('textarea');
    textArea.value = text;
    document.body.appendChild(textArea);
    textArea.select();
    document.execCommand('copy');
    document.body.removeChild(textArea);
  }
}

// ========== Tag Click Handler ==========
function initTags() {
  const tags = document.querySelectorAll('.tag');
  tags.forEach(tag => {
    tag.addEventListener('click', function() {
      const tagName = this.textContent.trim();
      window.location.href = `news.php?tag=${encodeURIComponent(tagName)}`;
    });
  });
}

// ========== Related Articles Navigation ==========
function initRelatedArticlesNavigation() {
  const relatedSection = document.querySelector('.related-articles');
  if (!relatedSection) return;

  const grid = relatedSection.querySelector('.articles-grid');
  if (!grid || grid.children.length <= 4) return; // Only add if more than 4 articles

  // Add scroll functionality for horizontal scroll on smaller screens
  let isScrolling = false;
  
  grid.addEventListener('wheel', function(e) {
    if (window.innerWidth < 1024) {
      e.preventDefault();
      this.scrollLeft += e.deltaY;
    }
  });
}

// ========== Reading Time ==========
function initReadingTime() {
  const content = document.querySelector('.article-content');
  if (!content) return;

  const text = content.textContent;
  const wordCount = text.trim().split(/\s+/).length;
  const readingTime = Math.ceil(wordCount / 200); // 200 words per minute

  const timeElement = document.createElement('div');
  timeElement.className = 'reading-time';
  timeElement.innerHTML = `📖 Thời gian đọc: ~${readingTime} phút`;
  
  const header = document.querySelector('.article-header');
  if (header) {
    header.appendChild(timeElement);
  }
}

// Add reading time style
function addReadingTimeStyle() {
  const style = document.createElement('style');
  style.textContent = `
    .reading-time {
      font-size: 13px;
      color: var(--muted);
      margin-top: 16px;
      padding-top: 16px;
      border-top: 1px solid var(--border);
      font-weight: 500;
    }
  `;
  document.head.appendChild(style);
}
addReadingTimeStyle();

// ========== Show Notification ==========
function showNotification(message, duration = 3000) {
  const notification = document.createElement('div');
  notification.className = 'notification';
  notification.textContent = message;
  notification.style.cssText = `
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 16px 24px;
    border-radius: 10px;
    box-shadow: 0 8px 24px rgba(16, 185, 129, 0.3);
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

// ========== Smooth Scroll for Related Articles ==========
function smoothScrollToRelated() {
  const relatedBtn = document.querySelector('[data-scroll="related"]');
  if (relatedBtn) {
    relatedBtn.addEventListener('click', function(e) {
      e.preventDefault();
      const relatedSection = document.querySelector('.related-articles');
      if (relatedSection) {
        relatedSection.scrollIntoView({ behavior: 'smooth' });
      }
    });
  }
}

// ========== Track Reading Progress ==========
function trackReadingProgress() {
  const content = document.querySelector('.article-content');
  if (!content) return;

  let progressBar = document.querySelector('.reading-progress');
  if (!progressBar) {
    progressBar = document.createElement('div');
    progressBar.className = 'reading-progress';
    progressBar.style.cssText = `
      position: fixed;
      top: 0;
      left: 0;
      height: 3px;
      background: linear-gradient(90deg, #0066ff, #0052cc);
      width: 0%;
      z-index: 999;
      transition: width 0.1s ease;
    `;
    document.body.appendChild(progressBar);
  }

  const contentHeight = content.offsetHeight;
  const contentTop = content.offsetTop;
  const contentBottom = contentTop + contentHeight;

  window.addEventListener('scroll', () => {
    const scrollTop = window.scrollY;
    const totalHeight = contentBottom - window.innerHeight;
    const scrolled = ((scrollTop - contentTop) / (totalHeight - contentTop)) * 100;
    
    progressBar.style.width = Math.min(scrolled, 100) + '%';
  });
}
trackReadingProgress();

console.log('News Detail JS loaded successfully');
