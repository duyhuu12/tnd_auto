// Compare page logic: populate selects, render comparison, wire quote link
(function(){
  const cars = [
    {id:1,brand:'Toyota',model:'Camry',year:2024,price:1200000000,img:'https://images.unsplash.com/photo-1542362567-b07e54358753?q=80&w=1200&auto=format&fit=crop&ixlib=rb-4.0.3&s=1',engine:'2.5L I4',power:'203 hp',transmission:'Automatic',fuel:'Gasoline',length:4880,width:1840,height:1445,weight:'1470 kg',color:'Black'},
    {id:2,brand:'Honda',model:'Accord',year:2023,price:1100000000,img:'https://images.unsplash.com/photo-1503376780353-7e6692767b70?q=80&w=1200&auto=format&fit=crop&ixlib=rb-4.0.3&s=2',engine:'1.5L Turbo',power:'192 hp',transmission:'CVT',fuel:'Gasoline',length:4895,width:1862,height:1449,weight:'1500 kg',color:'White'},
    {id:3,brand:'Mazda',model:'6',year:2024,price:1050000000,img:'https://images.unsplash.com/photo-1549921296-3a6f5b6a91a5?q=80&w=1200&auto=format&fit=crop&ixlib=rb-4.0.3&s=3',engine:'2.5L I4',power:'187 hp',transmission:'Automatic',fuel:'Gasoline',length:4865,width:1840,height:1440,weight:'1455 kg',color:'Red'},
    {id:4,brand:'Kia',model:'K5',year:2022,price:850000000,img:'https://images.unsplash.com/photo-1542362567-b07e54358753?q=80&w=1200&auto=format&fit=crop&ixlib=rb-4.0.3&s=4',engine:'2.0L I4',power:'180 hp',transmission:'Automatic',fuel:'Gasoline',length:4855,width:1860,height:1445,weight:'1480 kg',color:'Blue'}
  ];

  function $(sel){return document.querySelector(sel)}
  const selA = $('#compare-1');
  const selB = $('#compare-2');
  const body = $('#compare-body');
  const colA = $('#col-a');
  const colB = $('#col-b');
  const quoteBtn = $('#go-to-quote');

  function formatPrice(v){ if(!v) return '—'; return new Intl.NumberFormat('vi-VN').format(v) + ' ₫'; }

  function makeOption(car){
    const opt = document.createElement('option');
    opt.value = car.id;
    opt.textContent = `${car.brand} ${car.model} (${car.year})`;
    return opt;
  }

  function populate(){
    cars.forEach(c=>{
      selA.appendChild(makeOption(c));
      selB.appendChild(makeOption(c));
    });
    // default select first two
    if(cars[0]) selA.value = cars[0].id;
    if(cars[1]) selB.value = cars[1].id;
  }

  function cellForCar(car){
    if(!car) return '—';
    // image + meta
    return `
      <div class="compare-card">
        <img src="${car.img}" alt="${car.brand} ${car.model}">
        <div class="meta">
          <div class="title">${car.brand} ${car.model}</div>
          <div class="price">${formatPrice(car.price)}</div>
        </div>
      </div>
    `;
  }

  const features = [
    {key:'Hình ảnh', a:car=>cellForCar(car), b:car=>cellForCar(car)},
    {key:'Giá', a:car=>car?formatPrice(car.price):'—', b:car=>car?formatPrice(car.price):'—'},
    {key:'Năm', a:car=>car?car.year:'—', b:car=>car?car.year:'—'},
    {key:'Động cơ', a:car=>car?car.engine:'—', b:car=>car?car.engine:'—'},
    {key:'Công suất', a:car=>car?car.power:'—', b:car=>car?car.power:'—'},
    {key:'Hộp số', a:car=>car?car.transmission:'—', b:car=>car?car.transmission:'—'},
    {key:'Nhiên liệu', a:car=>car?car.fuel:'—', b:car=>car?car.fuel:'—'},
    {key:'Kích thước (D×R×C)', a:car=>car?`${car.length}×${car.width}×${car.height} mm`:'—', b:car=>car?`${car.length}×${car.width}×${car.height} mm`:'—'},
    {key:'Màu sắc', a:car=>car?car.color:'—', b:car=>car?car.color:'—'},
    {key:'Trọng lượng', a:car=>car?car.weight:'—', b:car=>car?car.weight:'—'}
  ];

  function render(){
    const aId = parseInt(selA.value,10);
    const bId = parseInt(selB.value,10);
    const carA = cars.find(c=>c.id===aId) || null;
    const carB = cars.find(c=>c.id===bId) || null;

    colA.textContent = carA ? `${carA.brand} ${carA.model}` : 'Xe A';
    colB.textContent = carB ? `${carB.brand} ${carB.model}` : 'Xe B';

    // build rows
    body.innerHTML = '';
    features.forEach(f=>{
      const tr = document.createElement('tr');
      const th = document.createElement('td');
      th.className = 'compare-feature';
      th.textContent = f.key;
      const tdA = document.createElement('td');
      tdA.className = 'compare-cell';
      const tdB = document.createElement('td');
      tdB.className = 'compare-cell';
      tdA.innerHTML = f.a(carA);
      tdB.innerHTML = f.b(carB);
      tr.appendChild(th);
      tr.appendChild(tdA);
      tr.appendChild(tdB);
      body.appendChild(tr);
    });

    // wire quote button -> use left selected car if available else right
    const pick = carA || carB;
    if(pick){
      const href = `quote-request.html?brand=${encodeURIComponent(pick.brand)}&model=${encodeURIComponent(pick.model)}&year=${encodeURIComponent(pick.year)}&color=${encodeURIComponent(pick.color)}`;
      quoteBtn.setAttribute('href', href);
    } else {
      quoteBtn.setAttribute('href','#');
    }
  }

  // init
  document.addEventListener('DOMContentLoaded', ()=>{
    if(!selA || !selB || !body) return;
    populate();
    render();
    selA.addEventListener('change', render);
    selB.addEventListener('change', render);
  });

})();
