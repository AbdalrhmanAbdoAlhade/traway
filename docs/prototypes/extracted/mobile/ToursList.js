
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { cat: 0 }; }
  renderVals() {
    const labels = ['الكل', 'جولات يومية', 'برامج متكاملة', 'عائلية', 'مغامرات'];
    return {
      cats: labels.map((l, i) => ({
        label: l, on: i === this.state.cat ? 'true' : 'false',
        pick: () => this.setState({ cat: i }),
        style: 'flex-shrink: 0; height: 38px; padding: 0 14px; border-radius: 19px; font-family: inherit; font-size: 13px; cursor: pointer; ' + (i === this.state.cat ? 'border: 0; background: #0B4235; color: #FFFFFF; font-weight: 700' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #0B4235; font-weight: 600')
      }))
    };
  }
}
