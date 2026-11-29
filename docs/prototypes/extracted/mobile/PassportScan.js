
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { done: false, flash: false }; }
  renderVals() {
    const f = this.state.flash;
    return { scanning: !this.state.done, done: this.state.done,
      capture: () => this.setState({ done: true }), retry: () => this.setState({ done: false }),
      flashOn: f ? 'true' : 'false', flash: () => this.setState({ flash: !f }),
      flashStyle: 'width: 44px; height: 44px; border-radius: 22px; border: 0; display: flex; align-items: center; justify-content: center; cursor: pointer; ' + (f ? 'background: #F9C443; color: #0B4235' : 'background: rgba(255,255,255,0.12); color: #FFFFFF') };
  }
}
