
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { saved: false, ph: 0, am: [1, 1, 1, 1, 1, 1, 0, 1, 0, 1, 1, 0] }; }
  renderVals() {
    const s = this.state;
    const A = ['واي فاي مجاني', 'شاطئ خاص', 'حمام سباحة', 'سبا', 'جيم', 'نادي أطفال', 'موقف سيارات', 'مطعم', 'خدمة غرف 24 ساعة', 'نقل من المطار', 'إفطار', 'مناسب لذوي الهمم'];
    return {
      save: () => this.setState({ saved: true }), saveLabel: s.saved ? 'اتحفظ ✓' : 'حفظ ونشر التعديلات',
      addPhoto: () => this.setState({ ph: s.ph + 1 }), photoLabel: s.ph ? '+ ' + s.ph + ' صور اترفعت' : '+ رفع صور',
      amen: A.map((l, i) => ({ label: (s.am[i] ? '✓ ' : '') + l, on: s.am[i] ? 'true' : 'false', toggle: () => { const am = s.am.slice(); am[i] = am[i] ? 0 : 1; this.setState({ am }); },
        style: 'height: 38px; padding: 0 12px; border-radius: 19px; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; ' + (s.am[i] ? 'background: #E3EFE8; color: #0B4235; border: 1.5px solid #0D766F' : 'background: #FFFFFF; color: #4F6560; border: 1px solid #D8E2D9') }))
    };
  }
}
