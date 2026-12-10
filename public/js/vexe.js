document.addEventListener('DOMContentLoaded', () => {
 const form = document.querySelector('[data-seat-form]'); if (!form) return;
 let oldPeople={};try{oldPeople=JSON.parse(document.getElementById('old-passengers')?.textContent||'{}');}catch(e){}
 const inputs = [...form.querySelectorAll('input[name="ghe_ids[]"]')];
 const update = () => {
  inputs.filter(i=>i.disabled).forEach(i=>i.checked=false);
  const selected = inputs.filter(i=>i.checked && !i.disabled);
  const container=form.querySelector('[data-passengers]');
  if(container){
   const selectedIds=new Set(selected.map(i=>i.value));
   container.querySelectorAll('[data-person]').forEach(row=>{row.hidden=!selectedIds.has(row.dataset.person);row.querySelectorAll('input').forEach(input=>input.disabled=row.hidden);});
   selected.forEach(seat=>{if(container.querySelector('[data-person="'+seat.value+'"]'))return;
    const row=document.createElement('div');row.className='border rounded p-3 mb-3';row.dataset.person=seat.value;
    const heading=document.createElement('strong');heading.textContent='Hành khách ghế '+seat.dataset.name;row.append(heading);
    [['name','Họ tên',container.dataset.name,100],['phone','Số điện thoại',container.dataset.phone,20],['note','Ghi chú','',255]].forEach(([key,label,value,max])=>{const el=document.createElement('input');el.className='form-control mt-2';el.name='passengers['+seat.value+']['+key+']';el.placeholder=label;el.setAttribute('aria-label',label+' ghế '+seat.dataset.name);el.maxLength=max;el.value=oldPeople[seat.value]?.[key]??value??'';el.required=key==='name';if(key==='phone')el.type='tel';row.append(el);});container.append(row);
   });
  }
  document.querySelector('[data-seat-count]').textContent = selected.length;
  document.querySelector('[data-seat-total]').textContent = new Intl.NumberFormat('vi-VN').format(selected.length * Number(form.dataset.price))+'đ';
  document.querySelector('[data-seat-selected]').textContent = selected.map(i=>i.dataset.name).join(', ') || 'Chưa chọn ghế';
  document.querySelectorAll('[data-book-button]').forEach(b=>b.disabled=selected.length===0||selected.length>10);
 };
 form.addEventListener('change',update);update();
 // Tải lại trạng thái ghế theo chuyến.
 let refreshing=false;
 async function refresh(){
  if(refreshing||document.hidden)return;refreshing=true;
  const note=document.querySelector('[data-seat-refresh]');
  try{
   const res=await fetch(form.dataset.refreshUrl,{headers:{Accept:'application/json'},cache:'no-store'});if(!res.ok)throw new Error();
   const {booked,canBook}=await res.json();if(canBook===false){form.dataset.canBook='0';inputs.forEach(i=>{i.checked=false;i.disabled=true;});update();note.textContent='Chuyến không còn mở bán.';return;}
   inputs.forEach(i=>{const busy=booked.map(Number).includes(Number(i.value));if(busy){i.checked=false;i.disabled=true;}else if(i.closest('label').classList.contains('seat-booked')){i.disabled=false;}
    i.closest('label').classList.toggle('seat-booked',busy);i.closest('label').classList.toggle('seat-available',!busy);
   });update();note.textContent='Đã cập nhật trạng thái ghế lúc '+new Date().toLocaleTimeString('vi-VN');
  }catch(e){note.textContent='Chưa cập nhật được ghế. Hệ thống sẽ kiểm tra lại khi bạn đặt vé.';}finally{refreshing=false;}
 }
 // Trang không còn mở bán không kích hoạt lại ghế qua AJAX.
 if(form.dataset.canBook==='1'){setInterval(refresh,15000);window.addEventListener('focus',refresh);}
 form.addEventListener('submit',()=>document.querySelectorAll('[data-book-button]').forEach(b=>b.disabled=true));
});
