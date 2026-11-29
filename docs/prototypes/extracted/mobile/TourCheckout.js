
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { day: 1, time: 0 }; }
  renderVals() {
    const dl = [
      { wd: 'جمعة', n: '5', note: '' }, { wd: 'سبت', n: '6', note: '' }, { wd: 'أحد', n: '7', note: 'آخر 3' },
      { wd: 'اثنين', n: '8', note: '' }, { wd: 'ثلاثاء', n: '9', note: 'مكتمل', full: true }
    ];
    const tl = [{ label: '08:00 AM', left: '6 أماكن' }, { label: '01:00 PM', left: '9 أماكن' }];
    const day = this.state.day, time = this.state.time;
    return {
      days: dl.map((d, i) => {
        const on = i === day;
        return {
          wd: d.wd, n: d.n, note: d.note, on: on ? 'true' : 'false', aria: d.wd + ' ' + d.n + ' ديسمبر',
          pick: () => { if (!d.full) this.setState({ day: i }); },
          style: 'flex: 1; min-width: 0; height: 72px; border-radius: 16px; font-family: inherit; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.25; box-sizing: border-box; cursor: ' + (d.full ? 'not-allowed' : 'pointer') + '; ' + (on ? 'border: 0; background: #0B4235; color: #FFFFFF; box-shadow: 0 8px 18px rgba(11,66,53,0.22)' : d.full ? 'border: 1.5px dashed #D8E2D9; background: #F2F5EE; color: #7A8C86' : 'border: 1.5px solid #E3E8DF; background: #FFFFFF; color: #0B4235')
        };
      }),
      times: tl.map((t, i) => {
        const on = i === time;
        return {
          label: t.label, left: t.left, on: on ? 'true' : 'false',
          pick: () => this.setState({ time: i }),
          style: 'height: 54px; border-radius: 14px; font-family: inherit; font-size: 15px; font-weight: 800; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.3; cursor: pointer; box-sizing: border-box; ' + (on ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235' : 'border: 1.5px solid #E3E8DF; background: #FFFFFF; color: #0B4235')
        };
      }),
      summary: dl[day].wd + ' ' + dl[day].n + ' ديسمبر · ' + tl[time].label + ' · 2 × 2,900'
    };
  }
}
