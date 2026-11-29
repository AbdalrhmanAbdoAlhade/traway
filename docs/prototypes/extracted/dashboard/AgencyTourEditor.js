
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { open: 0, extra: 0, adult: '39900', child: '29900', single: '6500', inc: [true, true, true, true, false, true], imgs: 0, nd: 0 }; }
  renderVals() {
    const s = this.state;
    const D = [['الوصول إلى تبليسي', 'استقبال في المطار والتوجه للفندق. جولة مسائية في تبليسي القديمة وحمامات الكبريت، وعشاء جورجي تقليدي.'], ['تبليسي — جولة المدينة', 'قلعة ناريكالا بالتلفريك، جسر السلام، وكاتدرائية الثالوث المقدس. وقت حر للتسوق في شارع روستافيلي.'], ['كازبيجي والجبال', 'رحلة يوم كامل على الطريق العسكري الجورجي، قلعة أنانوري، وكنيسة جيرجيتي الثالوث على ارتفاع 2170 متر.'], ['الانتقال إلى باتومي', 'رحلة بالقطار السريع إلى باتومي على البحر الأسود. مساءً جولة على الكورنيش ونافورة الرقص.'], ['باتومي — الحديقة النباتية', 'زيارة الحديقة النباتية وشلال ماختونتيتي، ثم وقت حر على الشاطئ.'], ['يوم حر', 'يوم حر للاستمتاع أو رحلات اختيارية.'], ['المغادرة', 'الإفطار والتوجه للمطار للعودة.']];
    const days = D.slice(0, 4 + s.extra + (s.open > 3 ? 0 : 0));
    const n = (v) => parseInt(String(v).replace(/[^0-9]/g, ''), 10) || 0;
    const f = (v) => Math.round(v).toLocaleString('en-US') + ' ج.م';
    const box = (on) => 'width: 22px; height: 22px; border-radius: 7px; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; flex-shrink: 0; ' + (on ? 'background: #0D766F; color: #FFFFFF' : 'background: #FFFFFF; border: 1.5px solid #B9CBBF; color: transparent');
    const IM = ['/_blob/53708a690094a52ca8d030f7230ba328', '/_blob/b032acd542b154f2cfe2795a28cc6b2e', '/_blob/f0a4fd69e32abbe8e6eaa5dfd661680b'];
    const DT = [['3 ديسمبر 2026', '22 / 25 مقعد', 'شبه مكتمل', 'gold'], ['17 ديسمبر 2026', '6 / 25 مقعد', 'متاح', 'green'], ['7 يناير 2027', '0 / 25 مقعد', 'متاح', 'green'], ['21 يناير 2027', '0 / 25 مقعد', 'جديد', 'blue'], ['4 فبراير 2027', '0 / 25 مقعد', 'جديد', 'blue']];
    const CHS = { gold: 'background: #FFF1CC; color: #6E4A00', green: 'background: #DDF3E6; color: #0B5F3A', blue: 'background: #E3ECF8; color: #1D4F91' };
    return {
      newImgs: IM.slice(0, s.imgs).map(x => ({ src: x })), addImg: () => this.setState({ imgs: Math.min(3, s.imgs + 1) }),
      dates: DT.slice(0, 3 + s.nd).map(x => ({ d: x[0], s: x[1], c: x[2], chip: 'display: inline-flex; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; ' + CHS[x[3]] })),
      addDate: () => this.setState({ nd: Math.min(2, s.nd + 1) }),
      days: days.map((d, i) => ({ n: 'ي' + (i + 1), title: d[0], body: d[1], isOpen: s.open === i, open: s.open === i ? 'true' : 'false', sign: s.open === i ? '−' : '+', toggle: () => this.setState({ open: s.open === i ? -1 : i }) })),
      addDay: () => this.setState({ extra: Math.min(3, s.extra + 1), open: 3 + Math.min(3, s.extra + 1) }),
      prices: [['سعر البالغ', 'adult'], ['سعر الطفل (2-11)', 'child'], ['فرق الغرفة المفردة', 'single']].map(p => ({ label: p[0], v: s[p[1]], set: (e) => this.setState({ [p[1]]: e.target.value }) })),
      comm: f(n(s.adult) * 0.1), net: f(n(s.adult) * 0.9),
      incl: ['تذاكر الطيران ذهاب وعودة', 'الإقامة 6 ليالي فندق 4 نجوم', 'الإفطار يوميًا', 'الانتقالات والمرشد', 'التأمين الصحي', 'تأشيرة جورجيا الإلكترونية'].map((l, i) => ({ label: l, on: s.inc[i] ? 'true' : 'false', box: box(s.inc[i]), toggle: () => { const inc = s.inc.slice(); inc[i] = !inc[i]; this.setState({ inc }); } }))
    };
  }
}
