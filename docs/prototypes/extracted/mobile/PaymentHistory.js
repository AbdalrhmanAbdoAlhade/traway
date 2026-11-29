
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0 }; }
  renderVals() {
    const all = [
      { m: 'نوفمبر 2026', s: 1, ini: 'F', title: 'طيران القاهرة ⇄ دبي', meta: '4 نوفمبر · Visa 4821 · TRW7K2', amt: '25,940 ج.م', href: 'BookingDetails.dc.html' },
      { m: 'نوفمبر 2026', s: 1, ini: 'e', title: 'eSIM الإمارات 5GB', meta: '4 نوفمبر · Visa 4821', amt: '690 ج.م', href: 'EsimActivated.dc.html' },
      { m: 'نوفمبر 2026', s: 3, ini: 'H', title: 'منتجع شاطئ النخلة', meta: '18 نوفمبر · الدفع في الفندق', amt: '50,400 ج.م', href: 'HotelConfirmed.dc.html' },
      { m: 'أكتوبر 2026', s: 2, ini: 'H', title: 'فندق — إلغاء حجز', meta: '28 أكتوبر · رجع على Mastercard 1190', amt: '3,250 ج.م', href: 'BookingDetails.dc.html' },
      { m: 'أكتوبر 2026', s: 1, ini: 'T', title: 'جولة البحيرات والجبال', meta: '12 أكتوبر · Visa 4821', amt: '5,800 ج.م', href: 'TourConfirmed.dc.html' },
      { m: 'سبتمبر 2026', s: 1, ini: 'e', title: 'eSIM تركيا 10GB', meta: '2 سبتمبر · محفظة إلكترونية', amt: '820 ج.م', href: 'EsimActivated.dc.html' }
    ];
    const st = { 1: ['مدفوع', 'background: #DDF3E6; color: #0B5F3A'], 2: ['مُسترد', 'background: #E3EFE8; color: #0D766F'], 3: ['قيد المعالجة', 'background: #FFF4D6; color: #7A4D00'] };
    const tab = this.state.tab;
    let last = '';
    const rows = all.filter(r => tab === 0 || r.s === tab).map(r => { const head = r.m !== last; last = r.m;
      return Object.assign({}, r, { head, month: r.m, status: st[r.s][0],
        badge: 'font-size: 10px; font-weight: 800; border-radius: 6px; padding: 0 6px; ' + st[r.s][1],
        icon: 'width: 40px; height: 40px; border-radius: 12px; font-size: 15px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; ' + (r.s === 2 ? 'background: #E3EFE8; color: #0D766F' : 'background: #F2F5EE; color: #0B4235') }); });
    return { rows, tabs: ['الكل', 'مدفوع', 'مُسترد', 'قيد المعالجة'].map((l, i) => ({ label: l, on: i === tab ? 'true' : 'false', pick: () => this.setState({ tab: i }),
      style: 'flex-shrink: 0; height: 38px; padding: 0 12px; border-radius: 19px; font-family: inherit; font-size: 13px; cursor: pointer; ' + (i === tab ? 'border: 0; background: #0B4235; color: #FFFFFF; font-weight: 700' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #0B4235; font-weight: 600') })) };
  }
}
