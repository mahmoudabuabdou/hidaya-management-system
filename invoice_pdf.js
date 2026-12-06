/* Local A4 invoice generator. Canvas uses the browser's Arabic shaping; no remote services. */
(() => {
  'use strict';
  const W=620,H=877,S=2.5,M=40,BLUE='#1f5fae',INK='#17314b',MUTED='#65768b',LINE='#dce5ef';
  const encoder=new TextEncoder();
  const bytes=s=>encoder.encode(s);
  function pdfBlob(pages){
    const chunks=[];let length=0;const offsets=[0];
    const append=v=>{const a=typeof v==='string'?bytes(v):v;chunks.push(a);length+=a.length;};
    const object=(n,content)=>{offsets[n]=length;append(n+' 0 obj\n');for(const a of content)append(a);append('\nendobj\n');};
    append('%PDF-1.4\n%');append(new Uint8Array([0xe2,0xe3,0xcf,0xd3,10]));
    object(1,['<< /Type /Catalog /Pages 2 0 R >>']);
    object(2,['<< /Type /Pages /Count '+pages.length+' /Kids ['+pages.map((_,i)=>(3+3*i)+' 0 R').join(' ')+'] >>']);
    pages.forEach((p,i)=>{
      const n=3+3*i;const stream='q\n595.28 0 0 841.89 0 0 cm\n/Im0 Do\nQ\n';
      object(n,['<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /XObject << /Im0 '+(n+1)+' 0 R >> >> /Contents '+(n+2)+' 0 R >>']);
      object(n+1,['<< /Type /XObject /Subtype /Image /Width '+p.width+' /Height '+p.height+' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '+p.data.length+' >>\nstream\n',p.data,'\nendstream']);
      object(n+2,['<< /Length '+bytes(stream).length+' >>\nstream\n',stream,'endstream']);
    });
    const xref=length;append('xref\n0 '+offsets.length+'\n0000000000 65535 f \n');for(let i=1;i<offsets.length;i++)append(String(offsets[i]).padStart(10,'0')+' 00000 n \n');
    append('trailer\n<< /Size '+offsets.length+' /Root 1 0 R >>\nstartxref\n'+xref+'\n%%EOF\n');return new Blob(chunks,{type:'application/pdf'});
  }
  function makePages(d){
    const pages=[];let canvas,ctx,y;
    function fill(x,y,w,h,color){ctx.fillStyle=color;ctx.fillRect(x,y,w,h);}
    function line(x1,y1,x2,y2,color=LINE){ctx.strokeStyle=color;ctx.lineWidth=1;ctx.beginPath();ctx.moveTo(x1,y1);ctx.lineTo(x2,y2);ctx.stroke();}
    function font(size,bold=false){ctx.font=(bold?'700 ':'400 ')+size+'px Tahoma, Arial, "Noto Sans Arabic", sans-serif';}
    function text(t,x,y,options={}){const {size=13,bold=false,color=INK,align='right',direction='rtl',maxWidth}=options;font(size,bold);ctx.fillStyle=color;ctx.direction=direction;ctx.textAlign=align;ctx.textBaseline='middle';if(maxWidth)ctx.fillText(String(t),x,y,maxWidth);else ctx.fillText(String(t),x,y);}
    function wrap(t,width,size=13,bold=false){font(size,bold);let rows=[],current='';for(const word of String(t??'').split(/\s+/)){if(!word)continue;const next=current?current+' '+word:word;if(ctx.measureText(next).width<=width){current=next;continue;}if(current){rows.push(current);current='';}for(const ch of Array.from(word)){if(current&&ctx.measureText(current+ch).width>width){rows.push(current);current=ch;}else current+=ch;}}if(current)rows.push(current);return rows.length?rows:[''];}
    function brand(){fill(M,35,W-2*M,4,BLUE);fill(W-M-40,55,40,40,BLUE);ctx.strokeStyle='#fff';ctx.lineWidth=1.6;ctx.strokeRect(W-M-32,70,24,16);ctx.strokeRect(W-M-34,65,28,5);line(W-M-20,65,W-M-20,86,'#fff');ctx.beginPath();ctx.moveTo(W-M-20,65);ctx.bezierCurveTo(W-M-39,60,W-M-23,51,W-M-20,65);ctx.bezierCurveTo(W-M-1,60,W-M-17,51,W-M-20,65);ctx.stroke();text('محل هداية',W-M-52,66,{size:23,bold:true});text('HIDAYA',W-M-52,90,{size:10,bold:true,direction:'ltr',color:MUTED});text('فاتورة مبيعات',M,62,{align:'left',color:MUTED,size:12});text('#'+d.number,M,87,{align:'left',direction:'ltr',size:23,bold:true});line(M,112,W-M,112);}
    function tableHead(){fill(M,y,W-2*M,34,'#eaf2fb');const centers=[560,424,290,203,95];['#','المنتج','الكمية','السعر','الإجمالي'].forEach((v,i)=>text(v,centers[i],y+17,{align:'center',size:12,bold:true}));y+=34;}
    function newPage(first=false){canvas=document.createElement('canvas');canvas.width=Math.round(W*S);canvas.height=Math.round(H*S);ctx=canvas.getContext('2d');if(!ctx)throw new Error('تعذر إنشاء ملف PDF.');ctx.scale(S,S);fill(0,0,W,H,'#fff');brand();y=135;if(first){const cells=[['الزبون',d.customer,false],['رقم الهاتف',d.phone||'—',true],['التاريخ والوقت',d.date,true],['طريقة الدفع',d.payment,false]];for(let i=0;i<cells.length;i+=2){const pair=cells.slice(i,i+2);let max=0;pair.forEach(([label,value,ltr],j)=>{const x=W-M-j*270;text(label,x,y,{size:10,color:MUTED});const lines=wrap(value,248,13,true);lines.forEach((v,k)=>text(v,x,y+23+k*20,{bold:true,size:13,direction:ltr?'ltr':'rtl'}));max=Math.max(max,lines.length);});y+=30+max*20;}y+=8;}else{text('تابع تفاصيل الفاتورة',W-M,y,{size:12,color:MUTED});y+=20;}tableHead();}
    function finish(){line(M,H-50,W-M,H-50);text('هداية | فاتورة مبيعات',W-M,H-31,{color:MUTED,size:10});text('Page '+(pages.length+1),M,H-31,{color:MUTED,size:10,align:'left',direction:'ltr'});const raw=atob(canvas.toDataURL('image/jpeg',.94).split(',')[1]);const data=new Uint8Array(raw.length);for(let i=0;i<raw.length;i++)data[i]=raw.charCodeAt(i);pages.push({width:canvas.width,height:canvas.height,data});}
    newPage(true);
    for(const [index,item] of d.items.entries()){
      let names=wrap(item.name,190,13,true),codes=item.barcode?wrap(item.barcode,190,10):[];let rowHeight=Math.max(40,16+names.length*20+codes.length*14);
      if(y+rowHeight>H-85){finish();newPage();}
      text(index+1,560,y+rowHeight/2,{direction:'ltr',align:'center'});
      names.forEach((v,k)=>text(v,531,y+17+k*20,{bold:true,size:13}));codes.forEach((v,k)=>text(v,531,y+15+names.length*20+k*14,{size:10,color:MUTED,direction:'ltr'}));
      text(item.qty,290,y+rowHeight/2,{size:12,direction:'ltr',align:'center',maxWidth:60});text(item.unit,203,y+rowHeight/2,{size:12,direction:'ltr',align:'center',maxWidth:100});text(item.total,95,y+rowHeight/2,{size:12,bold:true,direction:'ltr',align:'center',maxWidth:100});y+=rowHeight;line(M,y,W-M,y);
    }
    if(!d.items.length){text('لا توجد بنود.',W-M-10,y+18);y+=40;}
    if(y+186>H-65){finish();newPage();}y+=18;
    const totals=[['عدد القطع',d.quantity],['المجموع قبل الخصم',d.subtotal],['الخصم',d.discount]];
    totals.forEach(([label,val])=>{text(label,292,y+13,{size:12});text(val,M+8,y+13,{size:13,bold:true,direction:'ltr',align:'left',maxWidth:112});line(M,y+26,304,y+26);y+=29;});
    fill(M,y+3,264,43,BLUE);text('الإجمالي النهائي',292,y+24,{color:'#fff',size:13,bold:true});text(d.total+' ₪',M+10,y+24,{color:'#fff',size:16,bold:true,direction:'ltr',align:'left',maxWidth:132});
    text('شكراً لاختياركم محل هداية',W-M,y-65,{bold:true,size:14});text('يرجى الاحتفاظ بالفاتورة للمراجعة.',W-M,y-43,{color:MUTED,size:12});text('جميع المبالغ بالشيكل.',W-M,y-23,{color:MUTED,size:11});finish();return pages;
  }
  window.HidayaInvoicePDF={download(data){const blob=pdfBlob(makePages(data));const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download='Hidaya-Invoice-'+data.number+'.pdf';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);},create(data){return pdfBlob(makePages(data));}};
})();
