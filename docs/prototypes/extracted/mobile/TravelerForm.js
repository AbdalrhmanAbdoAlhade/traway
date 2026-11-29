
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { g: 0 }; }
  renderVals() {
    return { genders: ['ذكر', 'أنثى'].map((l, i) => ({ label: l, on: i === this.state.g ? 'true' : 'false', pick: () => this.setState({ g: i }),
      style: 'height: 46px; border-radius: 14px; font-family: inherit; font-size: 14px; cursor: pointer; ' + (i === this.state.g ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235; font-weight: 800' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F; font-weight: 600') })) };
  }
}
