
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { num: '5412 7590', name: 'MARIAM HASSAN', exp: '' }; }
  renderVals() {
    const s = this.state;
    const digits = (s.num || '').replace(/[^0-9]/g, '').slice(0, 16);
    const padded = (digits + '••••••••••••••••').slice(0, 16);
    const num = padded.replace(/(.{4})/g, '$1 ').trim();
    const brand = digits[0] === '4' ? 'VISA' : digits[0] === '5' ? 'Mastercard' : digits.slice(0, 2) === '50' ? 'Meeza' : 'CARD';
    return { num, brand, name: s.name || 'YOUR NAME', exp: s.exp || 'MM/YY', numRaw: s.num, nameRaw: s.name, expRaw: s.exp,
      onNum: (e) => this.setState({ num: e.target.value }), onName: (e) => this.setState({ name: e.target.value }), onExp: (e) => this.setState({ exp: e.target.value }) };
  }
}
