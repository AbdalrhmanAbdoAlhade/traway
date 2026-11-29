
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { q: '' }; }
  renderVals() {
    const all = [
      { city: 'دبي', country: 'الإمارات', airport: 'مطار دبي الدولي', code: 'DXB' },
      { city: 'جدة', country: 'السعودية', airport: 'مطار الملك عبدالعزيز الدولي', code: 'JED' },
      { city: 'الرياض', country: 'السعودية', airport: 'مطار الملك خالد الدولي', code: 'RUH' },
      { city: 'إسطنبول', country: 'تركيا', airport: 'مطار إسطنبول', code: 'IST' },
      { city: 'أنطاليا', country: 'تركيا', airport: 'مطار أنطاليا', code: 'AYT' },
      { city: 'باريس', country: 'فرنسا', airport: 'مطار شارل ديغول', code: 'CDG' },
      { city: 'لندن', country: 'بريطانيا', airport: 'مطار هيثرو', code: 'LHR' },
      { city: 'كوالالمبور', country: 'ماليزيا', airport: 'مطار كوالالمبور الدولي', code: 'KUL' }
    ];
    const q = (this.state.q || '').trim().toLowerCase();
    const rows = q ? all.filter(a => (a.city + a.country + a.airport + a.code).toLowerCase().indexOf(q) >= 0) : all;
    return { q: this.state.q, onQ: (e) => this.setState({ q: e.target.value }), rows, empty: rows.length === 0, listTitle: q ? 'نتايج البحث' : 'الوجهات الأكثر طلباً من القاهرة' };
  }
}
