(() => {
  'use strict';
  const byId=id=>document.getElementById(id);
  const search=byId('customerSearch'), select=byId('customerId'), results=byId('customerResults'), count=byId('customerCount');
  const name=byId('newCustomerName'), phone=byId('newCustomerPhone'), save=byId('saveNewCustomer'), msg=byId('customerMessage');
  if (!search || !select) return;
  const normalize=s=>String(s??'').normalize('NFKC').replace(/[\u0660-\u0669]/g,c=>String(c.charCodeAt(0)-0x660)).replace(/[\u06f0-\u06f9]/g,c=>String(c.charCodeAt(0)-0x6f0)).replace(/[\u064b-\u065f\u0640]/g,'').replace(/[أإآ]/g,'ا').toLowerCase().trim();
  const digits=s=>normalize(s).replace(/\D/g,'');
  const entries=()=>Array.from(select.options).filter(o=>o.value!=='');
  function matches(o,q) {return normalize(o.dataset.name).includes(q)||(digits(q) && digits(o.dataset.phone).includes(digits(q)) && /^[\d\s()+-]+$/.test(q));}
  function choose(o){select.value=o.value;search.value='';render();count.textContent='تم اختيار '+o.textContent.trim();select.focus();}
  function render(){
    const q=normalize(search.value); const found=entries().filter(o=>!q||matches(o,q));
    results.replaceChildren(); results.hidden=!q||!found.length;
    count.textContent=q?(found.length?'النتائج المطابقة: '+found.length+' — اختر النتيجة المطلوبة':'لا يوجد زبون مطابق. يمكنك إضافة زبون جديد.'):'ابحث بالاسم أو الهاتف، أو اختر زبوناً نقدياً.';
    for(const o of found.slice(0,50)) {if(!q)break;const b=document.createElement('button');b.type='button';b.textContent=o.textContent.trim();b.addEventListener('click',()=>choose(o));results.append(b);}
    if(q&&found.length>50)count.textContent+=' (أول 50 نتيجة، اكتب بحثاً أدق)';
    return found;
  }
  search.addEventListener('input',render);
  search.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();const found=render();if(found.length===1)choose(found[0]);}});
  select.addEventListener('change',()=>{search.value='';render();count.textContent=select.value?'تم اختيار '+select.selectedOptions[0].textContent.trim():'تم اختيار زبون نقدي.';});
  for(const field of [name,phone])field.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();save.click();}});
  byId('saleForm').addEventListener('submit',e=>{if(save.disabled){e.preventDefault();msg.textContent='انتظر اكتمال حفظ الزبون أولاً.';}});
  save.addEventListener('click',async()=>{
    if(save.disabled)return;msg.className='customer-hint';
    if(!name.value.trim()){msg.textContent='أدخل اسم الزبون أولاً.';msg.classList.add('error');name.focus();return;}
    save.disabled=true;msg.textContent='جارٍ الحفظ...';
    try {
      const form=new URLSearchParams({csrf_token:document.querySelector('#saleForm input[name="csrf_token"]').value,name:name.value.trim(),phone:phone.value.trim()});
      const response=await fetch('customer_quick_add.php',{method:'POST',body:form,credentials:'same-origin',headers:{Accept:'application/json'}});
      const data=await response.json();
      if(!response.ok||!data.ok)throw new Error(data.message||'تعذر إضافة الزبون.');
      const c=data.customer;const option=new Option(c.name+(c.phone?' - '+c.phone:''),String(c.id));option.dataset.name=c.name;option.dataset.phone=c.phone||'';select.add(option);choose(option);
      name.value='';phone.value='';byId('customerAdd').open=false;msg.textContent='';
    }catch(e){msg.textContent=e instanceof SyntaxError?'انتهت الجلسة أو تعذر الاتصال. حدّث الصفحة بعد حفظ السلة.':e.message;msg.classList.add('error');}finally{save.disabled=false;}
  });
  render();
})();
