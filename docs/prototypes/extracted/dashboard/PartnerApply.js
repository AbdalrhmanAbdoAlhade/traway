
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { kind: 1, biz: 'فندق مرسى البحر', up: [true, false, false], done: false }; }
  renderVals() {
    const s = this.state;
    const D = [[['السجل التجاري', 'PDF أو صورة واضحة'], ['رخصة وزارة السياحة', 'سارية'], ['البطاقة الضريبية', 'PDF أو صورة']], [['السجل التجاري', 'PDF أو صورة واضحة'], ['ترخيص المنشأة الفندقية', 'بتصنيف النجوم'], ['البطاقة الضريبية', 'PDF أو صورة']]][s.kind];
    const all = s.up.every(Boolean);
    return {
      kinds: [['شركة سياحة', 'رحلات وبرامج ومعالجة تأشيرات'], ['فندق / منتجع', 'غرف وأسعار وحجوزات']].map((k, i) => ({ label: k[0], sub: k[1], on: i === s.kind ? 'true' : 'false', pick: () => this.setState({ kind: i }),
        style: 'min-height: 76px; border-radius: 14px; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; gap: 4px; padding: 0 16px; font-family: inherit; color: #0B4235; cursor: pointer; ' + (i === s.kind ? 'background: #E3EFE8; border: 2px solid #0D766F' : 'background: #FFFFFF; border: 1.5px solid #D8E2D9') })),
      nameLabel: s.kind ? 'اسم الفندق' : 'اسم الشركة', bizName: s.biz, onBiz: (e) => this.setState({ biz: e.target.value }),
      docs: D.map((d, i) => ({ name: d[0], sub: s.up[i] ? 'اترفع ✓ · document_' + (i + 1) + '.pdf' : d[1], label: s.up[i] ? 'تغيير' : 'رفع الملف',
        btn: 'height: 40px; padding: 0 14px; border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (s.up[i] ? 'border: 1px solid #D8E2D9; background: #FFFFFF; color: #33463F' : 'border: 0; background: #0D766F; color: #FFFFFF'),
        up: () => { const up = s.up.slice(); up[i] = true; this.setState({ up }); } })),
      submit: () => { if (all) this.setState({ done: true }); },
      submitLabel: all ? 'إرسال الطلب للمراجعة' : 'ارفع كل المستندات الأول',
      submitStyle: 'height: 54px; border-radius: 14px; border: 0; font-family: inherit; font-size: 16px; font-weight: 800; ' + (all ? 'background: #0B4235; color: #FFFFFF; cursor: pointer' : 'background: #E3E8DF; color: #5B6B65; cursor: not-allowed'),
      done: s.done, notDone: !s.done
    };
  }
}
