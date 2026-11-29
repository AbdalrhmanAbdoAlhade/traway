
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { n: 2 }; }
  renderVals() {
    const n = this.state.n;
    return {
      n,
      total: (n * 2900).toLocaleString('en-US'),
      inc: () => this.setState({ n: Math.min(12, n + 1) }),
      dec: () => this.setState({ n: Math.max(1, n - 1) })
    };
  }
}
