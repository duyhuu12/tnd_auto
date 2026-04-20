document.addEventListener('DOMContentLoaded', ()=>{
  const grid = document.getElementById('articles-grid');
  const articles = Array.from(grid.querySelectorAll('.article-card'));
  const searchInput = document.getElementById('news-search');
  const catLinks = document.querySelectorAll('.cat-link');
  
  let currentCat = 'all';

  function matches(card){
    // Category filter
    const cat = card.dataset.category;
    if(currentCat !== 'all' && cat !== currentCat) return false;

    // Search filter
    const q = searchInput.value.trim().toLowerCase();
    if(q){
      const title = (card.dataset.title || '').toLowerCase();
      if(!title.includes(q)) return false;
    }

    return true;
  }

  function applyFilters(){
    articles.forEach(article => {
      article.style.display = matches(article) ? '' : 'none';
    });
  }

  // Category click handler
  catLinks.forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      catLinks.forEach(l => l.classList.remove('active'));
      link.classList.add('active');
      currentCat = link.dataset.cat;
      applyFilters();
    });
  });

  // Search input handler
  searchInput.addEventListener('input', applyFilters);

  applyFilters();
});
