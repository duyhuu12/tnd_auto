document.addEventListener('DOMContentLoaded', ()=>{
  const grid = document.getElementById('car-grid');
  const cards = Array.from(grid.querySelectorAll('.car-card'));
  const search = document.getElementById('filter-search');
  const price = document.getElementById('filter-price');
  const type = document.getElementById('filter-type');
  const clear = document.getElementById('clear-filters');
  const resultsCount = document.getElementById('results-count');

  function matches(card){
    const q = search.value.trim().toLowerCase();
    const title = (card.dataset.title||'').toLowerCase();
    if(q && !title.includes(q)) return false;
    const p = price.value;
    if(p !== 'any' && card.dataset.price !== p) return false;
    const t = type.value;
    if(t !== 'any' && card.dataset.type !== t) return false;
    return true;
  }

  function applyFilters(){
    let visible = 0;
    cards.forEach(c=>{
      if(matches(c)){
        c.style.display = '';
        visible++;
      } else {
        c.style.display = 'none';
      }
    });
    resultsCount.textContent = visible;
  }

  [search,price,type].forEach(el=> el && el.addEventListener('input', applyFilters));
  clear && clear.addEventListener('click', ()=>{ if(search) search.value=''; if(price) price.value='any'; if(type) type.value='any'; applyFilters(); });

  applyFilters();
});

