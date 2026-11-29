
class Component extends DCLogic {
  renderVals() { return { exp: () => this.setState({ exported: true }), expLabel: (this.state || {}).exported ? 'تم تجهيز الملف ✓' : 'تصدير التقرير',}; }
}
