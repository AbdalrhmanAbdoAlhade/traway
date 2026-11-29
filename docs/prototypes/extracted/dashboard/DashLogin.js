
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { role: 0 }; }
  renderVals() {
    const R = [
      { label: 'إدارة Traway', sub: 'فريق المنصة', dest: 'AdminOverview.dc.html', email: 'admin@traway.com' },
      { label: 'شركة سياحة', sub: 'المالك والموظفين', dest: 'AgencyOverview.dc.html', email: 'mona@nile-trips.com' },
      { label: 'فندق', sub: 'المدير والموظفين', dest: 'HotelOverview.dc.html', email: 'karim@palmbeach.com' },
      { label: 'موظف', sub: 'صلاحيات محددة', dest: 'EmployeeView.dc.html', email: 'omar@nile-trips.com' }
    ];
    const s = this.state.role;
    return {
      roles: R.map((r, i) => ({ label: r.label, sub: r.sub, on: i === s ? 'true' : 'false', pick: () => this.setState({ role: i }),
        style: 'height: 66px; border-radius: 14px; font-family: inherit; cursor: pointer; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; gap: 2px; padding: 0 14px; color: #0B4235; transition: all .15s ease; ' + (i === s ? 'border: 2px solid #0D766F; background: #E3EFE8' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF') })),
      noop: () => {}, dest: R[s].dest, email: R[s].email, destLabel: '· ' + R[s].label
    };
  }
}
