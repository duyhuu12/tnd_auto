document.addEventListener('DOMContentLoaded', ()=>{
  const form = document.getElementById('quote-form');
  const prevBtn = document.getElementById('prev-btn');
  const nextBtn = document.getElementById('next-btn');
  const submitBtn = document.getElementById('submit-btn');
  const successModal = document.getElementById('success-modal');
  
  let currentStep = 1;
  const totalSteps = 3;

  // If the page is opened with query params (from car detail), prefill form
  (function prefillFromQuery(){
    const params = new URLSearchParams(window.location.search);
    const b = params.get('brand');
    const m = params.get('model');
    const y = params.get('year');
    const c = params.get('color');
    if(b){
      const brandEl = document.getElementById('car-brand');
      if(brandEl){ brandEl.value = b; brandEl.dispatchEvent(new Event('change')); }
    }
    if(m){
      // After brand change populates models, set model if present
      setTimeout(()=>{
        const modelEl = document.getElementById('car-model');
        if(modelEl){
          // try to match lowercase or exact
          const opt = Array.from(modelEl.options).find(o=> o.value.toLowerCase() === m.toLowerCase() || o.textContent.toLowerCase() === m.toLowerCase());
          if(opt) modelEl.value = opt.value;
        }
      }, 150);
    }
    if(y){ const yearEl = document.getElementById('car-year'); if(yearEl) yearEl.value = y; }
    if(c){ const colorEl = document.getElementById('car-color'); if(colorEl) colorEl.value = c; }

    // If brand and model provided, move user to step 2 to fill personal info
    if(b && m){ currentStep = 2; }
  })();

  function updateSteps(){
    // Update step indicators
    document.querySelectorAll('.step').forEach((step, idx) => {
      step.classList.toggle('active', idx + 1 <= currentStep);
    });

    // Update form content visibility
    document.querySelectorAll('.step-content').forEach(content => {
      content.classList.toggle('active', parseInt(content.dataset.step) === currentStep);
    });

    // Update button visibility
    prevBtn.style.display = currentStep > 1 ? '' : 'none';
    nextBtn.style.display = currentStep < totalSteps ? '' : 'none';
    submitBtn.style.display = currentStep === totalSteps ? '' : 'none';
  }

  // Next button
  nextBtn.addEventListener('click', (e) => {
    e.preventDefault();
    if(validateStep(currentStep)){
      if(currentStep < totalSteps){
        currentStep++;
        if(currentStep === totalSteps) updateSummary();
        updateSteps();
        window.scrollTo(0, 0);
      }
    }
  });

  // Prev button
  prevBtn.addEventListener('click', (e) => {
    e.preventDefault();
    if(currentStep > 1){
      currentStep--;
      updateSteps();
      window.scrollTo(0, 0);
    }
  });

  // Form submit
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if(validateStep(currentStep)){
      // Simulate sending data
      const formData = new FormData(form);
      console.log('Form submitted:', Object.fromEntries(formData));
      
      // Show success modal
      successModal.classList.add('show');
      
      // Optionally reset form and close modal after delay
      setTimeout(() => {
        // In real scenario, redirect to home
        // window.location.href = 'index.html';
      }, 3000);
    }
  });

  // Validation
  function validateStep(step){
    const requiredFields = form.querySelectorAll(`[data-step="${step}"] [required]`);
    let isValid = true;

    requiredFields.forEach(field => {
      if(!field.value.trim()){
        isValid = false;
        field.focus();
        field.parentElement.style.borderColor = '#ef4444';
      } else {
        field.parentElement.style.borderColor = '';
      }
    });

    // Email validation
    const emailField = form.querySelector('#email');
    if(emailField && emailField.value && !emailField.value.includes('@')){
      isValid = false;
      emailField.parentElement.style.borderColor = '#ef4444';
    }

    // Phone validation
    const phoneField = form.querySelector('#phone');
    if(phoneField && phoneField.value && !/^\d{7,}$/.test(phoneField.value.replace(/\D/g, ''))){
      isValid = false;
      phoneField.parentElement.style.borderColor = '#ef4444';
    }

    return isValid;
  }

  // Update summary on step 3
  function updateSummary(){
    const carBrand = form.querySelector('#car-brand').value;
    const carModel = form.querySelector('#car-model').value;
    const carYear = form.querySelector('#car-year').value;
    const carColor = form.querySelector('#car-color').value;
    const name = form.querySelector('#name').value;
    const phone = form.querySelector('#phone').value;
    const email = form.querySelector('#email').value;

    document.getElementById('summary-car').textContent = `${carModel} ${carYear} - ${carColor}`;
    document.getElementById('summary-name').textContent = name || '--';
    document.getElementById('summary-phone').textContent = phone || '--';
    document.getElementById('summary-email').textContent = email || '--';
  }

  // Car model options based on brand
  const brandSelect = form.querySelector('#car-brand');
  const modelSelect = form.querySelector('#car-model');
  const carModels = {
    toyota: ['Camry', 'Corolla', 'Vios'],
    honda: ['Accord', 'Civic', 'Jazz'],
    mazda: ['CX-5', 'Mazda 3', 'Mazda 6'],
    hyundai: ['Santa Fe', 'Elantra', 'i10'],
    kia: ['Sorento', 'Cerato', 'Rio'],
    vw: ['Passat', 'Jetta', 'Golf']
  };

  brandSelect.addEventListener('change', () => {
    const models = carModels[brandSelect.value] || [];
    modelSelect.innerHTML = '<option value="">-- Chọn mẫu --</option>';
    models.forEach(m => {
      const opt = document.createElement('option');
      opt.value = m.toLowerCase();
      opt.textContent = m;
      modelSelect.appendChild(opt);
    });
  });

  // Initialize
  updateSteps();
});
