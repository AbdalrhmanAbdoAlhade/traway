
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0 }; }
  renderVals() {
    const tab = this.state.tab;
    const labels = ['الرحلة', 'المسافرين', 'الدفع'];
    return {
      tabs: labels.map((l, i) => ({ label: l, on: i === tab ? 'true' : 'false', pick: () => this.setState({ tab: i }),
        style: 'height: 40px; border: 0; border-radius: 10px; font-family: inherit; font-size: 14px; cursor: pointer; ' + (i === tab ? 'background: #FFFFFF; color: #0B4235; font-weight: 800; box-shadow: 0 2px 6px rgba(11,66,53,0.08)' : 'background: transparent; color: #4F6560; font-weight: 600') })),
      isTrip: tab === 0, isPax: tab === 1, isPay: tab === 2,
      legs: [
        { tag: 'ذهاب · مصر للطيران MS 912', date: 'الخميس 4 ديسمبر', t1: '08:15', a1: 'CAI', t2: '12:50', a2: 'DXB', dur: '3h 35m', meta: 'مباشر · اقتصادية · حقيبة 23 كجم · بوابة الركوب تظهر قبل الرحلة بـ 3 ساعات' },
        { tag: 'عودة · مصر للطيران MS 913', date: 'الخميس 11 ديسمبر', t1: '14:10', a1: 'DXB', t2: '16:05', a2: 'CAI', dur: '3h 55m', meta: 'مباشر · اقتصادية · حقيبة 23 كجم' }
      ],
      pax: [
        { ini: 'M', name: 'MARIAM HASSAN', meta: 'بالغ · جواز A1•••••78', seat: 'مقعد 14A' },
        { ini: 'O', name: 'OMAR HASSAN', meta: 'بالغ · جواز A2•••••41', seat: 'مقعد 14B' },
        { ini: 'Y', name: 'YOUSSEF HASSAN', meta: 'طفل · 7 سنين', seat: 'مقعد 14C' }
      ]
    };
  }
}
