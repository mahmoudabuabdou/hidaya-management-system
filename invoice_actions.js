(() => {
  'use strict';
  const $=id=>document.getElementById(id), data=JSON.parse($('invoiceData').textContent), status=$('invoiceActionStatus');
  const phone=$('whatsappNumber'), hint=$('phoneHint'), message=$('whatsappMessage'), confirm=$('confirmWhatsApp'), open=$('openWhatsApp'), panel=$('whatsappPanel');
  function normalizeNumber(raw) {
    // Remove invisible direction marks and normalize Arabic/full-width digits.
    let v = String(raw || '').normalize('NFKC')
      .replace(/[\u061c\u200b-\u200f\u202a-\u202e\u2060-\u206f\ufeff]/g, '')
      .replace(/[\u0660-\u0669]/g, c => String(c.charCodeAt(0) - 0x660))
      .replace(/[\u06f0-\u06f9]/g, c => String(c.charCodeAt(0) - 0x6f0))
      .trim();
    if (!/^[+\d\s().-]+$/.test(v)) return null;
    v = v.replace(/[\s().-]/g, '');
    if (/^05[69]\d{7}$/.test(v)) return {digits: '970' + v.slice(1), inferred: true};
    if (v.startsWith('00')) v = '+' + v.slice(2);
    if (!v.startsWith('+') && /^(970|972)/.test(v)) v = '+' + v;
    if (!/^\+[1-9]\d{7,14}$/.test(v)) return null;
    const digits = v.slice(1);
    if (/^(970|972)0/.test(digits)) return null;
    if (digits.startsWith('970') && !/^9705[69]\d{7}$/.test(digits)) return null;
    if (digits.startsWith('972') && !/^972[1-9]\d{7,8}$/.test(digits)) return null;
    return {digits, inferred: false};
  }
  function print(mode){document.body.classList.toggle('hi-thermal',mode==='thermal');$('invoicePageSize').textContent=mode==='thermal'?'@page { size:auto; margin:3mm; }':'@page { size:A4; margin:12mm; }';window.print();}
  window.addEventListener('afterprint',()=>{document.body.classList.remove('hi-thermal');$('invoicePageSize').textContent='@page { size:A4; margin:12mm; }';});
  $('printA4').addEventListener('click',()=>print('a4'));$('printThermal').addEventListener('click',()=>print('thermal'));
  function download(){if(!data.consistent){status.textContent='راجع تفاصيل الفاتورة قبل مشاركة ملف غير متطابق.';return false;}try{window.HidayaInvoicePDF.download(data);status.textContent='تم تجهيز ملف PDF للتنزيل.';return true;}catch(e){status.textContent='تعذر تنزيل PDF. يمكنك استخدام طباعة A4 ثم حفظ كملف PDF.';return false;}}
  $('downloadPdf').addEventListener('click',download);
  message.value=['أهلاً بك '+data.customer+'،','شكراً لاختيارك محل هداية.','','رقم الفاتورة: #'+data.number,'التاريخ: '+data.date.split(' ')[0],'إجمالي المشتريات: '+data.subtotal+' شيكل','الخصم: '+data.discount+' شيكل','الإجمالي النهائي: '+data.total+' شيكل','طريقة الدفع: '+data.payment,'','تجد تفاصيل فاتورتك في ملف PDF المرفق.','نسعد بخدمتك دائماً.'].join('\n');
  function refresh() {
    const result = normalizeNumber(phone.value);
    hint.textContent = result
      ? (result.inferred ? 'تم اقتراح +' + result.digits + ' للرقم المحلي. تحقق من رمز الدولة.' : 'الرقم المستهدف: +' + result.digits)
      : 'أدخل رقم واتساب دولياً صحيحاً مثل +97059XXXXXXX أو +97259XXXXXXX دون الصفر الأول، أو رقماً محلياً 056/059.';
    const enabled = Boolean(result && confirm.checked && data.consistent);
    open.setAttribute('aria-disabled', String(!enabled));
    if (enabled) open.href = 'https://wa.me/' + result.digits + '?text=' + encodeURIComponent(message.value);
    else open.removeAttribute('href');
    return enabled;
  }
  $('showWhatsApp').addEventListener('click', () => {
    if (panel.hidden) {
      panel.hidden = false;
      const result = normalizeNumber(data.phone);
      phone.value = result ? '+' + result.digits : (data.phone || '');
      confirm.checked = false;
      refresh();
      phone.focus();
    } else panel.hidden = true;
  });
  phone.addEventListener('input', () => { confirm.checked = false; refresh(); });
  phone.addEventListener('change', refresh);
  confirm.addEventListener('input', refresh);
  confirm.addEventListener('change', refresh);
  open.addEventListener('click', e => {
    if (!refresh()) {
      e.preventDefault();
      status.textContent = !normalizeNumber(phone.value) ? 'تحقق من رقم الهاتف ورمز الدولة.' : 'تأكد من الرقم وموافقة الزبون قبل المتابعة.';
      return;
    }
    if (!download()) {
      e.preventDefault();
      return;
    }
    status.textContent = 'تم تجهيز ملف PDF. أرفقه في محادثة واتساب واضغط إرسال بنفسك. إذا لم تفتح المحادثة، اسمح بفتح النوافذ المنبثقة لهذا الموقع.';
  });
  if(!data.consistent){$('downloadPdf').disabled=true;$('showWhatsApp').disabled=true;}
  if(new URLSearchParams(location.search).get('print')==='a4')print('a4');
})();
