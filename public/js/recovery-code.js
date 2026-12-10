document.addEventListener('DOMContentLoaded', () => {
 const copy = document.querySelector('[data-copy-recovery]');
 copy?.addEventListener('click', async () => {
  const result=document.querySelector('[data-copy-result]');
  try { await navigator.clipboard.writeText(document.querySelector('[data-recovery-code]').textContent.trim());result.textContent='Đã sao chép mã khôi phục.'; }
  catch { result.textContent='Hãy bôi đen mã phía trên và sao chép thủ công.'; }
 });
 document.querySelector('[data-recovery-saved]')?.addEventListener('change',event=>{
  const link=document.querySelector('[data-recovery-continue]');link.classList.toggle('disabled',!event.target.checked);link.setAttribute('aria-disabled',String(!event.target.checked));
 });
});
