
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { ph: 0, room: 0 }; }
  renderVals() {
    const photos = [
      { src: '/_blob/e74153906981cd2b03e7dbc7a6b9329f', label: 'الواجهة والمسبح' },
      { src: '/_blob/dae404f891fe81e2d4edba8a063af8ad', label: 'الغرفة' },
      { src: '/_blob/f91e6d12c854487011dac5a5666bd5a6', label: 'البلكونة' },
      { src: '/_blob/9e273f420599dff8c0f7a8397dabc65b', label: 'اللاونج' }
    ];
    const roomList = [
      { name: 'غرفة ديلوكس بإطلالة بحر', meta: 'سرير كينج · 38 م²', perk: 'إلغاء مجاني · إفطار مشمول', price: '6,400', total: '44,800', img: '/_blob/dae404f891fe81e2d4edba8a063af8ad' },
      { name: 'جناح بشرفة خاصة', meta: 'سرير كينج + صالة · 62 م²', perk: 'إلغاء مجاني', price: '9,100', total: '63,700', img: '/_blob/f91e6d12c854487011dac5a5666bd5a6' }
    ];
    const ph = this.state.ph, room = this.state.room;
    return {
      photo: photos[ph].src,
      thumbs: photos.map((p, i) => ({
        src: p.src, label: 'عرض صورة ' + p.label,
        pick: () => this.setState({ ph: i }),
        style: 'width: 48px; height: 48px; padding: 0; border-radius: 12px; overflow: hidden; cursor: pointer; box-sizing: border-box; background: #fff; border: ' + (i === ph ? '2.5px solid #F9C443' : '2px solid rgba(255,255,255,0.85)')
      })),
      rooms: roomList.map((r, i) => Object.assign({}, r, {
        checked: i === room ? 'true' : 'false',
        pick: () => this.setState({ room: i }),
        style: 'width: 100%; background: #FFFFFF; border-radius: 18px; padding: 10px; display: flex; align-items: center; gap: 12px; font-family: inherit; cursor: pointer; box-sizing: border-box; border: ' + (i === room ? '2px solid #0D766F; box-shadow: 0 6px 16px rgba(13,118,111,0.12)' : '1.5px solid #E3E8DF')
      })),
      total: roomList[room].total
    };
  }
}
