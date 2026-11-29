
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { ok: [true, true, false], comm: 10, svc: [true, true, false], decision: null, pv: -1 }; }
  renderVals() {
    const s = this.state;
    const D = [['السجل التجاري', 'commercial_register.pdf · 1.2MB'], ['رخصة وزارة السياحة (فئة أ)', 'tourism_license.pdf · 860KB'], ['البطاقة الضريبية', 'tax_card.jpg · 540KB']];
    const allOk = s.ok.every(Boolean);
    const chip = (c) => 'display: inline-flex; align-items: center; height: 26px; padding: 0 10px; border-radius: 13px; font-size: 12px; font-weight: 700; ' + (c ? 'background: #DDF3E6; color: #0B5F3A' : 'background: #FFF1CC; color: #6E4A00');
    const banner = s.decision === 'ok' ? ['تم قبول سفريات الأفق كشريك', 'اتبعت دعوة لمالك الحساب على البريد، وهيقدر يضيف فريقه ويبدأ ينشر رحلاته.', '#DDF3E6', '#0B5F3A'] : ['تم رفض الطلب', 'اتبعت رسالة للمتقدم بالسبب وإمكانية إعادة التقديم.', '#FDE7E5', '#A21C12'];
    return {
      info: [['اسم الشركة', 'سفريات الأفق للسياحة'], ['المالك', 'هاني عبد الرحمن'], ['البريد', 'hany@ofuq-travel.com'], ['الهاتف', '+20 100 555 2210'], ['المدينة', 'القاهرة · مدينة نصر'], ['رقم الترخيص', 'TL-2291-A'], ['سنة التأسيس', '2014'], ['الخدمات', 'رحلات + تأشيرات']].map(x => ({ k: x[0], v: x[1] })),
      pvOpen: s.pv >= 0, pvClose: () => this.setState({ pv: -1 }), pvName: s.pv >= 0 ? D[s.pv][0] : '', pvFile: s.pv >= 0 ? D[s.pv][1] : '',
      docs: D.map((d, i) => ({ view: () => this.setState({ pv: i }), name: d[0], file: d[1], state: s.ok[i] ? 'تم التحقق' : 'بانتظار التحقق', chip: chip(s.ok[i]),
        btnLabel: s.ok[i] ? 'إلغاء' : 'تأكيد المستند',
        btn: 'height: 40px; padding: 0 14px; border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (s.ok[i] ? 'border: 1px solid #D8E2D9; background: #FFFFFF; color: #33463F' : 'border: 0; background: #0D766F; color: #FFFFFF'),
        toggle: () => { const ok = s.ok.slice(); ok[i] = !ok[i]; this.setState({ ok }); } })),
      comm: String(s.comm), dec: () => this.setState({ comm: Math.max(5, s.comm - 1) }), inc: () => this.setState({ comm: Math.min(25, s.comm + 1) }),
      services: ['رحلات وبرامج سياحية', 'معالجة طلبات التأشيرات', 'حجوزات فنادق (باقات)'].map((l, i) => ({ label: l, on: s.svc[i] ? 'true' : 'false', mark: s.svc[i] ? '✓' : '', box: 'width: 22px; height: 22px; border-radius: 7px; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; flex-shrink: 0; ' + (s.svc[i] ? 'background: #0D766F; color: #FFFFFF; border: 0' : 'background: #FFFFFF; border: 1.5px solid #B9CBBF; color: transparent'), toggle: () => { const v = s.svc.slice(); v[i] = !v[i]; this.setState({ svc: v }); } })),
      approve: () => { if (allOk) this.setState({ decision: 'ok' }); }, reject: () => this.setState({ decision: 'no' }),
      approveLabel: allOk ? 'قبول الشريك وتفعيل الحساب' : 'أكّد كل المستندات الأول',
      approveStyle: 'height: 48px; border-radius: 12px; border: 0; font-family: inherit; font-size: 15px; font-weight: 800; ' + (allOk ? 'background: #0B4235; color: #FFFFFF; cursor: pointer' : 'background: #E3E8DF; color: #5B6B65; cursor: not-allowed'),
      decided: !!s.decision, bannerTitle: banner[0], bannerSub: banner[1],
      bannerStyle: 'display: flex; flex-direction: column; gap: 2px; border-radius: 14px; padding: 14px 16px; font-size: 14px; background: ' + banner[2] + '; color: ' + banner[3]
    };
  }
}
