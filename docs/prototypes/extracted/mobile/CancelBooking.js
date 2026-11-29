
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { r: -1, txt: '' }; }
  renderVals() {
    const ok = (this.state.txt || '').trim() === 'إلغاء';
    const reasons = ['تغيّرت خططي', 'لقيت سعر أرخص', 'ظروف صحية', 'سبب تاني'];
    return {
      reasons: reasons.map((l, i) => ({ label: l, on: i === this.state.r ? 'true' : 'false', pick: () => this.setState({ r: i }),
        style: 'height: 38px; padding: 0 12px; border-radius: 19px; font-family: inherit; font-size: 12px; cursor: pointer; ' + (i === this.state.r ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235; font-weight: 800' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F; font-weight: 600') })),
      txt: this.state.txt, onTxt: (e) => this.setState({ txt: e.target.value }), disabled: !ok, done: () => { if (ok && window.twGo) window.twGo('Bookings.dc.html'); },
      inputStyle: 'height: 50px; border-radius: 14px; background: #FFFFFF; padding: 0 14px; font-family: inherit; font-size: 15px; color: #0B4235; box-sizing: border-box; outline: none; border: ' + (ok ? '2px solid #B42318' : '1.5px solid #D8E2D9'),
      delStyle: 'height: 56px; border-radius: 18px; border: 0; font-family: inherit; font-size: 16px; font-weight: 700; transition: background-color .2s ease; ' + (ok ? 'background: #B42318; color: #FFFFFF; cursor: pointer' : 'background: #E7D9D7; color: #8A5A55; cursor: not-allowed') };
  }
}
