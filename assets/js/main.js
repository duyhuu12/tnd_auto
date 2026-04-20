document.addEventListener('DOMContentLoaded', function(){
	const slidesWrap = document.querySelector('.slides');
	const slides = Array.from(document.querySelectorAll('.slide'));
	const prevBtn = document.getElementById('prev');
	const nextBtn = document.getElementById('next');
	const dotsEl = document.getElementById('dots');
	let idx = 0;
	let timer = null;

	if(!slides.length) return;

	// build dots
	slides.forEach((_,i)=>{
		const d = document.createElement('div');
		d.className = 'dot' + (i===0? ' active':'');
		d.dataset.index = i;
		d.addEventListener('click', ()=>{ goTo(i); });
		dotsEl.appendChild(d);
	});

	function update(){
		slidesWrap.style.transform = `translateX(-${idx*100}%)`;
		Array.from(dotsEl.children).forEach((d,i)=> d.classList.toggle('active', i===idx));
	}

	function goTo(i){ idx = (i+slides.length)%slides.length; update(); resetTimer(); }
	function next(){ goTo(idx+1); }
	function prev(){ goTo(idx-1); }

	function resetTimer(){
		if(timer) clearInterval(timer);
		timer = setInterval(next, 5000);
	}

	prevBtn && prevBtn.addEventListener('click', prev);
	nextBtn && nextBtn.addEventListener('click', next);

	// Add simple swipe for touch devices
	let startX = 0; let isDown = false;
	slidesWrap.addEventListener('pointerdown', (e)=>{ 
        if(e.target.tagName === 'A' || e.target.closest('a') || e.target.tagName === 'BUTTON' || e.target.closest('button')) return;
        isDown=true; startX = e.clientX; 
        slidesWrap.setPointerCapture(e.pointerId); 
    });
	slidesWrap.addEventListener('pointerup', (e)=>{ 
        if(!isDown) return; 
        isDown=false; 
        slidesWrap.releasePointerCapture(e.pointerId);
        const diff = e.clientX - startX; 
        if(diff>40) prev(); else if(diff<-40) next(); 
    });

	// search card focus (small interaction)
	const searchInput = document.querySelector('.search-card input[type=search]');
	if(searchInput){
		searchInput.addEventListener('focus', ()=> searchInput.closest('.search-card').classList.add('focus'));
		searchInput.addEventListener('blur', ()=> searchInput.closest('.search-card').classList.remove('focus'));
	}

	// Dropdown toggles for mobile: open/close submenu on click
	function setupNavDropdowns(){
		const nav = document.querySelector('.main-nav');
		if(!nav) return;
		const items = nav.querySelectorAll('.has-dropdown');
		items.forEach(it=>{
			const a = it.querySelector('a');
			a.addEventListener('click', (e)=>{
				// only toggle on small screens
				if(window.innerWidth <= 700){
					e.preventDefault();
					const open = it.classList.toggle('open');
					a.setAttribute('aria-expanded', open? 'true':'false');
				}
			});
		});
	}
	setupNavDropdowns();

	// Search dropdown: toggle on mobile tap, close on outside click
	(function setupSearchDropdown(){
		const trigger = document.querySelector('.search-trigger');
		if(!trigger) return;
		const toggle = trigger.querySelector('.search-toggle');
		const dropdown = trigger.querySelector('.search-dropdown');
		function close(){ trigger.classList.remove('open'); dropdown.setAttribute('aria-hidden','true'); }
		function open(){ trigger.classList.add('open'); dropdown.setAttribute('aria-hidden','false'); }

		toggle.addEventListener('click', (e)=>{
			if(window.innerWidth <= 700){
				e.stopPropagation();
				if(trigger.classList.contains('open')) close(); else open();
			} else {
				// on desktop, focus the input inside dropdown
				const input = dropdown.querySelector('input[type=search]');
				if(input) input.focus();
			}
		});

		// close when clicking outside
		document.addEventListener('click', (e)=>{
			if(!trigger.contains(e.target)) close();
		});

		// ESC to close
		document.addEventListener('keydown', (e)=>{ if(e.key==='Escape') close(); });
	})();

	update(); resetTimer();
});

